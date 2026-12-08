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

use App\Http\Controllers\EventSeatController;
use App\Models\User;
use App\Support\Typography;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Magnetic duty boards (UI migration plan §5, item 2): one view model for the
 * Garde du jour / Journée board (vehicle seats + astreinte band), the week
 * whiteboard (days × shifts, no seats) and the month whiteboard (calendar
 * grid). Gardes are GAR activities (shifts, participants, seats); astreintes
 * keep their own table. Moves go through DutyBoardController.
 */
class DutyBoardService
{
    public function __construct(
        private readonly DutyRosterService $roster,
        private readonly VehicleSeatService $seats,
        private readonly OnCallService $onCall,
        private readonly DutyStaffingService $staffing,
    ) {}

    /**
     * The crew boards of a day: one per GAR shift starting that day.
     *
     * @param  list<int>|null  $sections
     * @return list<array<string, mixed>>
     */
    public function day(CarbonImmutable $date, User $viewer, ?array $sections): array
    {
        $boards = [];
        foreach ($this->roster->shiftsBetween($date, $date, $viewer, $sections) as $s) {
            $event = $this->staffing->event($s['code']);
            $section = (int) ($event->S_ID ?? 0);
            $seatBoard = collect($this->seats->board($s['code']))->firstWhere('shift', $s['shift']);
            $vehicles = $seatBoard['vehicles'] ?? [];
            $seated = collect($vehicles)->flatMap(fn ($v) => array_column($v['roles'], 'holder'))->filter()->all();
            $names = collect($s['people'])->keyBy('id');

            $boards[] = [
                'code' => $s['code'],
                'shift' => $s['shift'],
                'night' => $s['shift'] === 2,
                'type' => $s['type'],
                'start' => $s['start'],
                'end' => $s['end'],
                'published' => $s['published'],
                'section' => $section,
                'filled' => $s['filled'],
                'required' => $s['required'],
                'vehicles' => array_map(fn ($v) => [
                    'id' => $v['id'],
                    'name' => $v['name'],
                    'armed' => collect($v['roles'])->every(fn ($r) => $r['holder'] !== null),
                ], $vehicles),
                'rows' => $this->seatRows($vehicles, $names->all()),
                'pool' => array_values(array_filter($s['people'], fn ($p) => ! in_array($p['id'], $seated, true))),
                'onCall' => $this->onCallBetween($s['start'], $s['end'], [$section]),
                'canSeat' => EventSeatController::canSeat($viewer, $section),
                'canOnCall' => $viewer->hasPermissionInSection(26, $section),
            ];
        }

        return $boards;
    }

    /**
     * Week whiteboard: seven days, one column per shift number, the members of
     * each shift (no seats) and the day's astreintes.
     *
     * @param  list<int>|null  $sections
     * @return array{days: list<array<string, mixed>>, columns: list<array{shift: int, label: string}>}
     */
    public function week(CarbonImmutable $monday, User $viewer, ?array $sections): array
    {
        $sunday = $monday->addDays(6);
        $shifts = collect($this->roster->shiftsBetween($monday, $sunday, $viewer, $sections));
        $onCall = collect($this->onCallBetween($monday, $sunday->endOfDay(), $sections, true))->groupBy(fn ($a) => $a['start']->toDateString());
        $columns = $shifts->unique('shift')->sortBy('shift')->map(fn ($s) => [
            'shift' => $s['shift'],
            'label' => __($s['shift'] === 2 ? 'duty.roster_night' : 'duty.roster_day').' · '.Typography::range($s['start']->format('H:i'), $s['end']->format('H:i')),
        ])->values()->all();

        $days = [];
        for ($d = $monday; $d->lte($sunday); $d = $d->addDay()) {
            $mine = $shifts->filter(fn ($s) => $s['start']->isSameDay($d));
            $days[] = [
                'date' => $d,
                'today' => $d->isToday(),
                'cells' => array_map(fn ($c) => $mine->where('shift', $c['shift'])->map(fn ($s) => $this->shiftCell($s, $viewer))->values()->all(), $columns),
                'onCall' => ($onCall[$d->toDateString()] ?? collect())->values()->all(),
            ];
        }

        return ['days' => $days, 'columns' => $columns];
    }

