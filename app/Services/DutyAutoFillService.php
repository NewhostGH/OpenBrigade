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
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Automatic filling of a duty roster (legacy auto_garde.php /
 * fonctions_gardes_auto.php, "Remplir"). For every shift from today on:
 *
 *  1. slots: each required competence (evenement_competences, highest
 *     PH_LEVEL first), then general slots up to the shift headcount;
 *     people already registered take the slots they qualify for first;
 *  2. candidates: active internal members of the duty's section tree, free
 *     that half-day (disponibilite: day = periods 1+2, night = 3+4), not
 *     absent (indisponibilite) and not on another duty that day;
 *  3. score (legacy select_pid): 1000 / q (q = 1, or 20 for a secondary
 *     competence Q_VAL 2) - 10 × duty hours this month - 100 when on duty
 *     the day before or after, + 300 for a night slot when on the day shift,
 *     + 150 when the member belongs to the section on duty. Best score wins.
 */
class DutyAutoFillService
{
    private const DAY_PERIODS = [1, 2];

    private const NIGHT_PERIODS = [3, 4];

    /** @var array<int, float> P_ID => duty hours this month (kept up to date while filling) */
    private array $hours = [];

    /** @var array<string, true> "P_ID|Y-m-d" => on a duty that day */
    private array $onDuty = [];

    public function __construct(
        private readonly DutyRosterService $roster,
        private readonly SectionScopeService $scope,
    ) {}

    /** @return array{assigned: int, missing: int} */
    public function fill(int $typeId, int $year, int $month, User $by): array
    {
        $type = $this->roster->type($typeId);
        $codes = $this->roster->codes($typeId, $year, $month);
        if ($type === null || $codes === []) {
            return ['assigned' => 0, 'missing' => 0];
        }

        $first = CarbonImmutable::create($year, $month, 1);
        $members = $this->members((int) $type->S_ID);
        $this->loadDutyState($first->subDay(), $first->endOfMonth()->addDay(), array_keys($members));
        $qualifications = $this->qualifications(array_keys($members));
        $levels = DB::table('poste')->pluck('PH_LEVEL', 'PS_ID')->map(fn ($v) => (int) $v)->all();

        $shifts = DB::table('evenement_horaire')->whereIn('E_CODE', $codes)
            ->where('EH_DATE_DEBUT', '>=', CarbonImmutable::today()->toDateString())
            ->orderBy('EH_DATE_DEBUT')->orderBy('EH_ID')->get();

        $assigned = 0;
        $missing = 0;
        DB::transaction(function () use ($shifts, $members, $qualifications, $levels, $by, &$assigned, &$missing): void {
            foreach ($shifts as $shift) {
                [$a, $m] = $this->fillShift($shift, $members, $qualifications, $levels, $by);
                $assigned += $a;
                $missing += $m;
            }
        });

        Audit::activity('duty.roster_filled', ['type' => $typeId, 'month' => $first->format('Y-m'), 'assigned' => $assigned, 'missing' => $missing]);

        return ['assigned' => $assigned, 'missing' => $missing];
    }

