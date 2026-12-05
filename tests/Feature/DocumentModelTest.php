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

use App\Models\Section;
use App\Services\DocumentModelService;
use App\Services\PdfService;
use App\Services\PersonnelExportService;
use App\Support\Documents\DocumentTypes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/*
 * Unified document editor: a model per type and section, inherited from the parent
 * sections then the organisation, drawn as PDF with the letterhead's header and footer.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->nullable();
        $t->string('S_CODE');
        $t->string('S_DESCRIPTION')->nullable();
    });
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

test('a PDF background (an old letterhead) is drawn under every page', function () {
    $models = app(DocumentModelService::class);
    $page = ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 35, 'right' => 15, 'bottom' => 25, 'left' => 20]];
    $id = $models->save('letterhead', 11, ['name' => 'En-tête', 'page' => $page], 1);
    $background = app(PdfService::class)->html('<p>FOND</p>', ['paper' => false]);
    Storage::disk('local')->put("document-models/{$id}/background.pdf", $background);
    DB::table('ob_document_model')->where('id', $id)->update(['background' => 'background.pdf']);
    $models->save('convention_dps', 0, ['name' => 'Convention', 'page' => $page, 'body_html' => str_repeat('<p>Texte</p>', 120)], 1);

    $pdf = $models->pdf('convention_dps', 11);

    expect($pdf)->toStartWith('%PDF')
        ->and(substr_count($pdf, '/Subtype /Form'))->toBeGreaterThanOrEqual(1);
    Storage::disk('local')->deleteDirectory("document-models/{$id}");
});

test('the browser PDFs get the section\'s letterhead model and its margins', function () {
    $models = app(DocumentModelService::class);
    $models->save('letterhead', 11, ['name' => 'En-tête', 'page' => ['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 50, 'right' => 18, 'bottom' => 30, 'left' => 18]]], 1);
    $section = new Section(['S_ID' => 11]);
    $section->S_ID = 11;

    expect(app(PersonnelExportService::class)->letterheadConfig($section))->toMatchArray([
        'pdf_url' => route('organization.sections.letterhead', 11), 'marge_left' => 18.0, 'texte_top' => 50.0, 'texte_bottom' => 30.0,
    ])->and(app(PersonnelExportService::class)->letterheadConfig(null)['pdf_url'])->toEndWith('pdf/pdf_page.pdf');
});

test('a member card is drawn even when its background and photo are not readable images', function () {
    $models = app(DocumentModelService::class);
    $id = $models->save(DocumentTypes::BADGE, 11, ['name' => 'Carte', 'page' => DocumentTypes::PAGE_CARD,
        'items' => [['kind' => 'photo', 'x' => 3, 'y' => 3, 'w' => 20, 'h' => 25]]], 1);
    Storage::disk('local')->put("document-models/{$id}/background.png", 'not an image');
    DB::table('ob_document_model')->where('id', $id)->update(['background' => 'background.png']);
    $photo = tempnam(sys_get_temp_dir(), 'photo');
    file_put_contents($photo, 'not a photo either');

    $pdf = $models->renderCards([['model' => $models->resolve(DocumentTypes::BADGE, 11), 'tags' => [], 'photo' => $photo, 'qr' => 'x']], 'single');

    expect($pdf)->toStartWith('%PDF');
    unlink($photo);
    Storage::disk('local')->deleteDirectory("document-models/{$id}");
});
