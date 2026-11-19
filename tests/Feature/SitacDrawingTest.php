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

use App\Models\SitacFeature;
use App\Models\SitacSnapshot;
use App\Models\User;
use App\Services\SitacDrawingService;
use App\Services\SitacService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/*
 * H11 SITAC drawing: points, lines, areas and texts of an activity, undo through restore, the
 * board's ETag, and situations frozen by hand or at each main courante entry.
 */

beforeEach(function () {
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE')->primary(), $t->string('TE_LIBELLE')->default(''), $t->integer('TE_MAP')->default(0)]);
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE')->primary(), $t->string('TE_CODE'), $t->integer('S_ID'), $t->integer('E_PARENT')->nullable(), $t->integer('E_CHEF')->nullable(), $t->integer('E_CANCELED')->default(0)]);
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('geolocalisation', fn ($t) => [$t->increments('ID'), $t->string('TYPE', 1), $t->integer('CODE'), $t->integer('CODE2')->default(0), $t->float('LAT'), $t->float('LNG'), $t->integer('ZOOMLEVEL')->nullable(), $t->string('COMMENT', 300)->nullable()]);
    Schema::create('evenement_equipe', fn ($t) => [$t->integer('E_CODE'), $t->integer('EE_ID'), $t->string('EE_NAME'), $t->integer('EE_ORDER')->default(0), $t->string('EE_ADDRESS')->nullable(), $t->integer('IS_ID')->default(1)]);
    Schema::create('intervention_status', fn ($t) => [$t->integer('IS_ID')->primary(), $t->string('IS_DESCRIPTION'), $t->string('IS_COLOR')]);
    Schema::create('evenement_log', fn ($t) => [$t->integer('EL_ID')->primary(), $t->integer('E_CODE'), $t->string('TEL_CODE'), $t->string('EL_TITLE')->nullable(), $t->string('EL_ADDRESS')->nullable(), $t->dateTime('EL_DEBUT'), $t->dateTime('EL_FIN')->nullable()]);
    (include database_path('migrations/6.0.0/2026_11_14_000200_create_sitac_tables.php'))->up();
    DB::table('type_evenement')->insert(['TE_CODE' => 'DPS', 'TE_MAP' => 1]);
    DB::table('evenement')->insert(['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30]);
    DB::table('evenement_equipe')->insert(['E_CODE' => 1, 'EE_ID' => 1, 'EE_NAME' => 'Alpha']);
    DB::table('geolocalisation')->insert([
        ['TYPE' => 'Q', 'CODE' => 1, 'CODE2' => 1, 'LAT' => 44.93, 'LNG' => 4.89],
        ['TYPE' => 'F', 'CODE' => 1, 'CODE2' => 1, 'LAT' => 44.9, 'LNG' => 4.9], // legacy flag: not carried over
    ]);
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

afterEach(function () {
    foreach (['ob_sitac_snapshot', 'ob_sitac_feature', 'type_evenement', 'evenement', 'evenement_chef', 'geolocalisation', 'evenement_equipe', 'intervention_status', 'evenement_log'] as $table) {
        Schema::dropIfExists($table);
    }
});

function drawingChief(): User
{
    $u = Mockery::mock(User::class)->makePartial();
    $u->forceFill(['P_ID' => 7, 'P_NOM' => 'Chef', 'P_PRENOM' => 'Test', 'P_SECTION' => 30, 'P_ACTIF' => 1, 'GP_ID' => 2]);
    $u->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => $p === 15 && $s === 30);
    $u->shouldReceive('hasPermission')->andReturn(true);

    return $u;
}

function drawingViewer(): User
{
    $u = Mockery::mock(User::class)->makePartial();
    $u->forceFill(['P_ID' => 8, 'P_NOM' => 'Vue', 'P_PRENOM' => 'Test', 'P_SECTION' => 30, 'P_ACTIF' => 1, 'GP_ID' => 2]);
    $u->shouldReceive('hasPermissionInSection')->andReturn(false);
    $u->shouldReceive('hasPermission')->andReturnUsing(fn (int $p) => in_array($p, [0, 76], true));

    return $u;
}

test('a chief draws a point, a line, a closed area and a text; the board lists them, not the legacy flags', function () {
    $this->actingAs(drawingChief());
    $point = $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.89, 44.93]], 'label' => '  PC  ', 'style' => ['color' => 'blue', 'size' => 9]])
        ->assertCreated()->json();
    $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'line', 'geometry' => ['type' => 'LineString', 'coordinates' => [[4.8, 44.9], [4.81, 44.91]]], 'style' => ['color' => 'red', 'width' => 40]])->assertCreated();
    $area = $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'area', 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[4.8, 44.9], [4.82, 44.9], [4.82, 44.92]]]]])->assertCreated()->json();
    $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'text', 'label' => 'Secteur 1', 'geometry' => ['type' => 'Point', 'coordinates' => [4.85, 44.95]], 'style' => ['rotation' => -30]])->assertCreated();

    expect($point['label'])->toBe('PC')->and($point['style'])->toBe(['color' => 'blue', 'size' => 3])
        ->and($area['geometry']['coordinates'][0])->toHaveCount(4)
        ->and($area['geometry']['coordinates'][0][3])->toBe([4.8, 44.9]);

    $board = $this->getJson('/operations/events/1/tactical-map/board')->assertOk()->json();
    expect(collect($board['features'])->pluck('kind')->all())->toBe(['point', 'line', 'area', 'text'])
        ->and($board['features'][1]['style']['width'])->toBe(12)
        ->and($board['features'][3]['style']['rotation'])->toBe(330)
        ->and($board)->not->toHaveKey('flags');
});

