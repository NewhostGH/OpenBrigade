<?php

use App\Models\User;
use App\Services\FeatureService;
use App\Services\ReportBuilderService;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Statistiques ▸ Reporting: report builder (#38, replaces export.php).
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        foreach (['P_NOM', 'P_PRENOM', 'P_CODE', 'P_STATUT', 'P_SEXE', 'P_GRADE', 'P_PROFESSION', 'P_ADDRESS', 'P_ZIP_CODE', 'P_CITY', 'P_EMAIL', 'P_PHONE'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('P_SUPERADMIN')->default(0);
        $t->date('P_BIRTHDATE')->nullable();
        $t->date('P_DATE_ENGAGEMENT')->nullable();
        $t->dateTime('P_LAST_CONNECT')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        foreach (['S_CODE', 'S_DESCRIPTION', 'S_ADDRESS', 'S_ZIP_CODE', 'S_CITY', 'S_EMAIL', 'S_PHONE'] as $c) {
            $t->string($c)->nullable();
        }
    });
    Schema::create('statut', fn ($t) => [$t->string('S_STATUT'), $t->string('S_DESCRIPTION')]);
    Schema::create('grade', fn ($t) => [$t->string('G_GRADE'), $t->string('G_DESCRIPTION')]);
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->string('E_LIBELLE');
        $t->integer('E_CANCELED')->default(0);
    });
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->float('EH_DUREE')->nullable()]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('P_ID'), $t->integer('TP_ID')->nullable(),
        $t->float('EP_DUREE')->nullable(), $t->integer('EP_KM')->nullable(), $t->integer('EP_ABSENT')->default(0)]);
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE'), $t->string('TE_LIBELLE'), $t->string('CEV_CODE')]);
    Schema::create('categorie_evenement', fn ($t) => [$t->string('CEV_CODE'), $t->string('CEV_DESCRIPTION')]);
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID'), $t->string('TP_LIBELLE')]);
    Schema::create('qualification', fn ($t) => [$t->integer('P_ID'), $t->integer('PS_ID'), $t->date('Q_EXPIRATION')->nullable()]);
    Schema::create('poste', fn ($t) => [$t->integer('PS_ID'), $t->string('TYPE'), $t->string('DESCRIPTION'), $t->integer('EQ_ID')->nullable()]);
    Schema::create('equipe', fn ($t) => [$t->integer('EQ_ID'), $t->string('EQ_NOM')]);
    (require database_path('migrations/2026_11_01_000700_create_reports_table.php'))->up();

    DB::table('section')->insert([['S_ID' => 10, 'S_PARENT' => 0, 'S_CODE' => 'D26', 'S_DESCRIPTION' => 'Drôme'], ['S_ID' => 20, 'S_PARENT' => 0, 'S_CODE' => 'D38', 'S_DESCRIPTION' => 'Isère']]);
    DB::table('statut')->insert([['S_STATUT' => 'BEN', 'S_DESCRIPTION' => 'Bénévole'], ['S_STATUT' => 'SAL', 'S_DESCRIPTION' => 'Salarié']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Ana', 'P_STATUT' => 'BEN', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_EMAIL' => 'ana@x.test'],
        ['P_ID' => 2, 'P_NOM' => 'Blanc', 'P_PRENOM' => 'Léo', 'P_STATUT' => 'SAL', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_EMAIL' => null],
        ['P_ID' => 3, 'P_NOM' => 'Ancien', 'P_PRENOM' => 'Max', 'P_STATUT' => 'BEN', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 1, 'P_EMAIL' => null],
        ['P_ID' => 4, 'P_NOM' => 'Isère', 'P_PRENOM' => 'Zoé', 'P_STATUT' => 'BEN', 'P_SECTION' => 20, 'P_OLD_MEMBER' => 0, 'P_EMAIL' => null],
    ]);
    DB::table('categorie_evenement')->insert(['CEV_CODE' => 'C_OPE', 'CEV_DESCRIPTION' => 'Opérations']);
    DB::table('type_evenement')->insert([['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Poste de secours', 'CEV_CODE' => 'C_OPE'], ['TE_CODE' => 'FOR', 'TE_LIBELLE' => 'Formation', 'CEV_CODE' => 'C_OPE']]);
    DB::table('evenement')->insert([['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 10, 'E_LIBELLE' => 'Trail'], ['E_CODE' => 2, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'E_LIBELLE' => 'PSC1']]);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 1, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-10-04', 'EH_DUREE' => 6],
        ['E_CODE' => 2, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-14', 'EH_DUREE' => 8],
    ]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 1, 'EH_ID' => 1, 'P_ID' => 1, 'TP_ID' => null, 'EP_DUREE' => null, 'EP_KM' => 40, 'EP_ABSENT' => 0],
        ['E_CODE' => 1, 'EH_ID' => 1, 'P_ID' => 2, 'TP_ID' => null, 'EP_DUREE' => 3, 'EP_KM' => 10, 'EP_ABSENT' => 0],
        ['E_CODE' => 2, 'EH_ID' => 1, 'P_ID' => 1, 'TP_ID' => null, 'EP_DUREE' => null, 'EP_KM' => 0, 'EP_ABSENT' => 0],
        ['E_CODE' => 2, 'EH_ID' => 1, 'P_ID' => 2, 'TP_ID' => null, 'EP_DUREE' => null, 'EP_KM' => 0, 'EP_ABSENT' => 1],
    ]);
    DB::table('poste')->insert([['PS_ID' => 101, 'TYPE' => 'PSC1', 'DESCRIPTION' => 'Prévention', 'EQ_ID' => null]]);
    DB::table('qualification')->insert([
        ['P_ID' => 1, 'PS_ID' => 101, 'Q_EXPIRATION' => now()->subMonth()->toDateString()],
        ['P_ID' => 2, 'PS_ID' => 101, 'Q_EXPIRATION' => now()->addYear()->toDateString()],
    ]);

    // The user sees section 10 only.
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    $scope->shouldReceive('descendantIds')->andReturnUsing(fn (int $id) => [$id]);
    app()->instance(SectionScopeService::class, $scope);
    $features = Mockery::mock(FeatureService::class);
    $features->shouldReceive('isEnabled')->andReturn(false);
    app()->instance(FeatureService::class, $features);
});

