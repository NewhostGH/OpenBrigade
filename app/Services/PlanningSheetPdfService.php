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

use App\Support\Typography;

/**
 * Disponibilités and Repos as real PDFs (selectable text, drawn by PdfService, no screenshot of
 * the page): one row per person, one column per day, the period codes in the cells.
 */
class PlanningSheetPdfService
{
    public function __construct(private readonly PdfService $pdf) {}

    /**
     * @param  array<string,mixed>  $board  AvailabilityController::board()
     */
    public function availability(array $board): string
    {
        $periods = $board['periods'];
        $legend = $periods->map(fn ($p) => $p->DP_CODE.' '.mb_strtolower($p->DP_NAME))->implode(' · ');
        $headers = array_merge([__('availability.col_personnel')], array_map(fn ($d) => $d['weekday'].' '.$d['day'], $board['days']));

        $rows = [];
        foreach ($board['personnel'] as $p) {
            $row = [mb_strtoupper($p->P_NOM).' '.$p->P_PRENOM];
            foreach ($board['days'] as $day) {
                $on = $board['byPersonDate'][(int) $p->P_ID][$day['key']] ?? [];
                $row[] = $periods->filter(fn ($per) => in_array($per->DP_ID, $on, true))->pluck('DP_CODE')->implode(' ');
            }
            $rows[] = $row;
        }

        return $this->pdf->table(
            __('availability.print_heading').' · '.Typography::range(ucfirst($board['first']->locale(app()->getLocale())->isoFormat('D MMM')), ucfirst($board['end']->locale(app()->getLocale())->isoFormat('D MMM YYYY'))),
            $headers,
            $rows,
            null,
            ['subtitle' => $legend, 'landscape' => true, 'lead_mm' => 38, 'align' => array_merge(['l'], array_fill(0, count($board['days']), 'c'))],
        );
    }

    /**
     * @param  array<string,mixed>  $board  ReposController::board()
     */
    public function repos(array $board): string
    {
        // Day numbers as headers, the weekdays in a first row: 31 columns leave no room for both.
        $headers = array_merge([__('repos.col_personnel')], array_map(fn ($d) => (string) $d['day'], $board['days']));

        $rows = [array_merge([''], array_map(fn ($d) => $d['weekday'], $board['days']))];
        foreach ($board['rows'] as $r) {
            $row = [$r->name];
            foreach ($board['days'] as $day) {
                $c = $r->cells[$day['key']];
                $row[] = trim(($c['jour'] ? 'J' : '').' '.($c['nuit'] ? 'N' : ''));
            }
            $rows[] = $row;
        }

        return $this->pdf->table(
            __('repos.title').' · '.ucfirst($board['first']->locale(app()->getLocale())->isoFormat('MMMM YYYY')),
            $headers,
            $rows,
            null,
            ['subtitle' => __('repos.pdf_legend'), 'landscape' => true, 'font_size' => 6.5, 'lead_mm' => 38, 'align' => array_merge(['l'], array_fill(0, count($board['days']), 'c'))],
        );
    }
}