test('bad drawings are refused', function () {
    $this->actingAs(drawingChief());
    foreach ([
        ['kind' => 'circle', 'geometry' => ['type' => 'Point', 'coordinates' => [4.8, 44.9]]],
        ['kind' => 'point', 'geometry' => ['type' => 'LineString', 'coordinates' => [[4.8, 44.9], [4.9, 44.9]]]],
        ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [400, 44.9]]],
        ['kind' => 'line', 'geometry' => ['type' => 'LineString', 'coordinates' => [[4.8, 44.9]]]],
        ['kind' => 'area', 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[4.8, 44.9], [4.9, 44.9]]]]],
        ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.8, 44.9]], 'style' => ['color' => 'url(javascript:x)']],
        ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.8, 44.9]], 'symbol' => '<svg>'],
    ] as $bad) {
        $this->postJson('/operations/events/1/tactical-map/features', $bad)->assertUnprocessable();
    }
    expect(SitacFeature::query()->count())->toBe(0);
});

test('a feature is edited, deleted and brought back (undo); a viewer may only look', function () {
    $this->actingAs(drawingChief());
    $id = $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.89, 44.93]]])->json('id');

    $this->patchJson("/operations/events/1/tactical-map/features/{$id}", ['label' => 'PMA', 'geometry' => ['type' => 'Point', 'coordinates' => [4.9, 44.94]], 'kind' => 'area'])
        ->assertOk()->assertJson(['kind' => 'point', 'label' => 'PMA', 'geometry' => ['coordinates' => [4.9, 44.94]]]);
    $this->deleteJson("/operations/events/1/tactical-map/features/{$id}")->assertOk();
    expect($this->getJson('/operations/events/1/tactical-map/board')->json('features'))->toBe([]);
    $this->postJson("/operations/events/1/tactical-map/features/{$id}/restore")->assertOk()->assertJson(['label' => 'PMA']);
    $this->patchJson('/operations/events/1/tactical-map/features/999', ['label' => 'x'])->assertNotFound();

    $this->actingAs(drawingViewer());
    $this->getJson('/operations/events/1/tactical-map/board')->assertOk()->assertJsonCount(1, 'features');
    $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.8, 44.9]]])->assertForbidden();
    $this->deleteJson("/operations/events/1/tactical-map/features/{$id}")->assertForbidden();
});

test('the board answers 304 while nothing changed', function () {
    $this->actingAs(drawingChief());
    $first = $this->getJson('/operations/events/1/tactical-map/board')->assertOk();
    $etag = $first->headers->get('ETag');

    $this->getJson('/operations/events/1/tactical-map/board', ['If-None-Match' => $etag])->assertStatus(304);
    $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [4.89, 44.93]]]);
    $this->getJson('/operations/events/1/tactical-map/board', ['If-None-Match' => $etag])->assertOk();
});

