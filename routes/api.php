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

use App\Http\Controllers\Api\OwnTracksController;
use App\Http\Controllers\Api\V1\ImportExportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Versioned webservices, documented in docs/admin/api.md. Every route here
| is prefixed with /api by the framework.
|
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::post('personnel/search', [ImportExportController::class, 'searchPersonnel'])
        ->middleware('api.token:export')->name('personnel.search');

    Route::middleware('api.token:import')->group(function () {
        Route::post('personnel/import', [ImportExportController::class, 'importPersonnel'])->name('personnel.import');
        Route::post('events/import', [ImportExportController::class, 'importEvent'])->name('events.import');
    });
});

// Legacy eBrigade paths, kept so existing clients work unchanged after the
// upgrade (same JSON in, same JSON out). New clients use /api/v1.
// TODO: Migrate code (drop once every consumer calls /api/v1)
Route::middleware('throttle:api')->group(function () {
    Route::post('export/search.php', [ImportExportController::class, 'searchPersonnel'])->middleware('api.token:export');
    Route::post('import/people.php', [ImportExportController::class, 'importPersonnel'])->middleware('api.token:import');
    Route::post('import/event.php', [ImportExportController::class, 'importEvent'])->middleware('api.token:import');
});

// OwnTracks HTTP mode (#122): each request's own login (basic auth), no session. docs/admin/geolocation.md.
Route::post('owntracks', OwnTracksController::class)->name('owntracks')->middleware('throttle:120,1');
