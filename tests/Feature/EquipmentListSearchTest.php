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
 * D2.4b: the Matériels list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('materiel', function ($t): void {
        $t->integer('MA_ID')->primary();
        foreach (['MA_MODELE', 'MA_NUMERO_SERIE', 'MA_INVENTAIRE', 'MA_LIEU_STOCKAGE', 'VP_ID'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['TM_ID', 'S_ID', 'MA_NB', 'MA_ANNEE'] as $c) {
            $t->integer($c)->nullable();
        }
        $t->date('MA_REV_DATE')->nullable();
    });
    Schema::create('type_materiel', function ($t): void {
        $t->integer('TM_ID');
        $t->string('TM_DESCRIPTION')->nullable();
        $t->string('TM_USAGE')->nullable();
    });
    Schema::create('vehicule_position', function ($t): void {
        $t->string('VP_ID');
        $t->string('VP_LIBELLE');
        $t->integer('VP_OPERATIONNEL');
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE')->nullable();
    });
    DB::table('type_materiel')->insert([['TM_ID' => 1, 'TM_DESCRIPTION' => 'Lampe'], ['TM_ID' => 2, 'TM_DESCRIPTION' => 'Tronçonneuse']]);
    DB::table('vehicule_position')->insert([['VP_ID' => 'OP', 'VP_LIBELLE' => 'opérationnel', 'VP_OPERATIONNEL' => 3]]);
    foreach ([
        ['MA_ID' => 1, 'TM_ID' => 1, 'MA_MODELE' => 'Petzl Duo', 'MA_NUMERO_SERIE' => 'SN-AAA', 'MA_LIEU_STOCKAGE' => 'Armoire', 'VP_ID' => 'OP', 'MA_NB' => 4],
        ['MA_ID' => 2, 'TM_ID' => 2, 'MA_MODELE' => 'Stihl MS', 'MA_NUMERO_SERIE' => 'SN-BBB', 'MA_LIEU_STOCKAGE' => 'Garage', 'VP_ID' => 'OP', 'MA_NB' => 1],
    ] as $row) {
        DB::table('materiel')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'materiel', 'type_materiel', 'vehicule_position', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and every item', function () {
    $this->get('/logistics/equipment')->assertOk()->assertViewIs('equipment.index')
        ->assertSee('data-ob-ls="equipment"', false)
        ->assertSee('Petzl Duo')->assertSee('Stihl MS');
});

test('criteria narrow the list', function () {
    $this->get('/logistics/equipment?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => '2']]]))
        ->assertOk()->assertSee('Stihl MS')->assertDontSee('Petzl Duo');
    $this->get('/logistics/equipment?'.http_build_query(['c' => [['f' => 'qte', 'o' => 'gt', 'v' => '2']]]))
        ->assertOk()->assertSee('Petzl Duo')->assertDontSee('Stihl MS');
});

test('the sort header order is the list search sort', function () {
    $html = $this->get('/logistics/equipment?order=serie&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'SN-BBB'))->toBeLessThan(strpos($html, 'SN-AAA'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'equipment'), ['order' => ['modele', 'lieu'], 'show' => ['modele', 'lieu'], 'back' => '/logistics/equipment']);

    $csv = $this->get('/logistics/equipment/export/csv?'.http_build_query(['c' => [['f' => 'lieu', 'o' => 'contains', 'v' => 'gar']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Modèle')->toContain('Stihl MS')->toContain('Garage');
    expect(str_contains($csv, 'Petzl'))->toBeFalse()->and(str_contains($csv, 'N° série'))->toBeFalse();
});

test('mass actions follow the item rules', function () {
    Schema::table('materiel', function ($t): void {
        $t->integer('MA_EXTERNE')->default(0);
        $t->dateTime('MA_ADDED')->nullable();
        $t->integer('MA_PARENT')->nullable();
    });
    Schema::table('type_materiel', function ($t): void {
        $t->integer('TM_LOT')->default(0);
        $t->string('TT_CODE')->nullable();
    });
    foreach (['evenement_materiel' => 'MA_ID', 'document' => 'M_ID', 'consommable' => 'MA_PARENT'] as $table => $col) {
        Schema::create($table, fn ($t) => $t->integer($col)->nullable());
    }

    $this->post(route('list-search.bulk', 'equipment'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'lieu', 'value' => ['lieu' => 'Remise'], 'back' => '/logistics/equipment'])
        ->assertRedirect('/logistics/equipment');
    expect(DB::table('materiel')->pluck('MA_LIEU_STOCKAGE')->unique()->all())->toBe(['Remise']);

    $this->post(route('list-search.bulk', 'equipment'), ['bulk' => 'delete', 'ids' => [1], 'back' => '/logistics/equipment']);
    expect(DB::table('materiel')->pluck('MA_ID')->all())->toBe([2]);

    foreach (['evenement_materiel', 'document', 'consommable'] as $table) {
        Schema::dropIfExists($table);
    }
});
