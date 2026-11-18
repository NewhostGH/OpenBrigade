<?php

use App\Http\Controllers\EventController;
use App\Models\User;
use App\Services\AnnualReportPdfService;
use App\Services\FeatureService;
use App\Services\ListSearch\Lists\BillableElementList;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Finder\Finder;

/*
 * The 2026-11 UI refresh: bilan annuel worksheets and PDF, the reference tables with their modal,
 * the billable list with mass actions, the hand-drawn permissions sheet, the desk documents.
 */

// ── Labels: nothing hard-coded ───────────────────────────────────────────────

test('every bilan label used by the report service exists in lang/fr/bilan.php', function () {
    $source = file_get_contents(app_path('Services/AnnualReportService.php'));
    preg_match_all("/__\\('bilan\\.([a-z0-9_]+)'/", $source, $used);
    $lang = require lang_path('fr/bilan.php');

    $missing = array_values(array_diff(array_unique($used[1]), array_keys($lang)));

    expect($missing)->toBe([])
        ->and($lang['months'])->toHaveCount(12)
        ->and($lang['weekdays'])->toHaveCount(7);
});

test('the bilan service writes no French sentence of its own', function () {
    $source = file_get_contents(app_path('Services/AnnualReportService.php'));

    expect(preg_match('/[À-ÿ]/u', (string) $source))->toBe(0);
});

test('every Paramétrage tile and group has its words in lang/fr/admin.php', function () {
    $references = require lang_path('fr/admin.php');
    $view = file_get_contents(resource_path('views/admin/references/index.blade.php'));
    preg_match_all('/admin\\.references\\.tiles\\.([a-z_]+)\\.(label|desc)/', $view, $keys, PREG_SET_ORDER);

    foreach ($keys as [, $tile, $part]) {
        expect($references['references']['tiles'][$tile][$part] ?? null)->toBeString("{$tile}.{$part}");
    }
    expect(array_keys($references['references']['groups']))->toBe(['people', 'activity', 'logistics', 'admin']);
});

// ── Bilan annuel PDF ─────────────────────────────────────────────────────────

test('the bilan sheet is drawn as a real PDF from its blocks', function () {
    $bytes = app(AnnualReportPdfService::class)->render('Bilan annuel 2026', 'Section · 16/11/2026', [
        ['kind' => 'heading', 'n' => 'A', 'title' => 'Effectifs', 'icon' => 'users'],
        ['kind' => 'kpis', 'items' => [['label' => 'Membres', 'value' => '12', 'sub' => 'actifs']]],
        ['kind' => 'chart', 'type' => 'bar', 'title' => 'Par mois', 'labels' => ['Jan', 'Fév'], 'series' => [['name' => '2026', 'data' => [3, 5]]], 'note' => '', 'mirror' => false],
        ['kind' => 'chart', 'type' => 'bar', 'title' => 'Deux séries', 'labels' => ['Jan'], 'series' => [['name' => 'A', 'data' => [1]], ['name' => 'B', 'data' => [2]]], 'note' => 'Note', 'mirror' => false],
        ['kind' => 'chart', 'type' => 'pie', 'title' => 'Vide', 'labels' => ['x'], 'series' => [['name' => 'x', 'data' => [0]]], 'note' => '', 'mirror' => false],
        ['kind' => 'table', 'title' => 'Tableau', 'head' => ['Type', 'Nombre'], 'rows' => [['VSAV', 2]], 'num' => [1], 'total' => ['Total', 2]],
    ]);

    expect(substr($bytes, 0, 5))->toBe('%PDF-')->and(strlen($bytes))->toBeGreaterThan(2000);
});

test('the bilan routes are registered, the PDF one for the three sheets only', function () {
    expect(route('statistics.annual-report.pdf', ['sheet' => 'activities']))->toEndWith('/statistics/annual-report/pdf/activities');
    $this->get('/statistics/annual-report/pdf/activities')->assertRedirect('/login');
    $this->get('/statistics/annual-report/pdf/other')->assertNotFound();
});

// ── Billable elements list ───────────────────────────────────────────────────

test('the billable list searches by section, type, name and price and offers mass actions', function () {
    Schema::create('type_element_facturable', function ($t): void {
        $t->string('TEF_CODE')->primary();
        $t->string('TEF_NAME');
    });
    DB::table('type_element_facturable')->insert(['TEF_CODE' => 'PRE', 'TEF_NAME' => 'Prestation']);

    $features = Mockery::mock(FeatureService::class);
    $features->shouldReceive('isEnabled')->with('multi_site')->andReturn(true);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('options')->andReturn([['S_ID' => 1, 'S_CODE' => 'VR', 'S_PARENT' => 0, 'depth' => 0]]);
    $list = new BillableElementList($features, $scope);

    expect(collect($list->fields())->pluck('key')->all())->toBe(['section', 'type', 'name', 'price'])
        ->and($list->defaultColumns())->toBe(['section', 'type', 'name', 'price'])
        ->and($list->bulkPermission())->toBe(29)
        ->and(collect($list->bulkFields())->pluck('key')->all())->toBe(['type', 'price']);
});

// ── Reference tables ─────────────────────────────────────────────────────────

