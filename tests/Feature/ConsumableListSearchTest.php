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
 * D2.4c: the Consommables list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('consommable', function ($t): void {
        $t->integer('C_ID')->primary();
        foreach (['C_DESCRIPTION', 'C_LIEU_STOCKAGE'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['TC_ID', 'S_ID', 'C_NOMBRE', 'C_MINIMUM'] as $c) {
            $t->integer($c)->nullable();
        }
        $t->date('C_DATE_PEREMPTION')->nullable();
    });
    Schema::create('type_consommable', function ($t): void {
        $t->integer('TC_ID');
        $t->string('TC_DESCRIPTION')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE')->nullable();
    });
    DB::table('type_consommable')->insert([['TC_ID' => 1, 'TC_DESCRIPTION' => 'Pansement'], ['TC_ID' => 2, 'TC_DESCRIPTION' => 'Gants']]);
    foreach ([
        ['C_ID' => 1, 'TC_ID' => 1, 'C_DESCRIPTION' => 'Compresses stériles', 'C_NOMBRE' => 2, 'C_MINIMUM' => 10, 'C_LIEU_STOCKAGE' => 'Sac PSE'],
        ['C_ID' => 2, 'TC_ID' => 2, 'C_DESCRIPTION' => 'Gants nitrile', 'C_NOMBRE' => 50, 'C_MINIMUM' => 10, 'C_LIEU_STOCKAGE' => 'Réserve',
            'C_DATE_PEREMPTION' => now()->addYears(2)->toDateString()],
    ] as $row) {
        DB::table('consommable')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'consommable', 'type_consommable', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search, every item and its status', function () {
    $this->get('/logistics/consumables')->assertOk()->assertViewIs('consumable.index')
        ->assertSee('data-ob-ls="consumable"', false)
        ->assertSee('Compresses stériles')->assertSee('Gants nitrile')
        ->assertSee(__('consumable.status_low'));
});

test('the quantity column draws a level gauge, low when the stock is at or under the threshold', function () {
    $html = $this->get('/logistics/consumables')->assertOk()->getContent();

    expect($html)->toContain('class="ob-level is-low" style="--level: 10%"')
        ->toContain('class="ob-level" style="--level: 100%"');
});

test('criteria narrow the list, « En alerte » included', function () {
    $this->get('/logistics/consumables?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => '2']]]))
        ->assertOk()->assertSee('Gants nitrile')->assertDontSee('Compresses stériles');
    $this->get('/logistics/consumables?'.http_build_query(['c' => [['f' => 'alerte', 'o' => 'is', 'v' => '1']]]))
        ->assertOk()->assertSee('Compresses stériles')->assertDontSee('Gants nitrile');
    $this->get('/logistics/consumables?'.http_build_query(['c' => [['f' => 'alerte', 'o' => 'is', 'v' => '0']]]))
        ->assertOk()->assertSee('Gants nitrile')->assertDontSee('Compresses stériles');
});

test('the sort header order is the list search sort', function () {
    $html = $this->get('/logistics/consumables?order=qte_min&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'Gants nitrile'))->toBeLessThan(strpos($html, 'Compresses stériles'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'consumable'), ['order' => ['description', 'statut'], 'show' => ['description', 'statut'], 'back' => '/logistics/consumables']);

    $csv = $this->get('/logistics/consumables/export/csv?'.http_build_query(['c' => [['f' => 'alerte', 'o' => 'is', 'v' => '1']]]))->assertOk()->streamedContent();

    expect($csv)->toContain('Description')->toContain('Compresses')->toContain(__('consumable.status_low'));
    expect(str_contains($csv, 'nitrile'))->toBeFalse()->and(str_contains($csv, 'Lieu'))->toBeFalse();
});

test('mass actions: modify a field, delete keeping the movements', function () {
    Schema::table('type_consommable', fn ($t) => $t->integer('TC_PEREMPTION')->default(0));
    Schema::create('evenement_consommable', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('C_ID');
    });
    DB::table('evenement_consommable')->insert(['E_CODE' => 5, 'C_ID' => 1]);

    $this->post(route('list-search.bulk', 'consumable'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'minimum', 'value' => ['minimum' => '5'], 'back' => '/logistics/consumables']);
    expect(DB::table('consommable')->pluck('C_MINIMUM')->unique()->all())->toEqual([5]);

    $this->post(route('list-search.bulk', 'consumable'), ['bulk' => 'delete', 'ids' => [1], 'back' => '/logistics/consumables']);
    expect(DB::table('consommable')->pluck('C_ID')->all())->toBe([2])
        ->and(DB::table('evenement_consommable')->value('C_ID'))->toEqual(0);

    Schema::dropIfExists('evenement_consommable');
});
