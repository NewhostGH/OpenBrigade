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

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DutyStaffingService;
use App\Services\OnCallService;
use App\Services\VehicleSeatService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * One magnet moved on a duty board, saved at once.
 * `from` is where the magnet was, `to` where it lands; `expect` is the person
 * the client saw on the target (or on the source when emptying it). When the
 * board changed meanwhile the answer is 409 and the client reloads the board.
 *
 * Places (kind): seat {code, shift, vehicle, role} · pool {code, shift}
 * (present on the shift, no seat) · shift {code, shift} (week whiteboard) ·
 * tray (section members) · eraser · oncall {id} · oncall-new {section, day}
 * or {section, start, end}.
 */
class DutyBoardController extends Controller
{
    public function __construct(
        private readonly VehicleSeatService $seats,
        private readonly DutyStaffingService $staffing,
        private readonly OnCallService $onCall,
    ) {}

    public function move(Request $request): JsonResponse
    {
        $data = $request->validate([
            'person' => ['required', 'integer'],
            'expect' => ['nullable', 'integer'],
            'role' => ['nullable', 'integer'],
            'from' => ['nullable', 'array'],
            'from.kind' => ['required_with:from', 'string'],
            'to' => ['required', 'array'],
            'to.kind' => ['required', 'string'],
        ]);
        $user = $request->user();
        $person = (int) $data['person'];
        $expect = isset($data['expect']) ? (int) $data['expect'] : null;
        // validate() keeps only the keys with a rule: read the places themselves.
        $from = $this->ints((array) ($request->input('from') ?? ['kind' => 'tray']));
        $to = $this->ints((array) $request->input('to'));
        $off = in_array($to['kind'], ['pool', 'tray', 'eraser'], true);

        return match (true) {
            $to['kind'] === 'seat' => $this->seat($user, $to, $person, $expect),
            $from['kind'] === 'seat' && $off => $this->seat($user, $from, null, $person),
            $to['kind'] === 'oncall-new' => $this->onCallPlace($user, $from, $to, $person, isset($data['role']) ? (int) $data['role'] : null),
            $to['kind'] === 'oncall' && $from['kind'] !== 'oncall' => $this->onCallUpdate($user, $to['id'] ?? 0, $expect, ['P_ID' => $person]),
            $from['kind'] === 'oncall' && $off => $this->onCallDelete($user, $from['id'] ?? 0, $person),
            $to['kind'] === 'shift' => $this->shift($user, $from['kind'] === 'shift' ? $from : null, $to, $person),
            $from['kind'] === 'shift' && $off => $this->shift($user, $from, null, $person),
            default => $this->refused(),
        };
    }

    /** @param  array<string, mixed>  $at */
    private function seat(User $user, array $at, ?int $person, ?int $expect): JsonResponse
    {
        $code = $at['code'] ?? 0;
        $section = DB::table('evenement')->where('E_CODE', $code)->value('S_ID');
        if ($section === null || ! EventSeatController::canSeat($user, (int) $section)) {
            return $this->forbidden();
        }
        $where = ['E_CODE' => $code, 'EH_ID' => $at['shift'] ?? 0, 'V_ID' => $at['vehicle'] ?? 0, 'ROLE_ID' => $at['role'] ?? 0];
        $holder = DB::table('evenement_piquets_feu')->where($where)->value('P_ID');
        if (($holder === null ? null : (int) $holder) !== $expect) {
            return $this->conflict();
        }

        return $this->seats->assign($code, $where['EH_ID'], $where['V_ID'], $where['ROLE_ID'], $person)
            ? $this->ok() : $this->refused(__('event.seats_refused'));
    }

