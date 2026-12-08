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

use App\Http\Middleware\SecurityHeaders;
use App\Models\MapSource;
use App\Models\User;
use App\Services\MapSourceService;
use App\Services\NavigationService;
use App\Services\SecuritySettingService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    (include database_path('migrations/6.0.0/2026_11_14_000100_create_map_source_table.php'))->up();
    Storage::fake('local');
    Cache::flush();
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

function mapAdmin(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'Admin', 'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

function mapSource(string $name): MapSource
{
    return MapSource::query()->where('name', $name)->firstOrFail();
}

test('the migration seeds the default sources in order, per type', function () {
    $plan = app(MapSourceService::class)->sources('plan');

    expect($plan->pluck('name')->all())->toBe(['Plan IGN', 'OpenFreeMap Liberty', 'OpenStreetMap'])
        ->and($plan->first()->boxes())->toHaveCount(6)
        ->and(mapSource('OpenStreetMap')->prefetch)->toBeFalse()
        ->and(MapSource::query()->count())->toBe(count(config('maps.defaults')));
});

test('cached sources reach the browser through the proxy, with their placeholders', function () {
    $config = app(MapSourceService::class)->clientConfig();
    $ortho = mapSource('Orthophotos IGN');

    expect($config['satellite'][0]['url'])->toStartWith(url('/maps/proxy/'.$ortho->id.'/https:data.geopf.fr/wmts?'))
        ->toContain('TILEMATRIX={z}&TILEROW={y}&TILECOL={x}')
        ->and(app(MapSourceService::class)->leafletConfig())->toHaveCount(1);
});

test('the proxy fetches a tile once, then serves it from storage', function () {
    Http::fake(['tile.openstreetmap.org/*' => Http::response('PNG', 200, ['Content-Type' => 'image/png'])]);
    $osm = mapSource('OpenStreetMap');

    foreach ([1, 2] as $_) {
        $this->actingAs(mapAdmin())->get('/maps/proxy/'.$osm->id.'/https:tile.openstreetmap.org/12/2100/1480.png')
            ->assertOk()->assertHeader('Content-Type', 'image/png');
    }
    Http::assertSentCount(1);
    expect(app(MapSourceService::class)->cacheSize()['files'])->toBe(1);
});

test('the proxy rewrites a style document and then allows the hosts it names, not others', function () {
    Http::fake([
        'tiles.openfreemap.org/styles/liberty' => Http::response([
            'version' => 8,
            'glyphs' => 'https://fonts.example.org/{fontstack}/{range}.pbf',
            'sprite' => 'https://tiles.openfreemap.org/sprites/ofm',
            'sources' => ['openmaptiles' => ['type' => 'vector', 'url' => 'https://tiles.openfreemap.org/planet']],
            'layers' => [],
        ]),
        'fonts.example.org/*' => Http::response('glyphs', 200, ['Content-Type' => 'application/x-protobuf']),
    ]);
    $ofm = mapSource('OpenFreeMap Liberty');
    $base = url('/maps/proxy/'.$ofm->id);

    $style = $this->actingAs(mapAdmin())->get('/maps/proxy/'.$ofm->id.'/https:tiles.openfreemap.org/styles/liberty')
        ->assertOk();
    expect($style->headers->get('Cache-Control'))->toContain('no-cache');
    $style = $style->json();
    expect($style['glyphs'])->toBe($base.'/https:fonts.example.org/{fontstack}/{range}.pbf')
        ->and($style['sources']['openmaptiles']['url'])->toBe($base.'/https:tiles.openfreemap.org/planet');

    $this->get('/maps/proxy/'.$ofm->id.'/https:fonts.example.org/Noto%20Sans%20Regular/0-255.pbf')->assertOk();
    Http::assertSent(fn ($r) => $r->url() === 'https://fonts.example.org/Noto%20Sans%20Regular/0-255.pbf');
    $this->get('/maps/proxy/'.$ofm->id.'/https:evil.example.net/x')->assertNotFound();
    $this->get('/maps/proxy/'.$ofm->id.'/http:localhost/admin')->assertNotFound();
});

test('a missing upstream tile is answered 404 and remembered', function () {
    Http::fake(['data.geopf.fr/*' => Http::response('', 404)]);
    $ortho = mapSource('Orthophotos IGN');
    $path = '/maps/proxy/'.$ortho->id.'/https:data.geopf.fr/wmts?SERVICE=WMTS&TILEMATRIX=13&TILEROW=2748&TILECOL=4279';

    $this->actingAs(mapAdmin())->get($path)->assertNotFound();
    $this->get($path)->assertNotFound();
    Http::assertSentCount(1);
});

test('a source without the cache is not proxied and its host joins the CSP', function () {
    mapSource('Sentinel-2 cloudless (EOX)')->update(['cache' => false]);
    $settings = new class extends SecuritySettingService
    {
        public function __construct() {}

        public function get(string $name): string
        {
            return (string) parent::default($name);
        }
    };
    $csp = (string) (new SecurityHeaders($settings))->handle(Request::create('http://example.test/'), fn () => new Response('ok'))->headers->get('Content-Security-Policy');
    $eox = mapSource('Sentinel-2 cloudless (EOX)');

    expect(str_contains($csp, 'https://data.geopf.fr'))->toBeFalse();
    expect($csp)->toContain('https://tiles.maps.eox.at')
        ->and(app(MapSourceService::class)->clientConfig()['satellite'][1]['url'])->toBe($eox->url);
    $this->actingAs(mapAdmin())->get('/maps/proxy/'.$eox->id.'/https:tiles.maps.eox.at/x')->assertNotFound();
});

test('Localisation lists the sources; an admin adds, edits, moves and deletes one', function () {
    $maps = app(MapSourceService::class);
    $html = view('admin.partials.map-sources', ['mapSources' => $maps->sources(null, false)->groupBy('type'), 'mapCache' => $maps->cacheSize()])->render();
    expect($html)->toContain('Fonds de carte')->toContain('Plan IGN')->toContain('Bâtiments OpenFreeMap')->toContain('Secours 2');
    $this->actingAs(mapAdmin());

    $this->post('/admin/maps/sources', [
        'type' => 'satellite', 'name' => 'Ortho locale', 'format' => 'raster',
        'url' => 'https://tiles.brigade.test/ortho/{z}/{x}/{y}.jpg', 'max_zoom' => 20,
        'attribution' => '<a href="https://brigade.test" onclick="x()">Brigade</a><script>alert(1)</script>',
        'coverage' => '4.8,44.8,5.0,45.0', 'cache' => '1', 'enabled' => '1',
    ])->assertRedirect(route('admin.settings'))->assertSessionHas('_settings_tab', 6);
    $new = mapSource('Ortho locale');
    expect($new->position)->toBe(3)->and($new->prefetch)->toBeFalse()
        ->and($new->attribution)->toBe('<a href="https://brigade.test" target="_blank" rel="noopener">Brigade</a>alert(1)');

    $this->post('/admin/maps/sources/'.$new->id.'/move', ['dir' => 'up'])->assertRedirect();
    $this->post('/admin/maps/sources/'.$new->id.'/move', ['dir' => 'up'])->assertRedirect();
    expect(app(MapSourceService::class)->sources('satellite')->pluck('name')->first())->toBe('Ortho locale');

    $this->patch('/admin/maps/sources/'.$new->id, ['name' => 'Ortho SDIS', 'format' => 'raster', 'url' => 'ftp://nope', 'enabled' => '1'])
        ->assertSessionHasErrors('url');
    $this->patch('/admin/maps/sources/'.$new->id, ['name' => 'Ortho SDIS', 'format' => 'raster', 'url' => $new->url, 'coverage' => 'pas une zone'])
        ->assertSessionHasErrors('coverage');
    $this->patch('/admin/maps/sources/'.$new->id, ['name' => 'Ortho SDIS', 'format' => 'raster', 'url' => $new->url])->assertRedirect();
    expect($new->fresh()->name)->toBe('Ortho SDIS')->and($new->fresh()->enabled)->toBeFalse();

    $this->post('/admin/maps/sources', ['type' => 'buildings', 'name' => 'B', 'format' => 'vector', 'url' => 'https://b.test/{z}/{x}/{y}.pbf'])
        ->assertSessionHasErrors(['layer', 'height_field']);
    $this->post('/admin/maps/sources', ['type' => 'plan', 'name' => 'P', 'format' => 'dem', 'url' => 'https://b.test/{z}/{x}/{y}.png'])
        ->assertSessionHasErrors('format');

    $this->delete('/admin/maps/sources/'.$new->id)->assertRedirect();
    expect(MapSource::query()->whereKey($new->id)->exists())->toBeFalse();
});

test('ob:maps:prefetch downloads the tiles of an area for the sources that allow it', function () {
    Http::fake(['*' => Http::response('T', 200, ['Content-Type' => 'image/png'])]);
    MapSource::query()->whereNotIn('name', ['Orthophotos IGN', 'OpenStreetMap'])->update(['enabled' => false]);

    $this->artisan('ob:maps:prefetch', ['west' => 4.88, 'south' => 44.92, 'east' => 4.90, 'north' => 44.94, '--min' => 14, '--max' => 15])
        ->expectsOutputToContain('tiles in the map cache')->assertSuccessful();

    // OpenStreetMap forbids bulk downloads (prefetch off): only the IGN orthophotos were fetched.
    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'openstreetmap'));
    Http::assertSent(fn ($r) => str_contains($r->url(), 'TILEMATRIX=15'));
    $this->artisan('ob:maps:prefetch', ['west' => 5, 'south' => 45, 'east' => 4, 'north' => 46])->assertExitCode(2);
});

test('the OpenStreetMap lookup goes through the server and is kept', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
        'display_name' => 'Mairie, Valence', 'osm_type' => 'way', 'osm_id' => 123, 'category' => 'amenity', 'type' => 'townhall',
        'extratags' => ['building:levels' => '3', 'nested' => ['x']],
    ])]);

    $this->actingAs(mapAdmin())->getJson('/maps/lookup?lat=44.933&lng=4.892')->assertOk()
        ->assertJson(['name' => 'Mairie, Valence', 'osm_type' => 'way', 'osm_id' => '123', 'tags' => ['building:levels' => '3']]);
    $this->getJson('/maps/lookup?lat=44.933&lng=4.892')->assertOk();
    Http::assertSentCount(1);
    $this->getJson('/maps/lookup?lat=99&lng=4')->assertUnprocessable();
});
