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

use App\Http\Middleware\GateFeatureRoutes;
use App\Http\Middleware\RequireFeature;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function vehiculeStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated fleet actions are reachable.
 */
function vehiculeFakeUser(): User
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

beforeEach(function () {
    vehiculeStubNav();
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class, GateFeatureRoutes::class]);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /logistics/vehicles to login', function () {
    $this->get('/logistics/vehicles')->assertRedirect('/login');
});

test('unauthenticated users are redirected from the vehicle exports to login', function () {
    $this->get('/logistics/vehicles/export/xls')->assertRedirect('/login');
    $this->get('/logistics/vehicles/export/csv')->assertRedirect('/login');
    $this->get('/logistics/vehicles/export/pdf')->assertRedirect('/login');
});

test('every list with a PDF export registers its route', function () {
    foreach (['vehicle', 'company', 'consumable', 'equipment', 'replacement', 'unavailability', 'event', 'personnel', 'personnel.qualifications', 'duty.on-call'] as $name) {
        expect(route("{$name}.export.pdf"))->toEndWith('/export/pdf');
    }
});

test('the vehicle export routes are registered', function () {
    expect(route('vehicle.export.xls'))->toContain('/logistics/vehicles/export/xls');
    expect(route('vehicle.export.csv'))->toContain('/logistics/vehicles/export/csv');
    expect(route('vehicle.export.pdf'))->toContain('/logistics/vehicles/export/pdf');
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

// Vehicle index: see VehicleListSearchTest.