afterEach(function () {
    (require database_path('migrations/2026_11_01_000700_create_reports_table.php'))->down();
    foreach (['pompier', 'section', 'statut', 'grade', 'evenement', 'evenement_horaire', 'evenement_participation', 'type_evenement', 'categorie_evenement',
        'type_participation', 'qualification', 'poste', 'equipe'] as $table) {
        Schema::dropIfExists($table);
    }
});

function reportUser(int $pid, bool $admin = false): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid]);
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => $admin && $fid === 14);

    return $user;
}

test('a definition keeps only what the subject allows', function () {
    $def = app(ReportBuilderService::class)->normalize([
        'subject' => 'membres', 'columns' => ['nom', 'P_MDP', 'email'], 'group' => ['email', 'section', 'statut', 'sexe'],
        'filters' => ['membres' => 'nope', 'statut' => 'SAL', 'from' => 'DROP TABLE'], 'sort' => '1; --',
    ]);

    expect($def['columns'])->toBe(['nom', 'email'])
        ->and($def['group'])->toBe(['section', 'statut'])     // email is not groupable, max 2
        ->and($def['filters'])->toMatchArray(['membres' => 'actifs', 'statut' => 'SAL', 'scope' => 'personne'])
        ->and($def['filters'])->not->toHaveKey('from')
        ->and($def['sort'])->toBeNull()
        ->and(app(ReportBuilderService::class)->normalize(['subject' => 'clients'])['subject'])->toBe('membres'); // feature off
});

test('a list report only shows members of the visible sections, with the subject filters', function () {
    $service = app(ReportBuilderService::class);
    $result = $service->run($service->normalize(['subject' => 'membres', 'columns' => ['nom', 'statut', 'email']]));

    expect(array_column($result['rows'], 'nom'))->toBe(['BLANC Léo', 'ROUX Ana'])   // not the former member, not Isère
        ->and(array_column($result['columns'], 'label'))->toBe(['Nom', 'Statut', 'Courriel']);

    $result = $service->run($service->normalize(['subject' => 'membres', 'columns' => ['nom'], 'filters' => ['membres' => 'tous', 'section' => 20]]));
    expect($result['rows'])->toBe([]);                                              // section 20 is not visible
});

test('grouping counts rows and sums hours and kilometres, absents left out', function () {
    $service = app(ReportBuilderService::class);
    $result = $service->run($service->normalize(['subject' => 'participations', 'group' => ['personne'], 'sums' => ['heures', 'km']]));

    expect($result['rows'])->toBe([
        ['personne' => 'BLANC Léo', '_count' => 1, 'heures' => 3.0, 'km' => 10],
        ['personne' => 'ROUX Ana', '_count' => 2, 'heures' => 14.0, 'km' => 40],
    ])->and($result['totals'])->toBe(['_count' => 3.0, 'heures' => 17.0, 'km' => 50.0]);

    $period = $service->run($service->normalize(['subject' => 'participations', 'group' => ['type'], 'filters' => ['from' => '2026-11-01', 'to' => '2026-11-30']]));
    expect($period['rows'])->toBe([['type' => 'Formation', '_count' => 1]]);
});

