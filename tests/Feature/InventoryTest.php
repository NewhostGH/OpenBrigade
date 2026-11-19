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

use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\EquipmentController;
use App\Http\Middleware\GateFeatureRoutes;
use App\Http\Middleware\RequireFeature;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Tests\Support\SampleList;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function inventaireStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated inventory actions are reachable.
 */
function inventaireFakeUser(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

/**
 * Bind EquipmentController so index() returns the real view rendered with stub
 * data, keeping the assertion at the HTTP/view level without touching the DB.
 */
function materielStubIndex(): void
{
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    app()->bind(EquipmentController::class, function () {
        $ctrl = Mockery::mock(EquipmentController::class)->makePartial();
        $page = new LengthAwarePaginator([], 0, 50);
        $page->setPath('/logistics/equipment');
        $ctrl->shouldReceive('index')->andReturn(
            view('equipment.index', [
                'items' => $page,
                'columns' => [],
                'searchList' => new SampleList,
                'perPage' => 25,
            ])
        );

        return $ctrl;
    });
}

/**
 * Bind ConsumableController so index() returns the real view rendered with
 * stub data, keeping the assertion at the HTTP/view level without a DB call.
 */
function consommableStubIndex(): void
{
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    app()->bind(ConsumableController::class, function () {
        $ctrl = Mockery::mock(ConsumableController::class)->makePartial();
        $page = new LengthAwarePaginator([], 0, 50);
        $page->setPath('/logistics/consumables');
        $ctrl->shouldReceive('index')->andReturn(
            view('consumable.index', [
                'items' => $page,
                'columns' => [],
                'searchList' => new SampleList,
                'perPage' => 25,
                'alert' => false,
            ])
        );

        return $ctrl;
    });
}

beforeEach(function () {
    inventaireStubNav();
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class, GateFeatureRoutes::class]);
});

// ── Matériels ────────────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /logistics/equipment to login', function () {
    $this->get('/logistics/equipment')->assertRedirect('/login');
});

test('authenticated users can access the materiel list', function () {
    materielStubIndex();
    $this->actingAs(inventaireFakeUser())->get('/logistics/equipment')->assertStatus(200);
});

// ── Consumables ─────────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /logistics/consumables to login', function () {
    $this->get('/logistics/consumables')->assertRedirect('/login');
});

test('authenticated users can access the consommable list', function () {
    consommableStubIndex();
    $this->actingAs(inventaireFakeUser())->get('/logistics/consumables')->assertStatus(200);
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});
