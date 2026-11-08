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
 * D2.4h: the Absences list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
    Schema::create('indisponibilite', function ($t): void {
        $t->integer('I_CODE')->primary();
        $t->integer('P_ID');
        $t->string('TI_CODE');
        $t->date('I_DEBUT');
        $t->date('I_FIN')->nullable();
        $t->integer('I_ACCEPT')->nullable();
        $t->string('I_STATUS')->default('ATT');
        $t->string('I_COMMENT')->nullable();
        $t->integer('I_JOUR_COMPLET')->default(1);
        $t->dateTime('I_CANCEL')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('type_indisponibilite', function ($t): void {
        $t->string('TI_CODE');
        $t->string('TI_LIBELLE');
        $t->integer('TI_FLAG')->default(0);
    });
    DB::table('pompier')->insert([['P_ID' => 7, 'P_NOM' => 'MOI', 'P_PRENOM' => 'Test'], ['P_ID' => 8, 'P_NOM' => 'DURAND', 'P_PRENOM' => 'Paul']]);
    DB::table('type_indisponibilite')->insert([['TI_CODE' => 'CP', 'TI_LIBELLE' => 'Congés payés'], ['TI_CODE' => 'MAL', 'TI_LIBELLE' => 'Maladie']]);
    $soon = now()->addDays(5)->toDateString();
    foreach ([
        ['I_CODE' => 1, 'P_ID' => 7, 'TI_CODE' => 'CP', 'I_DEBUT' => $soon, 'I_FIN' => $soon, 'I_STATUS' => 'ATT', 'I_COMMENT' => 'Vacances'],
        ['I_CODE' => 2, 'P_ID' => 8, 'TI_CODE' => 'MAL', 'I_DEBUT' => $soon, 'I_FIN' => $soon, 'I_STATUS' => 'VAL', 'I_COMMENT' => 'Grippe'],
    ] as $row) {
        DB::table('indisponibilite')->insert($row);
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
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class]);
});

afterEach(function () {
    foreach (['ob_list_columns', 'ob_saved_search', 'indisponibilite', 'pompier', 'type_indisponibilite'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search, the pending absences and their actions', function () {
    $this->get('/unavailability')->assertOk()->assertViewIs('unavailability.index')
        ->assertSee('data-ob-ls="unavailability"', false)
        ->assertSee('Test MOI')->assertDontSee('Paul DURAND')
        ->assertSee(__('unavailability.state_pending'));
});

test('criteria narrow the list and the status tab survives a search', function () {
    $this->get('/unavailability?'.http_build_query(['status' => 'all', 'c' => [['f' => 'type', 'o' => 'is', 'v' => 'MAL']]]))
        ->assertOk()->assertSee('Paul DURAND')->assertDontSee('Test MOI')
        ->assertSee('<input type="hidden" name="status" value="all">', false);
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'unavailability'), ['order' => ['personnel', 'commentaire'], 'show' => ['personnel', 'commentaire'], 'back' => '/unavailability']);

    $csv = $this->get('/unavailability/export/csv?'.http_build_query(['status' => 'all', 'c' => [['f' => 'commentaire', 'o' => 'contains', 'v' => 'grip']]]))
        ->assertOk()->streamedContent();

    expect($csv)->toContain('Paul DURAND')->toContain('Grippe');
    expect(str_contains($csv, 'Vacances'))->toBeFalse()->and(str_contains($csv, 'Statut'))->toBeFalse();
});
