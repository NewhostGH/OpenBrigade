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
 * D2.4k: the Types de documents list runs on the list search.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('type_document', function ($t): void {
        $t->string('TD_CODE');
        $t->string('TD_LIBELLE');
        $t->integer('TD_SECURITY')->default(0);
        $t->integer('TD_SYNDICATE')->default(0);
    });
    Schema::create('fonctionnalite', function ($t): void {
        $t->integer('F_ID');
        $t->string('F_LIBELLE');
    });
    DB::table('fonctionnalite')->insert([['F_ID' => 2, 'F_LIBELLE' => 'Gestion du personnel']]);
    foreach ([
        ['TD_CODE' => 'PV', 'TD_LIBELLE' => 'Procès-verbal', 'TD_SECURITY' => 2, 'TD_SYNDICATE' => 0],
        ['TD_CODE' => 'NOTE', 'TD_LIBELLE' => 'Note de service', 'TD_SECURITY' => 0, 'TD_SYNDICATE' => 1],
    ] as $row) {
        DB::table('type_document')->insert($row);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'type_document', 'fonctionnalite'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and every type', function () {
    $this->get('/admin/references/document-type')->assertOk()->assertViewIs('document.types')
        ->assertSee('data-ob-ls="document_type"', false)
        ->assertSee('Procès-verbal')->assertSee('Note de service')->assertSee('Gestion du personnel');
});

test('criteria and sort apply', function () {
    $this->get('/admin/references/document-type?'.http_build_query(['c' => [['f' => 'syndicate', 'o' => 'is', 'v' => '1']]]))
        ->assertOk()->assertSee('Note de service')->assertDontSee('Procès-verbal');
    $html = $this->get('/admin/references/document-type?sort=code&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'Procès-verbal'))->toBeLessThan(strpos($html, 'Note de service'));
});

test('an option label naming a lang file stays plain text', function () {
    // « auth » names lang/fr/auth.php: __() returns an array (the monitoring « auth » canal).
    DB::table('fonctionnalite')->insert(['F_ID' => 3, 'F_LIBELLE' => 'auth']);

    $this->get('/admin/references/document-type')->assertOk()->assertSee('>auth</option>', false);
});

test('mass actions on code keys: modify, delete only the unused types', function () {
    Schema::create('document', fn ($t) => $t->string('TD_CODE')->nullable());
    Schema::create('document_folder', fn ($t) => $t->string('TD_CODE')->nullable());
    DB::table('document')->insert(['TD_CODE' => 'PV']);

    $this->post(route('list-search.bulk', 'document_type'), ['bulk' => 'update', 'ids' => ['PV', 'NOTE'], 'field' => 'syndicate', 'value' => ['syndicate' => '1'], 'back' => '/admin/references/document-type']);
    expect(DB::table('type_document')->pluck('TD_SYNDICATE')->unique()->all())->toEqual([1]);

    $this->post(route('list-search.bulk', 'document_type'), ['bulk' => 'delete', 'ids' => ['PV', 'NOTE'], 'back' => '/admin/references/document-type']);
    expect(DB::table('type_document')->pluck('TD_CODE')->all())->toBe(['PV']); // PV is used

    Schema::dropIfExists('document');
    Schema::dropIfExists('document_folder');
});
