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

use App\Services\DpsSizingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Activité ▸ Dimensionnement DPS (#54). */
class EventDpsController extends Controller
{
    public function __construct(private readonly DpsSizingService $dps) {}

    /** Live result while the form is filled in. */
    public function preview(Request $request, int $code): JsonResponse
    {
        $this->event($request, $code);
        $in = $this->validated($request);

        return response()->json($this->dps->calculate($in['P1'], $in['P2'], $in['E1'], $in['E2'], $in['actors']));
    }

    public function save(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($request, $code);
        $r = $this->dps->save($event, $this->validated($request));

        return redirect()->route('event.show', [$code, 'tab' => 'summary'])->with('success', __('dps.saved', ['count' => $r['staff']]));
    }

    /** @return array{P1: int, P2: float, E1: float, E2: float, actors: int, actors_comment: ?string} */
    private function validated(Request $request): array
    {
        $levels = 'in:'.implode(',', DpsSizingService::LEVELS);
        $v = $request->validate([
            'P1' => ['required', 'integer', 'min:0', 'max:9999999'],
            'P2' => ['required', $levels], 'E1' => ['required', $levels], 'E2' => ['required', $levels],
            'actors' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'actors_comment' => ['nullable', 'string', 'max:250'],
        ]);

        return ['P1' => (int) $v['P1'], 'P2' => (float) $v['P2'], 'E1' => (float) $v['E1'], 'E2' => (float) $v['E2'],
            'actors' => (int) ($v['actors'] ?? 0), 'actors_comment' => $v['actors_comment'] ?? null];
    }

    private function event(Request $request, int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null, 404);
        abort_unless($this->dps->applies($event) && $this->dps->canEdit($request->user(), $event), 403);

        return $event;
    }
}
