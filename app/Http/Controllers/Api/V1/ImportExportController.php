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

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\EventImportService;
use App\Services\Api\PersonnelImportService;
use App\Services\Api\PersonnelSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Token-protected import/export webservices (docs/admin/api.md), successors
 * of the legacy eBrigade api/ scripts. Thin: the services hold the
 * validation and persistence, ApiException renders every refusal.
 */
class ImportExportController extends Controller
{
    public function searchPersonnel(Request $request, PersonnelSearchService $service): JsonResponse
    {
        return response()->json($service->search($request->json()->all()));
    }

    public function importPersonnel(Request $request, PersonnelImportService $service): JsonResponse
    {
        return $this->success($service->import($request->json()->all()));
    }

    public function importEvent(Request $request, EventImportService $service): JsonResponse
    {
        return $this->success($service->import($request->json()->all()));
    }

    /** @param array{id:int,created:bool,message:string} $result */
    private function success(array $result): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'errnum' => 0,
            'message' => $result['message'],
            'id' => $result['id'],
        ], $result['created'] ? 201 : 200);
    }
}
