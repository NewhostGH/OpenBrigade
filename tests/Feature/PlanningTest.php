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

use App\Http\Controllers\PlanningController;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function planningStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns false so
 * Blade templates render without touching the database.
 */
function planningFakeUser(array $attrs = []): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(array_merge([
        'P_ID' => 1,
        'P_NOM' => 'Test',
        'P_PRENOM' => 'User',
        'P_SECTION' => 1,
        'P_ACTIF' => 1,
        'P_MDP' => bcrypt('secret'),
    ], $attrs));
    $user->shouldReceive('hasPermission')->andReturn(false);

    return $user;
}

beforeEach(function () {
    planningStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /planning to login', function () {
    $this->get('/planning/calendar')->assertRedirect('/login');
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

// ── Planning calendar (index renders the calendar + person filter) ───────────

/** Bind PlanningController so index() renders the view DB-free. */
function planningStubIndexView(): void
{
    app()->bind(PlanningController::class, function () {
        $ctrl = Mockery::mock(PlanningController::class)->makePartial();
        $person = (object) ['P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User', 'P_SECTION' => 1, 'color' => '#2563eb'];
        $ctrl->shouldReceive('index')->andReturn(
            view('planning.index', ['personnel' => collect([$person]), 'sectionId' => null, 'canSeeOthers' => false, 'team' => false])
        );

        return $ctrl;
    });
}

test('authenticated users can access the planning', function () {
    planningStubIndexView();
    $this->actingAs(planningFakeUser())->get('/planning/calendar')->assertStatus(200);
});

test('planning index renders the calendar container', function () {
    planningStubIndexView();
    $this->actingAs(planningFakeUser())->get('/planning/calendar')
        ->assertViewIs('planning.index')
        ->assertSee('data-ob-section-planning', false);
});

// ── Planning events feed (JSON) ──────────────────────────────────────────────

test('the planning events route is registered', function () {
    expect(route('planning.events'))->toContain('/planning/calendar/events');
});

test('unauthenticated users are redirected from the planning events feed to login', function () {
    $this->get('/planning/calendar/events')->assertRedirect('/login');
});

test('the events feed returns JSON', function () {
    // Stub the controller so the feed renders without a database.
    app()->bind(PlanningController::class, function () {
        $ctrl = Mockery::mock(PlanningController::class)->makePartial();
        $ctrl->shouldReceive('events')->andReturn(response()->json([
            ['title' => 'Formation PSC1', 'start' => '2026-08-10', 'url' => '/operations/events/EVT1'],
        ]));

        return $ctrl;
    });

    $this->actingAs(planningFakeUser())->get('/planning/calendar/events')
        ->assertStatus(200)
        ->assertJsonFragment(['title' => 'Formation PSC1']);
});

// ── Planning print/PDF export ────────────────────────────────────────────────

test('the planning print route is registered', function () {
    expect(route('planning.print'))->toContain('/planning/calendar/print');
});

test('unauthenticated users are redirected from the planning print to login', function () {
    $this->get('/planning/calendar/print')->assertRedirect('/login');
});
