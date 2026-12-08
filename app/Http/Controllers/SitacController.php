<?php

// project: OpenBrigade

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

use App\Services\SitacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use stdClass;

/** Activité ▸ SITAC (#55): page + JSON actions for the Leaflet board. */
class SitacController extends Controller
{
    public function __construct(private readonly SitacService $sitac) {}

    public function show(Request $request, int $code): View
    {
        $event = $this->event($request, $code, false);

        return view('event.sitac', ['event' => $event, 'canEdit' => $this->sitac->canEdit($request->user(), $event)]);
    }

    public function board(Request $request, int $code): JsonResponse
    {
        return response()->json($this->sitac->board($this->event($request, $code, false)));
    }

    public function action(Request $request, int $code): JsonResponse
    {
        $this->event($request, $code, true);
        $v = $request->validate([
            'action' => ['required', 'in:zoom,add,move,rename,remove,status'],
            'type' => ['nullable', 'in:F,1,2,3,4,Q,I,C'],
            'id' => ['nullable', 'integer', 'min:0'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'zoom' => ['nullable', 'integer', 'between:1,19'],
            'text' => ['nullable', 'string', 'max:300'],
            'address' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'integer'],
        ]);
        $type = (string) ($v['type'] ?? '');
        $id = (int) ($v['id'] ?? 0);
        $lat = (float) ($v['lat'] ?? 0);
        $lng = (float) ($v['lng'] ?? 0);

        $result = match ((string) $v['action']) {
            'zoom' => $this->sitac->saveZoom($code, (int) ($v['zoom'] ?? 15)),
            'add' => in_array($type, ['F', '1', '2', '3', '4'], true) ? $this->sitac->add($code, $type, $lat, $lng, $v['text'] ?? null) : abort(422),
            'move' => $this->sitac->move($code, $type, $id, $lat, $lng, $v['address'] ?? null),
            'rename' => $this->sitac->rename($code, $id, (string) ($v['text'] ?? '')),
            'remove' => in_array($type, ['F', '1', '2', '3', '4', 'Q', 'I', 'C'], true) ? $this->sitac->remove($code, $type, $id) : abort(422),
            'status' => $this->sitac->setTeamStatus($code, $id, (int) ($v['status'] ?? 0)),
            default => abort(422),
        };

        return response()->json(['ok' => true, 'id' => is_int($result) ? $result : null]);
    }

    private function event(Request $request, int $code, bool $edit): stdClass
    {
        $event = $this->sitac->event($code);
        abort_if($event === null || ! $this->sitac->applies($event), 404);
        abort_unless($edit ? $this->sitac->canEdit($request->user(), $event) : $this->sitac->canView($request->user(), $event), 403);

        return $event;
    }
}
