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
use App\Services\PreferenceService;
use App\Services\SectionScopeService;
use App\Services\VehicleKeyService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * D2.4a: the Véhicules list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('vehicule', function ($t): void {
        $t->integer('V_ID')->primary();
        foreach (['V_IMMATRICULATION', 'V_INDICATIF', 'TV_CODE', 'V_MODELE', 'VP_ID'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['V_ANNEE', 'S_ID', 'V_EXTERNE', 'V_FLAG1', 'V_FLAG2', 'V_FLAG3', 'V_FLAG4'] as $c) {
            $t->integer($c)->nullable();
        }
        foreach (['V_ASS_DATE', 'V_CT_DATE', 'V_REV_DATE', 'V_TITRE_DATE'] as $c) {
            $t->date($c)->nullable();
        }
    });
    Schema::create('vehicule_position', function ($t): void {
        $t->string('VP_ID');
        $t->string('VP_LIBELLE');
        $t->integer('VP_OPERATIONNEL');
    });
    Schema::create('type_vehicule', function ($t): void {
        $t->string('TV_CODE');
        $t->string('TV_LIBELLE')->nullable();
    });
    // Key board: running activities and keys taken by hand.
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE')->primary(), $t->string('E_LIBELLE')->default(''), $t->integer('E_CANCELED')->default(0)]);
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
        $t->string('EH_DEBUT')->nullable();
        $t->string('EH_FIN')->nullable();
    });
    Schema::create('evenement_vehicule', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID')->default(1), $t->integer('V_ID')]);
    (include database_path('migrations/6.0.0/2026_11_10_000100_create_vehicle_checkout_table.php'))->up();
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID')->primary(), $t->string('P_NOM'), $t->string('P_PRENOM')]);
    DB::table('vehicule_position')->insert([
        ['VP_ID' => 'OP', 'VP_LIBELLE' => 'opérationnel', 'VP_OPERATIONNEL' => 3],
        ['VP_ID' => 'PAN', 'VP_LIBELLE' => 'en panne', 'VP_OPERATIONNEL' => 1],
    ]);
    DB::table('type_vehicule')->insert([['TV_CODE' => 'VSAV', 'TV_LIBELLE' => 'Secours'], ['TV_CODE' => 'VL', 'TV_LIBELLE' => 'Liaison']]);
    DB::table('vehicule')->insert([
        ['V_ID' => 1, 'V_INDICATIF' => 'VSAV 1', 'V_IMMATRICULATION' => 'AA-111-AA', 'TV_CODE' => 'VSAV', 'VP_ID' => 'OP', 'V_MODELE' => 'Master'],
        ['V_ID' => 2, 'V_INDICATIF' => 'VL 2', 'V_IMMATRICULATION' => 'BB-222-BB', 'TV_CODE' => 'VL', 'VP_ID' => 'PAN', 'V_MODELE' => 'Duster'],
    ]);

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
    foreach (['ob_list_columns', 'ob_saved_search', 'vehicule', 'vehicule_position', 'type_vehicule', 'evenement', 'evenement_horaire', 'evenement_vehicule', 'ob_vehicle_checkout', 'pompier'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and every vehicle', function () {
    $this->get('/logistics/vehicles')->assertOk()->assertViewIs('vehicle.index')
        ->assertSee('data-ob-ls="vehicle"', false)
        ->assertSee('VSAV 1')->assertSee('VL 2')
        ->assertSee(__('vehicle.status_limited'));
});

test('criteria narrow the list', function () {
    $this->get('/logistics/vehicles?'.http_build_query(['c' => [['f' => 'statut', 'o' => 'is', 'v' => 'PAN']]]))
        ->assertOk()->assertSee('VL 2')->assertDontSee('VSAV 1');
    $this->get('/logistics/vehicles?'.http_build_query(['c' => [['f' => 'modele', 'o' => 'contains', 'v' => 'mast']]]))
        ->assertOk()->assertSee('VSAV 1')->assertDontSee('VL 2');
});

test('the sort header order is the list search sort', function () {
    // The sheet only: the key board above it hangs the same vehicles by state.
    $sheet = fn (string $url) => strstr($this->get($url)->assertOk()->getContent(), 'id="vehiculeTable"');
    $html = $sheet('/logistics/vehicles?order=immat');
    expect(strpos($html, 'AA-111-AA'))->toBeLessThan(strpos($html, 'BB-222-BB'));
    $html = $sheet('/logistics/vehicles?sort=immat&dir=desc');
    expect(strpos($html, 'BB-222-BB'))->toBeLessThan(strpos($html, 'AA-111-AA'));
});

test('the key board shows which keys are out: on a running activity, or taken by hand', function () {
    $rail = function (string $html, string $key): string {
        $from = strpos($html, 'data-rail="'.$key.'"');
        $next = strpos($html, 'data-rail="', $from + 10) ?: strpos($html, 'id="vehiculeTable"');

        return substr($html, $from, $next - $from);
    };
    DB::table('vehicule')->insert(['V_ID' => 3, 'V_INDICATIF' => 'VTU 3', 'V_IMMATRICULATION' => 'CC-333-CC', 'TV_CODE' => 'VL', 'VP_ID' => 'OP']);
    DB::table('vehicule_position')->insert(['VP_ID' => 'HS', 'VP_LIBELLE' => 'hors service', 'VP_OPERATIONNEL' => 0]);
    DB::table('vehicule')->where('V_ID', 2)->update(['VP_ID' => 'HS']);
    /** @var MockInterface $scope */
    $scope = app(SectionScopeService::class);
    $scope->shouldReceive('allows')->andReturn(true); // the member sees the vehicles' section

    // Everything hangs on the board but the broken one (out of service); plates in the list.
    $html = $this->get('/logistics/vehicles')->assertOk()->getContent();
    expect($rail($html, 'in'))->toContain('VSAV 1')->toContain('VTU 3')
        ->and(str_contains($html, 'data-rail="off"'))->toBeFalse()->and($html)->not->toContain('>VL 2<') // out of service: no key
        ->and($rail($html, 'out'))->not->toContain('data-key=')
        ->and($html)->toContain('<span class="ob-plate">AA-111-AA</span>');

    // An activity running now holds its vehicle: out, not movable by hand.
    DB::table('evenement')->insert(['E_CODE' => 7, 'E_LIBELLE' => 'Poste de secours']);
    DB::table('evenement_horaire')->insert(['E_CODE' => 7, 'EH_ID' => 1, 'EH_DATE_DEBUT' => now()->toDateString(), 'EH_DATE_FIN' => now()->toDateString(), 'EH_DEBUT' => '00:00:00', 'EH_FIN' => '23:59:59']);
    DB::table('evenement_vehicule')->insert(['E_CODE' => 7, 'EH_ID' => 1, 'V_ID' => 1]);
    $this->postJson('/logistics/vehicles/1/key', ['out' => false])->assertStatus(409);

    // Taking a key by hand, then hanging it back.
    $this->postJson('/logistics/vehicles/3/key', ['out' => true])->assertOk();
    $this->postJson('/logistics/vehicles/3/key', ['out' => true])->assertStatus(409); // already out
    $this->postJson('/logistics/vehicles/2/key', ['out' => true])->assertStatus(409); // out of service
    $out = $rail($this->get('/logistics/vehicles')->getContent(), 'out');
    expect($out)->toContain('VSAV 1')->toContain('Poste de secours')
        ->and($out)->toContain('VTU 3')->toContain('data-key-move="in"')
        ->and(DB::table('ob_vehicle_checkout')->whereNull('returned_at')->count())->toBe(1);

    $this->postJson('/logistics/vehicles/3/key', ['out' => false])->assertOk();
    expect($rail($this->get('/logistics/vehicles')->getContent(), 'in'))->toContain('VTU 3')
        ->and(DB::table('ob_vehicle_checkout')->whereNotNull('returned_at')->count())->toBe(1);
});

test('a night shift that began yesterday still holds its vehicle, a finished one does not', function () {
    $service = app(VehicleKeyService::class);
    $now = CarbonImmutable::parse('2026-11-10 03:00:00');
    DB::table('evenement')->insert([['E_CODE' => 7, 'E_LIBELLE' => 'Garde de nuit', 'E_CANCELED' => 0], ['E_CODE' => 8, 'E_LIBELLE' => 'Hier', 'E_CANCELED' => 0], ['E_CODE' => 9, 'E_LIBELLE' => 'Annulée', 'E_CANCELED' => 1]]);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 7, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-09', 'EH_DATE_FIN' => '2026-11-09', 'EH_DEBUT' => '20:00:00', 'EH_FIN' => '08:00:00'],
        ['E_CODE' => 8, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-09', 'EH_DATE_FIN' => '2026-11-09', 'EH_DEBUT' => '08:00:00', 'EH_FIN' => '20:00:00'],
        ['E_CODE' => 9, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-10', 'EH_DATE_FIN' => '2026-11-10', 'EH_DEBUT' => '00:00:00', 'EH_FIN' => '23:00:00'],
    ]);
    DB::table('evenement_vehicule')->insert([['E_CODE' => 7, 'EH_ID' => 2, 'V_ID' => 1], ['E_CODE' => 8, 'EH_ID' => 1, 'V_ID' => 2], ['E_CODE' => 9, 'EH_ID' => 1, 'V_ID' => 2]]);

    $running = $service->onActivity([1, 2], $now);
    expect(array_keys($running))->toBe([1])
        ->and($running[1]['label'])->toBe('Garde de nuit');
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'vehicle'), ['order' => ['indicatif', 'modele'], 'show' => ['indicatif', 'modele'], 'back' => '/logistics/vehicles']);

    $csv = $this->get('/logistics/vehicles/export/csv?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => 'VL']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Indicatif')->toContain('Modèle')->toContain('Duster');
    expect(str_contains($csv, 'Master'))->toBeFalse()
        ->and(str_contains($csv, 'Immatriculation'))->toBeFalse();
});

