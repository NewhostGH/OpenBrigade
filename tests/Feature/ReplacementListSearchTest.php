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
use App\Services\ListSearch\Lists\ReplacementList;
use App\Services\NavigationService;
use App\Services\SectionScopeService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * D2.4g: the Remplacements list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('remplacement', function ($t): void {
        $t->integer('R_ID')->primary();
        foreach (['E_CODE', 'EH_ID', 'REPLACED', 'SUBSTITUTE', 'ACCEPTED', 'APPROVED', 'REJECTED'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->dateTime('REQUEST_DATE')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('E_LIBELLE');
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
    });
    foreach ([
        ['P_ID' => 7, 'P_NOM' => 'MOI', 'P_PRENOM' => 'Test'],
        ['P_ID' => 8, 'P_NOM' => 'DURAND', 'P_PRENOM' => 'Paul'],
        ['P_ID' => 9, 'P_NOM' => 'MARTIN', 'P_PRENOM' => 'Lise'],
    ] as $row) {
        DB::table('pompier')->insert($row);
    }
    DB::table('evenement')->insert([['E_CODE' => 1, 'E_LIBELLE' => 'Garde du lundi'], ['E_CODE' => 2, 'E_LIBELLE' => 'Garde du mardi']]);
    foreach ([
        ['E_CODE' => 1, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-12-01'],
        ['E_CODE' => 2, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-12-02'],
    ] as $row) {
        DB::table('evenement_horaire')->insert($row);
    }
    foreach ([
        ['R_ID' => 1, 'E_CODE' => 1, 'EH_ID' => 0, 'REPLACED' => 7, 'SUBSTITUTE' => 8, 'APPROVED' => 1, 'REQUEST_DATE' => '2026-11-01 10:00:00'],
        ['R_ID' => 2, 'E_CODE' => 2, 'EH_ID' => 1, 'REPLACED' => 9, 'SUBSTITUTE' => 7, 'REQUEST_DATE' => '2026-11-02 10:00:00'],
    ] as $row) {
        DB::table('remplacement')->insert($row);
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
    $scope->shouldReceive('resolveScope')->andReturn([1]);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'remplacement', 'pompier', 'evenement', 'evenement_horaire'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and my replacements', function () {
    $this->get('/planning/replacements')->assertOk()->assertViewIs('replacement.index')
        ->assertSee('data-ob-ls="replacement"', false)
        ->assertSee('Garde du lundi')->assertSee('Garde du mardi')
        ->assertSee('Paul DURAND')->assertSee(__('replacement.status_approved'));
});

test('criteria narrow the list; « Concerne » mine by default', function () {
    $this->get('/planning/replacements?'.http_build_query(['c' => [['f' => 'remplace', 'o' => 'is', 'v' => 'MARTIN']]]))
        ->assertOk()->assertSee('Garde du mardi')->assertDontSee('Garde du lundi');
    $this->get('/planning/replacements?'.http_build_query(['c' => [['f' => 'concerne', 'o' => 'is', 'v' => 'mine'], ['f' => 'remplacant', 'o' => 'is', 'v' => 'DURAND']]]))
        ->assertOk()->assertSee('Garde du lundi')->assertDontSee('Garde du mardi');
});

test('the CSV export follows the sort and the shown columns', function () {
    $this->post(route('list-search.columns', 'replacement'), ['order' => ['activite', 'remplacant'], 'show' => ['activite', 'remplacant'], 'back' => '/planning/replacements']);

    $csv = $this->get('/planning/replacements/export/csv?sort=date&dir=asc')->assertOk()->streamedContent();

    expect(strpos($csv, 'lundi'))->toBeLessThan(strpos($csv, 'mardi'));
    expect($csv)->toContain('Paul DURAND')->and(str_contains($csv, 'Statut'))->toBeFalse();
});

test('mass actions go through the request rules', function () {
    Schema::table('evenement', fn ($t) => $t->integer('S_ID')->default(1));
    Schema::table('remplacement', fn ($t) => $t->integer('REQUEST_BY')->default(0));

    // R1 is already approved: no decision left on it.
    $this->post(route('list-search.bulk', 'replacement'), ['bulk' => 'update', 'ids' => [1], 'field' => 'decision', 'value' => ['decision' => 'reject'], 'back' => '/planning/replacements'])
        ->assertSessionHas('success', trans_choice('components.bulk_updated', 0, ['count' => 0]));

    $this->post(route('list-search.bulk', 'replacement'), ['bulk' => 'delete', 'ids' => [1, 2], 'back' => '/planning/replacements'])->assertRedirect('/planning/replacements');
    expect(DB::table('remplacement')->count())->toBe(0);
});

test('managers start on « Ma section », others on « Mine »', function () {
    expect((new ReplacementList)->defaultCriteria())
        ->toBe([['f' => 'concerne', 'o' => 'is', 'v' => 'section']]);

    /** @var User&MockInterface $plain */
    $plain = Mockery::mock(User::class)->makePartial();
    $plain->forceFill(['P_ID' => 7]);
    $plain->shouldReceive('hasPermission')->andReturn(false);
    $this->actingAs($plain);

    expect((new ReplacementList)->defaultCriteria())
        ->toBe([['f' => 'concerne', 'o' => 'is', 'v' => 'mine']]);
});

test('the status column shows rubber stamps', function () {
    $this->get('/planning/replacements?'.http_build_query(['c' => [['f' => 'concerne', 'o' => 'is', 'v' => 'mine']]]))
        ->assertOk()->assertSee('ob-stamp ob-stamp-ok', false)->assertSee('Validé');
});
