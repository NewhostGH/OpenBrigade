<?php

use App\Http\Controllers\StatisticsController;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Collection;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

function statStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

function statFakeUser(): User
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

function statStubDashboard(): void
{
    app()->bind(StatisticsController::class, function () {
        $ctrl = Mockery::mock(StatisticsController::class)->makePartial();
        $ctrl->shouldReceive('index')->andReturn(
            view('statistics.index', [
                'year' => now()->year,
                'years' => [now()->year],
                'sectionId' => 1,
                'eventsData' => array_fill(0, 12, 0),
                'participantData' => array_fill(0, 12, 0),
                'newMembersByYear' => [],
                'topParticipants' => Collection::make([]),
                'eventsByType' => [],
                'totalMembers' => 0,
                'totalEvents' => 0,
                'totalParticipants' => 0,
                'totalHours' => 0,
                'newMembersThisYear' => 0,
                'health' => [
                    'members' => 0, 'participation' => 0, 'fillRate' => null, 'avgSeniority' => null,
                    'ages' => [], 'weekdays' => array_fill(0, 7, 0), 'cancelled' => 0,
                    'skills' => ['valid' => 0, 'soon' => 0, 'expired' => 0],
                    'vehicles' => ['ready' => 0, 'limited' => 0, 'down' => 0, 'due' => 0],
                    'stock' => ['low' => 0, 'expiring' => 0], 'duesPaid' => null,
                    'pending' => ['absences' => 0, 'expenses' => 0, 'replacements' => 0],
                    'facts' => ['doyen' => null, 'birthdays' => 0],
                ],
            ])
        );

        return $ctrl;
    });
}

beforeEach(function () {
    statStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /statistics to login', function () {
    $this->get('/statistics')->assertRedirect('/login');
});

test('unauthenticated users are redirected from /statistics/dashboard to login', function () {
    $this->get('/statistics/dashboard')->assertRedirect('/login');
});

// ── URL structure ─────────────────────────────────────────────────────────────

test('/statistics redirects to the dashboard URL', function () {
    $this->actingAs(statFakeUser())
        ->get('/statistics')
        ->assertRedirect(route('statistics.dashboard'));
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

test('legacy repo_events.php redirects to statistics.dashboard', function () {
    $this->actingAs(statFakeUser())
        ->get('/legacy/repo_events.php')
        ->assertRedirect(route('statistics.index'));
});

// ── Dashboard (stubbed controller) ───────────────────────────────────────────

test('authenticated users can access the statistique dashboard', function () {
    statStubDashboard();
    $this->actingAs(statFakeUser())->get('/statistics/dashboard')->assertStatus(200);
});

test('dashboard renders the statistics.index view', function () {
    statStubDashboard();
    $this->actingAs(statFakeUser())->get('/statistics/dashboard')->assertViewIs('statistics.index');
});

test('dashboard passes all required view variables', function () {
    statStubDashboard();
    $this->actingAs(statFakeUser())->get('/statistics/dashboard')
        ->assertViewHasAll([
            'year', 'years', 'eventsData', 'participantData',
            'newMembersByYear', 'topParticipants',
            'eventsByType', 'totalEvents', 'totalParticipants', 'totalHours',
            'totalMembers', 'newMembersThisYear', 'health',
        ]);
});

// ── Napkin widget: more shown as the « number of items » grows ───────────────

function napkinData(): array
{
    return [
        'year' => 2026, 'years' => [], 'eventsData' => array_fill(0, 12, 1), 'participantData' => array_fill(0, 12, 1),
        'newMembersByYear' => [], 'topParticipants' => Collection::make([]), 'eventsByType' => ['A' => 1],
        'totalMembers' => 4, 'totalEvents' => 5, 'totalParticipants' => 9, 'totalHours' => 30, 'newMembersThisYear' => 0,
        'health' => [
            'members' => 4, 'participation' => 50, 'fillRate' => null, 'avgSeniority' => null,
            'ages' => [], 'weekdays' => array_fill(0, 7, 1), 'cancelled' => 0,
            'skills' => ['valid' => 0, 'soon' => 0, 'expired' => 0],
            'vehicles' => ['ready' => 0, 'limited' => 0, 'down' => 0, 'due' => 0],
            'stock' => ['low' => 0, 'expiring' => 0], 'duesPaid' => null,
            'pending' => ['absences' => 0, 'expenses' => 0, 'replacements' => 0],
            'facts' => ['doyen' => null, 'birthdays' => 0],
        ],
    ];
}

test('the napkin widget shows only the figures at the lowest level, more as the level grows', function () {
    $render = fn (int $level) => view('statistics._napkin', napkinData() + ['compact' => true, 'level' => $level])->render();

    $lowest = $render(5);
    expect($lowest)->toContain('ob-napkin-kpi');
    expect($lowest)->not->toContain(__('statistics.napkin_health'));
    expect($lowest)->not->toContain('chart-events-month');

    expect($render(10))->toContain(__('statistics.napkin_health'));
    expect($render(10))->not->toContain('chart-events-month');

    expect($render(20))->toContain('chart-events-month');
    expect($render(20))->not->toContain('chart-weekdays');

    expect($render(40))->toContain('chart-weekdays');
    expect($render(40))->not->toContain('chart-participants-month');

    expect($render(1000))->toContain('chart-participants-month');
});
