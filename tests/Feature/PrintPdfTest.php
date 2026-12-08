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

use App\Models\Event;
use App\Services\PrintPdfService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

test('the printable documents are real PDFs', function () {
    $print = app(PrintPdfService::class);
    $first = Carbon::parse('2026-11-01');

    $timesheet = $print->timesheet([
        'person' => (object) ['P_NOM' => 'Morin', 'P_PRENOM' => 'Agnès'],
        'days' => [[
            'label' => 'Lun. 9 nov.', 'debut1' => '08:00', 'fin1' => '12:00', 'debut2' => '13:00', 'fin2' => '17:00',
            'overtime' => '0:00', 'total' => '8:00', 'absence' => null, 'comment' => 'Permanence',
        ]],
        'first' => Carbon::parse('2026-11-09'), 'end' => Carbon::parse('2026-11-15'),
        'weekTotal' => '8:00', 'monthTotal' => '8:00', 'yearTotal' => '8:00', 'statusLabel' => 'Saisie en cours',
    ]);

    $calendar = $print->calendar(collect([[
        'name' => 'DURAND Paul',
        'events' => collect([(object) ['E_CODE' => 'E1', 'E_LIBELLE' => 'Formation PSC1', 'E_CLOSED' => 0, 'TE_LIBELLE' => 'Formation', 'event_date' => '2026-11-04', 'event_time' => '09:00']]),
        'absences' => collect([(object) ['I_DEBUT' => '2026-11-05', 'I_FIN' => '2026-11-07', 'I_ACCEPT' => 1, 'I_COMMENT' => 'Congés', 'TI_LIBELLE' => 'Vacances']]),
    ]]), $first);

    $onCall = $print->onCall(collect([(object) ['AS_DEBUT' => '2026-11-02 08:00:00', 'AS_FIN' => '2026-11-03 08:00:00', 'P_NOM' => 'Durand', 'P_PRENOM' => 'Paul', 'GP_DESCRIPTION' => 'Chef de permanence']]), $first);

    $event = (new Event)->forceFill(['E_CODE' => 'EVT001', 'E_LIBELLE' => 'Gala annuel', 'TE_CODE' => 'MAN', 'E_TEL' => '0102030405']);
    $event->setRelation('type', null);
    $event->setRelation('chef', null);
    $event->setRelation('horaires', Collection::make([]));
    $report = $print->eventReport($event, collect(), collect(), collect(), ['participants' => 12, 'vehicules' => 0, 'materiels' => 0, 'messages' => 0, 'interventions' => 0], ['figures']);

    foreach ([$timesheet, $calendar, $onCall, $report] as $pdf) {
        expect($pdf)->toStartWith('%PDF')->and(strlen($pdf))->toBeGreaterThan(1000);
    }
});
