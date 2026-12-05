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
 * Notes de frais list on the list search: criteria, visible notes only,
 * exports that follow the search.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('note_de_frais', function ($t): void {
        $t->increments('NF_ID');
        foreach (['NF_CODE1', 'NF_CODE2', 'NF_CODE3', 'P_ID', 'S_ID', 'NF_DON'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->dateTime('NF_CREATE_DATE')->nullable();
        $t->float('TOTAL_AMOUNT')->default(0);
        $t->string('FS_CODE', 5)->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE');
    });
    DB::table('section')->insert([['S_ID' => 1, 'S_CODE' => 'VALENCE'], ['S_ID' => 2, 'S_CODE' => 'LYON']]);
    DB::table('pompier')->insert([
        ['P_ID' => 7, 'P_NOM' => 'MOI', 'P_PRENOM' => 'Test'],
        ['P_ID' => 8, 'P_NOM' => 'DURAND', 'P_PRENOM' => 'Paul'],
    ]);
    DB::table('note_de_frais')->insert([
        ['NF_ID' => 1, 'NF_CODE1' => 2026, 'NF_CODE2' => 11, 'NF_CODE3' => 1, 'P_ID' => 7, 'S_ID' => 1, 'FS_CODE' => 'REMB', 'TOTAL_AMOUNT' => 12.5, 'NF_CREATE_DATE' => '2026-11-01 10:00:00'],
        ['NF_ID' => 2, 'NF_CODE1' => 2026, 'NF_CODE2' => 11, 'NF_CODE3' => 2, 'P_ID' => 8, 'S_ID' => 1, 'FS_CODE' => 'CRE', 'TOTAL_AMOUNT' => 80, 'NF_CREATE_DATE' => '2026-11-02 10:00:00'],
        ['NF_ID' => 3, 'NF_CODE1' => 2026, 'NF_CODE2' => 11, 'NF_CODE3' => 3, 'P_ID' => 8, 'S_ID' => 2, 'FS_CODE' => 'CRE', 'TOTAL_AMOUNT' => 99, 'NF_CREATE_DATE' => '2026-11-03 10:00:00'],
    ]);
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class, GateFeatureRoutes::class]);

    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->andReturn(false);
    app()->instance(FeatureService::class, $features);
    $scope = Mockery::mock(SectionScopeService::class)->makePartial();
    $scope->shouldReceive('options')->andReturn([]);
    $scope->shouldReceive('visibleSectionIds')->andReturn(null);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn(null);
    $scope->shouldReceive('resolveScope')->andReturn(null);
    app()->instance(SectionScopeService::class, $scope);

    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 7, 'P_NOM' => 'Test', 'P_PRENOM' => 'User', 'P_SECTION' => 1, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);
    // Rights only in the section 1.
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn ($f, $s) => (int) $s === 1);
    $this->actingAs($user);
});

afterEach(function () {
    foreach (['ob_list_columns', 'ob_saved_search', 'note_de_frais', 'pompier', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows stamps and only the notes the member may see', function () {
    $this->get('/personnel/expenses')->assertOk()->assertViewIs('expense.list')
        ->assertSee('data-ob-ls="expense"', false)
        ->assertSee('2026 / 11 / 001')->assertSee('2026 / 11 / 002')->assertDontSee('2026 / 11 / 003')
        ->assertSee('ob-stamp ob-stamp-ok', false);
});

test('a criterion narrows the list', function () {
    $this->get('/personnel/expenses?'.http_build_query(['c' => [['f' => 'statut', 'o' => 'is', 'v' => 'REMB']]]))
        ->assertOk()->assertSee('2026 / 11 / 001')->assertDontSee('2026 / 11 / 002');
    $this->get('/personnel/expenses?status=CRE')->assertOk()->assertSee('2026 / 11 / 002')->assertDontSee('2026 / 11 / 001');
});

test('the CSV export follows the sort and stays within the visible notes', function () {
    $csv = $this->get('/personnel/expenses/list-export/csv?sort=montant&dir=desc')->assertOk()->streamedContent();

    expect(strpos($csv, '80'))->toBeLessThan(strpos($csv, '12'));
    expect(str_contains($csv, 'DURAND'))->toBeTrue()->and(str_contains($csv, '99'))->toBeFalse();
});
