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

use App\Http\Middleware\RequireLoginBannerAcknowledgement;
use App\Models\User;
use App\Services\LoginBannerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Login banner (#115): visibility window, versioned acknowledgement, admin
 * save, and the redirect to the read-once notice page.
 */

beforeEach(function () {
    Schema::create('configuration', function ($t): void {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->text('VALUE')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->dateTime('P_ACCEPT_DATE2')->nullable();
    });
    DB::table('configuration')->insert([
        ['ID' => 69, 'NAME' => 'info_connexion', 'VALUE' => '0'],
        ['ID' => 155, 'NAME' => 'login_banner_active', 'VALUE' => '0'],
        ['ID' => 156, 'NAME' => 'login_banner_text', 'VALUE' => ''],
        ['ID' => 157, 'NAME' => 'login_banner_level', 'VALUE' => 'info'],
        ['ID' => 158, 'NAME' => 'login_banner_start', 'VALUE' => ''],
        ['ID' => 159, 'NAME' => 'login_banner_end', 'VALUE' => ''],
        ['ID' => 160, 'NAME' => 'login_banner_updated_at', 'VALUE' => ''],
    ]);
    DB::table('pompier')->insert(['P_ID' => 1, 'P_ACCEPT_DATE2' => null]);
});

afterEach(function () {
    Schema::dropIfExists('configuration');
    Schema::dropIfExists('pompier');
});

function bannerSave(array $data, bool $force = false): void
{
    (new LoginBannerService)->save($data + [
        'active' => true, 'text' => 'Coupure samedi 8h-10h.', 'level' => 'warning',
        'start' => null, 'end' => null, 'acknowledge' => false,
    ], $force);
}

function bannerUser(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User', 'P_SECTION' => 1, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

test('the banner shows only when active, with text, inside its window', function () {
    expect((new LoginBannerService)->visible())->toBeNull();

    bannerSave([]);
    expect((new LoginBannerService)->visible())->toBe(['text' => 'Coupure samedi 8h-10h.', 'level' => 'warning']);

    bannerSave(['start' => now()->addDay()->toDateString()]);
    expect((new LoginBannerService)->visible())->toBeNull();

    bannerSave(['end' => now()->subDay()->toDateString()]);
    expect((new LoginBannerService)->visible())->toBeNull();

    bannerSave(['start' => now()->toDateString(), 'end' => now()->toDateString()]);
    expect((new LoginBannerService)->visible())->not->toBeNull();

    bannerSave(['active' => false]);
    expect((new LoginBannerService)->visible())->toBeNull();
});

test('acknowledgement is asked once per version of the text', function () {
    bannerSave(['acknowledge' => true]);
    $service = new LoginBannerService;

    expect($service->needsAcknowledgement(1))->toBeTrue();

    $this->travel(1)->seconds();
    $service->acknowledge(1);
    expect($service->needsAcknowledgement(1))->toBeFalse();

    // Same text, no force: still read.
    $this->travel(1)->seconds();
    bannerSave(['acknowledge' => true]);
    expect((new LoginBannerService)->needsAcknowledgement(1))->toBeFalse();

    // New text: read again.
    $this->travel(1)->seconds();
    bannerSave(['acknowledge' => true, 'text' => 'Nouvelle procédure de garde.']);
    expect((new LoginBannerService)->needsAcknowledgement(1))->toBeTrue();
});

test('forcing a new reading invalidates earlier acknowledgements', function () {
    bannerSave(['acknowledge' => true]);
    $this->travel(1)->seconds();
    (new LoginBannerService)->acknowledge(1);

    $this->travel(1)->seconds();
    bannerSave(['acknowledge' => true], force: true);

    expect((new LoginBannerService)->needsAcknowledgement(1))->toBeTrue();
});

test('no acknowledgement is asked when optional or when the banner is hidden', function () {
    bannerSave(['acknowledge' => false]);
    expect((new LoginBannerService)->needsAcknowledgement(1))->toBeFalse();

    bannerSave(['acknowledge' => true, 'active' => false]);
    expect((new LoginBannerService)->needsAcknowledgement(1))->toBeFalse();
});

test('the middleware sends unread members to the notice page, and lets the notice through', function () {
    bannerSave(['acknowledge' => true]);
    $middleware = app(RequireLoginBannerAcknowledgement::class);
    $next = fn () => response('ok');

    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => bannerUser());
    $request->setRouteResolver(fn () => Route::getRoutes()->match($request));
    expect($middleware->handle($request, $next)->headers->get('Location'))->toBe(route('account.notice'));

    $notice = Request::create('/account/notice');
    $notice->setUserResolver(fn () => bannerUser());
    $notice->setRouteResolver(fn () => Route::getRoutes()->match($notice));
    expect($middleware->handle($notice, $next)->getContent())->toBe('ok');
});

test('the admin form validates and saves the banner', function () {
    $this->actingAs(bannerUser())
        ->patch(route('admin.security.banner.save'), ['active' => '1', 'text' => '', 'level' => 'info'])
        ->assertSessionHasErrors('text');

    $this->actingAs(bannerUser())
        ->patch(route('admin.security.banner.save'), [
            'active' => '1', 'text' => 'Bienvenue', 'level' => 'info',
            'start' => '2026-11-02', 'end' => '2026-11-01',
        ])->assertSessionHasErrors('end');

    $this->actingAs(bannerUser())
        ->patch(route('admin.security.banner.save'), [
            'active' => '1', 'text' => 'Bienvenue', 'level' => 'info', 'acknowledge' => '1',
        ])->assertRedirect(route('admin.security', ['tab' => 'banner']));

    expect((new LoginBannerService)->settings())->toMatchArray([
        'active' => true, 'text' => 'Bienvenue', 'level' => 'info', 'acknowledge' => true,
    ]);
});
