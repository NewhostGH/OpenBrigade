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

use App\Services\PlanningSheetPdfService;
use Carbon\Carbon;

test('Disponibilités and Repos are drawn as real PDFs', function () {
    $first = Carbon::parse('2026-11-09');
    $days = [
        ['key' => '2026-11-09', 'day' => 9, 'weekday' => 'Lun.'],
        ['key' => '2026-11-10', 'day' => 10, 'weekday' => 'Mar.'],
    ];
    $sheet = app(PlanningSheetPdfService::class);

    $availability = $sheet->availability([
        'periods' => collect([(object) ['DP_ID' => 1, 'DP_CODE' => 'M', 'DP_NAME' => 'Matin'], (object) ['DP_ID' => 4, 'DP_CODE' => 'N', 'DP_NAME' => 'Nuit']]),
        'personnel' => collect([(object) ['P_ID' => 7, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Julie']]),
        'byPersonDate' => [7 => ['2026-11-09' => [1, 4]]],
        'days' => $days,
        'first' => $first,
        'end' => $first->copy()->addDays(6),
    ]);
    expect($availability)->toStartWith('%PDF')->and(strlen($availability))->toBeGreaterThan(1000);

    $repos = $sheet->repos([
        'rows' => collect([(object) ['name' => 'DURAND Julie', 'cells' => ['2026-11-09' => ['jour' => true, 'nuit' => false], '2026-11-10' => ['jour' => false, 'nuit' => true]]]]),
        'days' => $days,
        'first' => $first,
    ]);
    expect($repos)->toStartWith('%PDF')->and(strlen($repos))->toBeGreaterThan(1000);
});

test('the PDF routes are registered', function () {
    expect(route('repos.pdf'))->toContain('/planning/rest/pdf')
        ->and(route('availability.print'))->toContain('/planning/availability/print');
});
