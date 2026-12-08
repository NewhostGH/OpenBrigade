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
 * D2.4l: the Cotisations sheet runs on the list search; a save keeps the search.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        foreach (['P_NOM', 'P_PRENOM', 'P_STATUT'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['P_SECTION', 'TP_ID', 'P_OLD_MEMBER', 'SUSPENDU'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->date('P_DATE_ENGAGEMENT')->nullable();
        $t->date('P_FIN')->nullable();
    });
    Schema::create('personnel_cotisation', function ($t): void {
        $t->increments('PC_ID');
        $t->integer('P_ID');
        $t->integer('ANNEE');
        $t->string('PERIODE_CODE');
        $t->date('PC_DATE')->nullable();
        $t->decimal('MONTANT')->nullable();
        $t->integer('TP_ID')->default(0);
        $t->string('COMMENTAIRE')->nullable();
        $t->integer('REMBOURSEMENT')->default(0);
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE');
    });
    Schema::create('type_paiement', function ($t): void {
        $t->integer('TP_ID');
        $t->string('TP_DESCRIPTION');
    });
    Schema::create('periode', function ($t): void {
        $t->string('P_CODE');
        $t->string('P_DESCRIPTION');
        $t->integer('P_ORDER')->default(0);
        $t->string('P_DATE')->nullable();
    });
    DB::table('section')->insert(['S_ID' => 1, 'S_CODE' => 'UL']);
    DB::table('type_paiement')->insert(['TP_ID' => 1, 'TP_DESCRIPTION' => 'Chèque']);
    DB::table('periode')->insert(['P_CODE' => 'A', 'P_DESCRIPTION' => 'année']);
    foreach ([
        ['P_ID' => 1, 'P_NOM' => 'ALBERT', 'P_PRENOM' => 'anne', 'P_STATUT' => 'BEN', 'P_SECTION' => 1, 'TP_ID' => 1],
        ['P_ID' => 2, 'P_NOM' => 'BERNARD', 'P_PRENOM' => 'bruno', 'P_STATUT' => 'SAL', 'P_SECTION' => 1, 'TP_ID' => 1],
    ] as $row) {
        DB::table('pompier')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'pompier', 'personnel_cotisation', 'section', 'type_paiement', 'periode'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the sheet shows the list search and every member', function () {
    $this->get('/personnel/dues')->assertOk()->assertViewIs('dues.index')
        ->assertSee('data-ob-ls="dues"', false)
        ->assertSee('ALBERT')->assertSee('BERNARD');
});

test('criteria narrow the sheet and hidden member columns drop out, payment inputs stay', function () {
    $this->post(route('list-search.columns', 'dues'), ['order' => ['name'], 'show' => ['name'], 'back' => '/personnel/dues']);

    $this->get('/personnel/dues?'.http_build_query(['c' => [['f' => 'statut', 'o' => 'is', 'v' => 'SAL']]]))
        ->assertOk()->assertSee('BERNARD')->assertDontSee('ALBERT')
        ->assertSee('name="montant[2]"', false)
        ->assertSee('<input type="hidden" name="c[0][f]" value="statut">', false);
});

test('a change is saved live, with the member’s mode, and a mode change sticks', function () {
    DB::table('type_paiement')->insert(['TP_ID' => 2, 'TP_DESCRIPTION' => 'Virement']);

    $this->postJson(route('dues.rows'), ['year' => 2026, 'periode' => 'A', 'rows' => [['pid' => 2, 'paid' => true, 'montant' => 30, 'date' => '2026-03-04', 'comment' => 'x']]])
        ->assertOk()->assertJsonPath('saved.0.paid', true);
    $row = DB::table('personnel_cotisation')->where('P_ID', 2)->first();
    expect($row?->MONTANT)->toEqual(30)->and($row?->TP_ID)->toEqual(1)->and($row?->PC_DATE)->toBe('2026-03-04');

    $this->postJson(route('dues.rows'), ['year' => 2026, 'periode' => 'A', 'rows' => [['pid' => 2, 'paid' => true, 'montant' => 30, 'mode' => 2]]])->assertOk();
    expect(DB::table('pompier')->where('P_ID', 2)->value('TP_ID'))->toEqual(2)
        ->and(DB::table('personnel_cotisation')->where('P_ID', 2)->count())->toBe(1);

    $this->postJson(route('dues.rows'), ['year' => 2026, 'periode' => 'A', 'rows' => [['pid' => 2, 'paid' => false]]])->assertOk();
    expect(DB::table('personnel_cotisation')->where('P_ID', 2)->count())->toBe(0);
});

test('the sheet exports to CSV and has the per-page choice', function () {
    $this->get(route('dues.export.csv'))->assertOk();
    expect(route('dues.export.pdf'))->toContain('/personnel/dues/export/pdf');
    $this->get('/personnel/dues')->assertOk()->assertSee('name="perPage"', false)->assertSee('data-dues-mode', false);
});

test('archived members are a criterion, hidden by default', function () {
    DB::table('pompier')->insert(['P_ID' => 3, 'P_NOM' => 'CARON', 'P_PRENOM' => 'c', 'P_STATUT' => 'BEN', 'P_SECTION' => 1, 'TP_ID' => 1, 'P_OLD_MEMBER' => 1]);

    $this->get('/personnel/dues')->assertOk()->assertSee('ALBERT')->assertDontSee('CARON');
    $this->get('/personnel/dues?'.http_build_query(['c' => [['f' => 'archive', 'o' => 'is', 'v' => '1']]]))
        ->assertOk()->assertSee('CARON')->assertDontSee('ALBERT');
    $this->get('/personnel/dues?'.http_build_query(['c' => [['f' => 'paye', 'o' => 'is', 'v' => '1']]]))
        ->assertOk()->assertDontSee('ALBERT');
});

test('mass actions: set the payment mode, clear the period’s payment', function () {
    DB::table('type_paiement')->insert(['TP_ID' => 2, 'TP_DESCRIPTION' => 'Virement']);
    DB::table('personnel_cotisation')->insert([
        ['P_ID' => 1, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-02-01', 'MONTANT' => 30],
        ['P_ID' => 1, 'ANNEE' => 2025, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2025-02-01', 'MONTANT' => 30],
    ]);

    $this->get('/personnel/dues')->assertOk()->assertSee('name="ids[]" form="cotisationsTable_form" value="1"', false);

    $this->post(route('list-search.bulk', 'dues'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'mode', 'value' => ['mode' => '2'], 'back' => '/personnel/dues']);
    expect(DB::table('pompier')->pluck('TP_ID')->unique()->all())->toEqual([2]);

    $this->post(route('list-search.bulk', 'dues'), ['bulk' => 'delete', 'ids' => [1], 'year' => 2026, 'periode' => 'A', 'back' => '/personnel/dues']);
    expect(DB::table('personnel_cotisation')->pluck('ANNEE')->all())->toEqual([2025]);
});
