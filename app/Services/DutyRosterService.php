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
use App\Support\Habilitations\BaseHabilitations;
use App\Support\Notifications\NotificationContext;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Duty roster ("tableau de garde", legacy tableau_garde*.php): one month of a
 * duty type (type_garde) for its section. Each day is a GAR activity
 * (E_EQUIPE = type) with a day shift (EH_ID 1) and/or a night shift (EH_ID 2)
 * taking the type's hours, staff count and required competences
 * (evenement_competences), its vehicles, the on-duty salaried staff
 * (EP_FLAG1) and the chief of the section on duty. The month's status lives
 * in planning_garde_status: HIDE (managers only) or READY (published).
 */
class DutyRosterService
{
    public const DAY = 1;

    public const NIGHT = 2;

    public const HIDDEN = 'HIDE';

    public const PUBLISHED = 'READY';

    public function __construct(private readonly NotificationEngine $engine) {}

    public function type(int $typeId): ?stdClass
    {
        return DB::table('type_garde')->where('EQ_ID', $typeId)->first();
    }

    /** HIDE, READY or null when the month has not been created. */
    public function status(int $typeId, int $year, int $month): ?string
    {
        $type = $this->type($typeId);
        if ($type === null) {
            return null;
        }
        $status = DB::table('planning_garde_status')
            ->where(['S_ID' => $type->S_ID, 'EQ_ID' => $typeId, 'PGS_YEAR' => $year, 'PGS_MONTH' => $month])
            ->value('PGS_STATUS');

        return $status === null ? null : (string) $status;
    }

    /**
     * Create the month. $days: day numbers to create (null: every day).
     *
     * @param  list<int>|null  $days
     * @return int activities created
     */
    public function create(int $typeId, int $year, int $month, ?array $days, bool $vehicles, bool $salaried, User $by): int
    {
        $type = $this->type($typeId);
        if ($type === null || $this->status($typeId, $year, $month) !== null) {
            return 0;
        }

        $first = CarbonImmutable::create($year, $month, 1);
        $created = 0;

        DB::transaction(function () use ($type, $first, $days, $vehicles, $salaried, $by, &$created): void {
            $chiefs = $this->sectionChiefs();
            $required = DB::table('garde_competences')->where('EQ_ID', $type->EQ_ID)->get(['EH_ID', 'PS_ID', 'NB']);
            $shifts = array_values(array_filter([
                $type->EQ_JOUR ? self::DAY : null,
                $type->EQ_NUIT ? self::NIGHT : null,
            ]));

            for ($date = $first; $date->month === $first->month; $date = $date->addDay()) {
                if ($days !== null && ! in_array($date->day, $days, true)) {
                    continue;
                }

                $code = EventDeletionService::nextCode();
                DB::table('evenement')->insert([
                    'E_CODE' => $code, 'TE_CODE' => 'GAR', 'S_ID' => $type->S_ID, 'E_EQUIPE' => $type->EQ_ID,
                    'E_LIBELLE' => mb_substr((string) $type->EQ_NOM, 0, 60), 'E_LIEU' => mb_substr((string) ($type->EQ_LIEU ?? ''), 0, 50),
                    'E_ADDRESS' => $type->EQ_ADDRESS ?: null,
                    'E_NB' => max((int) $type->EQ_PERSONNEL1, (int) $type->EQ_PERSONNEL2),
                    'E_PARTIES' => count($shifts), 'E_OPEN_TO_EXT' => 0, 'E_CLOSED' => 0, 'E_CANCELED' => 0,
                    'E_VISIBLE_INSIDE' => 0, 'E_ALLOW_REINFORCEMENT' => 1, 'E_MAIL1' => 0, 'E_MAIL2' => 0, 'E_MAIL3' => 0,
                    'TAV_ID' => 1, 'E_FLAG1' => 0, 'E_VISIBLE_OUTSIDE' => 0, 'E_REPAS' => 0, 'E_TRANSPORT' => 0,
                    'E_EXTERIEUR' => 0, 'E_COLONNE_RENFORT' => 0, 'E_ANOMALIE' => 0,
                    'E_CREATED_BY' => (int) $by->P_ID, 'E_CREATE_DATE' => now(),
                ]);

                foreach ($shifts as $shift) {
                    $onDuty = $this->sectionOnDuty($type, $date, $shift);
                    [$start, $end, $hours] = $this->hours($type, $shift, count($shifts));
                    DB::table('evenement_horaire')->insert([
                        'E_CODE' => $code, 'EH_ID' => $shift,
                        'EH_DATE_DEBUT' => $date->toDateString(),
                        'EH_DATE_FIN' => ($end <= $start ? $date->addDay() : $date)->toDateString(),
                        'EH_DEBUT' => $start, 'EH_FIN' => $end, 'EH_DUREE' => $hours,
                        'EH_DESCRIPTION' => $shift === self::NIGHT ? 'Nuit' : 'Jour',
                        'SECTION_GARDE' => $onDuty,
                    ]);

                    DB::table('evenement_competences')->insert([
                        'E_CODE' => $code, 'EH_ID' => $shift, 'PS_ID' => 0,
                        'NB' => (int) ($shift === self::NIGHT ? $type->EQ_PERSONNEL2 : $type->EQ_PERSONNEL1),
                    ]);
                    foreach ($required->where('EH_ID', $shift) as $r) {
                        DB::table('evenement_competences')->insert(['E_CODE' => $code, 'EH_ID' => $shift, 'PS_ID' => (int) $r->PS_ID, 'NB' => (int) $r->NB]);
                    }

                    if ($vehicles) {
                        foreach (DB::table('vehicule')->where('S_ID', $type->S_ID)->where('VP_ID', 'OP')->where('EQ_ID', $type->EQ_ID)->pluck('V_ID') as $vId) {
                            DB::table('evenement_vehicule')->insertOrIgnore(['E_CODE' => $code, 'EH_ID' => $shift, 'V_ID' => $vId]);
                        }
                    }

                    if ($salaried) {
                        $this->registerSalaried($code, $shift, $onDuty ?: (int) $type->S_ID, $date, $hours, $by);
                    }

                    $chief = $chiefs[$onDuty ?: (int) $type->S_ID] ?? null;
                    if ($chief !== null) {
                        DB::table('evenement_chef')->insertOrIgnore(['E_CODE' => $code, 'E_CHEF' => $chief]);
                    }
                }
                $created++;
            }

            DB::table('planning_garde_status')->insert([
                'S_ID' => $type->S_ID, 'PGS_YEAR' => $first->year, 'PGS_MONTH' => $first->month,
                'EQ_ID' => $type->EQ_ID, 'PGS_STATUS' => self::HIDDEN,
            ]);
        });

        Audit::activity('duty.roster_created', ['type' => $typeId, 'month' => $first->format('Y-m'), 'days' => $created]);

        return $created;
    }

