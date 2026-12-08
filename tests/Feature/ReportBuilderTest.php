<?php

use App\Models\User;
use App\Services\FeatureService;
use App\Services\ReportBuilderService;
use App\Services\SectionScopeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Statistiques ▸ Rapports: report builder (#38, replaces export.php).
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

function reportRun(array $input): array
{
    $service = app(ReportBuilderService::class);

    return $service->run($service->normalize($input));
}

test('a definition keeps only what the subject allows', function () {
    $def = app(ReportBuilderService::class)->normalize([
        'version' => 2, 'subject' => 'membres',
        'fields' => [['col' => 'nom'], ['col' => 'P_MDP'], ['col' => 'email', 'agg' => 'sum'], ['col' => 'age', 'agg' => 'avg', 'label' => '<b>Âge</b> moyen']],
        'group' => [['col' => 'section'], ['col' => 'naissance', 'by' => 'month'], ['col' => 'sexe', 'by' => 'month'], ['col' => 'DROP TABLE']],
        'filters' => [['col' => 'nom', 'op' => 'contains', 'value' => 'ro'], ['col' => 'nom', 'op' => 'gt', 'value' => '1'], ['col' => 'P_MDP', 'op' => 'is', 'value' => 'a'],
            ['col' => 'nom', 'op' => '1=1; --', 'value' => 'a'], ['col' => 'age', 'op' => 'between', 'value' => '3', 'value2' => '9']],
        'options' => ['membres' => 'nope', 'statut' => 'SAL', 'inconnu' => 'x'],
        'sort' => [['key' => 'f0', 'dir' => 'desc'], ['key' => '1; --'], ['key' => 'f0']], 'limit' => 999999, 'panel' => 'hologram', 'from' => 'DROP TABLE',
    ]);

    expect(array_column($def['fields'], 'col'))->toBe(['age'])                             // P_MDP is not a column, no sum of a text column; with a grouping the plain fields go
        ->and($def['fields'][0]['label'])->toBe('Âge moyen')
        ->and($def['group'])->toBe([['col' => 'section', 'by' => ''], ['col' => 'naissance', 'by' => 'month'], ['col' => 'sexe', 'by' => '']])
        ->and(array_column($def['filters'], 'op'))->toBe(['contains', 'between'])         // "plus grand que" on text, unknown column, unknown operator
        ->and($def['options'])->toBe(['membres' => 'actifs', 'statut' => 'SAL'])
        ->and($def['sort'])->toBe([['key' => 'f0', 'dir' => 'desc']])
        ->and($def['limit'])->toBe(ReportBuilderService::MAX_ROWS)
        ->and($def['panel'])->toBe('table')
        ->and($def)->not->toHaveKey('from')
        ->and(app(ReportBuilderService::class)->normalize(['subject' => 'clients'])['subject'])->toBe('membres'); // feature off
});

test('grouping counts rows and sums hours and kilometres, absents left out', function () {
    $service = app(ReportBuilderService::class);
    $def = $service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'personne']],
        'fields' => [['col' => '*'], ['col' => 'heures', 'agg' => 'sum'], ['col' => 'km', 'agg' => 'sum']], 'options' => ['absents' => 'non'], 'sort' => [['key' => 'f0', 'dir' => 'desc']]]);
    $result = $service->run($def);

    expect($result['rows'])->toBe([
        ['g0' => 'ROUX Ana', 'f0' => 2, 'f1' => 14.0, 'f2' => 40],
        ['g0' => 'BLANC Léo', 'f0' => 1, 'f1' => 3.0, 'f2' => 10],
    ])->and($result['totals'])->toBe(['f0' => 3.0, 'f1' => 17.0, 'f2' => 50.0])
        ->and(array_column($result['columns'], 'label'))->toBe(['Personne', 'Nombre de lignes', 'Heures (somme)', 'Kilomètres (somme)']);
});

test('a list report only shows members of the visible sections, with the subject filters', function () {
    $result = reportRun(['version' => 2, 'subject' => 'membres', 'fields' => [['col' => 'nom'], ['col' => 'statut'], ['col' => 'email']]]);

    expect(array_column($result['rows'], 'f0'))->toBe(['BLANC Léo', 'ROUX Ana'])   // not the former member, not Isère
        ->and(array_column($result['columns'], 'label'))->toBe(['Nom', 'Statut', 'Courriel']);

    $result = reportRun(['version' => 2, 'subject' => 'membres', 'fields' => [['col' => 'nom']], 'options' => ['membres' => 'tous'], 'section' => 20]);
    expect($result['rows'])->toBe([]);                                              // section 20 is not visible
});

