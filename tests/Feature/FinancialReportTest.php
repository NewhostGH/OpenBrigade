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
use App\Services\FinancialReportService;
use App\Services\NavigationService;
use App\Services\SectionScopeService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

function finrepStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

function finrepFakeUser(): User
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

function finrepStubServices(): void
{
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('sectionFilter')->andReturn(null);
    app()->instance(SectionScopeService::class, $scope);

    $svc = Mockery::mock(FinancialReportService::class);
    $svc->shouldReceive('ledger')->andReturn([
        'sections' => [[
            'S_ID' => 1, 'key' => 'sec.1', 'hidden' => false, 'label' => 'CIS – Alpha', 'credit' => 150.0, 'debit' => 10.0, 'balance' => 140.0,
            'types' => [['type' => 'dues', 'key' => 'typ.1.dues', 'hidden' => false, 'credit' => 150.0, 'debit' => 10.0, 'balance' => 140.0,
                'lines' => [['key' => 'dues.c1', 'hidden' => false, 'ref' => 'm7', 'label' => 'DUPONT Jean', 'date' => '2026-03-05 09:20:00', 'credit' => 150.0, 'debit' => 10.0, 'balance' => 140.0]]]],
        ]],
        'totals' => ['credit' => 150.0, 'debit' => 10.0, 'balance' => 140.0],
    ]);
    app()->instance(FinancialReportService::class, $svc);
}

beforeEach(function () {
    finrepStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from the financial report to login', function () {
    $this->get('/statistics/financial-report')->assertRedirect('/login');
});

test('unauthenticated users are redirected from the financial report exports to login', function () {
    $this->get('/statistics/financial-report/export/xls')->assertRedirect('/login');
    $this->get('/statistics/financial-report/export/csv')->assertRedirect('/login');
});

// ── Route registration ───────────────────────────────────────────────────────

test('the financial report routes are registered', function () {
    expect(route('statistics.financial-report'))->toContain('/statistics/financial-report');
    expect(route('statistics.financial-report.export.xls'))->toContain('/statistics/financial-report/export/xls');
    expect(route('statistics.financial-report.export.csv'))->toContain('/statistics/financial-report/export/csv');
});

// ── Legacy bridge redirect ─────────────────────────────────────────────────────

// ── Rendering (service stubbed) ────────────────────────────────────────────────

test('authenticated users can view the financial report', function () {
    finrepStubServices();

    $this->actingAs(finrepFakeUser())
        ->get('/statistics/financial-report?tab=ledger')
        ->assertStatus(200)
        ->assertViewIs('statistics.financial-report')
        ->assertSee('Bilan financier')
        ->assertSee('CIS – Alpha')
        ->assertSee('Cotisations')
        ->assertSee('DUPONT Jean')
        ->assertSee('05/03/2026 09h20');
});

test('the report page passes the aggregated view data', function () {
    finrepStubServices();

    $this->actingAs(finrepFakeUser())
        ->get('/statistics/financial-report?tab=ledger')
        ->assertViewHasAll(['sections', 'totals', 'from', 'to', 'sectionId']);
});

test('the xls export streams a download', function () {
    finrepStubServices();

    $this->actingAs(finrepFakeUser())
        ->get('/statistics/financial-report/export/xls')
        ->assertStatus(200);
});

test('the csv export streams a download', function () {
    finrepStubServices();

    $this->actingAs(finrepFakeUser())
        ->get('/statistics/financial-report/export/csv')
        ->assertStatus(200);
});

test('the ledger assembly totals credit, debit and balance per type and section', function () {
    $svc = new FinancialReportService(Mockery::mock(SectionScopeService::class));
    $out = $svc->assembleLedger([
        1 => [
            'dues' => ['p2' => ['label' => 'B', 'date' => '2026-01-03', 'ref' => 'm2', 'credit' => 100.0, 'debit' => 10.0], 'p1' => ['label' => 'A', 'date' => '2026-01-02', 'ref' => 'm1', 'credit' => 50.0, 'debit' => 0.0]],
            'expenses' => ['p1' => ['label' => 'A', 'date' => '2026-01-02', 'ref' => 'm1', 'credit' => 0.0, 'debit' => 30.0]],
        ],
    ], [1 => 'CIS']);

    expect($out['sections'][0]['types'][0]['lines'][0]['label'])->toBe('A')
        ->and($out['sections'][0]['types'][0]['balance'])->toBe(140.0)
        ->and($out['sections'][0]['types'][1]['type'])->toBe('expenses')
        ->and($out['totals'])->toBe(['credit' => 150.0, 'debit' => 40.0, 'balance' => 110.0]);
});

test('a hidden ledger line stays listed but counts for nothing', function () {
    $svc = new FinancialReportService(Mockery::mock(SectionScopeService::class));
    $out = $svc->assembleLedger([
        1 => ['dues' => ['p1' => ['label' => 'A', 'date' => '2026-01-02', 'ref' => 'm1', 'credit' => 50.0, 'debit' => 0.0], 'p2' => ['label' => 'B', 'date' => '2026-01-03', 'ref' => 'm2', 'credit' => 100.0, 'debit' => 0.0]]],
    ], [1 => 'CIS'], ['dues.p2']);

    expect($out['sections'][0]['types'][0]['lines'][1]['hidden'])->toBeTrue()
        ->and($out['sections'][0]['types'][0]['lines'][1]['credit'])->toBe(100.0)
        ->and($out['totals']['credit'])->toBe(50.0);
});

test('hiding a type or a section drops it from the totals above it', function () {
    $svc = new FinancialReportService(Mockery::mock(SectionScopeService::class));
    $acc = [
        1 => [
            'dues' => ['c1' => ['label' => 'A', 'date' => '2026-01-02', 'ref' => 'm1', 'credit' => 50.0, 'debit' => 0.0]],
            'expenses' => ['n1' => ['label' => 'A', 'date' => '2026-01-02', 'ref' => 'n1', 'credit' => 0.0, 'debit' => 30.0]],
        ],
        2 => ['dues' => ['c2' => ['label' => 'B', 'date' => '2026-01-03', 'ref' => 'm2', 'credit' => 100.0, 'debit' => 0.0]]],
    ];

    $type = $svc->assembleLedger($acc, [1 => 'CIS', 2 => 'DEL'], ['typ.1.expenses']);
    expect($type['sections'][0]['debit'])->toBe(0.0)
        ->and($type['sections'][0]['types'][1]['debit'])->toBe(30.0)
        ->and($type['totals']['credit'])->toBe(150.0);

    $section = $svc->assembleLedger($acc, [1 => 'CIS', 2 => 'DEL'], ['sec.2']);
    expect($section['sections'][1]['hidden'])->toBeTrue()
        ->and($section['sections'][1]['credit'])->toBe(100.0)
        ->and($section['totals']['credit'])->toBe(50.0);
});
