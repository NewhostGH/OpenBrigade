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
use App\Services\SectionScopeService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * D2.4i: the Clients list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('company', function ($t): void {
        $t->integer('C_ID')->primary();
        foreach (['C_NAME', 'C_EMAIL', 'C_PHONE', 'C_CONTACT_NAME', 'C_CITY', 'C_ZIP_CODE', 'TC_CODE'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('S_ID')->default(1);
    });
    Schema::create('type_company', function ($t): void {
        $t->string('TC_CODE');
        $t->string('TC_LIBELLE');
    });
    DB::table('type_company')->insert([['TC_CODE' => 'MAI', 'TC_LIBELLE' => 'Mairie'], ['TC_CODE' => 'ASS', 'TC_LIBELLE' => 'Association']]);
    foreach ([
        ['C_ID' => 1, 'C_NAME' => 'Mairie de Lyon', 'TC_CODE' => 'MAI', 'C_CITY' => 'Lyon', 'C_CONTACT_NAME' => 'M. Durand'],
        ['C_ID' => 2, 'C_NAME' => 'Club de foot', 'TC_CODE' => 'ASS', 'C_CITY' => 'Bron', 'C_CONTACT_NAME' => 'Mme Petit'],
        ['C_ID' => 3, 'C_NAME' => 'Autre section', 'TC_CODE' => 'ASS', 'C_CITY' => 'Paris', 'S_ID' => 2],
    ] as $row) {
        DB::table('company')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'company', 'type_company'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and the section clients', function () {
    $this->get('/clients/companies')->assertOk()->assertViewIs('company.index')
        ->assertSee('data-ob-ls="company"', false)
        ->assertSee('Mairie de Lyon')->assertSee('Club de foot')->assertDontSee('Autre section');
});

test('criteria narrow the list', function () {
    $this->get('/clients/companies?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => 'ASS']]]))
        ->assertOk()->assertSee('Club de foot')->assertDontSee('Mairie de Lyon');
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'company'), ['order' => ['nom', 'contact'], 'show' => ['nom', 'contact'], 'back' => '/clients/companies']);

    $csv = $this->get('/clients/companies/export/csv?'.http_build_query(['c' => [['f' => 'contact', 'o' => 'contains', 'v' => 'durand']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Mairie de Lyon')->toContain('M. Durand');
    expect(str_contains($csv, 'Club'))->toBeFalse()->and(str_contains($csv, 'Ville'))->toBeFalse();
});

test('mass actions: modify a field, delete detaches members and activities', function () {
    Schema::table('company', fn ($t) => $t->integer('C_PARENT')->nullable());
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->integer('C_ID')->default(0)]);
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('C_ID')->nullable()]);
    Schema::create('company_role', fn ($t) => $t->integer('C_ID'));
    DB::table('pompier')->insert(['P_ID' => 5, 'C_ID' => 2]);

    $this->post(route('list-search.bulk', 'company'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'ville', 'value' => ['ville' => 'Vienne'], 'back' => '/clients/companies']);
    expect(DB::table('company')->whereIn('C_ID', [1, 2])->pluck('C_CITY')->unique()->all())->toBe(['Vienne']);

    $this->post(route('list-search.bulk', 'company'), ['bulk' => 'delete', 'ids' => [2], 'back' => '/clients/companies']);
    expect(DB::table('company')->pluck('C_ID')->all())->toBe([1, 3])
        ->and(DB::table('pompier')->value('C_ID'))->toEqual(0);

    foreach (['pompier', 'evenement', 'company_role'] as $t) {
        Schema::dropIfExists($t);
    }
});
