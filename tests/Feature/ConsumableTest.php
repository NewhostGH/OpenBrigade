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
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function consumableStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

beforeEach(function () {
    consumableStubNav();
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class, GateFeatureRoutes::class]);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /logistics/consumables to login', function () {
    $this->get('/logistics/consumables')->assertRedirect('/login');
});

test('unauthenticated users are redirected from the consumable exports to login', function () {
    $this->get('/logistics/consumables/export/xls')->assertRedirect('/login');
    $this->get('/logistics/consumables/export/csv')->assertRedirect('/login');
});

// ── Route registration ───────────────────────────────────────────────────────

test('the consumable export routes are registered', function () {
    expect(route('consumable.export.xls'))->toContain('/logistics/consumables/export/xls');
    expect(route('consumable.export.csv'))->toContain('/logistics/consumables/export/csv');
});