test('every calculation: count, sum, average, minimum, maximum, distinct', function () {
    $result = reportRun(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'activite']], 'fields' => [
        ['col' => '*', 'agg' => 'count'], ['col' => 'heures', 'agg' => 'sum'], ['col' => 'heures', 'agg' => 'avg'], ['col' => 'heures', 'agg' => 'min'],
        ['col' => 'heures', 'agg' => 'max'], ['col' => 'personne', 'agg' => 'distinct'],
    ], 'sort' => [['key' => 'g0', 'dir' => 'asc']]]);

    // Trail: Ana (6 h of the shift) and Léo (3 h); PSC1: Ana (8 h), the absent Léo is left out.
    expect($result['rows'])->toBe([
        ['g0' => 'PSC1', 'f0' => 1, 'f1' => 8.0, 'f2' => 8.0, 'f3' => 8.0, 'f4' => 8.0, 'f5' => 1],
        ['g0' => 'Trail', 'f0' => 2, 'f1' => 9.0, 'f2' => 4.5, 'f3' => 3.0, 'f4' => 6.0, 'f5' => 2],
    ]);
});

test('every operator narrows the rows as its name says', function () {
    $names = fn (array $filters, string $col = 'nom', string $subject = 'membres', array $extra = []) => array_column(reportRun([
        'version' => 2, 'subject' => $subject, 'fields' => [['col' => $col]], 'filters' => $filters, 'options' => ['membres' => 'tous'], 'sort' => [['key' => 'f0']],
    ] + $extra)['rows'], 'f0');

    expect($names([['col' => 'nom', 'op' => 'is', 'value' => 'roux ana']]))->toBe(['ROUX Ana'])
        ->and($names([['col' => 'nom', 'op' => 'not', 'value' => 'roux ana']]))->toBe(['ANCIEN Max', 'BLANC Léo'])
        ->and($names([['col' => 'nom', 'op' => 'contains', 'value' => 'AN']]))->toBe(['ANCIEN Max', 'BLANC Léo', 'ROUX Ana'])
        ->and($names([['col' => 'nom', 'op' => 'starts', 'value' => 'bl']]))->toBe(['BLANC Léo'])
        ->and($names([['col' => 'email', 'op' => 'filled']]))->toBe(['ROUX Ana'])
        ->and($names([['col' => 'email', 'op' => 'empty']]))->toBe(['ANCIEN Max', 'BLANC Léo'])
        ->and($names([['col' => 'statut', 'op' => 'in', 'value' => 'salarié, bénévole']]))->toBe(['ANCIEN Max', 'BLANC Léo', 'ROUX Ana'])
        ->and($names([['col' => 'nom', 'op' => 'contains', 'value' => '%']]))->toBe([])   // a wildcard is a character, not a pattern
        ->and($names([['col' => 'nom', 'op' => 'is', 'value' => 'blanc léo'], ['col' => 'nom', 'op' => 'is', 'value' => 'roux ana', 'or' => true]]))->toBe(['BLANC Léo', 'ROUX Ana']);

    // Numbers and dates, on the participations (hours: Ana 6 + 8, Léo 3 [+ 8 absent]).
    $hours = fn (string $op, string $v, string $v2 = '') => array_column(reportRun(['version' => 2, 'subject' => 'participations', 'fields' => [['col' => 'heures']],
        'filters' => [['col' => 'heures', 'op' => $op, 'value' => $v, 'value2' => $v2]], 'sort' => [['key' => 'f0']]])['rows'], 'f0');
    expect($hours('gt', '3'))->toBe([6.0, 8.0])->and($hours('gte', '3'))->toBe([3.0, 6.0, 8.0])->and($hours('lt', '6'))->toBe([3.0])
        ->and($hours('lte', '6'))->toBe([3.0, 6.0])->and($hours('eq', '8'))->toBe([8.0])->and($hours('ne', '8'))->toBe([3.0, 6.0])
        ->and($hours('between', '4', '7'))->toBe([6.0])->and($hours('gt', 'abc'))->toBe([3.0, 6.0, 8.0]);       // unparsable value: filter dropped

    $dates = fn (string $op, string $v = '', string $v2 = '') => count(reportRun(['version' => 2, 'subject' => 'participations', 'fields' => [['col' => 'date']],
        'filters' => [['col' => 'date', 'op' => $op, 'value' => $v, 'value2' => $v2]]])['rows']);
    expect($dates('eq', '2026-10-04'))->toBe(2)->and($dates('gt', '2026-10-04'))->toBe(1)->and($dates('lt', '2026-11-14'))->toBe(2)
        ->and($dates('between', '2026-10-01', '2026-10-31'))->toBe(2)->and($dates('empty'))->toBe(0)->and($dates('filled'))->toBe(3)
        ->and($dates('eq', '2026-02-31'))->toBe(3);
    Carbon::setTestNow('2026-12-31');                                                              // fixtures are fixed dates: pin today
    expect($dates('last_days', '30'))->toBe(0)->and($dates('last_days', '60'))->toBe(1);
    Carbon::setTestNow();                  // 31 February is not a date: dropped
});

