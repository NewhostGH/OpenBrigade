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
 * A member registers himself to an activity, or unregisters (legacy
 * evenement_inscription.php, "S'inscrire" / "Se désinscrire" buttons of
 * evenement_display.php). Found missing by the UI migration gate.
 *
 * eBrigade only hid the buttons; every condition is enforced here:
 * permission 39, an activity type that takes personnel, not closed nor
 * cancelled, its last shift not over, the activity in the member's section
 * family (or open to members of other sections), not already registered on
 * the activity, its parent or its reinforcements, and the photo rule. There
 * is no capacity limit, as in eBrigade.
 */
class SelfRegistrationService
{
    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly EventNotificationService $notifications,
        private readonly GeneralSettingService $settings,
    ) {}

    public function event(int $code): ?stdClass
    {
        return DB::table('evenement as e')->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->where('e.E_CODE', $code)->first(['e.*', 'te.TE_PERSONNEL']);
    }

    /** @return list<stdClass> shifts with their start / end as datetimes */
    public function shifts(int $code): array
    {
        return DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')
            ->get(['EH_ID', 'EH_DATE_DEBUT', 'EH_DATE_FIN', 'EH_DEBUT', 'EH_FIN', 'EH_DUREE'])->all();
    }

    public function isRegistered(User $user, stdClass $event): bool
    {
        return DB::table('evenement_participation')->where('P_ID', $user->P_ID)->whereIn('E_CODE', $this->family($event))->exists();
    }

    /** Why the member cannot register, or null when he can. */
    public function refusal(User $user, stdClass $event): ?string
    {
        return match (true) {
            ! $user->hasPermission(39) => 'permission',
            (int) ($event->TE_PERSONNEL ?? 1) !== 1 => 'type',
            (int) $event->E_CANCELED === 1 => 'cancelled',
            (int) $event->E_CLOSED === 1 => 'closed',
            $this->isOver($event) => 'over',
            $this->isRegistered($user, $event) => 'registered',
            ! $this->isOpenTo($user, $event) => 'section',
            $this->photoMissing($user) => 'photo',
            default => null,
        };
    }

    public function canUnregister(User $user, stdClass $event): bool
    {
        return $this->isRegistered($user, $event) && (int) $event->E_CLOSED === 0 && (int) $event->E_CANCELED === 0 && ! $this->isOver($event);
    }

    /**
     * @param  list<int>  $shiftIds  chosen shifts; empty means all of them
     * @return int the number of shifts registered
     */
    public function register(User $user, stdClass $event, array $shiftIds): int
    {
        abort_if(($reason = $this->refusal($user, $event)) !== null, 403, __('event.self_refused_'.$reason));
        $shifts = collect($this->shifts((int) $event->E_CODE));
        $chosen = $shiftIds === [] ? $shifts : $shifts->whereIn('EH_ID', $shiftIds);
        abort_if($chosen->isEmpty(), 422);
        $pid = (int) $user->P_ID;
        $salaried = in_array((string) $user->P_STATUT, ['SAL', 'SPP'], true);

        DB::transaction(function () use ($event, $chosen, $pid, $salaried): void {
            foreach ($chosen as $shift) {
                DB::table('evenement_participation')->insertOrIgnore([
                    'E_CODE' => (int) $event->E_CODE, 'EH_ID' => (int) $shift->EH_ID, 'P_ID' => $pid, 'EP_DATE' => now(), 'EP_BY' => $pid,
                    'TP_ID' => 0, 'EP_DUREE' => (float) ($shift->EH_DUREE ?? 0), 'EP_ABSENT' => 0, 'EP_FLAG1' => $salaried ? 1 : 0,
                    'EP_REMINDER' => $this->notifications->wantsReminder($pid) ? 1 : 0,
                ]);
            }
        });
        Audit::activity('event.self_registered', ['event' => (int) $event->E_CODE, 'person' => $pid, 'shifts' => $chosen->count()]);
        $this->notifications->added((int) $event->E_CODE, $pid, $user);

        return $chosen->count();
    }

    public function unregister(User $user, stdClass $event): void
    {
        abort_unless($this->canUnregister($user, $event), 403);
        $pid = (int) $user->P_ID;
        $codes = $this->family($event);
        DB::transaction(function () use ($codes, $pid): void {
            foreach (['evenement_option_choix', 'evenement_piquets_feu', 'evenement_participation'] as $table) {
                DB::table($table)->whereIn('E_CODE', $codes)->where('P_ID', $pid)->delete();
            }
        });
        Audit::activity('event.self_unregistered', ['event' => (int) $event->E_CODE, 'person' => $pid]);
        $this->notifications->removed((int) $event->E_CODE, $pid, $user);
    }

    /** The activity, its parent and its reinforcements. @return list<int> */
    private function family(stdClass $event): array
    {
        $code = (int) $event->E_CODE;

        return DB::table('evenement')->where('E_PARENT', $code)->pluck('E_CODE')->map(fn ($c) => (int) $c)
            ->push($code)->when((int) ($event->E_PARENT ?? 0) > 0, fn ($c) => $c->push((int) $event->E_PARENT))->unique()->values()->all();
    }

    private function isOver(stdClass $event): bool
    {
        $last = DB::table('evenement_horaire')->where('E_CODE', $event->E_CODE)
            ->selectRaw('MAX(COALESCE(EH_DATE_FIN, EH_DATE_DEBUT)) as d')->value('d');

        return $last !== null && $last < now()->toDateString();
    }

    /** The organising section is the member's, above or below it, or the activity is open to other sections. */
    private function isOpenTo(User $user, stdClass $event): bool
    {
        if ((int) $event->E_OPEN_TO_EXT === 1) {
            return true;
        }
        $sid = (int) $event->S_ID;
        $visible = $this->scope->baseVisibleSectionIds();

        return $visible === null || in_array($sid, $visible, true)
            || in_array((int) $user->P_SECTION, $this->scope->descendantIds($sid), true);
    }

    private function photoMissing(User $user): bool
    {
        try {
            return $this->settings->photoRequired() && trim((string) ($user->P_PHOTO ?? '')) === '';
        } catch (\Throwable) {
            return false;
        }
    }
}