    /**
     * @param  array<int, object>  $members  P_ID => {P_SECTION}
     * @param  array<int, array<int, array{val: int, expires: ?string}>>  $qualifications  P_ID => PS_ID => ...
     * @param  array<int, int>  $levels  PS_ID => PH_LEVEL
     * @return array{0: int, 1: int} assigned, still missing
     */
    private function fillShift(object $shift, array $members, array $qualifications, array $levels, User $by): array
    {
        $code = (int) $shift->E_CODE;
        $eh = (int) $shift->EH_ID;
        $date = CarbonImmutable::parse($shift->EH_DATE_DEBUT);
        $night = $eh === DutyRosterService::NIGHT;

        // Slots: competence slots by level, then general ones up to the headcount.
        $needs = DB::table('evenement_competences')->where(['E_CODE' => $code, 'EH_ID' => $eh])->get(['PS_ID', 'NB']);
        $headcount = (int) ($needs->firstWhere('PS_ID', 0)->NB ?? 0);
        $slots = [];
        foreach ($needs->where('PS_ID', '>', 0)->sortByDesc(fn ($n) => $levels[(int) $n->PS_ID] ?? 0) as $need) {
            for ($i = 0; $i < (int) $need->NB; $i++) {
                $slots[] = (int) $need->PS_ID;
            }
        }
        while (count($slots) < $headcount) {
            $slots[] = 0;
        }

        // People already on the shift take the slots they qualify for.
        $registered = DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => $eh])
            ->where(fn ($q) => $q->where('EP_ABSENT', 0)->orWhereNull('EP_ABSENT'))
            ->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
        foreach ($registered as $pid) {
            $index = $this->bestSlotFor($pid, $slots, $qualifications, $date);
            if ($index !== null) {
                unset($slots[$index]);
            }
        }
        $slots = array_values($slots);

        $available = $this->availableOn($date, $night ? self::NIGHT_PERIODS : self::DAY_PERIODS, array_keys($members));
        $onDayShift = $night
            ? DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => DutyRosterService::DAY])->pluck('P_ID')->map(fn ($v) => (int) $v)->all()
            : [];
        $taken = array_flip($registered);

        $assigned = 0;
        $missing = 0;
        foreach ($slots as $poste) {
            $best = null;
            $bestScore = null;
            foreach ($available as $pid) {
                if (isset($taken[$pid]) || (! $night && isset($this->onDuty[$pid.'|'.$date->toDateString()]))) {
                    continue;
                }
                if ($night && isset($this->onDuty[$pid.'|'.$date->toDateString()]) && ! in_array($pid, $onDayShift, true)) {
                    continue; // on another duty that day
                }
                $q = 1;
                if ($poste > 0) {
                    $held = $qualifications[$pid][$poste] ?? null;
                    if ($held === null || ($held['expires'] !== null && $held['expires'] < $date->toDateString())) {
                        continue;
                    }
                    $q = $held['val'] === 2 ? 20 : 1;
                }

                $score = 1000 / $q - 10 * ($this->hours[$pid] ?? 0)
                    - (isset($this->onDuty[$pid.'|'.$date->subDay()->toDateString()]) || isset($this->onDuty[$pid.'|'.$date->addDay()->toDateString()]) ? 100 : 0);
                $score = max(1, $score)
                    + ($night && in_array($pid, $onDayShift, true) ? 300 : 0)
                    + ((int) $shift->SECTION_GARDE > 0 && (int) $members[$pid]->P_SECTION === (int) $shift->SECTION_GARDE ? 150 : 0);

                if ($bestScore === null || $score > $bestScore || ($score === $bestScore && $pid < $best)) {
                    $best = $pid;
                    $bestScore = $score;
                }
            }

            if ($best === null) {
                $missing++;

                continue;
            }

            DB::table('evenement_participation')->insert([
                'E_CODE' => $code, 'EH_ID' => $eh, 'P_ID' => $best, 'EP_BY' => (int) $by->P_ID, 'EP_DATE' => now(),
                'EP_DUREE' => (float) $shift->EH_DUREE, 'EP_FLAG1' => 0, 'EP_ABSENT' => 0,
            ]);
            $taken[$best] = true;
            $this->onDuty[$best.'|'.$date->toDateString()] = true;
            $this->hours[$best] = ($this->hours[$best] ?? 0) + (float) $shift->EH_DUREE;
            $assigned++;
        }

        return [$assigned, $missing];
    }

    /**
     * Index of the most demanding slot $pid can take, else a general slot.
     *
     * @param  array<int, int>  $slots
     * @param  array<int, array<int, array{val: int, expires: ?string}>>  $qualifications
     */
    private function bestSlotFor(int $pid, array $slots, array $qualifications, CarbonImmutable $date): ?int
    {
        foreach ($slots as $index => $poste) {
            $held = $poste > 0 ? ($qualifications[$pid][$poste] ?? null) : null;
            if ($poste > 0 && $held !== null && ($held['expires'] === null || $held['expires'] >= $date->toDateString())) {
                return $index;
            }
        }
        $general = array_search(0, $slots, true);

        return $general === false ? null : $general;
    }

    /**
     * Active internal members of the section tree (home or secondary membership).
     *
     * @return array<int, object> P_ID => {P_SECTION}
     */
    private function members(int $sectionId): array
    {
        $tree = $this->scope->descendantIds($sectionId);

        return DB::table('pompier as p')
            ->where('p.P_OLD_MEMBER', 0)->where('p.P_STATUT', '<>', 'EXT')
            ->where(fn ($q) => $q->whereIn('p.P_SECTION', $tree)
                ->orWhereExists(fn ($e) => $e->from('ob_personnel_section as ps')->whereColumn('ps.person_id', 'p.P_ID')->whereIn('ps.section_id', $tree)))
            ->get(['p.P_ID', 'p.P_SECTION'])
            ->keyBy(fn ($p) => (int) $p->P_ID)->all();
    }

    /**
     * Members free on $date for every period of the half and not absent.
     *
     * @param  list<int>  $periods
     * @param  list<int>  $members
     * @return list<int>
     */
    private function availableOn(CarbonImmutable $date, array $periods, array $members): array
    {
        $day = $date->toDateString();

        return DB::table('disponibilite')
            ->where('D_DATE', $day)->whereIn('PERIOD_ID', $periods)->whereIn('P_ID', $members)
            ->whereNotExists(fn ($q) => $q->from('indisponibilite as i')->whereColumn('i.P_ID', 'disponibilite.P_ID')
                ->where('i.I_DEBUT', '<=', $day)->where('i.I_FIN', '>=', $day)->whereIn('i.I_STATUS', ['ATT', 'VAL']))
            ->groupBy('P_ID')->havingRaw('count(distinct PERIOD_ID) = ?', [count($periods)])
            ->orderBy('P_ID')->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Duty hours this month and the days each member is already on duty.
     *
     * @param  list<int>  $members
     */
    private function loadDutyState(CarbonImmutable $from, CarbonImmutable $to, array $members): void
    {
        $this->hours = [];
        $this->onDuty = [];
        $rows = DB::table('evenement_participation as ep')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
            ->where('e.TE_CODE', 'GAR')->where('e.E_CANCELED', 0)
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->whereIn('ep.P_ID', $members)
            ->whereBetween('eh.EH_DATE_DEBUT', [$from->toDateString(), $to->toDateString()])
            ->get(['ep.P_ID', 'eh.EH_DATE_DEBUT', 'eh.EH_DUREE', 'ep.EP_DUREE']);

        $month = $from->addDay()->month;
        foreach ($rows as $r) {
            $pid = (int) $r->P_ID;
            $this->onDuty[$pid.'|'.CarbonImmutable::parse($r->EH_DATE_DEBUT)->toDateString()] = true;
            if (CarbonImmutable::parse($r->EH_DATE_DEBUT)->month === $month) {
                $this->hours[$pid] = ($this->hours[$pid] ?? 0) + (float) ($r->EP_DUREE ?: $r->EH_DUREE);
            }
        }
    }

    /**
     * @param  list<int>  $members
     * @return array<int, array<int, array{val: int, expires: ?string}>>
     */
    private function qualifications(array $members): array
    {
        $out = [];
        foreach (DB::table('qualification')->whereIn('P_ID', $members)->where('Q_VAL', '>', 0)->get(['P_ID', 'PS_ID', 'Q_VAL', 'Q_EXPIRATION']) as $q) {
            $out[(int) $q->P_ID][(int) $q->PS_ID] = ['val' => (int) $q->Q_VAL, 'expires' => $q->Q_EXPIRATION ? substr((string) $q->Q_EXPIRATION, 0, 10) : null];
        }

        return $out;
    }
}