    /**
     * Publish (READY) or hide (HIDE) the month. Publishing can mail every
     * person on duty their shifts. Returns the number of mails queued.
     */
    public function setPublished(int $typeId, int $year, int $month, bool $published, bool $mail, User $by): int
    {
        $type = $this->type($typeId);
        if ($type === null || $this->status($typeId, $year, $month) === null) {
            return 0;
        }

        DB::table('planning_garde_status')
            ->where(['S_ID' => $type->S_ID, 'EQ_ID' => $typeId, 'PGS_YEAR' => $year, 'PGS_MONTH' => $month])
            ->update(['PGS_STATUS' => $published ? self::PUBLISHED : self::HIDDEN]);
        DB::table('evenement')->whereIn('E_CODE', $this->codes($typeId, $year, $month))
            ->update(['E_VISIBLE_INSIDE' => $published ? 1 : 0]);
        Audit::activity($published ? 'duty.roster_published' : 'duty.roster_hidden', ['type' => $typeId, 'month' => sprintf('%04d-%02d', $year, $month)]);

        return $published && $mail ? $this->mailPublished($type, $year, $month, $by) : 0;
    }

    /** Delete the month: its activities, shifts, participations and status. */
    public function delete(int $typeId, int $year, int $month): int
    {
        $type = $this->type($typeId);
        if ($type === null) {
            return 0;
        }
        $codes = $this->codes($typeId, $year, $month);

        DB::transaction(function () use ($codes, $type, $year, $month): void {
            foreach ($codes as $code) {
                app(EventDeletionService::class)->delete((int) $code);
            }
            DB::table('planning_garde_status')
                ->where(['S_ID' => $type->S_ID, 'EQ_ID' => $type->EQ_ID, 'PGS_YEAR' => $year, 'PGS_MONTH' => $month])
                ->delete();
        });
        Audit::activity('duty.roster_deleted', ['type' => $typeId, 'month' => sprintf('%04d-%02d', $year, $month), 'days' => count($codes)]);

        return count($codes);
    }

