<?php

// project: OpenBrigade

namespace App\Http\Controllers;

use App\Services\PostalCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Postcode → city suggestions for the address fields (#60, legacy zipcode.php). */
class PostalCodeController extends Controller
{
    public function __invoke(Request $request, PostalCodeService $codes): JsonResponse
    {
        return response()->json($codes->suggest($request->string('code')->toString(), $request->string('place')->toString()));
    }
}
