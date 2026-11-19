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
use App\Services\FeatureService;
use App\Services\NavigationService;
use App\Services\OrganisationSetupService;
use App\Services\SectionScopeService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * D2.4m: the Astreintes list follows the list search; its exports too.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('astreinte', function ($t): void {
        $t->integer('AS_ID')->primary();
        $t->integer('S_ID')->default(1);
        $t->integer('P_ID');
        $t->integer('GP_ID')->default(0);
        $t->dateTime('AS_DEBUT');
        $t->dateTime('AS_FIN');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
    });
    Schema::create('ob_group', function ($t): void {
        $t->integer('id');
        $t->string('kind');
        $t->string('name');
    });
    Schema::create('groupe', function ($t): void {
        $t->integer('GP_ID');
        $t->string('GP_DESCRIPTION');
    });
    DB::table('pompier')->insert([['P_ID' => 1, 'P_NOM' => 'ALBERT', 'P_PRENOM' => 'Anne'], ['P_ID' => 2, 'P_NOM' => 'BERNARD', 'P_PRENOM' => 'Bruno']]);
    DB::table('ob_group')->insert(['id' => 30, 'kind' => 'role', 'name' => 'Chef de colonne']);
    foreach ([
        ['AS_ID' => 1, 'P_ID' => 1, 'GP_ID' => 30, 'AS_DEBUT' => '2026-11-03 08:00:00', 'AS_FIN' => '2026-11-04 08:00:00'],
        ['AS_ID' => 2, 'P_ID' => 2, 'GP_ID' => 30, 'AS_DEBUT' => '2026-11-10 08:00:00', 'AS_FIN' => '2026-11-11 08:00:00'],
        ['AS_ID' => 3, 'P_ID' => 2, 'GP_ID' => 30, 'AS_DEBUT' => '2026-12-01 08:00:00', 'AS_FIN' => '2026-12-02 08:00:00'],
    ] as $row) {
        DB::table('astreinte')->insert($row);
    }

    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);

    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->andReturn(false);
    app()->instance(FeatureService::class, $features);

    $scope = Mockery::mock(SectionScopeService::class)->makePartial();
    $scope->shouldReceive('apply')->andReturnUsing(fn ($q) => $q);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn([1]);
    $scope->shouldReceive('options')->andReturn([]);
    $scope->shouldReceive('sectionFilter')->andReturn(null);
    app()->instance(SectionScopeService::class, $scope);

    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 7, 'P_NOM' => 'Test', 'P_PRENOM' => 'User', 'P_SECTION' => 1, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);
    $this->actingAs($user);
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class, GateFeatureRoutes::class]);
});

afterEach(function () {
    foreach (['ob_list_columns', 'ob_saved_search', 'astreinte', 'pompier', 'ob_group', 'groupe'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the CSV export keeps the month, follows the search, the sort and the shown columns', function () {
    $this->post(route('list-search.columns', 'on_call'), ['order' => ['personnel', 'role'], 'show' => ['personnel', 'role'], 'back' => '/operations/duty/monthly']);

    $csv = $this->get('/operations/duty/monthly/export/csv?'.http_build_query(['month' => 11, 'year' => 2026, 'sort' => 'debut', 'dir' => 'desc']))
        ->assertOk()->streamedContent();
    expect(strpos($csv, 'BERNARD'))->toBeLessThan(strpos($csv, 'ALBERT'));
    expect($csv)->toContain('Chef de colonne')->and(substr_count($csv, 'BERNARD'))->toBe(1)
        ->and(str_contains($csv, 'Début'))->toBeFalse();

    $csv = $this->get('/operations/duty/monthly/export/csv?'.http_build_query(['month' => 11, 'year' => 2026, 'c' => [['f' => 'personnel', 'o' => 'is', 'v' => 'ALBERT']]]))
        ->assertOk()->streamedContent();
    expect($csv)->toContain('ALBERT')->and(str_contains($csv, 'BERNARD'))->toBeFalse();
});

test('mass actions: change the role, delete', function () {
    Schema::table('ob_group', function ($t): void {
        $t->string('org_type')->nullable();
        $t->integer('ordering')->default(0);
    });
    $setup = Mockery::mock(OrganisationSetupService::class)->makePartial();
    $setup->shouldReceive('isCompleted')->andReturn(true);
    $setup->shouldReceive('activeRoleOrgTypes')->andReturn([null]);
    app()->instance(OrganisationSetupService::class, $setup);
    DB::table('ob_group')->insert(['id' => 31, 'kind' => 'role', 'name' => 'Officier']);

    $this->post(route('list-search.bulk', 'on_call'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'role', 'value' => ['role' => '31'], 'back' => '/operations/duty/monthly'])
        ->assertSessionHasNoErrors()->assertSessionHas('success', trans_choice('components.bulk_updated', 2, ['count' => 2]));
    expect(DB::table('astreinte')->whereIn('AS_ID', [1, 2])->pluck('GP_ID')->unique()->all())->toEqual([31]);

    $this->post(route('list-search.bulk', 'on_call'), ['bulk' => 'delete', 'ids' => [3], 'back' => '/operations/duty/monthly']);
    expect(DB::table('astreinte')->pluck('AS_ID')->all())->toBe([1, 2]);
});
