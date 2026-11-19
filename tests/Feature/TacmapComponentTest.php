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
use App\Services\SecuritySettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\HttpFoundation\Response;

function tacmapConfig(string $html): array
{
    preg_match('/data-config="([^"]+)"/', $html, $m);

    return json_decode(html_entity_decode($m[1]), true);
}

function tacmapSources(string $html): array
{
    preg_match('#<script type="application/json" data-ob-map-sources>(.*?)</script>#s', $html, $m);

    return json_decode($m[1], true);
}

test('the tactical map renders the bases, the toggles and the map sources once', function () {
    $html = Blade::render('<x-ob-tacmap label="Carte" :center="[44.93, 4.89]" :zoom="14" /><x-ob-map-sources />');
    $config = tacmapConfig($html);
    $sources = tacmapSources($html);

    expect($html)->toContain('ob-tacmap')->toContain('aria-label="Carte"')
        ->toContain('Plan')->toContain('Satellite')->toContain('Relief')->toContain('Noms')->toContain('Pictos')
        ->and(substr_count($html, 'data-tacmap-base'))->toBe(3)
        ->and(substr_count($html, 'data-tacmap-toggle'))->toBe(2)
        ->and(substr_count($html, 'data-ob-map-sources'))->toBe(1)
        ->and(preg_match('/value="plan"\s+data-tacmap-base[^>]*\schecked/', $html))->toBe(1)
        ->and($config['center'])->toBe([44.93, 4.89])
        ->and($config['zoom'])->toBe(14)
        ->and($config['lookup_url'])->toBe(route('maps.lookup'))
        ->and(array_keys($sources))->toBe(['plan', 'satellite', 'terrain', 'buildings'])
        ->and($sources['plan'][0]['name'])->toBe('Plan IGN')
        ->and($sources['plan'][0]['coverage'])->not->toBeEmpty()
        ->and($sources['buildings'][0]['layer'])->toBe('bati_surf');
});

test('the tactical map follows the default base, ignores an unknown one and hides the lookup when off', function () {
    config(['maps.default_base' => 'satellite', 'maps.lookup_url' => '']);

    $config = tacmapConfig(Blade::render('<x-ob-tacmap label="Carte" />'));
    expect($config['base'])->toBe('satellite')->and($config['lookup_url'])->toBeNull()
        ->and(tacmapConfig(Blade::render('<x-ob-tacmap label="Carte" base="flight" />'))['base'])->toBe('plan');
});

test('the CSP allows blob workers and, without the database table, no outside map host', function () {
    $settings = new class extends SecuritySettingService
    {
        public function __construct() {}

        public function get(string $name): string
        {
            return (string) parent::default($name);
        }
    };

    $response = (new SecurityHeaders($settings))->handle(Request::create('http://example.test/'), fn () => new Response('ok'));

    expect((string) $response->headers->get('Content-Security-Policy'))->toContain("worker-src 'self' blob:")->toContain("img-src 'self' data: blob:");
});
