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

use App\Models\MapSource;
use App\Services\MapSourceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Maps: the caching tile proxy and the OpenStreetMap lookup, both called by the map pages. */
class MapController extends Controller
{
    public function __construct(private readonly MapSourceService $maps) {}

    public function proxy(Request $request, int $source): Response
    {
        $s = MapSource::query()->whereKey($source)->where('enabled', true)->where('cache', true)->firstOrFail();
        // The raw request URI keeps the upstream encoding (font stacks, WMTS query strings).
        $uri = $request->getRequestUri();
        $marker = '/maps/proxy/'.$source.'/';
        $at = strpos($uri, $marker);
        $upstream = $at === false ? null : $this->maps->upstream(substr($uri, $at + strlen($marker)));
        abort_if($upstream === null || ! $this->maps->allowed($s, $upstream), 404);

        $r = $this->maps->get($s, $upstream);
        $json = str_contains($r['type'], 'json');

        return response($r['body'], $r['status'], [
            'Content-Type' => $r['type'] !== '' ? $r['type'] : 'application/octet-stream',
            // Documents are rewritten for this server: always ask again; tiles keep a day.
            'Cache-Control' => $json ? 'no-cache' : 'private, max-age=86400',
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $found = $this->maps->lookup((float) $v['lat'], (float) $v['lng']);

        return $found === null ? response()->json(['error' => true], 404) : response()->json($found);
    }
}
