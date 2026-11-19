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
use Illuminate\Http\Response;
use Sabre\VObject\Component\VCalendar;

class ICalExportService
{
    /**
     * Build and stream an iCal (.ics) response.
     *
     * @param  string  $calName  Calendar display name (X-WR-CALNAME)
     * @param  array  $vevents  Each item: summary, location, description, uid,
     *                          dtstart (Carbon|string), dtend (Carbon|string), allDay (bool)
     * @param  string  $filename  Base filename without extension
     */
    public function toResponse(string $calName, array $vevents, string $filename): Response
    {
        $vcal = new VCalendar;
        $vcal->add('X-WR-CALNAME', $calName);
        $vcal->add('X-WR-TIMEZONE', 'Europe/Paris');

        foreach ($vevents as $v) {
            $props = [
                'SUMMARY' => $v['summary'],
                'LOCATION' => $v['location'] ?? '',
                'DESCRIPTION' => $v['description'] ?? '',
                'UID' => $v['uid'],
            ];

            if ($v['allDay'] ?? false) {
                $props['DTSTART;VALUE=DATE'] = Carbon::parse($v['dtstart'])->format('Ymd');
                $props['DTEND;VALUE=DATE'] = Carbon::parse($v['dtend'])->format('Ymd');
            } else {
                $props['DTSTART'] = Carbon::parse($v['dtstart'])->toDateTimeImmutable();
                $props['DTEND'] = Carbon::parse($v['dtend'])->toDateTimeImmutable();
            }

            $vcal->add('VEVENT', $props);
        }

        return response($vcal->serialize(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.ics"',
        ]);
    }
}