test('criteria and « Colonnes » use the full field names, headers the short ones', function () {
    $this->post(route('list-search.columns', 'vehicle'), ['order' => ['indicatif', 'pa'], 'show' => ['indicatif', 'pa'], 'back' => '/logistics/vehicles']);

    $this->get('/logistics/vehicles')->assertOk()
        ->assertSee('Sonorisation (PA)')
        ->assertSee(__('vehicle.col_pa'));
});

test('a section criterion offers the family conditions', function () {
    $this->get('/logistics/vehicles')->assertOk()->assertDontSee(__('list_search.op_under'));
});

test('lines per page: the footer choice is remembered, the preference wins when set', function () {
    Schema::create('personnel_preferences', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PP_ID');
        $t->string('PP_VALUE')->nullable();
        $t->dateTime('PP_DATE')->nullable();
    });
    $selected = fn (int $n) => '<option value="'.$n.'" selected>';

    $this->get('/logistics/vehicles')->assertOk()->assertSee($selected(25), false);
    $this->get('/logistics/vehicles?perPage=100')->assertOk()->assertSee($selected(100), false);
    $this->get('/logistics/vehicles')->assertOk()->assertSee($selected(100), false); // remembered

    app(PreferenceService::class)->save(7, [PreferenceService::LIST_PER_PAGE => '200']);
    $this->get('/logistics/vehicles')->assertOk()->assertSee($selected(200), false); // preference wins

    Schema::dropIfExists('personnel_preferences');
});

