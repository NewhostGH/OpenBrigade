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

use App\Models\SitacSnapshot;
use App\Services\PdfService;
use App\Services\SitacDrawingService;
use App\Services\SitacPrintService;
use App\Services\SitacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use stdClass;

/**
 * Activité ▸ SITAC (#55, H11): the page, the board (drawing + live positions, polled with an
 * ETag), the drawing's features, the live positions' actions and the frozen situations.
 */
class SitacController extends Controller
{
    public function __construct(private readonly SitacService $sitac, private readonly SitacDrawingService $drawing) {}

    public function show(Request $request, int $code): View
    {
        $event = $this->event($request, $code, false);

        return view('event.sitac', ['event' => $event, 'canEdit' => $this->sitac->canEdit($request->user(), $event), 'colors' => SitacDrawingService::COLORS]);
    }

    /** Everything the page shows; 304 when nothing changed since the client's copy. */
    public function board(Request $request, int $code): JsonResponse|Response
    {
        $board = $this->sitac->board($this->event($request, $code, false));
        $body = (string) json_encode($board, JSON_UNESCAPED_UNICODE);
        $etag = '"'.md5($body).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response()->json($board)->setEtag(trim($etag, '"'))->header('Cache-Control', 'no-cache, private');
    }

    public function featureStore(Request $request, int $code): JsonResponse
    {
        $this->event($request, $code, true);
        $f = $this->drawing->create($code, $request->only(['kind', 'geometry', 'symbol', 'label', 'style']), $request->user());

        return response()->json($this->drawing->present($f), 201);
    }

    public function featureUpdate(Request $request, int $code, int $feature): JsonResponse
    {
        $this->event($request, $code, true);
        $f = $this->drawing->update($code, $feature, $request->only(['geometry', 'symbol', 'label', 'style']), $request->user());

        return response()->json($this->drawing->present($f));
    }

    public function featureDestroy(Request $request, int $code, int $feature): JsonResponse
    {
        $this->event($request, $code, true);
        $this->drawing->delete($code, $feature, $request->user());

        return response()->json(['ok' => true]);
    }

    public function featureRestore(Request $request, int $code, int $feature): JsonResponse
    {
        $this->event($request, $code, true);

        return response()->json($this->drawing->present($this->drawing->restore($code, $feature, $request->user())));
    }

    public function snapshots(Request $request, int $code): JsonResponse
    {
        $this->event($request, $code, false);

        return response()->json($this->drawing->snapshots($code));
    }

    public function snapshotStore(Request $request, int $code): JsonResponse
    {
        $event = $this->event($request, $code, true);
        $label = $request->validate(['label' => ['nullable', 'string', 'max:120']])['label'] ?? null;
        $s = $this->drawing->snapshot($code, $this->sitac->board($event), 'manual', $request->user(), $label);

        return response()->json(['id' => $s->id, 'taken_at' => $s->taken_at->toIso8601String(), 'reason' => $s->reason, 'label' => $s->label], 201);
    }

    public function snapshotShow(Request $request, int $code, int $snapshot): Response
    {
        $this->event($request, $code, false);
        $s = SitacSnapshot::query()->where('e_code', $code)->findOrFail($snapshot);

        return response($s->geojson, 200, ['Content-Type' => 'application/geo+json']);
    }

    /**
     * A3 print of the map the page captured: live situation, or a frozen one (its time
     * then comes from the snapshot, not from the page).
     */
    public function print(Request $request, int $code, SitacPrintService $print, PdfService $pdf): Response
    {
        $event = $this->event($request, $code, false);
        $v = $request->validate([
            'map' => ['required', 'string'],
            'legend' => ['nullable', 'array', 'max:40'],
            'legend.*.label' => ['required', 'string', 'max:80'],
            'legend.*.image' => ['required', 'string'],
            'mpp' => ['nullable', 'numeric', 'min:0.001', 'max:100000'],
            'base' => ['nullable', 'string', 'max:60'],
            'attribution' => ['nullable', 'string', 'max:300'],
            'snapshot' => ['nullable', 'integer'],
        ]);
        $snapshot = isset($v['snapshot']) ? SitacSnapshot::query()->where('e_code', $code)->findOrFail((int) $v['snapshot']) : null;
        $at = $snapshot !== null ? $snapshot->taken_at : now();
        $bytes = $print->render($event, $v, $at, (string) $request->user()->full_name, $snapshot !== null);

        return $pdf->download($bytes, 'sitac-'.$code.'-'.$at->format('Ymd-Hi'), inline: true);
    }

    public function action(Request $request, int $code): JsonResponse
    {
        $this->event($request, $code, true);
        $v = $request->validate([
            'action' => ['required', 'in:zoom,move,remove,status'],
            'type' => ['nullable', 'in:Q,I,C'],
            'id' => ['nullable', 'integer', 'min:0'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'zoom' => ['nullable', 'integer', 'between:0,24'], // MapLibre zooms past 19; saved within 1-19
            'address' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'integer'],
        ]);
        $type = (string) ($v['type'] ?? '');
        $id = (int) ($v['id'] ?? 0);
        $lat = (float) ($v['lat'] ?? 0);
        $lng = (float) ($v['lng'] ?? 0);

        match ((string) $v['action']) {
            'zoom' => $this->sitac->saveZoom($code, (int) ($v['zoom'] ?? 15)),
            'move' => $type !== '' ? $this->sitac->move($code, $type, $id, $lat, $lng, $v['address'] ?? null) : abort(422),
            'remove' => $type !== '' ? $this->sitac->remove($code, $type, $id) : abort(422),
            'status' => $this->sitac->setTeamStatus($code, $id, (int) ($v['status'] ?? 0)),
            default => abort(422),
        };

        return response()->json(['ok' => true]);
    }

    private function event(Request $request, int $code, bool $edit): stdClass
    {
        $event = $this->sitac->event($code);
        abort_if($event === null || ! $this->sitac->applies($event), 404);
        abort_unless($edit ? $this->sitac->canEdit($request->user(), $event) : $this->sitac->canView($request->user(), $event), 403);

        return $event;
    }
}
