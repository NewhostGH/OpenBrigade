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
 * The availability of some members over a range of days: the periods of a day (the
 * `dispo_periodes` setting, 1 to 4), the periods each member declared, and the slots locked
 * because they are absent, resting or working. Shared by Disponibilités and the member file.
 */
class AvailabilityMonthService
{
    /** Period ids per number of periods a day; the ids keep their meaning (1 morning … 4 night). */
    private const SETS = [1 => [1], 2 => [1, 4], 3 => [1, 2, 4], 4 => [1, 2, 3, 4]];

    private const CODES = [1 => 'M', 2 => 'AM', 3 => 'S', 4 => 'N'];

    public function __construct(
        private readonly GeneralSettingService $settings,
        private readonly WorkAvailabilityService $coherence,
    ) {}

    /** @return Collection<int, \stdClass> DP_ID, DP_CODE and DP_NAME of each period */
    public function periods(): Collection
    {
        $count = $this->settings->int('dispo_periodes');
        $count = isset(self::SETS[$count]) ? $count : 4;

        /** @var list<\stdClass> $periods */
        $periods = array_map(fn (int $id) => (object) [
            'DP_ID' => $id,
            'DP_CODE' => self::CODES[$id],
            'DP_NAME' => (string) __("availability.period_{$count}_{$id}"),
        ], self::SETS[$count]);

        return collect($periods);
    }

    /**
     * @param  list<int>  $pids
     * @return array{periods: Collection<int, \stdClass>, periodMap: Collection<array-key, \stdClass>, periodColor: array<string>,
     *               byPersonDate: array<int, array<string, list<int>>>, blocked: array<mixed>, days: list<array<string, mixed>>}
     */
    public function forPeople(array $pids, Carbon $first, Carbon $end): array
    {
        $periods = $this->periods();
        $ids = $periods->pluck('DP_ID')->all();

        // [P_ID][Y-m-d] => [PERIOD_ID, …]
        $byPersonDate = [];
        if ($pids !== []) {
            foreach (DB::table('disponibilite')
                ->whereIn('P_ID', $pids)
                ->whereIn('PERIOD_ID', $ids)
                ->whereBetween('D_DATE', [$first->toDateString(), $end->toDateString()])
                ->get(['P_ID', 'D_DATE', 'PERIOD_ID']) as $row) {
                $byPersonDate[(int) $row->P_ID][$row->D_DATE][] = (int) $row->PERIOD_ID;
            }
        }

        $days = [];
        for ($d = $first->copy(); $d->lte($end); $d->addDay()) {
            $days[] = [
                'key' => $d->format('Y-m-d'),
                'day' => (int) $d->day,
                'weekday' => ucfirst($d->locale(app()->getLocale())->isoFormat('ddd')),
                'isWeekend' => $d->isWeekend(),
                'isToday' => $d->isToday(),
                'isPast' => $d->isPast() && ! $d->isToday(),
            ];
        }

        $periodColor = [];
        foreach ($ids as $i => $id) {
            $periodColor[$id] = 'var(--ob-slot-'.($i + 1).')';
        }

        return [
            'periods' => $periods,
            'periodMap' => $periods->keyBy('DP_ID'),
            'periodColor' => $periodColor,
            'byPersonDate' => $byPersonDate,
            'blocked' => $this->coherence->blockedMap($pids, $first->toDateString(), $end->toDateString()),
            'days' => $days,
        ];
    }
}
