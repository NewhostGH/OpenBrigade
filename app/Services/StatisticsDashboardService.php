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

use Illuminate\Support\Facades\DB;

/**
 * Figures of the statistics dashboard napkin (and of the home-page napkin widget) for a section
 * and a year: activities and participants per month, types, new members, top 10, health.
 */
class StatisticsDashboardService
{
    public function __construct(private readonly StatisticsHealthService $health) {}

    /** @return array<string, mixed> */
    /** @param int $items how many top participants to draw (capped at 30, a bar chart stays readable) */
    public function forSection(int $sectionId, int $year, int $items = 10): array
    {

        $eventsByMonth = DB::table('evenement as e')
            ->join('evenement_horaire as eh', 'e.E_CODE', '=', 'eh.E_CODE')
            ->where('e.S_ID', $sectionId)
            ->where('e.E_CANCELED', 0)
            ->whereYear('eh.EH_DATE_DEBUT', $year)
            ->where('e.TE_CODE', '<>', 'MC')
            ->groupBy(DB::raw('MONTH(eh.EH_DATE_DEBUT)'))
            ->select(DB::raw('MONTH(eh.EH_DATE_DEBUT) as month'), DB::raw('COUNT(DISTINCT e.E_CODE) as nb'))
            ->pluck('nb', 'month')
            ->toArray();

        $participationByMonth = DB::select(
            'SELECT MONTH(eh.EH_DATE_DEBUT) as month,
                    COUNT(DISTINCT ep.P_ID) as nb_persons,
                    SUM(TIMESTAMPDIFF(HOUR, eh.EH_DEBUT, eh.EH_FIN)) as hours
             FROM evenement_participation ep
             JOIN evenement_horaire eh ON ep.E_CODE=eh.E_CODE AND ep.EH_ID=eh.EH_ID
             JOIN evenement e ON e.E_CODE=ep.E_CODE
             WHERE e.S_ID=? AND YEAR(eh.EH_DATE_DEBUT)=? AND ep.EP_ABSENT=0 AND e.E_CANCELED=0
             GROUP BY MONTH(eh.EH_DATE_DEBUT)',
            [$sectionId, $year]
        );
        $partByMonth = collect($participationByMonth)->keyBy('month');

        $newMembersByYear = DB::table('pompier')
            ->where('P_SECTION', $sectionId)
            ->where('P_OLD_MEMBER', 0)
            ->whereNotNull('P_DATE_ENGAGEMENT')
            ->whereRaw('YEAR(P_DATE_ENGAGEMENT) BETWEEN ? AND ?', [now()->year - 4, now()->year])
            ->groupBy(DB::raw('YEAR(P_DATE_ENGAGEMENT)'))
            ->select(DB::raw('YEAR(P_DATE_ENGAGEMENT) as yr'), DB::raw('COUNT(*) as nb'))
            ->pluck('nb', 'yr')
            ->toArray();

        $topParticipants = DB::table('evenement_participation as ep')
            ->join('pompier as p', 'ep.P_ID', '=', 'p.P_ID')
            ->join('evenement_horaire as eh', function ($j) {
                $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID');
            })
            ->join('evenement as e', 'ep.E_CODE', '=', 'e.E_CODE')
            ->where('e.S_ID', $sectionId)
            ->where('ep.EP_ABSENT', 0)
            ->where('e.E_CANCELED', 0)
            ->whereYear('eh.EH_DATE_DEBUT', $year)
            ->groupBy('ep.P_ID', 'p.P_NOM', 'p.P_PRENOM')
            ->select('ep.P_ID', 'p.P_NOM', 'p.P_PRENOM', DB::raw('COUNT(DISTINCT ep.E_CODE) as nb_events'))
            ->orderByDesc('nb_events')
            ->limit(max(3, min($items, 30)))
            ->get();

        $eventsByType = DB::table('evenement as e')
            ->join('evenement_horaire as eh', 'e.E_CODE', '=', 'eh.E_CODE')
            ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->where('e.S_ID', $sectionId)
            ->where('e.E_CANCELED', 0)
            ->whereYear('eh.EH_DATE_DEBUT', $year)
            ->groupBy('e.TE_CODE', 'te.TE_LIBELLE')
            ->select(DB::raw('COALESCE(te.TE_LIBELLE, e.TE_CODE) as label'), DB::raw('COUNT(DISTINCT e.E_CODE) as nb'))
            ->pluck('nb', 'label')
            ->toArray();

        $totalMembers = DB::table('pompier')
            ->where('P_SECTION', $sectionId)
            ->where('P_OLD_MEMBER', 0)
            ->where('GP_ID', '<>', -1)
            ->whereNull('P_FIN')
            ->count();

        $months = range(1, 12);
        $eventsData = array_map(fn ($m) => $eventsByMonth[$m] ?? 0, $months);
        $participantData = array_map(fn ($m) => $partByMonth->has($m) ? (int) $partByMonth->get($m)->nb_persons : 0, $months);

        return [
            'year' => $year,
            'sectionId' => $sectionId,
            'eventsData' => $eventsData,
            'participantData' => $participantData,
            'newMembersByYear' => $newMembersByYear,
            'topParticipants' => $topParticipants,
            'eventsByType' => $eventsByType,
            'totalMembers' => $totalMembers,
            'totalEvents' => array_sum($eventsData),
            'totalParticipants' => array_sum($participantData),
            'totalHours' => (int) collect($participationByMonth)->sum('hours'),
            'newMembersThisYear' => (int) ($newMembersByYear[$year] ?? 0),
            'health' => $this->health->forSection($sectionId, $year),
        ];
    }
}