test('a filter on a calculation keeps the groups that reach it (HAVING), a date can be grouped by month', function () {
    $service = app(ReportBuilderService::class);
    $result = $service->run($service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'personne']],
        'fields' => [['col' => '*', 'agg' => 'count']], 'filters' => [['col' => '*', 'op' => 'gte', 'value' => '2']]]));
    expect($result['rows'])->toBe([['g0' => 'ROUX Ana', 'f0' => 2]]);

    $result = $service->run($service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'date', 'by' => 'month']],
        'fields' => [['col' => 'heures', 'agg' => 'sum']], 'sort' => [['key' => 'g0', 'dir' => 'desc']]]));
    expect($result['rows'])->toBe([['g0' => '2026-11', 'f0' => 8.0], ['g0' => '2026-10', 'f0' => 9.0]])
        ->and($service->sql($service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'date', 'by' => 'month']], 'fields' => [['col' => 'heures', 'agg' => 'sum']]])))
        ->toContain('as « Date (mois) »')->toContain('as « Heures (somme) »');
});

test('no hostile column, operator, calculation or value reaches the SQL text', function () {
    $service = app(ReportBuilderService::class);
    $evil = "x'; DROP TABLE pompier; --";
    $def = $service->normalize([
        'version' => 2, 'subject' => 'membres',
        'fields' => [['col' => 'nom', 'label' => $evil], ['col' => 'nom) FROM pompier; --', 'agg' => 'sum'], ['col' => 'age', 'agg' => 'sum) --']],
        'filters' => [['col' => 'nom', 'op' => 'contains', 'value' => $evil], ['col' => 'nom', 'op' => '= 1 OR 1', 'value' => 'a'], ['col' => 'age', 'op' => 'eq', 'value' => '1 OR 1=1'],
            ['col' => 'nom', 'op' => 'in', 'value' => "a', 'b"]],
        'group' => [['col' => 'section; DROP TABLE pompier']], 'sort' => [['key' => 'f0; DROP TABLE pompier']], 'options' => ['statut' => $evil],
    ]);
    $sql = $service->sql($def);

    // The query runs with bound values: the evil strings are data, the table is still there.
    $service->run($def);
    expect(DB::table('pompier')->count())->toBe(4)
        ->and($def['fields'])->toBe([['col' => 'nom', 'agg' => 'value', 'label' => $evil], ['col' => 'age', 'agg' => 'value', 'label' => '']])
        ->and(array_column($def['filters'], 'op'))->toBe(['contains', 'in'])
        ->and($def['group'])->toBe([])
        ->and($def['sort'])->toBe([]);
    // Names typed by the user stay inside the quotes or the « » of the readable query, never a statement of its own.
    $bare = preg_replace("/'(?:[^']|'')*'/", "''", preg_replace('/« [^»]* »/', '«»', $sql));
    expect($bare)->not->toContain('DROP TABLE');
    expect($bare)->not->toContain('OR 1');
});

test('expired competences and formatting', function () {
    $result = reportRun(['version' => 2, 'subject' => 'competences', 'fields' => [['col' => 'personne'], ['col' => 'competence']], 'options' => ['validite' => 'expirees']]);
    $service = app(ReportBuilderService::class);

    expect($result['rows'])->toBe([['f0' => 'ROUX Ana', 'f1' => 'PSC1']])
        ->and($service->format('2026-11-14', 'date'))->toBe('14/11/2026')
        ->and($service->format(1, 'bool'))->toBe('oui')
        ->and($service->format(17.5, 'number'))->toBe('17,5');
});

test('the chart of a result takes the number and labels it with the other columns', function () {
    $service = app(ReportBuilderService::class);
    $chart = $service->chart($service->run($service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'personne']], 'fields' => [['col' => 'heures', 'agg' => 'sum']],
        'sort' => [['key' => 'f0', 'dir' => 'desc']]])));

    expect($chart)->toBe(['label' => 'Heures (somme)', 'labels' => ['ROUX Ana', 'BLANC Léo'], 'values' => [14.0, 3.0], 'total' => 17.0])
        ->and($service->chart($service->run($service->normalize(['version' => 2, 'subject' => 'membres', 'fields' => [['col' => 'nom']]]))))->toBeNull();
});

test('ready-made reports are shared and run; own reports are managed by their owner or permission 14', function () {
    $service = app(ReportBuilderService::class);
    $mine = $service->save('Mes heures', $service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'personne']], 'fields' => [['col' => 'heures', 'agg' => 'sum']]]), false, reportUser(1));

    $saved = $service->saved(reportUser(1));
    expect($saved->pluck('name'))->toContain('Mes heures', 'Effectif par section')
        ->and($service->saved(reportUser(2))->pluck('name'))->not->toContain('Mes heures')
        ->and($service->find($mine, reportUser(2)))->toBeNull()
        ->and($service->canManage($service->find($mine, reportUser(1)), reportUser(1)))->toBeTrue();

    $predefined = $saved->firstWhere('name', 'Effectif par section');
    expect($service->canManage($predefined, reportUser(1)))->toBeFalse()
        ->and($service->canManage($predefined, reportUser(9, admin: true)))->toBeTrue();

    $result = $service->run($service->normalize(json_decode($predefined->definition, true)));
    expect($result['rows'])->toBe([['g0' => 'D26 - Drôme', 'f0' => 2]]);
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
    $mine = $service->save('Mes heures', $service->normalize(['version' => 2, 'subject' => 'participations', 'group' => [['col' => 'personne']], 'fields' => [['col' => 'heures', 'agg' => 'sum']]]), false, reportUser(1));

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
