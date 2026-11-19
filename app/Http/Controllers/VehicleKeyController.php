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

use App\Models\Vehicle;
use App\Services\SectionScopeService;
use App\Services\VehicleKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Key board of Véhicules: take a key or hang it back (one move per request,
 * the board is redrawn from the server afterwards).
 */
class VehicleKeyController extends Controller
{
    /**
     * POST /logistics/vehicles/{vehicule}/key {out: bool}. Anyone who sees the vehicle
     * list of the vehicle's section (route permission 42); the move is kept
     * with the member's name.
     */
    public function move(Request $request, Vehicle $vehicle, VehicleKeyService $keys, SectionScopeService $scope): JsonResponse
    {
        $data = $request->validate(['out' => ['required', 'boolean']]);
        abort_unless($scope->allows((int) $vehicle->S_ID), 403);

        $row = DB::table('vehicule as v')->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'v.VP_ID')
            ->where('v.V_ID', $vehicle->V_ID)->first(['v.V_ID', 'vp.VP_OPERATIONNEL']);
        $refused = $keys->move($row, (bool) $data['out'], $request->user());

        return $refused === null
            ? response()->json(['ok' => true])
            : response()->json(['message' => $refused], 409);
    }
}