test('expired competences and formatting', function () {
    $service = app(ReportBuilderService::class);
    $result = $service->run($service->normalize(['subject' => 'competences', 'columns' => ['personne', 'competence'], 'filters' => ['validite' => 'expirees']]));

    expect($result['rows'])->toBe([['personne' => 'ROUX Ana', 'competence' => 'PSC1']])
        ->and($service->format('2026-11-14', 'date'))->toBe('14/11/2026')
        ->and($service->format(1, 'bool'))->toBe('oui')
        ->and($service->format(17.5, 'number'))->toBe('17,5');
});

test('ready-made reports are shared and run; own reports are managed by their owner or permission 14', function () {
    $service = app(ReportBuilderService::class);
    $mine = $service->save('Mes heures', $service->normalize(['subject' => 'participations', 'group' => ['personne'], 'sums' => ['heures']]), false, reportUser(1));

    $saved = $service->saved(reportUser(1));
    expect($saved->pluck('name'))->toContain('Mes heures', 'Effectif par section')
        ->and($service->saved(reportUser(2))->pluck('name'))->not->toContain('Mes heures')
        ->and($service->find($mine, reportUser(2)))->toBeNull()
        ->and($service->canManage($service->find($mine, reportUser(1)), reportUser(1)))->toBeTrue();

    $predefined = $saved->firstWhere('name', 'Effectif par section');
    expect($service->canManage($predefined, reportUser(1)))->toBeFalse()
        ->and($service->canManage($predefined, reportUser(9, admin: true)))->toBeTrue();

    $result = $service->run($service->normalize(json_decode($predefined->definition, true)));
    expect($result['rows'])->toBe([['section' => 'D26 - Drôme', '_count' => 2]]);
});

test('billing and expense reports are tabs of Bilan financier; the old URLs are gone', function () {
    expect(route('statistics.financial-report.billing'))->toEndWith('/statistics/financial-report/billing')
        ->and(route('statistics.financial-report.expenses'))->toEndWith('/statistics/financial-report/expenses')
        ->and(Route::has('billing.reports'))->toBeFalse()
        ->and(Route::has('reports.expenses'))->toBeFalse();

    expect(collect(app('router')->getRoutes()->getRoutes())->contains(fn ($r) => $r->uri() === 'billing/reports'))->toBeFalse();

    $find = function (mixed $node, string $key) use (&$find): ?array {
        if (! is_array($node)) {
            return null;
        }
        if (($node['key'] ?? null) === $key) {
            return $node;
        }
        foreach ($node as $child) {
            if (($hit = $find($child, $key)) !== null) {
                return $hit;
            }
        }

        return null;
    };
    expect($find(config('navigation'), 'companies.billing'))->toBeNull()
        ->and($find(config('navigation'), 'stats.reporting')['permission'])->toBe(27)
        ->and($find(config('navigation'), 'stats.dues')['permission'])->toBe([53, 29, 73, 74, 75]);
});

test('the filing cabinet files subjects and saved reports by theme', function () {
    $service = app(ReportBuilderService::class);
    $mine = $service->save('Mes heures', $service->normalize(['subject' => 'participations', 'group' => ['personne'], 'sums' => ['heures']]), false, reportUser(1));

    $drawers = $service->drawers(reportUser(1));
    expect(array_keys($drawers))->toBe(['personnel', 'activites', 'logistique', 'organisation'])
        ->and($drawers['personnel']['subjects'])->toBe(['membres', 'competences', 'formations'])
        ->and(array_column($drawers['activites']['reports']['participations'], 'id'))->toContain($mine)
        ->and($drawers['activites']['count'])->toBeGreaterThanOrEqual(1)
        ->and(array_sum(array_column($drawers, 'count')))->toBe($service->saved(reportUser(1))->count())
        ->and($service->drawerOf('vehicules'))->toBe('logistique')
        ->and($service->drawerOf('unknown'))->toBe('organisation');

    // Another member does not find the private report in the drawer.
    expect(array_column($service->drawers(reportUser(2))['activites']['reports']['participations'], 'id'))->not->toContain($mine);
});