test('mass actions: « Modifier » sets one field on the ticked rows, « Supprimer » removes them', function () {
    DB::table('evenement_vehicule')->insert(['E_CODE' => 9, 'V_ID' => 2]);

    $this->get('/logistics/vehicles')->assertOk()->assertSee(__('components.bulk_edit'))->assertSee('name="ids[]"', false);

    $this->post(route('list-search.bulk', 'vehicle'), ['bulk' => 'update', 'ids' => [1, 2], 'field' => 'statut', 'value' => ['statut' => 'PAN'], 'back' => '/logistics/vehicles'])
        ->assertRedirect('/logistics/vehicles')->assertSessionHas('success');
    expect(DB::table('vehicule')->pluck('VP_ID')->unique()->all())->toBe(['PAN']);

    $this->post(route('list-search.bulk', 'vehicle'), ['bulk' => 'update', 'ids' => [1], 'field' => 'statut', 'value' => ['statut' => 'NOPE'], 'back' => '/logistics/vehicles'])
        ->assertSessionHasErrors('value');
    $this->post(route('list-search.bulk', 'vehicle'), ['bulk' => 'update', 'ids' => [1], 'field' => 'immat', 'value' => ['immat' => 'X'], 'back' => '/logistics/vehicles'])
        ->assertSessionHasErrors('field'); // not an editable field

    $this->post(route('list-search.bulk', 'vehicle'), ['bulk' => 'delete', 'ids' => [2], 'back' => '/logistics/vehicles'])->assertRedirect('/logistics/vehicles');
    expect(DB::table('vehicule')->pluck('V_ID')->all())->toBe([1])
        ->and(DB::table('evenement_vehicule')->count())->toBe(0);

});
