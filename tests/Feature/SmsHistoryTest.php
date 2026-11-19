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

use App\Models\User;
use App\Services\NavigationService;
use App\Services\SectionScopeService;
use App\Services\SmsHistoryService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

function smsStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

function smsFakeUser(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

/** One well-formed history row so the controller/view render DB-free. */
function smsFixtureRow(): object
{
    return (object) [
        'P_ID' => 42,
        'P_NOM' => 'Dupont',
        'P_PRENOM' => 'marie',
        'S_DATE' => '2026-03-15 09:30:00',
        'S_NB' => 2,
        'S_TEXTE' => 'Rappel: garde ce soir 20h',
        'recipient_section' => 'CIS-A',
        'account_code' => 'CIS-A',
        'S_PROVIDER' => 'smsmode',
    ];
}

function smsStubServices(): void
{
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('sectionFilter')->andReturn(null);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn([1]);
    $scope->shouldReceive('options')->andReturn([]);
    app()->instance(SectionScopeService::class, $scope);

    $page = new LengthAwarePaginator([smsFixtureRow()], 1, 50, 1, ['path' => '/communication/sms-history']);

    $svc = Mockery::mock(SmsHistoryService::class);
    $svc->shouldReceive('history')->andReturn($page);
    app()->instance(SmsHistoryService::class, $svc);
}

beforeEach(function () {
    smsStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from the SMS history to login', function () {
    $this->get('/communication/sms-history')->assertRedirect('/login');
});

// ── Route registration ─────────────────────────────────────────────────────────

test('the SMS history route is registered', function () {
    expect(route('communication.sms-history'))->toContain('/communication/sms-history');
});

// ── Legacy bridge redirect ─────────────────────────────────────────────────────

// ── Rendering (service stubbed) ────────────────────────────────────────────────

test('authenticated users can view the SMS history', function () {
    smsStubServices();

    $this->actingAs(smsFakeUser())
        ->get('/communication/sms-history')
        ->assertStatus(200)
        ->assertViewIs('communication.sms-history')
        ->assertSee('Historique SMS')
        ->assertSee('DUPONT Marie')
        ->assertSee('Rappel: garde ce soir 20h');
});

test('the SMS history page passes the expected view data', function () {
    smsStubServices();

    $this->actingAs(smsFakeUser())
        ->get('/communication/sms-history')
        ->assertViewHasAll(['items', 'columns', 'searchList'])
        ->assertSee('data-ob-ls="sms_history"', false);
});

test('the history service applies the list search refinement and the optional range', function () {
    Schema::create('smslog', function ($t): void {
        $t->integer('P_ID');
        $t->integer('S_ID')->default(1);
        $t->dateTime('S_DATE');
        $t->integer('S_NB')->default(1);
        $t->string('S_TEXTE');
        $t->string('S_PROVIDER')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID');
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->string('S_CODE');
    });
    DB::table('pompier')->insert([['P_ID' => 1, 'P_NOM' => 'A', 'P_PRENOM' => 'a'], ['P_ID' => 2, 'P_NOM' => 'B', 'P_PRENOM' => 'b']]);
    DB::table('smslog')->insert([
        ['P_ID' => 1, 'S_DATE' => '2025-06-01 10:00:00', 'S_TEXTE' => 'old'],
        ['P_ID' => 2, 'S_DATE' => '2026-06-01 10:00:00', 'S_TEXTE' => 'garde ce soir'],
    ]);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('apply')->andReturnUsing(fn ($q) => $q);
    $service = new SmsHistoryService($scope);

    expect($service->history(null, null, null)->total())->toBe(2)
        ->and($service->history(null, '2026-01-01', null)->total())->toBe(1)
        ->and($service->history(null, null, null, 50, fn ($q) => $q->where('s.S_TEXTE', 'like', '%garde%'))->items()[0]->P_NOM)->toBe('B');

    foreach (['smslog', 'pompier', 'section'] as $t) {
        Schema::dropIfExists($t);
    }
});
