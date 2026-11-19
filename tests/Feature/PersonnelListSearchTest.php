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
 * D2.4d: the Personnel list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        foreach (['P_PHOTO', 'P_CODE', 'P_PRENOM', 'P_NOM', 'P_STATUT', 'P_GRADE', 'P_EMAIL', 'P_PHONE', 'P_PHONE2', 'P_CIVILITE',
            'P_CITY', 'P_ADDRESS', 'P_ZIP_CODE', 'P_PROFESSION', 'P_SEXE', 'P_LICENCE'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['P_SECTION', 'P_OLD_MEMBER', 'GP_ID'] as $c) {
            $t->integer($c)->default(0);
        }
        foreach (['P_BIRTHDATE', 'P_DATE_ENGAGEMENT', 'P_FIN', 'P_LICENCE_EXPIRY'] as $c) {
            $t->date($c)->nullable();
        }
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE')->nullable();
    });
    Schema::create('custom_field', function ($t): void {
        $t->integer('CF_ID');
        $t->string('CF_ENTITY')->nullable();
        $t->string('CF_TITLE')->nullable();
        $t->string('CF_TYPE')->nullable();
        $t->integer('CF_USER_VISIBLE')->default(1);
        $t->integer('CF_ORDER')->default(0);
    });
    foreach ([
        ['P_ID' => 1, 'P_NOM' => 'ALBERT', 'P_PRENOM' => 'anne', 'P_CODE' => 'M001', 'P_STATUT' => 'BEN', 'P_CITY' => 'Lyon', 'P_SECTION' => 1],
        ['P_ID' => 2, 'P_NOM' => 'BERNARD', 'P_PRENOM' => 'bruno', 'P_CODE' => 'M002', 'P_STATUT' => 'SAL', 'P_CITY' => 'Nancy', 'P_SECTION' => 1],
        ['P_ID' => 3, 'P_NOM' => 'CARON', 'P_PRENOM' => 'chloé', 'P_CODE' => 'M003', 'P_STATUT' => 'BEN', 'P_CITY' => 'Lyon', 'P_SECTION' => 1, 'P_OLD_MEMBER' => 1],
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
    foreach (['ob_list_columns', 'ob_saved_search', 'pompier', 'section', 'custom_field'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and the active members', function () {
    $this->get('/personnel')->assertOk()->assertViewIs('personnel.index')
        ->assertSee('data-ob-ls="personnel"', false)
        ->assertSee('ALBERT')->assertSee('BERNARD')->assertDontSee('CARON');
});

test('criteria narrow the list; the position is a criterion with « Actif » by default', function () {
    $this->get('/personnel?'.http_build_query(['c' => [['f' => 'city', 'o' => 'is', 'v' => 'Lyon']]]))
        ->assertOk()->assertSee('ALBERT')->assertSee('CARON')->assertDontSee('BERNARD');
    $this->get('/personnel?'.http_build_query(['c' => [['f' => 'etat', 'o' => 'is', 'v' => 'archive']]]))
        ->assertOk()->assertSee('CARON')->assertDontSee('ALBERT');
    // « Effacer » (cs=1, no criteria): everybody, defaults off.
    $this->get('/personnel?cs=1')->assertOk()->assertSee('CARON')->assertSee('ALBERT');
});

test('the sort header order is the list search sort', function () {
    $html = $this->get('/personnel?order=code&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'M002'))->toBeLessThan(strpos($html, 'M001'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'personnel'), ['order' => ['name', 'city'], 'show' => ['name', 'city'], 'back' => '/personnel']);

    $csv = $this->get('/personnel/export/csv?'.http_build_query(['c' => [['f' => 'statut', 'o' => 'is', 'v' => 'SAL']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('BERNARD Bruno')->toContain('Nancy');
    expect(str_contains($csv, 'ALBERT'))->toBeFalse()->and(str_contains($csv, 'Matricule'))->toBeFalse();
});

test('the criteria card opens folded with the active criteria in words', function () {
    $html = $this->get('/personnel')->assertOk()
        ->assertSee(__('list_search.filtered'))
        ->assertSee('Position est Actif · ET Statut n&#039;est pas', false)
        ->getContent();
    expect($html)->toMatch('/<details class="ob-ls-body" data-ob-ls-body\s*>/');

    $this->get('/personnel?cs=1')->assertOk()
        ->assertSee(__('list_search.no_criteria'))
        ->assertSee('data-ob-ls-body  open', false);
});

test('mass actions: modify a field; « Archiver » archives, never one’s own account', function () {
    DB::table('pompier')->insert(['P_ID' => 7, 'P_NOM' => 'MOI', 'P_PRENOM' => 'test', 'P_STATUT' => 'BEN', 'P_SECTION' => 1]);

    $this->post(route('list-search.bulk', 'personnel'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'city', 'value' => ['city' => 'Valence'], 'back' => '/personnel'])
        ->assertRedirect('/personnel');
    expect(DB::table('pompier')->whereIn('P_ID', [1, 2])->pluck('P_CITY')->unique()->all())->toBe(['Valence']);

    $this->post(route('list-search.bulk', 'personnel'), ['bulk' => 'delete', 'ids' => [1, 7], 'back' => '/personnel'])
        ->assertSessionHas('success', trans_choice('personnel.bulk_archive_done', 1, ['count' => 1]));
    expect(DB::table('pompier')->where('P_ID', 1)->value('P_OLD_MEMBER'))->toEqual(1)
        ->and(DB::table('pompier')->where('P_ID', 1)->value('P_FIN'))->not->toBeNull()
        ->and(DB::table('pompier')->where('P_ID', 7)->value('P_OLD_MEMBER'))->toEqual(0)
        ->and(DB::table('pompier')->count())->toBe(4);
});
