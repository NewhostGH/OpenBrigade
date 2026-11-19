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

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LocationShareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * OwnTracks HTTP endpoint (#122): the app posts its messages with the login of its request
 * (basic auth); the answer is a JSON array, empty or holding the stop order.
 */
class OwnTracksController extends Controller
{
    public function __invoke(Request $request, LocationShareService $locate): JsonResponse
    {
        $share = $locate->authenticate($request->getUser(), $request->getPassword());
        if ($share === null) {
            return response()->json([], 401, ['WWW-Authenticate' => 'Basic realm="OpenBrigade"']);
        }

        return response()->json($locate->report($share, $request->json()->all()));
    }
}
