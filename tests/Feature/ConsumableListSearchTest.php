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
 * D2.4c: the Consommables list runs on the list search; the list and its
 * exports follow the same criteria, sort and shown columns.
 */

beforeEach(function () {
    (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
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
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class]);
});

afterEach(function () {
    foreach (['ob_list_columns', 'ob_saved_search', 'consommable', 'type_consommable', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});

test('the list shows the list search, every item and its status', function () {
    $this->get('/consumables')->assertOk()->assertViewIs('consumable.index')
        ->assertSee('data-ob-ls="consumable"', false)
        ->assertSee('Compresses stériles')->assertSee('Gants nitrile')
        ->assertSee(__('consumable.status_low'));
});

test('criteria narrow the list and the alert toggle survives a search', function () {
    $this->get('/consumables?'.http_build_query(['c' => [['f' => 'type', 'o' => 'is', 'v' => '2']]]))
        ->assertOk()->assertSee('Gants nitrile')->assertDontSee('Compresses stériles');
    $this->get('/consumables?alert=1')
        ->assertOk()->assertSee('Compresses stériles')->assertDontSee('Gants nitrile')
        ->assertSee('<input type="hidden" name="alert" value="1">', false);
});

test('the sort header order is the list search sort', function () {
    $html = $this->get('/consumables?order=qte_min&dir=desc')->assertOk()->getContent();
    expect(strpos($html, 'Gants nitrile'))->toBeLessThan(strpos($html, 'Compresses stériles'));
});

test('the CSV export follows the search and the shown columns', function () {
    $this->post(route('list-search.columns', 'consumable'), ['order' => ['description', 'statut'], 'show' => ['description', 'statut'], 'back' => '/consumables']);

    $csv = $this->get('/consumables/export/csv?alert=1')->assertOk()->streamedContent();

    expect($csv)->toContain('Description')->toContain('Compresses')->toContain(__('consumable.status_low'));
    expect(str_contains($csv, 'nitrile'))->toBeFalse()->and(str_contains($csv, 'Lieu'))->toBeFalse();
});
