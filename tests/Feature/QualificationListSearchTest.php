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
 * D2.4e: the Compétences list runs on the list search; the list and its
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
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID');
        $t->string('TYPE')->nullable();
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
    });
    foreach ([
        ['P_ID' => 1, 'P_NOM' => 'ALBERT', 'P_PRENOM' => 'Anne', 'P_SECTION' => 1],
        ['P_ID' => 2, 'P_NOM' => 'BERNARD', 'P_PRENOM' => 'Bruno', 'P_SECTION' => 1],
    ] as $row) {
        DB::table('pompier')->insert($row);
    }
    DB::table('poste')->insert([['PS_ID' => 10, 'TYPE' => 'PSE1'], ['PS_ID' => 11, 'TYPE' => 'CDG']]);
    foreach ([
        ['P_ID' => 1, 'PS_ID' => 10, 'Q_VAL' => '1', 'Q_EXPIRATION' => now()->subDay()->toDateString()],
        ['P_ID' => 2, 'PS_ID' => 11, 'Q_VAL' => '1', 'Q_EXPIRATION' => now()->addYear()->toDateString()],
    ] as $row) {
        DB::table('qualification')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'pompier', 'poste', 'qualification'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and every qualification', function () {
    $this->get('/personnel/qualifications?tab=list')->assertOk()->assertViewIs('personnel.qualifications')
        ->assertSee('data-ob-ls="qualification"', false)
        ->assertSee('ALBERT')->assertSee('BERNARD')->assertSee(__('personnel.qual_status_expired'))
        ->assertSee('<span class="ob-stamp">'.__('personnel.qual_status_expired').'</span>', false)
        ->assertSee('class="ob-binder"', false);
});

test('criteria narrow the list, validity included', function () {
    $this->get('/personnel/qualifications?'.http_build_query(['tab' => 'list', 'c' => [['f' => 'type', 'o' => 'is', 'v' => '11']]]))
        ->assertOk()->assertSee('BERNARD')->assertDontSee('ALBERT');
    $this->get('/personnel/qualifications?'.http_build_query(['tab' => 'list', 'c' => [['f' => 'statut', 'o' => 'is', 'v' => 'expired']]]))
        ->assertOk()->assertSee('ALBERT')->assertDontSee('BERNARD');
    $this->get('/personnel/qualifications?'.http_build_query(['tab' => 'list', 'c' => [['f' => 'statut', 'o' => 'is', 'v' => 'ok']]]))
        ->assertOk()->assertSee('BERNARD')->assertDontSee('ALBERT');
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'qualification'), ['order' => ['personnel', 'type'], 'show' => ['personnel', 'type'], 'back' => '/personnel/qualifications']);

    $csv = $this->get('/personnel/qualifications/export/csv?sort=personnel&dir=desc')->assertOk()->streamedContent();

    expect(strpos($csv, 'BERNARD'))->toBeLessThan(strpos($csv, 'ALBERT'));
    expect($csv)->toContain('CDG')->and(str_contains($csv, 'Expiration'))->toBeFalse();
});

test('mass actions on « member:competence » keys: modify the expiry, delete', function () {
    $this->get('/personnel/qualifications?tab=list')->assertOk()->assertSee('value="1:10"', false);

    $this->post(route('list-search.bulk', 'qualification'), ['bulk' => 'update', 'ids' => ['1:10', '2:11'], 'field' => 'expiration',
        'value' => ['expiration' => '2030-01-31'], 'back' => '/personnel/qualifications'])->assertRedirect('/personnel/qualifications');
    expect(DB::table('qualification')->pluck('Q_EXPIRATION')->unique()->all())->toBe(['2030-01-31']);

    $this->post(route('list-search.bulk', 'qualification'), ['bulk' => 'delete', 'ids' => ['2:11'], 'back' => '/personnel/qualifications']);
    expect(DB::table('qualification')->pluck('P_ID')->all())->toBe([1]);

    $this->post(route('list-search.bulk', 'qualification'), ['bulk' => 'delete', 'ids' => ['1:x'], 'back' => '/personnel/qualifications'])
        ->assertSessionHasErrors('ids.0');
});
