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

// Maps (every map of the app: tactical map, wall maps, mini maps, SITAC). The sources themselves
// are rows of `ob_map_source`, edited in Administration ▸ Configuration ▸ Localisation; `defaults`
// seeds them on install. Sources with `cache` go through the server's caching proxy
// (/maps/proxy/…): tiles, styles, fonts and icons are fetched once, then served from storage.

$france = "-5.3,41.3,9.6,51.1\n-61.9,15.8,-60.9,16.6\n-61.3,14.3,-60.8,14.9\n-54.7,2.1,-51.5,5.9\n55.2,-21.4,55.9,-20.8\n44.9,-13.1,45.4,-12.6";
$ign = '© <a href="https://www.ign.fr/">IGN</a> Géoplateforme';
$ofm = '<a href="https://openfreemap.org">OpenFreeMap</a> © <a href="https://www.openmaptiles.org/">OpenMapTiles</a> © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

return [
    // Base shown first on the tactical map: plan, satellite or relief.
    'default_base' => env('MAP_DEFAULT_BASE', 'plan'),

    // Days a cached tile stays fresh; a missing tile (404) is kept one day.
    'cache_days' => (int) env('MAP_CACHE_DAYS', 30),
    // Seconds to wait for an upstream tile server.
    'timeout' => (int) env('MAP_TIMEOUT', 15),
    // Most tiles one `ob:maps:prefetch` run may download.
    'prefetch_limit' => (int) env('MAP_PREFETCH_LIMIT', 50000),

    // Reverse lookup of the OpenStreetMap object under a click (Nominatim API, called by the
    // server); empty = off.
    'lookup_url' => env('MAP_LOOKUP_URL', 'https://nominatim.openstreetmap.org/reverse'),

    // Types of sources, in the order of the settings page; format = what one source can be.
    'types' => [
        'plan' => ['style', 'raster'],
        'satellite' => ['raster'],
        'terrain' => ['dem'],
        'buildings' => ['vector'],
    ],

    // First sources, per type, in order (main first, then fallbacks).
    'defaults' => [
        ['type' => 'plan', 'format' => 'style', 'name' => 'Plan IGN', 'url' => 'https://data.geopf.fr/annexes/ressources/vectorTiles/styles/PLAN.IGN/standard.json', 'attribution' => $ign, 'coverage' => $france],
        ['type' => 'plan', 'format' => 'style', 'name' => 'OpenFreeMap Liberty', 'url' => 'https://tiles.openfreemap.org/styles/liberty', 'attribution' => $ofm],
        ['type' => 'plan', 'format' => 'raster', 'name' => 'OpenStreetMap', 'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', 'attribution' => '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>', 'max_zoom' => 19, 'prefetch' => false],
        ['type' => 'satellite', 'format' => 'raster', 'name' => 'Orthophotos IGN', 'url' => 'https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=ORTHOIMAGERY.ORTHOPHOTOS&STYLE=normal&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}&FORMAT=image/jpeg', 'attribution' => $ign, 'max_zoom' => 19, 'coverage' => $france],
        ['type' => 'satellite', 'format' => 'raster', 'name' => 'Sentinel-2 cloudless (EOX)', 'url' => 'https://tiles.maps.eox.at/wmts/1.0.0/s2cloudless_3857/default/g/{z}/{y}/{x}.jpg', 'attribution' => '<a href="https://s2maps.eu">Sentinel-2 cloudless</a> by EOX IT Services GmbH (contains modified Copernicus Sentinel data 2016)', 'max_zoom' => 15],
        ['type' => 'terrain', 'format' => 'dem', 'name' => 'AWS Terrain Tiles', 'url' => 'https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png', 'attribution' => '© Mapzen, AWS Terrain Tiles', 'max_zoom' => 15, 'encoding' => 'terrarium'],
        ['type' => 'buildings', 'format' => 'vector', 'name' => 'Bâtiments IGN', 'url' => 'https://data.geopf.fr/tms/1.0.0/PLAN.IGN/{z}/{x}/{y}.pbf', 'attribution' => $ign, 'max_zoom' => 18, 'coverage' => $france, 'layer' => 'bati_surf', 'height_field' => 'hauteur'],
        ['type' => 'buildings', 'format' => 'vector', 'name' => 'Bâtiments OpenFreeMap', 'url' => 'https://tiles.openfreemap.org/planet', 'attribution' => $ofm, 'layer' => 'building', 'height_field' => 'render_height'],
    ],
];
