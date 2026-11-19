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
 * D2.4f: the Activités list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('E_LIBELLE')->nullable();
        $t->string('E_LIEU')->nullable();
        $t->string('TE_CODE')->nullable();
        foreach (['E_CLOSED', 'E_CANCELED', 'E_NB', 'S_ID', 'E_EQUIPE', 'E_OPEN_TO_EXT'] as $c) {
            $t->integer($c)->default(0);
        }
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID')->default(1);
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
        $t->time('EH_DEBUT')->nullable();
        $t->time('EH_FIN')->nullable();
    });
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE');
        $t->string('TE_LIBELLE')->nullable();
        $t->string('TE_ICON')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE')->nullable();
    });
    DB::table('type_evenement')->insert([['TE_CODE' => 'FOR', 'TE_LIBELLE' => 'Formation'], ['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Poste de secours']]);
    foreach ([
        ['E_CODE' => 1, 'E_LIBELLE' => 'Recyclage PSE1', 'E_LIEU' => 'Caserne', 'TE_CODE' => 'FOR'],
        ['E_CODE' => 2, 'E_LIBELLE' => 'Fête de la ville', 'E_LIEU' => 'Stade', 'TE_CODE' => 'DPS'],
        ['E_CODE' => 3, 'E_LIBELLE' => 'Ancien poste', 'E_LIEU' => 'Stade', 'TE_CODE' => 'DPS'],
    ] as $row) {
        DB::table('evenement')->insert($row);
    }
    foreach ([
        ['E_CODE' => 1, 'EH_DATE_DEBUT' => now()->addDays(3)->toDateString(), 'EH_DATE_FIN' => now()->addDays(3)->toDateString()],
        ['E_CODE' => 2, 'EH_DATE_DEBUT' => now()->addDays(9)->toDateString(), 'EH_DATE_FIN' => now()->addDays(9)->toDateString()],
        ['E_CODE' => 3, 'EH_DATE_DEBUT' => now()->subDays(9)->toDateString(), 'EH_DATE_FIN' => now()->subDays(9)->toDateString()],
    ] as $row) {
        DB::table('evenement_horaire')->insert($row);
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
    $scope->shouldReceive('resolveScope')->andReturn(null);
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
    foreach (['ob_list_columns', 'ob_saved_search', 'evenement', 'evenement_horaire', 'type_evenement', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and the upcoming activities', function () {
    $this->get('/operations/events')->assertOk()->assertViewIs('event.index')
        ->assertSee('data-ob-ls="event"', false)
        ->assertSee('Recyclage PSE1')->assertSee('Fête de la ville')->assertDontSee('Ancien poste');
});

test('criteria narrow the list; the period is a criterion, « À venir » by default', function () {
    $this->get('/operations/events?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => 'DPS']]]))
        ->assertOk()->assertSee('Fête de la ville')->assertSee('Ancien poste')->assertDontSee('Recyclage');
    $this->get('/operations/events?'.http_build_query(['c' => [['f' => 'periode', 'o' => 'is', 'v' => 'past']]]))
        ->assertOk()->assertSee('Ancien poste')->assertDontSee('Fête de la ville');
});

test('the date sort uses the first slot', function () {
    $html = $this->get('/operations/events?sort=date&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'Fête de la ville'))->toBeLessThan(strpos($html, 'Recyclage PSE1'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'event'), ['order' => ['activite', 'lieu'], 'show' => ['activite', 'lieu'], 'back' => '/operations/events']);

    $csv = $this->get('/operations/events/export/csv?'.http_build_query(['c' => [['f' => 'activite', 'o' => 'contains', 'v' => 'recyc']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Recyclage PSE1')->toContain('Caserne');
    expect(str_contains($csv, 'Stade'))->toBeFalse()->and(str_contains($csv, 'Statut'))->toBeFalse();
});

test('mass actions: close the ticked activities, delete with their slots', function () {
    Schema::table('evenement', fn ($t) => $t->integer('E_PARENT')->nullable());
    $this->post(route('list-search.bulk', 'event'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'statut', 'value' => ['statut' => '1'], 'back' => '/operations/events'])
        ->assertRedirect('/operations/events');
    expect(DB::table('evenement')->whereIn('E_CODE', [1, 2])->pluck('E_CLOSED')->unique()->all())->toEqual([1]);

    $this->post(route('list-search.bulk', 'event'), ['bulk' => 'delete', 'ids' => [3], 'back' => '/operations/events'])->assertSessionHasNoErrors();
    expect(DB::table('evenement')->pluck('E_CODE')->all())->toBe([1, 2])
        ->and(DB::table('evenement_horaire')->where('E_CODE', 3)->count())->toBe(0);
});