    /**
     * Month whiteboard: a calendar grid (weeks from Monday), each day with its
     * shifts (staffing) and astreintes.
     *
     * @param  list<int>|null  $sections
     * @return list<list<array<string, mixed>>> weeks of seven days
     */
    public function month(CarbonImmutable $first, User $viewer, ?array $sections): array
    {
        $from = $first->startOfWeek();
        $to = $first->endOfMonth()->endOfWeek()->startOfDay();
        $shifts = collect($this->roster->shiftsBetween($from, $to, $viewer, $sections))->groupBy(fn ($s) => $s['start']->toDateString());
        $onCall = collect($this->onCallBetween($from, $to->endOfDay(), $sections, true))->groupBy(fn ($a) => $a['start']->toDateString());

        $weeks = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $weeks[intdiv((int) $from->diffInDays($d), 7)][] = [
                'date' => $d,
                'today' => $d->isToday(),
                'outside' => $d->month !== $first->month,
                'shifts' => ($shifts[$d->toDateString()] ?? collect())->map(fn ($s) => $this->shiftCell($s, $viewer))->values()->all(),
                'onCall' => ($onCall[$d->toDateString()] ?? collect())->values()->all(),
            ];
        }

        return array_values($weeks);
    }

    /**
     * Astreintes overlapping [$from, $to] (or starting in it with $starting),
     * with the role label of OpenBrigade roles or eBrigade groups.
     *
     * @param  list<int>|null  $sections
     * @return list<array{id: int, role: string, section: int, start: CarbonImmutable, end: CarbonImmutable, person: array{id: int, name: string}}>
     */
    public function onCallBetween(CarbonImmutable $from, CarbonImmutable $to, ?array $sections, bool $starting = false): array
    {
        return DB::table('astreinte as a')->join('pompier as p', 'p.P_ID', '=', 'a.P_ID')
            ->when($sections !== null, fn ($q) => $q->whereIn('a.S_ID', $sections))
            ->when($starting,
                fn ($q) => $q->whereBetween('a.AS_DEBUT', [$from->toDateTimeString(), $to->toDateTimeString()]),
                fn ($q) => $q->where('a.AS_DEBUT', '<', $to->toDateTimeString())->where('a.AS_FIN', '>', $from->toDateTimeString()))
            ->orderBy('a.AS_DEBUT')->orderBy('p.P_NOM')
            ->get(['a.AS_ID', 'a.GP_ID', 'a.S_ID', 'a.AS_DEBUT', 'a.AS_FIN', 'p.P_ID', 'p.P_NOM', 'p.P_PRENOM'])
            ->map(fn ($a) => [
                'id' => (int) $a->AS_ID,
                'role' => $this->onCall->roleLabel((int) $a->GP_ID),
                'section' => (int) $a->S_ID,
                'start' => CarbonImmutable::parse($a->AS_DEBUT),
                'end' => CarbonImmutable::parse($a->AS_FIN),
                'person' => ['id' => (int) $a->P_ID, 'name' => mb_strtoupper((string) $a->P_NOM).' '.$a->P_PRENOM],
            ])->all();
    }

    /**
     * Board rows: one per role name and rank (two "Équipier" make two rows),
     * in the order they first appear; each row holds, per vehicle, the seat
     * (role id, holder) or null when the vehicle has no such role.
     *
     * @param  list<array{id: int, name: string, roles: list<array{id: int, name: string, holder: ?int, candidates: list<array{id: int, name: string}>}>}>  $vehicles
     * @param  array<int, array{id: int, name: string}>  $names
     * @return list<array{label: string, seats: list<array{role: int, accepts: list<int>, holder: ?array{id: int, name: string}}|null>}>
     */
    private function seatRows(array $vehicles, array $names): array
    {
        $rows = [];
        foreach ($vehicles as $col => $v) {
            $rank = [];
            foreach ($v['roles'] as $r) {
                $name = mb_strtolower(trim($r['name']));
                $key = $name.'#'.($rank[$name] = ($rank[$name] ?? 0) + 1);
                $rows[$key] ??= ['label' => mb_strtoupper(mb_substr($r['name'], 0, 1)).mb_substr($r['name'], 1), 'seats' => array_fill(0, count($vehicles), null)];
                $rows[$key]['seats'][$col] = [
                    'role' => $r['id'],
                    'accepts' => array_column($r['candidates'], 'id'),
                    'holder' => $r['holder'] !== null ? ($names[$r['holder']] ?? ['id' => $r['holder'], 'name' => '#'.$r['holder']]) : null,
                ];
            }
        }

        return array_values($rows);
    }

    /** @param  array<string, mixed>  $s  a shiftsBetween() row */
    private function shiftCell(array $s, User $viewer): array
    {
        $event = $this->staffing->event($s['code']);

        return [
            'code' => $s['code'], 'shift' => $s['shift'], 'type' => $s['type'],
            'filled' => $s['filled'], 'required' => $s['required'], 'published' => $s['published'],
            'people' => $s['people'],
            'canStaff' => $event !== null && $this->staffing->canStaff($viewer, $event),
        ];
    }
}
