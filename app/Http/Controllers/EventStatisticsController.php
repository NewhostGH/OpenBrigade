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

use App\Services\ActivityStatisticsService;
use App\Services\EventConsumableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Statistics and consumables of an activity (#123): sections of the activity page. */
class EventStatisticsController extends Controller
{
    public function __construct(
        private readonly ActivityStatisticsService $statistics,
        private readonly EventConsumableService $consumables,
    ) {}

    public function saveStatistics(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($code);
        abort_unless($this->statistics->applies($event) && $this->statistics->canEnter($request->user(), $event), 403);
        $validated = $request->validate(['stats' => ['array'], 'stats.*' => ['nullable', 'integer', 'min:0', 'max:32767']]);
        $this->statistics->save($event, $validated['stats'] ?? []);

        return $this->back($code, 'summary', __('event.stats_saved'));
    }

    public function addConsumable(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($code);
        abort_unless($this->consumables->canManage($request->user(), $event), 403);
        $validated = $request->validate([
            'source' => ['required', 'string', 'regex:/^(stock|type):\d+$/'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99999'],
        ]);
        [$kind, $id] = explode(':', $validated['source']);
        $taken = $this->consumables->add($event, $kind === 'stock' ? (int) $id : null, $kind === 'type' ? (int) $id : null, (int) $validated['quantity'], $request->user());

        return $this->back($code, 'resources', $taken < (int) $validated['quantity']
            ? __('event.consumable_added_partial', ['count' => $taken]) : __('event.consumable_added'));
    }

    public function updateConsumable(Request $request, int $code, int $line): RedirectResponse
    {
        [$event, $row] = $this->line($request, $code, $line);
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99999']]);
        $this->consumables->setQuantity($row, (int) $validated['quantity']);

        return $this->back($code, 'resources', __('event.consumable_updated'));
    }

    public function removeConsumable(Request $request, int $code, int $line): RedirectResponse
    {
        [, $row] = $this->line($request, $code, $line);
        $this->consumables->remove($row);

        return $this->back($code, 'resources', __('event.consumable_removed'));
    }

    /** @return array{0: stdClass, 1: stdClass} */
    private function line(Request $request, int $code, int $line): array
    {
        $event = $this->event($code);
        abort_unless($this->consumables->canManage($request->user(), $event), 403);
        $row = $this->consumables->line($event, $line);
        abort_if($row === null, 404);

        return [$event, $row];
    }

    private function event(int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null, 404);

        return $event;
    }

    private function back(int $code, string $tab, string $message): RedirectResponse
    {
        return redirect()->route('event.show', [$code, 'tab' => $tab])->with('success', $message);
    }
}
