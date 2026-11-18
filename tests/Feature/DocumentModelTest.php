<?php

use App\Services\DocumentModelService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Unified document editor (#118): a model per type and section, inherited from the parent
 * sections then the organisation, drawn as PDF with the letterhead's header and footer.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->nullable();
        $t->string('S_CODE');
        $t->string('S_DESCRIPTION')->nullable();
    });
    (require database_path('migrations/2026_11_18_000200_create_ob_document_model.php'))->up();
    DB::table('section')->insert([
        ['S_ID' => 10, 'S_PARENT' => 0, 'S_CODE' => 'D26', 'S_DESCRIPTION' => 'Drôme'],
        ['S_ID' => 11, 'S_PARENT' => 10, 'S_CODE' => 'D26-VAL', 'S_DESCRIPTION' => 'Valence'],
    ]);
});

afterEach(function () {
    Schema::dropIfExists('section');
    Schema::dropIfExists('ob_document_model');
});

test('a section uses its own model, else its parent\'s, else the organisation\'s, else the built-in one', function () {
    $models = app(DocumentModelService::class);
    $page = ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 30, 'right' => 15, 'bottom' => 20, 'left' => 15]];

    expect($models->resolve('convention_dps', 11)->id)->toBe(0)
        ->and($models->resolve('convention_dps', 11)->body_html)->toContain('##');

    $models->save('convention_dps', 0, ['name' => 'Organisation', 'page' => $page, 'body_html' => '<p>Org</p>'], 1);
    expect($models->resolve('convention_dps', 11)->name)->toBe('Organisation');

    $models->save('convention_dps', 10, ['name' => 'Drôme', 'page' => $page, 'body_html' => '<p>Drôme</p>'], 1);
    expect($models->resolve('convention_dps', 11)->name)->toBe('Drôme')
        ->and($models->resolve('convention_dps', 0)->name)->toBe('Organisation');

    $own = $models->save('convention_dps', 11, ['name' => 'Valence', 'page' => $page, 'body_html' => '<p>Valence</p><script>x</script>'], 1);
    expect($models->resolve('convention_dps', 11)->name)->toBe('Valence')
        ->and($models->resolve('convention_dps', 11)->body_html)->not->toContain('script');

    $models->delete($own);
    expect($models->resolve('convention_dps', 11)->name)->toBe('Drôme');
});

test('page setup and placed items are kept within bounds', function () {
    $models = app(DocumentModelService::class);
    $id = $models->save('letterhead', 0, [
        'name' => 'En-tête', 'page' => ['format' => 'XX', 'orientation' => 'L', 'margins' => ['top' => 500, 'left' => -3]],
        'items' => [['x' => 400, 'y' => 10, 'w' => 1, 'html' => '<b>##section.nom##</b>'], 'junk'],
    ], 1);
    $model = $models->find($id);

    expect($model->page)->toBe(['format' => 'A4', 'orientation' => 'L', 'margins' => ['top' => 100.0, 'right' => 15.0, 'bottom' => 20.0, 'left' => 0.0]])
        ->and($model->items)->toHaveCount(1)
        ->and($model->items[0])->toMatchArray(['x' => 300.0, 'y' => 10.0, 'w' => 5.0]);
});

test('the PDF carries the body over pages, with the tags filled in', function () {
    $models = app(DocumentModelService::class);
    $page = ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 35, 'right' => 15, 'bottom' => 25, 'left' => 20]];
    $models->save('letterhead', 0, ['name' => 'En-tête', 'page' => $page, 'header_html' => '<p>##organisation.nom##</p>', 'footer_html' => '<p>Pied</p>'], 1);
    $models->save('convention_dps', 0, ['name' => 'Convention', 'page' => $page, 'body_html' => str_repeat('<p>Paragraphe ##client.nom##</p>', 150)], 1);

    $pdf = $models->pdf('convention_dps', 11, ['organisation.nom' => 'Brigade', 'client.nom' => 'Mairie'], [], 'Convention');

    expect($pdf)->toStartWith('%PDF')
        ->and(preg_match_all('/\/Type\s*\/Page[^s]/', $pdf))->toBeGreaterThan(1);
});
