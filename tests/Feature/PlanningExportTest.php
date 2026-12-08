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

use App\Services\TableExportService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

test('the planning export routes are registered', function () {
    expect(route('planning.export.xls'))->toContain('/planning/calendar/export/xls');
    expect(route('planning.export.csv'))->toContain('/planning/calendar/export/csv');
});

test('unauthenticated users are redirected from the planning exports to login', function () {
    $this->get('/planning/calendar/export/xls')->assertRedirect('/login');
    $this->get('/planning/calendar/export/csv')->assertRedirect('/login');
});

test('the XLSX exporter supports more than 26 columns', function () {
    // A monthly planning matrix has 3 fixed + up to 31 day columns (> Z),
    // so column letters must roll over past Z (AA, AB, …).
    $columns = [];
    for ($i = 1; $i <= 35; $i++) {
        $columns[] = ["col$i", fn ($item) => $item[$i - 1] ?? ''];
    }
    $items = [array_fill(0, 35, 'x')];

    $response = app(TableExportService::class)->toXlsx($columns, $items, 'wide');

    ob_start();
    $response->sendContent();
    $bytes = strlen(ob_get_clean());

    expect($bytes)->toBeGreaterThan(0);
    expect($response->headers->get('Content-Type'))
        ->toContain('spreadsheetml.sheet');
});

test('an export named after a member keeps working when the name holds a slash or a colon', function () {
    $response = app(TableExportService::class)->toXlsx([['Nom', fn ($r) => $r]], ['x'], 'Formations_DUPONT/MARTIN_Jean', ['sheetTitle' => 'DUPONT/MARTIN: Jean [chef]']);

    ob_start();
    $response->sendContent();
    ob_end_clean();

    expect($response->headers->get('Content-Disposition'))->toContain('Formations_DUPONT-MARTIN_Jean.xlsx');
});
