<?php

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
 * D2.4a: the Véhicules list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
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
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class]);
});

afterEach(function () {
    foreach (['ob_list_columns', 'ob_saved_search', 'vehicule', 'vehicule_position', 'type_vehicule'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search and every vehicle', function () {
    $this->get('/vehicles')->assertOk()->assertViewIs('vehicle.index')
        ->assertSee('data-ob-ls="vehicle"', false)
        ->assertSee('VSAV 1')->assertSee('VL 2')
        ->assertSee(__('vehicle.status_limited'));
});

test('criteria narrow the list', function () {
    $this->get('/vehicles?'.http_build_query(['c' => [['f' => 'statut', 'o' => 'is', 'v' => 'PAN']]]))
        ->assertOk()->assertSee('VL 2')->assertDontSee('VSAV 1');
    $this->get('/vehicles?'.http_build_query(['c' => [['f' => 'modele', 'o' => 'contains', 'v' => 'mast']]]))
        ->assertOk()->assertSee('VSAV 1')->assertDontSee('VL 2');
});

test('the sort header order is the list search sort', function () {
    $html = $this->get('/vehicles?order=immat')->assertOk()->getContent();
    expect(strpos($html, 'AA-111-AA'))->toBeLessThan(strpos($html, 'BB-222-BB'));
    $html = $this->get('/vehicles?sort=immat&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'BB-222-BB'))->toBeLessThan(strpos($html, 'AA-111-AA'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'vehicle'), ['order' => ['indicatif', 'modele'], 'show' => ['indicatif', 'modele'], 'back' => '/vehicles']);

    $csv = $this->get('/vehicles/export/csv?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => 'VL']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Indicatif')->toContain('Modèle')->toContain('Duster');
    expect(str_contains($csv, 'Master'))->toBeFalse()
        ->and(str_contains($csv, 'Immatriculation'))->toBeFalse();
});
