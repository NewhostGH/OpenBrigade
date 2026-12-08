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

use App\Http\Controllers\UiPreferenceController;
use App\Http\Middleware\ApplyFavoriteSection;
use App\Models\User;
use App\Services\ContextStore;
use App\Services\FeatureService;
use App\Services\NotificationSubscriptionService;
use App\Services\PermissionResolver;
use App\Services\PreferenceService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;

/*
 * "Mes préférences" (#111): stored values and defaults, favorite section
 * applied once per session, notification opt-outs.
 */

beforeEach(function () {
    Schema::create('personnel_preferences', function ($t): void {
        $t->increments('ID_AUTO');
        $t->integer('PP_ID');
        $t->integer('P_ID');
        $t->string('PP_VALUE', 30);
        $t->dateTime('PP_DATE')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->integer('P_SECTION')->default(1);
        $t->integer('P_FAVORITE_SECTION')->nullable();
    });
    Schema::create('notification_block', function ($t): void {
        $t->integer('P_ID');
        $t->integer('F_ID');
    });
    Schema::create('fonctionnalite', function ($t): void {
        $t->integer('F_ID')->primary();
        $t->string('F_LIBELLE');
        $t->integer('TF_ID');
        $t->string('F_DESCRIPTION')->default('');
    });
    DB::table('pompier')->insert(['P_ID' => 7, 'P_SECTION' => 1, 'P_FAVORITE_SECTION' => null]);
    DB::table('fonctionnalite')->insert([
        ['F_ID' => 21, 'F_LIBELLE' => 'Notifications activités', 'TF_ID' => 10],
        ['F_ID' => 32, 'F_LIBELLE' => 'Notifications personnel', 'TF_ID' => 10],
        ['F_ID' => 60, 'F_LIBELLE' => 'Notification Garde', 'TF_ID' => 10],
        ['F_ID' => 73, 'F_LIBELLE' => 'Valider Notes de frais', 'TF_ID' => 7],
        ['F_ID' => 48, 'F_LIBELLE' => 'Imprimer les diplômes', 'TF_ID' => 5],
        ['F_ID' => 5, 'F_LIBELLE' => 'Autre droit', 'TF_ID' => 1],
    ]);
});

afterEach(function () {
    foreach (['personnel_preferences', 'pompier', 'notification_block', 'fonctionnalite'] as $table) {
        Schema::dropIfExists($table);
    }
});

function prefsUser(int $id = 7, bool $permitted = true): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $id, 'P_SECTION' => 1, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn($permitted);
    $user->shouldReceive('hasPermissionInSection')->andReturn($permitted);

    return $user;
}

test('preferences fall back to defaults and save only known ids', function () {
    $prefs = new PreferenceService;

    expect($prefs->alphabeticalSections(7))->toBeFalse()
        ->and($prefs->activitiesCount(7))->toBe(20)
        ->and($prefs->showStats(7))->toBeTrue();

    $prefs->save(7, [PreferenceService::SECTION_ORDER => 'alphabetique', PreferenceService::SHOW_STATS => '0', 99 => 'x']);
    $prefs->save(7, [PreferenceService::ACTIVITIES_COUNT => '40']);

    $fresh = new PreferenceService;
    expect($fresh->alphabeticalSections(7))->toBeTrue()
        ->and($fresh->activitiesCount(7))->toBe(40)
        ->and($fresh->showStats(7))->toBeFalse()
        ->and(DB::table('personnel_preferences')->where('P_ID', 7)->count())->toBe(3);
});

test('the favorite section is stored on the member', function () {
    $prefs = new PreferenceService;
    $prefs->saveFavoriteSection(7, 12);
    expect($prefs->favoriteSection(7))->toBe(12);

    $prefs->saveFavoriteSection(7, null);
    expect($prefs->favoriteSection(7))->toBeNull();
});

test('the favorite section is selected once per session when allowed', function () {
    DB::table('pompier')->where('P_ID', 7)->update(['P_FAVORITE_SECTION' => 12]);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('canChoose')->with(12)->andReturn(true);
    $middleware = new ApplyFavoriteSection(new PreferenceService, $scope, new ContextStore);

    $request = Request::create('/dashboard');
    $request->setLaravelSession($session = app('session.store'));
    $request->setUserResolver(fn () => prefsUser());

    $middleware->handle($request, fn () => response('ok'));
    expect((new ContextStore)->get(ContextStore::SECTION))->toBe(12);

    // The member switches back to all sections: not overridden again.
    (new ContextStore)->forget(ContextStore::SECTION);
    $middleware->handle($request, fn () => response('ok'));
    expect((new ContextStore)->has(ContextStore::SECTION))->toBeFalse();
});

