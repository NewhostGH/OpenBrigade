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
 * D2.4h: the Absences list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('indisponibilite', function ($t): void {
        $t->integer('I_CODE')->primary();
        $t->integer('P_ID');
        $t->string('TI_CODE');
        $t->date('I_DEBUT');
        $t->date('I_FIN')->nullable();
        $t->integer('I_ACCEPT')->nullable();
        $t->string('I_STATUS')->default('ATT');
        $t->string('I_COMMENT')->nullable();
        $t->integer('I_JOUR_COMPLET')->default(1);
        $t->dateTime('I_CANCEL')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('type_indisponibilite', function ($t): void {
        $t->string('TI_CODE');
        $t->string('TI_LIBELLE');
        $t->integer('TI_FLAG')->default(0);
    });
    DB::table('pompier')->insert([['P_ID' => 7, 'P_NOM' => 'MOI', 'P_PRENOM' => 'Test'], ['P_ID' => 8, 'P_NOM' => 'DURAND', 'P_PRENOM' => 'Paul']]);
    DB::table('type_indisponibilite')->insert([['TI_CODE' => 'CP', 'TI_LIBELLE' => 'Congés payés'], ['TI_CODE' => 'MAL', 'TI_LIBELLE' => 'Maladie']]);
    $soon = now()->addDays(5)->toDateString();
    foreach ([
        ['I_CODE' => 1, 'P_ID' => 7, 'TI_CODE' => 'CP', 'I_DEBUT' => $soon, 'I_FIN' => $soon, 'I_STATUS' => 'ATT', 'I_COMMENT' => 'Vacances'],
        ['I_CODE' => 2, 'P_ID' => 8, 'TI_CODE' => 'MAL', 'I_DEBUT' => $soon, 'I_FIN' => $soon, 'I_STATUS' => 'VAL', 'I_COMMENT' => 'Grippe'],
    ] as $row) {
        DB::table('indisponibilite')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'indisponibilite', 'pompier', 'type_indisponibilite'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search, the pending absences and their actions', function () {
    $this->get('/planning/absences')->assertOk()->assertViewIs('unavailability.index')
        ->assertSee('data-ob-ls="unavailability"', false)
        ->assertSee('Test MOI')->assertDontSee('Paul DURAND')
        ->assertSee(__('unavailability.state_pending'));
});

test('criteria narrow the list; « Ma section » and « En attente » by default', function () {
    $this->get('/planning/absences?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => 'MAL']]]))
        ->assertOk()->assertSee('Paul DURAND')->assertDontSee('Test MOI');
    $this->get('/planning/absences?'.http_build_query(['c' => [['f' => 'concerne', 'o' => 'is', 'v' => 'mine']]]))
        ->assertOk()->assertSee('Test MOI')->assertDontSee('Paul DURAND');
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'unavailability'), ['order' => ['personnel', 'commentaire'], 'show' => ['personnel', 'commentaire'], 'back' => '/planning/absences']);

    $csv = $this->get('/planning/absences/export/csv?'.http_build_query(['c' => [['f' => 'commentaire', 'o' => 'contains', 'v' => 'grip']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Paul DURAND')->toContain('Grippe');
    expect(str_contains($csv, 'Vacances'))->toBeFalse()->and(str_contains($csv, 'Statut'))->toBeFalse();
});

test('with no criteria the list stays within the visible sections', function () {
    DB::table('pompier')->insert(['P_ID' => 9, 'P_NOM' => 'AILLEURS', 'P_PRENOM' => 'Zoé', 'P_SECTION' => 2]);
    DB::table('indisponibilite')->insert(['I_CODE' => 3, 'P_ID' => 9, 'TI_CODE' => 'CP', 'I_DEBUT' => now()->addDay()->toDateString(),
        'I_FIN' => now()->addDay()->toDateString(), 'I_STATUS' => 'ATT']);

    $this->get('/planning/absences?cs=1')->assertOk()
        ->assertSee('Test MOI')->assertSee('Paul DURAND')->assertDontSee('AILLEURS');
});

test('mass actions: refuse others’ absences only, cancel keeps them as « Annulée »', function () {
    Schema::table('indisponibilite', fn ($t) => $t->integer('I_STATUS_BY')->nullable());

    // I_CODE 1 is the user's own (P_ID 7): never decided by themselves.
    $this->post(route('list-search.bulk', 'unavailability'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'decision', 'value' => ['decision' => 'reject'], 'back' => '/planning/absences'])
        ->assertSessionHas('success', trans_choice('components.bulk_updated', 1, ['count' => 1]));
    expect(DB::table('indisponibilite')->orderBy('I_CODE')->pluck('I_STATUS')->all())->toBe(['ATT', 'REF']);

    $this->post(route('list-search.bulk', 'unavailability'), ['bulk' => 'delete', 'ids' => [1], 'back' => '/planning/absences'])
        ->assertSessionHas('success', trans_choice('unavailability.bulk_cancel_done', 1, ['count' => 1]));
    expect(DB::table('indisponibilite')->where('I_CODE', 1)->value('I_STATUS'))->toBe('ANN')
        ->and(DB::table('indisponibilite')->count())->toBe(2);
});
