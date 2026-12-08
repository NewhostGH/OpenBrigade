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

use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Build a minimal fake User (no DB required). hasPermission() returns false so
 * Blade templates can render without touching the database.
 */
function authFakeUser(array $attrs = []): User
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

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function authStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

// Disable CSRF verification for the whole file: these tests exercise the form
// logic, not token handling (covered by the middleware unit tests). The
// throttle is disabled too: these tests fire many login attempts from the same
// IP and are not about rate limiting (covered by its own test below).
beforeEach(function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, ThrottleRequests::class]);
});

// ── GET /login ───────────────────────────────────────────────────────────────

test('login page is accessible to guests', function () {
    $this->get('/login')->assertStatus(200);
});

test('login page shows the sign-in form', function () {
    $this->get('/login')
        ->assertSee('Se connecter')
        ->assertSee('Identifiant ou adresse e-mail')
        ->assertSee('Mot de passe');
});

test('a browser set to English gets the sign-in form in English', function () {
    $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')->get('/login')
        ->assertSee('<html lang="en"', false)
        ->assertSee(__('auth_views.login_btn', [], 'en'))
        ->assertDontSee('Mot de passe');
});

test('authenticated users are redirected from /login to dashboard', function () {
    authStubNav();
    $user = authFakeUser();

    $this->actingAs($user)->get('/login')
        ->assertRedirect(route('dashboard'));
});

// ── POST /login: validation ─────────────────────────────────────────────────

test('login fails when login field is missing', function () {
    $this->post('/login', ['password' => 'secret'])
        ->assertSessionHasErrors('login');
});

test('login fails when password field is missing', function () {
    $this->post('/login', ['login' => 'testuser'])
        ->assertSessionHasErrors('password');
});

test('login fails when both fields are missing', function () {
    $this->post('/login', [])
        ->assertSessionHasErrors(['login', 'password']);
});

// ── POST /login: authentication ─────────────────────────────────────────────

test('login fails with wrong credentials and shows error', function () {
    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('attemptLogin')
        ->with('wronguser', 'wrongpass', false)
        ->andReturn(false);
    app()->instance(AuthService::class, $authService);

    $this->post('/login', ['login' => 'wronguser', 'password' => 'wrongpass'])
        ->assertSessionHasErrors('login')
        ->assertRedirect();
});

test('login succeeds with correct credentials and redirects to dashboard', function () {
    $user = authFakeUser();
    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('attemptLogin')
        ->with('testuser', 'secret', false)
        ->andReturnUsing(function () use ($user) {
            // Simulate the service logging the user in.
            Auth::guard('web')->setUser($user);

            return true;
        });
    app()->instance(AuthService::class, $authService);

    $this->post('/login', ['login' => 'testuser', 'password' => 'secret'])
        ->assertRedirect(route('dashboard'));
});

test('login input is repopulated after failed attempt', function () {
    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('attemptLogin')->andReturn(false);
    app()->instance(AuthService::class, $authService);

    $this->post('/login', ['login' => 'someone', 'password' => 'wrong'])
        ->assertRedirect();

    $this->get('/login')->assertSee('someone');
});

// ── POST /login: rate limiting (throttle:auth) ──────────────────────────────

test('login is throttled after too many attempts from the same IP', function () {
    // Keep the throttle middleware enabled for this test only, and start from a
    // clean limiter (the array cache store is shared across tests in a run).
    $this->withMiddleware(ThrottleRequests::class);
    cache()->flush();

    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('attemptLogin')->andReturn(false);
    app()->instance(AuthService::class, $authService);

    // Default limit is 5 per minute; the 6th attempt must be blocked with 429.
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['login' => 'someone', 'password' => 'wrong'])
            ->assertStatus(302);
    }

    $this->post('/login', ['login' => 'someone', 'password' => 'wrong'])
        ->assertStatus(429);
});

// ── POST /logout ─────────────────────────────────────────────────────────────

test('logout redirects unauthenticated users to login', function () {
    $this->post('/logout')->assertRedirect('/login');
});

test('logout flash message confirms disconnection', function () {
    $user = authFakeUser();
    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('logout');
    app()->instance(AuthService::class, $authService);

    $this->actingAs($user)
        ->post('/logout')
        ->assertSessionHas('success');
});

// ── Post-login redirect normalization ────────────────────────────────────────

test('login normalizes legacy index_d.php intended URL to dashboard', function () {
    $user = authFakeUser();
    $authService = Mockery::mock(AuthService::class);
    $authService->shouldReceive('attemptLogin')->andReturnUsing(function () use ($user) {
        Auth::guard('web')->setUser($user);

        return true;
    });
    app()->instance(AuthService::class, $authService);

    // Simulate the auth middleware having stored a legacy intended URL.
    session(['url.intended' => '/legacy/index_d.php']);

    $this->post('/login', ['login' => 'u', 'password' => 'p'])
        ->assertRedirect(route('dashboard'));
});

test('eBrigade bookmarks open the login page', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/index.php', '/login.php']);
