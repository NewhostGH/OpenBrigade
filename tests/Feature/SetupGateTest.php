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

use App\Http\Middleware\RequireAuthSetup;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\OrganisationSetupService;
use Illuminate\Http\Request;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/** Stub NavigationService so the layout's view composer never hits the DB. */
function setupStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/** Fake super-admin (no DB): always allowed to configure the install. */
function setupFakeAdmin(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Super', 'P_PRENOM' => 'Admin',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('isSuperAdmin')->andReturn(true);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

/** Rebind the first-run flag to "not configured yet". */
function setupNotCompleted(): void
{
    $setup = Mockery::mock(OrganisationSetupService::class)->makePartial();
    $setup->shouldReceive('isCompleted')->andReturn(false);
    app()->instance(OrganisationSetupService::class, $setup);
}

beforeEach(function () {
    setupStubNav();
});

// ── First-run gate ───────────────────────────────────────────────────────────

test('a fresh install redirects an admin to the setup wizard', function () {
    setupNotCompleted();

    $this->actingAs(setupFakeAdmin())
        ->get('/dashboard')
        ->assertRedirect(route('setup.show'));
});

test('both gates let through the Sécurité tab of one\'s own preferences only', function () {
    $user = setupFakeAdmin();
    $allows = function (string $uri) use ($user): bool {
        $request = Request::create($uri);
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        return RequireAuthSetup::allows($request);
    };

    expect($allows('/personnel/1/preferences?tab=security'))->toBeTrue()
        ->and($allows('/personnel/1/preferences?tab=appearance'))->toBeFalse()
        ->and($allows('/personnel/2/preferences?tab=security'))->toBeFalse()
        ->and($allows('/dashboard'))->toBeFalse();
});
