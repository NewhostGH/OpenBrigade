<?php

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