    /**
     * The month as rows: one per created day, with each shift's people and
     * staffing against the requirement.
     *
     * @return list<array{date: CarbonImmutable, code: int, shifts: array<int, array{section: string, people: list<array{id: int, name: string, salaried: bool}>, filled: int, required: int}>}>
     */
    public function grid(int $typeId, int $year, int $month): array
    {
        $codes = $this->codes($typeId, $year, $month);
        if ($codes === []) {
            return [];
        }

        $shifts = DB::table('evenement_horaire as eh')->leftJoin('section as s', 's.S_ID', '=', 'eh.SECTION_GARDE')
            ->whereIn('eh.E_CODE', $codes)->orderBy('eh.EH_DATE_DEBUT')
            ->get(['eh.E_CODE', 'eh.EH_ID', 'eh.EH_DATE_DEBUT', 's.S_CODE']);
        $people = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->whereIn('ep.E_CODE', $codes)->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('p.P_NOM')->get(['ep.E_CODE', 'ep.EH_ID', 'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'ep.EP_FLAG1'])
            ->groupBy(fn ($r) => $r->E_CODE.'-'.$r->EH_ID);
        $required = DB::table('evenement_competences')->whereIn('E_CODE', $codes)->where('PS_ID', 0)
            ->get(['E_CODE', 'EH_ID', 'NB'])->keyBy(fn ($r) => $r->E_CODE.'-'.$r->EH_ID);

        $rows = [];
        foreach ($shifts as $shift) {
            $code = (int) $shift->E_CODE;
            $key = $code.'-'.$shift->EH_ID;
            $list = ($people[$key] ?? collect())->map(fn ($p) => [
                'id' => (int) $p->P_ID,
                'name' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM,
                'salaried' => (int) $p->EP_FLAG1 === 1,
            ])->values()->all();

            $rows[$code] ??= ['date' => CarbonImmutable::parse($shift->EH_DATE_DEBUT), 'code' => $code, 'shifts' => []];
            $rows[$code]['shifts'][(int) $shift->EH_ID] = [
                'section' => (string) ($shift->S_CODE ?? ''),
                'people' => $list,
                'filled' => count($list),
                'required' => (int) ($required[$key]->NB ?? 0),
            ];
        }

        return array_values($rows);
    }

    /**
     * Roster shifts starting between $from and $to (inclusive dates), with
     * their people and staffing, for the duty views and the calendar. A hidden
     * month only shows to members holding permission 5 in its section.
     *
     * @param  list<int>|null  $sections  restrict to these sections (null: all)
     * @return list<array{code: int, shift: int, type: string, start: CarbonImmutable, end: CarbonImmutable, published: bool, section: string, people: list<array{id: int, name: string, phone: string}>, filled: int, required: int}>
     */
    public function shiftsBetween(CarbonImmutable $from, CarbonImmutable $to, User $viewer, ?array $sections = null): array
    {
        $rows = DB::table('evenement_horaire as eh')
            ->join('evenement as e', 'e.E_CODE', '=', 'eh.E_CODE')
            ->join('type_garde as t', 't.EQ_ID', '=', 'e.E_EQUIPE')
            ->leftJoin('section as s', 's.S_ID', '=', 'eh.SECTION_GARDE')
            ->leftJoin('evenement_competences as ec', fn ($j) => $j->on('ec.E_CODE', '=', 'eh.E_CODE')->on('ec.EH_ID', '=', 'eh.EH_ID')->where('ec.PS_ID', 0))
            ->where('e.TE_CODE', 'GAR')->where('e.E_CANCELED', 0)
            ->whereBetween('eh.EH_DATE_DEBUT', [$from->toDateString(), $to->toDateString()])
            ->when($sections !== null, fn ($q) => $q->whereIn('e.S_ID', $sections))
            ->orderBy('eh.EH_DATE_DEBUT')->orderBy('eh.EH_DEBUT')
            ->get(['eh.E_CODE', 'eh.EH_ID', 'eh.EH_DATE_DEBUT', 'eh.EH_DATE_FIN', 'eh.EH_DEBUT', 'eh.EH_FIN',
                'e.S_ID', 'e.E_VISIBLE_INSIDE', 't.EQ_NOM', 'ec.NB', 's.S_CODE'])
            ->filter(fn ($r) => (int) $r->E_VISIBLE_INSIDE === 1 || $viewer->hasPermissionInSection(5, (int) $r->S_ID))
            ->values();
        if ($rows->isEmpty()) {
            return [];
        }

        $people = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->whereIn('ep.E_CODE', $rows->pluck('E_CODE')->unique())
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('p.P_NOM')->get(['ep.E_CODE', 'ep.EH_ID', 'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_PHONE'])
            ->groupBy(fn ($r) => $r->E_CODE.'-'.$r->EH_ID);

        return $rows->map(function ($r) use ($people) {
            $start = CarbonImmutable::parse($r->EH_DATE_DEBUT.' '.$r->EH_DEBUT);
            $end = CarbonImmutable::parse(($r->EH_DATE_FIN ?: $r->EH_DATE_DEBUT).' '.$r->EH_FIN);
            $list = ($people[$r->E_CODE.'-'.$r->EH_ID] ?? collect())->map(fn ($p) => [
                'id' => (int) $p->P_ID, 'name' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM, 'phone' => (string) ($p->P_PHONE ?? ''),
            ])->values()->all();

            return [
                'code' => (int) $r->E_CODE,
                'shift' => (int) $r->EH_ID,
                'type' => (string) $r->EQ_NOM,
                'start' => $start,
                'end' => $end->lte($start) ? $end->addDay() : $end,
                'published' => (int) $r->E_VISIBLE_INSIDE === 1,
                'section' => (string) ($r->S_CODE ?? ''),
                'people' => $list,
                'filled' => count($list),
                'required' => (int) ($r->NB ?? 0),
            ];
        })->all();
    }

    /**
     * Section on duty for a shift (legacy get_section_pro_jour): with a work
     * regime of N teams and a reference date, the N sub-sections of the
     * "assuré par" centre take turns day after day, from their S_ORDER.
     * Returns 0 when no rotation is configured.
     */
    public function sectionOnDuty(stdClass $type, CarbonImmutable $date, int $shift): int
    {
        $teams = (int) ($type->EQ_REGIME_TRAVAIL ?? 0);
        $centre = (int) ($shift === self::NIGHT ? ($type->ASSURE_PAR2 ?? 0) : ($type->ASSURE_PAR1 ?? 0));
        if ($teams <= 0 || $centre <= 0 || empty($type->ASSURE_PAR_DATE)) {
            return 0;
        }
        $order = (int) DB::table('section')->where('S_ID', $centre)->value('S_ORDER');
        if ($order === 0) {
            return 0;
        }

        $elapsed = (int) Carbon::parse((string) $type->ASSURE_PAR_DATE)->startOfDay()->diffInDays($date->startOfDay(), false);
        $slot = ($order + (($elapsed % $teams) + $teams) % $teams) % $teams;
        $slot = $slot <= 0 ? $slot + $teams : $slot;

        return (int) DB::table('section')->where('S_PARENT', $centre)->where('S_ORDER', $slot)->value('S_ID');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return list<int> */
    public function codes(int $typeId, int $year, int $month): array
    {
        $type = $this->type($typeId);
        if ($type === null) {
            return [];
        }
        $first = CarbonImmutable::create($year, $month, 1);

        return DB::table('evenement as e')
            ->where('e.TE_CODE', 'GAR')->where('e.E_EQUIPE', $typeId)->where('e.S_ID', $type->S_ID)
            ->whereExists(fn ($q) => $q->from('evenement_horaire as eh')->whereColumn('eh.E_CODE', 'e.E_CODE')
                ->whereBetween('eh.EH_DATE_DEBUT', [$first->toDateString(), $first->endOfMonth()->toDateString()]))
            ->pluck('e.E_CODE')->map(fn ($v) => (int) $v)->all();
    }

    /** @return array{0: string, 1: string, 2: float} start, end, hours */
    private function hours(stdClass $type, int $shift, int $count): array
    {
        $start = (string) ($shift === self::NIGHT ? $type->EQ_DEBUT2 : $type->EQ_DEBUT1);
        $end = (string) ($shift === self::NIGHT ? $type->EQ_FIN2 : $type->EQ_FIN1);
        $hours = (float) ($shift === self::NIGHT ? $type->EQ_DUREE2 : $type->EQ_DUREE1);

        return [substr($start, 0, 5).':00', substr($end, 0, 5).':00', $hours];
    }

    /** Salaried staff of the on-duty section (12h/24h day, 24h night) who are not away that day. */
    private function registerSalaried(int $code, int $shift, int $section, CarbonImmutable $date, float $hours, User $by): void
    {
        $regimes = $shift === self::NIGHT ? ['24h'] : ['12h', '24h'];
        $ids = DB::table('pompier as p')
            ->whereIn('p.P_STATUT', ['SPP', 'SAL'])->where('p.P_SECTION', $section)->where('p.P_OLD_MEMBER', 0)
            ->whereIn('p.P_REGIME', $regimes)
            ->whereNotExists(fn ($q) => $q->from('indisponibilite as i')->whereColumn('i.P_ID', 'p.P_ID')
                ->where('i.I_DEBUT', '<=', $date->toDateString())->where('i.I_FIN', '>=', $date->toDateString())
                ->whereIn('i.I_STATUS', ['ATT', 'VAL']))
            ->pluck('p.P_ID');

        foreach ($ids as $pid) {
            DB::table('evenement_participation')->insertOrIgnore([
                'E_CODE' => $code, 'EH_ID' => $shift, 'P_ID' => (int) $pid, 'EP_BY' => (int) $by->P_ID,
                'EP_DATE' => now(), 'EP_FLAG1' => 1, 'EP_DUREE' => $hours, 'EP_ABSENT' => 0,
            ]);
        }
    }

    /**
     * Chief of each section: holder of the preset "chef" role of any
     * organisation type (legacy section_role GP_ID 102).
     *
     * @return array<int, int> S_ID => P_ID
     */
    private function sectionChiefs(): array
    {
        $base = new BaseHabilitations;
        $chiefRoles = [];
        foreach ((array) config('habilitations.roles_by_org_type', []) as $orgType => $defs) {
            foreach ($defs as $index => $def) {
                if (($def['archetype'] ?? null) === 'chef') {
                    $chiefRoles[] = $base->roleId((int) $orgType, (int) $index);
                }
            }
        }

        return DB::table('ob_user_assignment')->whereIn('group_id', $chiefRoles)->where('section_id', '>', 0)
            ->orderBy('person_id')->get(['section_id', 'person_id'])
            ->unique('section_id')
            ->mapWithKeys(fn ($r) => [(int) $r->section_id => (int) $r->person_id])->all();
    }

    private function mailPublished(stdClass $type, int $year, int $month, User $by): int
    {
        $codes = $this->codes((int) $type->EQ_ID, $year, $month);
        $rows = DB::table('evenement_participation as ep')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
            ->whereIn('ep.E_CODE', $codes)->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('eh.EH_DATE_DEBUT')->orderBy('eh.EH_ID')
            ->get(['ep.P_ID', 'eh.EH_ID', 'eh.EH_DATE_DEBUT', 'eh.EH_DEBUT', 'eh.EH_FIN'])
            ->groupBy('P_ID');

        $label = CarbonImmutable::create($year, $month, 1)->translatedFormat('F Y');
        $count = 0;
        foreach ($rows as $pid => $shifts) {
            $context = (new NotificationContext($by, 'garde', (int) $type->EQ_ID))
                ->tags(['garde.type' => (string) $type->EQ_NOM, 'garde.mois' => $label, 'garde.lien' => route('duty.roster', ['type' => $type->EQ_ID, 'month' => sprintf('%04d-%02d', $year, $month)])])
                ->list('gardes', $shifts->map(fn ($s) => ['garde.texte' => __('duty.roster_mail_shift', [
                    'date' => CarbonImmutable::parse($s->EH_DATE_DEBUT)->translatedFormat('l j F'),
                    'shift' => __((int) $s->EH_ID === self::NIGHT ? 'duty.roster_night' : 'duty.roster_day'),
                    'start' => substr((string) $s->EH_DEBUT, 0, 5), 'end' => substr((string) $s->EH_FIN, 0, 5),
                ])])->values()->all())
                ->role('personne', [(int) $pid]);
            $count += $this->engine->raise('garde.tableau_publie', $context);
        }

        return $count;
    }
}
