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

use App\Services\DutyStaffingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use stdClass;

/** "Composer la garde" grid of a duty event (legacy evenement_garde.php). */
class DutyStaffingController extends Controller
{
    public function __construct(private readonly DutyStaffingService $staffing) {}

    public function edit(Request $request, int $code): View
    {
        $event = $this->authorized($request, $code);
        $shifts = $this->staffing->shifts($code);

        return view('duty.staffing', [
            'event' => $event,
            'shifts' => $shifts,
            'rows' => $this->staffing->grid($event, $shifts),
        ]);
    }

    public function update(Request $request, int $code): RedirectResponse
    {
        $event = $this->authorized($request, $code);
        $validated = $request->validate([
            'members' => ['array'],
            'members.*' => ['integer'],
            'shifts' => ['array'],
            'shifts.*' => ['array'],
            'shifts.*.*' => ['integer'],
        ]);
        $shifts = $this->staffing->shifts($code);
        $allowed = array_column($this->staffing->grid($event, $shifts), 'id');
        // Every listed member is in the selection, so unticking all shifts unregisters them.
        $selection = [];
        foreach ($validated['members'] ?? [] as $pid) {
            $selection[(int) $pid] = array_map('intval', $validated['shifts'][$pid] ?? []);
        }
        $result = $this->staffing->save($event, $selection, $allowed, $shifts, $request->user());

        return redirect()->route('duty.staffing', $code)
            ->with('success', __('duty.staffing_saved', $result));
    }

    private function authorized(Request $request, int $code): stdClass
    {
        $event = $this->staffing->event($code);
        abort_if($event === null, 404);
        abort_unless($this->staffing->canStaff($request->user(), $event), 403);

        return $event;
    }
}