test('a reference list is a table with a modal to add and edit, a filter and a delete guard', function () {
    view()->share('errors', new ViewErrorBag);
    $rows = [(object) ['id' => 7, 'name' => 'Secourisme', 'used' => 3], (object) ['id' => 8, 'name' => 'Permis', 'used' => 0]];

    $html = Blade::render('<x-ob-ref-crud id="demoTable" title="Demo" :rows="$rows"
        :columns="[[\'key\' => \'name\', \'label\' => \'Nom\', \'type\' => \'text\', \'value\' => fn ($r) => $r->name]]"
        :fields="[[\'name\' => \'NAME\', \'label\' => \'Nom\', \'required\' => true], [\'name\' => \'FLAG\', \'label\' => \'Actif\', \'type\' => \'checkbox\']]"
        store-url="/demo" :update-url="fn ($r) => \'/demo/\'.$r->id" :destroy-url="fn ($r) => \'/demo/\'.$r->id"
        :values="fn ($r) => [\'NAME\' => $r->name, \'FLAG\' => 1]" :deletable="fn ($r) => $r->used == 0"
        :confirm="fn ($r) => \'Sure?\'" :extra-actions="fn ($r) => \'<b class=\\\'extra\\\'>x</b>\'"/>', ['rows' => $rows]);

    expect($html)->toContain('id="demoTable"')
        ->toContain('demoTableCreate')->toContain('demoTableEdit')
        ->toContain('data-row-modal="#demoTableEdit"')->toContain('data-url="/demo/7"')
        ->toContain('data-destroy="/demo/8"')->toContain('data-deletable="0"')
        ->toContain('data-ob-ref-filter')->toContain('id="demoTableDelete"')
        ->toContain('class=\'extra\'')
        ->and(str_contains($html, 'data-ob-ref-edit'))->toBeFalse()
        ->and(substr_count($html, 'data-row-modal'))->toBe(2);
});

test('the table can make rows draggable to reorder inside their group', function () {
    $rows = [(object) ['code' => 'A', 'cat' => 'X'], (object) ['code' => 'B', 'cat' => 'X']];

    $html = Blade::render('<x-ob-table :columns="[[\'key\' => \'c\', \'label\' => \'C\', \'type\' => \'text\', \'value\' => fn ($r) => $r->code]]" :items="$rows"
        :reorder="[\'url\' => \'/reorder\', \'id\' => fn ($r) => $r->code, \'group\' => fn ($r) => $r->cat]"/>', ['rows' => $rows]);

    expect($html)->toContain('data-ob-reorder="/reorder"')->toContain('data-ob-reorder-field="category"')
        ->toContain('data-reorder-id="A"')->toContain('data-reorder-group="X"')
        ->and(substr_count($html, 'draggable="true"'))->toBe(2);
});

test('a table without reorder stays as it was', function () {
    $html = Blade::render('<x-ob-table :columns="[]" :items="[]"/>');

    expect(str_contains($html, 'data-ob-reorder') || str_contains($html, 'draggable'))->toBeFalse();
});

// ── Views compile ────────────────────────────────────────────────────────────

test('every reworked view compiles to valid PHP', function () {
    $dirs = ['admin/references', 'admin/permissions', 'billable-element', 'statistics/annual-report', 'event/desk', 'duty'];
    $files = (new Finder)->files()->name('*.blade.php')->in(array_map(fn ($d) => resource_path('views/'.$d), $dirs));
    $broken = [];

    foreach ($files as $file) {
        $php = Blade::compileString($file->getContents());
        $tmp = tempnam(sys_get_temp_dir(), 'bld');
        file_put_contents($tmp, $php);
        exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
        if ($code !== 0) {
            $broken[] = $file->getRelativePathname();
        }
        unlink($tmp);
    }

    expect($broken)->toBe([]);
});

test('the permissions page has no stray character after its sheet', function () {
    $view = file_get_contents(resource_path('views/admin/permissions/index.blade.php'));

    expect(preg_match('/<\/div>\s*-\s*\n/', (string) $view))->toBe(0);
    expect($view)->toContain('nav nav-tabs')->toContain('ob-hab-sheet');
});

// ── Desk ─────────────────────────────────────────────────────────────────────

test('adding an event option without a group no longer fails', function () {
    Schema::create('evenement', function ($t): void {
        $t->string('E_CODE')->primary();
        $t->string('E_LIBELLE')->default('');
    });
    Schema::create('evenement_option', function ($t): void {
        $t->increments('EO_ID');
        $t->string('E_CODE');
        $t->string('EO_TITLE');
        $t->string('EO_TYPE');
        $t->string('EO_COMMENT')->default('');
        $t->integer('EO_ORDER')->default(1);
        $t->integer('EOG_ID')->default(0); // NOT NULL in the legacy schema
    });
    DB::table('evenement')->insert(['E_CODE' => '5', 'E_LIBELLE' => 'Test']);

    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasPermission')->andReturn(true);
    $this->actingAs($user);

    $request = Request::create('/operations/events/5/options', 'POST', ['EO_TITLE' => 'Repas', 'EO_TYPE' => 'checkbox', 'EO_ORDER' => 1]);
    $request->setLaravelSession(app('session.store'));
    app(EventController::class)->optionStore($request, '5');

    expect(DB::table('evenement_option')->where('E_CODE', '5')->value('EOG_ID'))->toBe(0)
        ->and(DB::table('evenement_option')->count())->toBe(1);
});

test('the desk roster hatches absent members instead of fading them', function () {
    $view = file_get_contents(resource_path('views/event/desk/participants.blade.php'));
    $css = file_get_contents(resource_path('css/ob-desk-docs.css'));

    expect(str_contains((string) $view, 'opacity:.6'))->toBeFalse();
    expect($view)->toContain('ob-roster-absent');
    expect($css)->toContain('.ob-roster-absent');
});