test('situations are frozen by hand and at each main courante entry once something is drawn', function () {
    $this->actingAs(drawingChief());
    $sitac = app(SitacService::class);

    $sitac->logged(1, drawingChief());
    expect(SitacSnapshot::query()->count())->toBe(0); // nothing drawn yet

    $this->postJson('/operations/events/1/tactical-map/features', ['kind' => 'point', 'label' => 'PC', 'geometry' => ['type' => 'Point', 'coordinates' => [4.89, 44.93]]]);
    $sitac->logged(1, drawingChief());
    $this->postJson('/operations/events/1/tactical-map/snapshots', ['label' => 'Avant renfort'])->assertCreated()->assertJson(['reason' => 'manual', 'label' => 'Avant renfort']);

    $list = $this->getJson('/operations/events/1/tactical-map/snapshots')->assertOk()->json();
    expect(collect($list)->pluck('reason')->sort()->values()->all())->toBe(['log', 'manual']);

    $geo = $this->get('/operations/events/1/tactical-map/snapshots/'.$list[0]['id'])->assertOk()->assertHeader('Content-Type', 'application/geo+json')->json();
    expect($geo['type'])->toBe('FeatureCollection')
        ->and(collect($geo['features'])->pluck('properties.label')->all())->toBe(['PC', 'Alpha'])
        ->and($geo['features'][1]['geometry']['coordinates'])->toBe([4.89, 44.93]);

    $this->actingAs(drawingViewer());
    $this->postJson('/operations/events/1/tactical-map/snapshots')->assertForbidden();
});

test('the drawing service keeps only known style keys', function () {
    $clean = app(SitacDrawingService::class)->validated(['kind' => 'line', 'geometry' => ['type' => 'LineString', 'coordinates' => [[1, 2], [3, 4]]], 'style' => ['color' => 'green', 'width' => 0, 'onclick' => 'x']], true);

    expect($clean['style'])->toBe(['color' => 'green', 'width' => 1]);

    // Graphic chart keys: planned, level, code (EMUL…), position (R+1), time (1500).
    $chart = app(SitacDrawingService::class)->validated(['kind' => 'line', 'symbol' => 'action.offensive', 'geometry' => ['type' => 'LineString', 'coordinates' => [[1, 2], [3, 4]]],
        'style' => ['color' => 'magenta', 'planned' => 1, 'level' => 9, 'code' => 'emul', 'position' => 'r+1', 'time' => '1500']], true);
    expect($chart['style'])->toBe(['color' => 'magenta', 'planned' => true, 'level' => 4, 'code' => 'EMUL', 'position' => 'R+1', 'time' => '1500'])
        ->and($chart['symbol'])->toBe('action.offensive');
    expect(fn () => app(SitacDrawingService::class)->validated(['kind' => 'point', 'geometry' => ['type' => 'Point', 'coordinates' => [1, 2]], 'style' => ['code' => '<b>']], true))
        ->toThrow(ValidationException::class);
    expect(fn () => app(SitacDrawingService::class)->validated(['kind' => 'text'], true))->toThrow(ValidationException::class);
});

/*
 * H13 A3 print: the page sends the captured map and the legend icons; the sheet is a PDF. A frozen
 * situation prints with its own time; images are checked by their content.
 */
function tinyPng(): string
{
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
}

test('a viewer prints the map on A3, live or as a frozen situation', function () {
    $this->actingAs(drawingChief());
    $snapshot = $this->postJson('/operations/events/1/tactical-map/snapshots', ['label' => 'H0'])->json('id');

    $this->actingAs(drawingViewer());
    $body = ['map' => tinyPng(), 'legend' => [['label' => 'Poste de commandement', 'image' => tinyPng()]], 'mpp' => 1.2, 'base' => 'Plan IGN', 'attribution' => '© IGN'];
    $live = $this->postJson('/operations/events/1/tactical-map/print', $body)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($live->getContent())->toStartWith('%PDF')
        ->and($live->headers->get('Content-Disposition'))->toContain('inline')->toContain('sitac-1-');

    $frozen = $this->postJson('/operations/events/1/tactical-map/print', $body + ['snapshot' => $snapshot])->assertOk();
    $at = SitacSnapshot::query()->findOrFail($snapshot)->taken_at->format('Ymd-Hi');
    expect($frozen->headers->get('Content-Disposition'))->toContain("sitac-1-{$at}");

    $this->postJson('/operations/events/1/tactical-map/print', $body + ['snapshot' => 999])->assertNotFound();
});

test('the print refuses what is not a PNG or JPEG image', function () {
    $this->actingAs(drawingViewer());
    foreach ([
        ['map' => 'data:image/svg+xml;base64,'.base64_encode('<svg/>')],
        ['map' => 'data:image/png;base64,'.base64_encode('not an image')],
        ['map' => tinyPng(), 'legend' => [['label' => 'x', 'image' => 'javascript:alert(1)']]],
        [],
    ] as $bad) {
        $this->postJson('/operations/events/1/tactical-map/print', $bad)->assertUnprocessable();
    }
});
