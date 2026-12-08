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

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Health indicators of a section for the dashboard napkin: rough figures about the team,
 * the activities, skills, vehicles, stocks and what waits for a decision. Counts are exact here;
 * the page writes them rounded.
 */
class StatisticsHealthService
{
    private const AGE_BUCKETS = ['< 25' => [0, 24], '25-34' => [25, 34], '35-44' => [35, 44], '45-54' => [45, 54], '55-64' => [55, 64], '65+' => [65, 200]];

    /**
     * @return array{
     *     members: int, participation: int, fillRate: ?int, avgSeniority: ?float, ages: array<string,int>,
     *     weekdays: list<int>, cancelled: int, skills: array{valid:int,soon:int,expired:int},
     *     vehicles: array{ready:int,limited:int,down:int,due:int}, stock: array{low:int,expiring:int},
     *     duesPaid: ?int, pending: array{absences:int,expenses:int,replacements:int},
     *     facts: array{doyen: ?array{name:string,years:int}, birthdays: int}
     * }
     */
    public function forSection(int $sectionId, int $year): array
    {
        $today = now()->startOfDay();
        $members = DB::table('pompier')
            ->where('P_SECTION', $sectionId)->where('P_OLD_MEMBER', 0)->where('GP_ID', '<>', -1)->whereNull('P_FIN')
            ->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_BIRTHDATE', 'P_DATE_ENGAGEMENT']);
        $ids = $members->pluck('P_ID');

        return [
            'members' => $members->count(),
            'participation' => $this->participationShare($sectionId, $year, $ids),
            'fillRate' => $this->fillRate($sectionId, $year),
            'avgSeniority' => $this->avgSeniority($members, $today),
            'ages' => $this->ages($members, $today),
            'weekdays' => $this->weekdays($sectionId, $year),
            'cancelled' => $this->cancelled($sectionId, $year),
            'skills' => $this->skills($ids, $today),
            'vehicles' => $this->vehicles($sectionId, $today),
            'stock' => $this->stock($sectionId, $today),
            'duesPaid' => $this->duesPaid($ids, $year),
            'pending' => $this->pending($sectionId, $ids),
            'facts' => ['doyen' => $this->doyen($members, $today), 'birthdays' => $this->birthdays($members, $today)],
        ];
    }

    /** Share (%) of the active members who took part in at least one activity of the year. */
    private function participationShare(int $sectionId, int $year, Collection $ids): int
    {
        if ($ids->isEmpty()) {
            return 0;
        }
        $took = $this->yearParticipation($sectionId, $year)->whereIn('ep.P_ID', $ids)->distinct()->count('ep.P_ID');

        return (int) round(100 * $took / $ids->count());
    }

    /** Participation rows of the year (present, not cancelled, no daily log). */
    private function yearParticipation(int $sectionId, int $year)
    {
        return DB::table('evenement_participation as ep')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
            ->where('e.S_ID', $sectionId)->where('ep.EP_ABSENT', 0)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')
            ->whereBetween('eh.EH_DATE_DEBUT', ["$year-01-01", "$year-12-31"]);
    }

    /** Average % of the staff asked for (E_NB) that was found, for activities of the year. */
    private function fillRate(int $sectionId, int $year): ?int
    {
        $events = DB::table('evenement as e')
            ->where('e.S_ID', $sectionId)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')->where('e.E_NB', '>', 0)
            ->whereIn('e.E_CODE', DB::table('evenement_horaire')->groupBy('E_CODE')->havingRaw('MIN(EH_DATE_DEBUT) BETWEEN ? AND ?', ["$year-01-01", "$year-12-31"])->select('E_CODE'))
            ->pluck('E_NB', 'E_CODE');
        if ($events->isEmpty()) {
            return null;
        }
        $found = DB::table('evenement_participation')->whereIn('E_CODE', $events->keys())->where('EP_ABSENT', 0)
            ->groupBy('E_CODE')->select('E_CODE', DB::raw('COUNT(DISTINCT P_ID) as n'))->pluck('n', 'E_CODE');

        return (int) round(100 * $events->map(fn ($need, $code) => min(1, ($found[$code] ?? 0) / $need))->avg());
    }

    private function avgSeniority(Collection $members, Carbon $today): ?float
    {
        $years = $members->filter(fn ($m) => $m->P_DATE_ENGAGEMENT)->map(fn ($m) => abs(Carbon::parse($m->P_DATE_ENGAGEMENT)->diffInDays($today)) / 365.25);

        return $years->isEmpty() ? null : round($years->avg(), 1);
    }

    /** @return array<string,int> */
    private function ages(Collection $members, Carbon $today): array
    {
        $out = array_fill_keys(array_keys(self::AGE_BUCKETS), 0);
        foreach ($members as $m) {
            if (! $m->P_BIRTHDATE) {
                continue;
            }
            $age = (int) Carbon::parse($m->P_BIRTHDATE)->diffInYears($today);
            foreach (self::AGE_BUCKETS as $label => [$from, $to]) {
                if ($age >= $from && $age <= $to) {
                    $out[$label]++;
                }
            }
        }

        return $out;
    }

