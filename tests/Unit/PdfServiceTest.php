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

use App\Services\PdfService;

it('renders a titled table to a multi-page PDF', function () {
    $rows = array_map(fn ($i) => ["Membre $i", 'Été', number_format($i * 12.5, 2, ',', ' ').' €'], range(1, 120));

    $pdf = app(PdfService::class)->table('Bilan €', ['Nom', 'Saison', 'Montant'], $rows, ['Total', '', '9 999,00 €'], ['align' => ['l', 'l', 'r']]);

    expect($pdf)->toStartWith('%PDF-')
        ->and(preg_match_all('#/Type\s*/Page\b#', $pdf))->toBeGreaterThan(1);
});

it('answers a PDF download', function () {
    $response = app(PdfService::class)->download('%PDF-x', 'liste');

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('liste.pdf');
});