test('a favorite the member can no longer choose is ignored', function () {
    DB::table('pompier')->where('P_ID', 7)->update(['P_FAVORITE_SECTION' => 12]);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('canChoose')->with(12)->andReturn(false);

    $request = Request::create('/dashboard');
    $request->setLaravelSession($session = app('session.store'));
    $request->setUserResolver(fn () => prefsUser());

    (new ApplyFavoriteSection(new PreferenceService, $scope, new ContextStore))->handle($request, fn () => response('ok'));
    expect((new ContextStore)->has(ContextStore::SECTION))->toBeFalse();
});

test('notification types list the notification family and validation rights', function () {
    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->with('gardes')->andReturn(false);
    $permissions = Mockery::mock(PermissionResolver::class);
    $permissions->shouldReceive('allows')->andReturnUsing(fn ($u, int $fid) => $fid !== 32);
    $service = new NotificationSubscriptionService($features, $permissions);

    $types = collect($service->typesFor(prefsUser(), prefsUser(1, permitted: false)));

    // 60 needs the roster, 48 needs the diploma right at the root, 5 is not a notification.
    expect($types->pluck('id')->sort()->values()->all())->toBe([21, 32, 73])
        ->and($types->firstWhere('id', 32)['allowed'])->toBeFalse()
        ->and($types->firstWhere('id', 21)['subscribed'])->toBeTrue();
});

test('unticked types are blocked, others untouched', function () {
    DB::table('notification_block')->insert(['P_ID' => 7, 'F_ID' => 99]);
    $service = app(NotificationSubscriptionService::class);

    $service->save(7, offered: [21, 73], subscribed: [73]);
    expect($service->wants(7, 21))->toBeFalse()
        ->and($service->wants(7, 73))->toBeTrue()
        ->and($service->wants(7, 99))->toBeFalse(); // not offered on this form: kept

    $service->save(7, offered: [21, 73], subscribed: [21, 73]);
    expect($service->wants(7, 21))->toBeTrue();
});

test('the dashboard customize mode saves the statistics bar and activity count', function () {
    Schema::create('ob_dashboard_layout', function ($t): void {
        $t->increments('id');
        $t->integer('P_ID');
        $t->string('widget_key');
        $t->integer('col');
        $t->integer('position');
        $t->boolean('visible');
    });

    $this->actingAs(prefsUser())
        ->postJson(route('dashboard.layout.save'), ['layout' => [], 'show_stats' => 0, 'activities_count' => '40'])
        ->assertOk();
    expect((new PreferenceService)->showStats(7))->toBeFalse()
        ->and((new PreferenceService)->activitiesCount(7))->toBe(40);

    $this->postJson(route('dashboard.layout.save'), ['layout' => [], 'activities_count' => 'all'])->assertOk();
    expect((new PreferenceService)->activitiesCount(7))->toBe(PreferenceService::ALL_ITEMS);
    $this->postJson(route('dashboard.layout.save'), ['layout' => [], 'activities_count' => '40'])->assertOk();
    $this->postJson(route('dashboard.layout.save'), ['layout' => [], 'activities_count' => '7'])->assertOk();
    expect((new PreferenceService)->showStats(7))->toBeFalse() // absent: unchanged
        ->and((new PreferenceService)->activitiesCount(7))->toBe(40); // not offered: ignored

    Schema::dropIfExists('ob_dashboard_layout');
});

test('the theme and sidebar rail are saved from the shell and read back', function () {
    $prefs = new PreferenceService;
    app()->instance(PreferenceService::class, $prefs);
    expect($prefs->theme(7))->toBe('auto')->and($prefs->sidebarRail(7))->toBeFalse();

    $controller = app(UiPreferenceController::class);
    $request = Request::create('/preferences/ui', 'POST', ['theme' => 'nuit', 'rail' => true]);
    $request->setUserResolver(fn () => prefsUser());
    $data = $controller->update($request, $prefs)->getData(true);

    expect($data)->toBe(['theme' => 'nuit', 'rail' => true])
        ->and($prefs->theme(7))->toBe('nuit')
        ->and($prefs->sidebarRail(7))->toBeTrue();

    $request = Request::create('/preferences/ui', 'POST', ['rail' => false]);
    $request->setUserResolver(fn () => prefsUser());
    expect($controller->update($request, $prefs)->getData(true))->toBe(['theme' => 'nuit', 'rail' => false]);
});

test('an unknown theme is refused', function () {
    $request = Request::create('/preferences/ui', 'POST', ['theme' => 'rose']);
    $request->setUserResolver(fn () => prefsUser());

    app(UiPreferenceController::class)->update($request, new PreferenceService);
})->throws(ValidationException::class);