    /** Activity days per weekday (Monday first). @return list<int> */
    private function weekdays(int $sectionId, int $year): array
    {
        $days = DB::table('evenement_horaire as eh')->join('evenement as e', 'e.E_CODE', '=', 'eh.E_CODE')
            ->where('e.S_ID', $sectionId)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')
            ->whereBetween('eh.EH_DATE_DEBUT', ["$year-01-01", "$year-12-31"])
            ->select('eh.E_CODE', 'eh.EH_DATE_DEBUT')->distinct()->get();
        $out = array_fill(0, 7, 0);
        foreach ($days as $d) {
            $out[Carbon::parse($d->EH_DATE_DEBUT)->dayOfWeekIso - 1]++;
        }

        return $out;
    }

    private function cancelled(int $sectionId, int $year): int
    {
        return DB::table('evenement as e')->where('e.S_ID', $sectionId)->where('e.E_CANCELED', 1)
            ->whereIn('e.E_CODE', DB::table('evenement_horaire')->groupBy('E_CODE')->havingRaw('MIN(EH_DATE_DEBUT) BETWEEN ? AND ?', ["$year-01-01", "$year-12-31"])->select('E_CODE'))
            ->count();
    }

    /** Dated qualifications of the active members: still valid, ending within 90 days, ended. */
    private function skills(Collection $ids, Carbon $today): array
    {
        $out = ['valid' => 0, 'soon' => 0, 'expired' => 0];
        if ($ids->isEmpty()) {
            return $out;
        }
        $soon = $today->copy()->addDays(90);
        foreach (DB::table('qualification')->whereIn('P_ID', $ids)->whereNotNull('Q_EXPIRATION')->pluck('Q_EXPIRATION') as $date) {
            $d = Carbon::parse($date);
            $out[$d->lt($today) ? 'expired' : ($d->lte($soon) ? 'soon' : 'valid')]++;
        }

        return $out;
    }

    /** Vehicles by readiness (VP_OPERATIONNEL 3 ready, 2 limited, below: down) and those with a test or insurance due in 30 days. */
    private function vehicles(int $sectionId, Carbon $today): array
    {
        $out = ['ready' => 0, 'limited' => 0, 'down' => 0, 'due' => 0];
        $soon = $today->copy()->addDays(30);
        $rows = DB::table('vehicule as v')->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'v.VP_ID')
            ->where('v.S_ID', $sectionId)->get(['vp.VP_OPERATIONNEL', 'v.V_CT_DATE', 'v.V_ASS_DATE']);
        foreach ($rows as $v) {
            $level = $v->VP_OPERATIONNEL === null ? 3 : (int) $v->VP_OPERATIONNEL;
            $out[$level >= 3 ? 'ready' : ($level === 2 ? 'limited' : 'down')]++;
            foreach ([$v->V_CT_DATE, $v->V_ASS_DATE] as $date) {
                if ($date && Carbon::parse($date)->lte($soon)) {
                    $out['due']++;
                    break;
                }
            }
        }

        return $out;
    }

    /** Consumables under their minimum, and expiring within 60 days. */
    private function stock(int $sectionId, Carbon $today): array
    {
        $base = fn () => DB::table('consommable')->where('S_ID', $sectionId);

        return [
            'low' => $base()->where('C_MINIMUM', '>', 0)->whereColumn('C_NOMBRE', '<', 'C_MINIMUM')->count(),
            'expiring' => $base()->whereNotNull('C_DATE_PEREMPTION')->where('C_DATE_PEREMPTION', '<=', $today->copy()->addDays(60)->toDateString())->count(),
        ];
    }

    /** Share (%) of the active members with a dues payment recorded for the year; null when there is none at all. */
    private function duesPaid(Collection $ids, int $year): ?int
    {
        if ($ids->isEmpty() || ! DB::table('personnel_cotisation')->where('ANNEE', $year)->exists()) {
            return null;
        }
        $paid = DB::table('personnel_cotisation')->where('ANNEE', $year)->whereIn('P_ID', $ids)->distinct()->count('P_ID');

        return (int) round(100 * $paid / $ids->count());
    }

    /** What waits for a decision. */
    private function pending(int $sectionId, Collection $ids): array
    {
        return [
            'absences' => $ids->isEmpty() ? 0 : DB::table('indisponibilite')->where('I_STATUS', 'ATT')->whereIn('P_ID', $ids)->count(),
            'expenses' => DB::table('note_de_frais')->where('S_ID', $sectionId)->whereIn('FS_CODE', ['ATTV', 'VAL1'])->count(),
            'replacements' => DB::table('remplacement as r')->join('evenement as e', 'e.E_CODE', '=', 'r.E_CODE')
                ->where('e.S_ID', $sectionId)->where('r.APPROVED', 0)->where('r.REJECTED', 0)->count(),
        ];
    }

    private function doyen(Collection $members, Carbon $today): ?array
    {
        $m = $members->filter(fn ($m) => $m->P_DATE_ENGAGEMENT)->sortBy('P_DATE_ENGAGEMENT')->first();

        return $m === null ? null : [
            'name' => $m->P_PRENOM.' '.mb_strtoupper($m->P_NOM),
            'years' => (int) Carbon::parse($m->P_DATE_ENGAGEMENT)->diffInYears($today),
        ];
    }

    private function birthdays(Collection $members, Carbon $today): int
    {
        return $members->filter(fn ($m) => $m->P_BIRTHDATE && Carbon::parse($m->P_BIRTHDATE)->month === $today->month)->count();
    }
}
