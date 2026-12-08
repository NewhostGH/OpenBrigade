<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * "Composer la garde": staff a duty event in one grid (legacy
 * evenement_garde.php + save_garde.php). Lists the active internal members of
 * the organising section tree with, for each shift, whether they declared
 * themselves available, are absent, or are already registered.
 *
 * Permission 6 in the organising section, or the event's chief.
 */
class DutyStaffingService
{
    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly WorkAvailabilityService $availability,
        private readonly EventNotificationService $notifications,
    ) {}

    public function event(int $code): ?stdClass
    {
        return DB::table('evenement')->where('E_CODE', $code)->where('TE_CODE', 'GAR')->first();
    }

    public function canStaff(User $user, stdClass $event): bool
    {
        if ((int) ($event->E_CANCELED ?? 0) === 1) {
            return false;
        }

        return $user->hasPermissionInSection(6, (int) $event->S_ID)
            || (int) ($event->E_CHEF ?? 0) === (int) $user->P_ID
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $user->P_ID])->exists();
    }

    /** @return list<stdClass> shifts of the duty (EH_ID, dates, times, EH_DUREE) */
    public function shifts(int $code): array
    {
        return DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')
            ->get(['EH_ID', 'EH_DATE_DEBUT', 'EH_DEBUT', 'EH_FIN', 'EH_DUREE'])->all();
    }

    /**
     * One row per member: available (declared free for the whole shift), absent
     * (pending or validated absence that day) and registered, per shift.
     * Available members come first, then by name.
     *
     * @param  list<stdClass>  $shifts
     * @return list<array{id: int, name: string, section: string, statut: string, shifts: array<int, array{available: bool, absent: bool, registered: bool}>}>
     */
    public function grid(stdClass $event, array $shifts): array
    {
        $tree = $this->scope->descendantIds((int) $event->S_ID);
        $members = DB::table('pompier as p')->join('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where('p.P_OLD_MEMBER', 0)->where('p.P_STATUT', '<>', 'EXT')
            ->where(fn ($q) => $q->whereIn('p.P_SECTION', $tree)
                ->orWhereExists(fn ($e) => $e->from('ob_personnel_section as ps')->whereColumn('ps.person_id', 'p.P_ID')->whereIn('ps.section_id', $tree)))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_STATUT', 's.S_CODE']);
        $ids = $members->pluck('P_ID')->map(fn ($v) => (int) $v)->all();

        $registered = DB::table('evenement_participation')->where('E_CODE', $event->E_CODE)->whereIn('P_ID', $ids)
            ->get(['P_ID', 'EH_ID'])->groupBy('P_ID')->map(fn ($r) => $r->pluck('EH_ID')->map(fn ($v) => (int) $v)->all());

        $flags = [];
        foreach ($shifts as $shift) {
            $day = substr((string) $shift->EH_DATE_DEBUT, 0, 10);
            $periods = $this->availability->periodsForTime($shift->EH_DEBUT, $shift->EH_FIN);
            $free = $periods === [] ? [] : DB::table('disponibilite')->where('D_DATE', $day)->whereIn('PERIOD_ID', $periods)->whereIn('P_ID', $ids)
                ->groupBy('P_ID')->havingRaw('count(distinct PERIOD_ID) = ?', [count($periods)])->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
            $absent = DB::table('indisponibilite')->whereIn('P_ID', $ids)->whereNull('I_CANCEL')
                ->where('I_DEBUT', '<=', $day)->where('I_FIN', '>=', $day)->whereIn('I_STATUS', ['ATT', 'VAL'])
                ->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
            $flags[(int) $shift->EH_ID] = [array_flip($free), array_flip($absent)];
        }

        $rows = $members->map(function ($m) use ($shifts, $flags, $registered) {
            $pid = (int) $m->P_ID;
            $cells = [];
            foreach ($shifts as $shift) {
                $eh = (int) $shift->EH_ID;
                $cells[$eh] = [
                    'available' => isset($flags[$eh][0][$pid]),
                    'absent' => isset($flags[$eh][1][$pid]),
                    'registered' => in_array($eh, $registered[$pid] ?? [], true),
                ];
            }

            return ['id' => $pid, 'name' => mb_strtoupper((string) $m->P_NOM).' '.$m->P_PRENOM, 'section' => (string) $m->S_CODE, 'statut' => (string) $m->P_STATUT, 'shifts' => $cells];
        })->all();

        $rank = fn (array $r) => collect($r['shifts'])->contains(fn ($c) => $c['registered']) ? 0 : (collect($r['shifts'])->contains(fn ($c) => $c['available'] && ! $c['absent']) ? 1 : 2);
        usort($rows, fn ($a, $b) => [$rank($a), $a['name']] <=> [$rank($b), $b['name']]);

        return $rows;
    }

    /** Whether $pid is registered on shift $shift of activity $code. */
    public function isOn(int $code, int $shift, int $pid): bool
    {
        return DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => $shift, 'P_ID' => $pid])->exists();
    }

    /**
     * Put $pid on the shifts $on and take them off the shifts $off (with their
     * vehicle seat) in one save: one magnet moved on the duty whiteboard. A
     * move between two shifts of the same activity is not a leave + join.
     *
     * @param  list<int>  $on
     * @param  list<int>  $off
     * @return array{added: int, removed: int}
     */
    public function place(stdClass $event, int $pid, array $on, array $off, User $by): array
    {
        $code = (int) $event->E_CODE;
        $held = DB::table('evenement_participation')->where(['E_CODE' => $code, 'P_ID' => $pid])->pluck('EH_ID')->map(fn ($v) => (int) $v)->all();
        $wanted = array_values(array_unique(array_diff([...$held, ...$on], $off)));
        if ($off !== []) {
            DB::table('evenement_piquets_feu')->where(['E_CODE' => $code, 'P_ID' => $pid])->whereIn('EH_ID', $off)->delete();
        }

        return $this->save($event, [$pid => $wanted], [$pid], $this->shifts($code), $by);
    }

    /**
     * Register and unregister the listed members so they hold exactly the
     * checked shifts. Members not in $selection are left alone.
     *
     * @param  array<int, list<int>>  $selection  P_ID => checked EH_IDs
     * @param  list<int>  $allowedMembers  members shown in the grid
     * @param  list<stdClass>  $shifts
     * @return array{added: int, removed: int}
     */
    public function save(stdClass $event, array $selection, array $allowedMembers, array $shifts, User $by): array
    {
        $code = (int) $event->E_CODE;
        $durations = collect($shifts)->mapWithKeys(fn ($s) => [(int) $s->EH_ID => (float) ($s->EH_DUREE ?? 0)]);
        $selection = array_intersect_key($selection, array_flip($allowedMembers));
        $added = $removed = 0;
        $newcomers = $leavers = [];

        DB::transaction(function () use ($code, $selection, $durations, $by, &$added, &$removed, &$newcomers, &$leavers): void {
            foreach ($selection as $pid => $wanted) {
                $wanted = array_values(array_intersect(array_map('intval', $wanted), $durations->keys()->all()));
                $held = DB::table('evenement_participation')->where(['E_CODE' => $code, 'P_ID' => $pid])->pluck('EH_ID')->map(fn ($v) => (int) $v)->all();
                foreach (array_diff($wanted, $held) as $eh) {
                    DB::table('evenement_participation')->insert([
                        'E_CODE' => $code, 'EH_ID' => $eh, 'P_ID' => $pid, 'EP_DATE' => now(), 'EP_BY' => (int) $by->P_ID,
                        'TP_ID' => 0, 'EP_DUREE' => $durations[$eh], 'EP_ABSENT' => 0, 'EP_FLAG1' => 0,
                        'EP_REMINDER' => $this->notifications->wantsReminder($pid) ? 1 : 0,
                    ]);
                    $added++;
                }
                $gone = array_diff(array_intersect($held, $durations->keys()->all()), $wanted);
                if ($gone !== []) {
                    $removed += DB::table('evenement_participation')->where(['E_CODE' => $code, 'P_ID' => $pid])->whereIn('EH_ID', $gone)->delete();
                }
                if ($held === [] && $wanted !== []) {
                    $newcomers[] = $pid;
                } elseif ($held !== [] && $wanted === [] && count($gone) === count($held)) {
                    $leavers[] = $pid;
                }
            }
        });

        foreach ($newcomers as $pid) {
            $this->notifications->added($code, $pid, $by);
        }
        foreach ($leavers as $pid) {
            $this->notifications->removed($code, $pid, $by);
        }
        Audit::activity('duty.staffed', ['event' => $code, 'added' => $added, 'removed' => $removed]);

        return ['added' => $added, 'removed' => $removed];
    }
}