    /**
     * Take $person off $from and put them on $to (either may be null).
     *
     * @param  array<string, mixed>|null  $from
     * @param  array<string, mixed>|null  $to
     */
    private function shift(User $user, ?array $from, ?array $to, int $person): JsonResponse
    {
        $events = [];
        foreach (array_filter([$from, $to]) as $at) {
            $event = $this->staffing->event($at['code'] ?? 0);
            if ($event === null || ! $this->staffing->canStaff($user, $event)) {
                return $this->forbidden();
            }
            $events[] = $event;
        }
        if (($from !== null && ! $this->staffing->isOn($from['code'], $from['shift'] ?? 0, $person))
            || ($to !== null && $this->staffing->isOn($to['code'], $to['shift'] ?? 0, $person))) {
            return $this->conflict();
        }

        DB::transaction(function () use ($from, $to, $events, $person, $user): void {
            if ($from !== null && $to !== null && $from['code'] === $to['code']) {
                $this->staffing->place($events[0], $person, [$to['shift']], [$from['shift']], $user);

                return;
            }
            if ($from !== null) {
                $this->staffing->place($events[0], $person, [], [$from['shift']], $user);
            }
            if ($to !== null) {
                $this->staffing->place(end($events), $person, [$to['shift']], [], $user);
            }
        });

        return $this->ok();
    }

    /**
     * A magnet dropped on an astreinte place: an astreinte magnet moves there
     * (same role and hours, new day), any other one creates an astreinte.
     *
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     */
    private function onCallPlace(User $user, array $from, array $to, int $person, ?int $role): JsonResponse
    {
        if ($from['kind'] === 'oncall') {
            $entry = $this->onCall->entry($from['id'] ?? 0);
            if ($entry === null || ! isset($to['day'])) {
                return $entry === null ? $this->conflict() : $this->refused();
            }
            $start = CarbonImmutable::parse($entry->AS_DEBUT);
            $days = (int) $start->startOfDay()->diffInDays(CarbonImmutable::parse((string) $to['day']), false);

            return $this->onCallUpdate($user, (int) $entry->AS_ID, $person, [
                'AS_DEBUT' => $start->addDays($days)->toDateTimeString(),
                'AS_FIN' => CarbonImmutable::parse($entry->AS_FIN)->addDays($days)->toDateTimeString(),
            ]);
        }

        $section = $to['section'] ?? 0;
        if ($role === null || ! $this->onCall->roles()->has($role)) {
            return $this->refused(__('duty.on_call_role_required'));
        }
        if (! $user->hasPermissionInSection(26, $section)) {
            return $this->forbidden();
        }
        // A day place covers a 24-hour astreinte from 08:00, like the garde cycle.
        $start = isset($to['day']) ? CarbonImmutable::parse((string) $to['day'])->setTime(8, 0) : CarbonImmutable::parse((string) ($to['start'] ?? ''));
        $end = isset($to['day']) ? $start->addDay() : CarbonImmutable::parse((string) ($to['end'] ?? ''));
        if ($end->lte($start)) {
            return $this->refused(__('duty.on_call_end_after'));
        }
        $this->onCall->save(null, [
            'S_ID' => $section, 'GP_ID' => $role, 'P_ID' => $person,
            'AS_DEBUT' => $start->toDateTimeString(), 'AS_FIN' => $end->toDateTimeString(),
        ], $user);

        return $this->ok();
    }

    /** @param  array<string, mixed>  $changes */
    private function onCallUpdate(User $user, int $id, ?int $expect, array $changes): JsonResponse
    {
        $entry = $this->onCall->entry($id);
        if ($entry === null || (int) $entry->P_ID !== $expect) {
            return $this->conflict();
        }
        if (! $this->onCall->canEdit($user, $entry)) {
            return $this->forbidden();
        }
        $this->onCall->save($entry, $changes + (array) $entry, $user);

        return $this->ok();
    }

    private function onCallDelete(User $user, int $id, int $person): JsonResponse
    {
        $entry = $this->onCall->entry($id);
        if ($entry === null || (int) $entry->P_ID !== $person) {
            return $this->conflict();
        }
        if (! $this->onCall->canEdit($user, $entry)) {
            return $this->forbidden();
        }
        $this->onCall->delete($entry);

        return $this->ok();
    }

    /**
     * @param  array<string, mixed>  $place
     * @return array<string, mixed>
     */
    private function ints(array $place): array
    {
        foreach (['code', 'shift', 'vehicle', 'role', 'id', 'section'] as $key) {
            if (isset($place[$key])) {
                $place[$key] = (int) $place[$key];
            }
        }

        return $place;
    }

    private function ok(): JsonResponse
    {
        return response()->json(['ok' => true]);
    }

    private function conflict(): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => __('duty.board_conflict')], 409);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => __('duty.board_forbidden')], 403);
    }

    private function refused(?string $message = null): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message ?? __('duty.board_refused')], 422);
    }
}
