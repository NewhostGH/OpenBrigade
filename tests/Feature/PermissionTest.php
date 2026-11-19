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

use App\Http\Controllers\ContextController;
use App\Http\Controllers\PermissionController;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\PermissionResolver;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService and PermissionResolver so the navbar composer (which
 * reads nav groups plus the section/role switchers) never hits the DB.
 */
function habStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);

    // The navbar composer also pulls the section/role switchers from the resolver.
    $resolver = Mockery::mock(PermissionResolver::class)->makePartial();
    $resolver->shouldReceive('activeSectionId')->andReturn(null);
    $resolver->shouldReceive('activeRoleId')->andReturn(null);
    $resolver->shouldReceive('userRoles')->andReturn(collect());
    app()->instance(PermissionResolver::class, $resolver);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns $can for
 * every feature id, so the same helper drives both access and denial tests.
 */
function habFakeUser(bool $can = true): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'Admin',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2,
        'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn($can);

    return $user;
}

/**
 * Bind a controller so $method returns the real view rendered with stub data,
 * keeping the assertion at the HTTP/view level without touching the database.
 */
function habStubView(string $controller, string $method, string $view, array $data): void
{
    app()->bind($controller, function () use ($controller, $method, $view, $data) {
        $ctrl = Mockery::mock($controller)->makePartial();
        $ctrl->shouldReceive($method)->andReturn(view($view, $data));

        return $ctrl;
    });
}

/**
 * The full set of view variables the admin habilitations index expects, with
 * the active $tab swapped in. Empty collections keep every partial renderable.
 */
function habAdminStub(string $tab): array
{
    return [
        'tab' => $tab,
        'featuresByCategory' => collect([]),
        'sections' => collect([]),
        'sectionId' => 0,
        'selected' => null,
        'groups' => collect([]),
        'roles' => collect([]),
        'grants' => collect([]),
        'ownDenied' => [],
        'parentDenied' => [],
        'sectionDenied' => [],
        'people' => collect([]),
        'person' => null,
        'scopeId' => 0,
        'userGrants' => collect([]),
    ];
}

beforeEach(function () {
    habStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Authentication ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from habilitation pages to login', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/admin/permissions']);

// ── Permission gating ────────────────────────────────────────────────────────

test('habilitations admin requires permission 9', function () {
    $this->actingAs(habFakeUser(can: false))->get('/admin/permissions?tab=groups')->assertForbidden();
});

// ── Admin habilitations tabs ─────────────────────────────────────────────────

test('each admin habilitations tab renders the index view', function (string $tab) {
    habStubView(PermissionController::class, 'index', 'admin.permissions.index', habAdminStub($tab));

    $this->actingAs(habFakeUser())->get('/admin/permissions?tab='.$tab)
        ->assertOk()
        ->assertViewIs('admin.permissions.index');
})->with(['ceiling', 'groups', 'roles', 'overrides']);

// ── Context switch routes ────────────────────────────────────────────────────

test('context switch routes redirect back', function (string $path) {
    app()->bind(ContextController::class, function () {
        $ctrl = Mockery::mock(ContextController::class)->makePartial();
        $ctrl->shouldReceive('section')->andReturn(redirect('/dashboard'));
        $ctrl->shouldReceive('role')->andReturn(redirect('/dashboard'));

        return $ctrl;
    });

    $this->actingAs(habFakeUser())->post($path)->assertRedirect('/dashboard');
})->with(['/context/section?s=1', '/context/role?r=all']);
