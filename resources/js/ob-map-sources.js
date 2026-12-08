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

// Map sources (Configuration ▸ Localisation), printed once per page by <x-ob-map-sources>:
// per type an ordered list, main first then fallbacks; a source with a coverage only serves
// the places inside one of its boxes [west, south, east, north].
let cache = null;

export const mapSources = () => {
    if (cache) return cache;
    const el = document.querySelector('[data-ob-map-sources]');
    cache = el ? JSON.parse(el.textContent) : { plan: [], satellite: [], terrain: [], buildings: [] };
    return cache;
};

export const covers = (source, lng, lat) => !source.coverage?.length
    || source.coverage.some(([w, s, e, n]) => lng >= w && lng <= e && lat >= s && lat <= n);

/** First source of a list serving the point, skipping the ids in `failed`. */
export const pickSource = (list, lng, lat, failed = new Set()) => (
    list.find((s) => !failed.has(s.id) && covers(s, lng, lat)) ?? list.find((s) => !failed.has(s.id)) ?? null
);

/**
 * Leaflet base layer from the raster plan sources: the first one serving the map's centre,
 * the next one after a burst of tile errors.
 */
export const leafletBase = (L, map) => {
    const list = mapSources().plan.filter((s) => s.format === 'raster');
    const failed = new Set();
    let layer = null;
    const use = () => {
        const c = map.getCenter();
        const source = pickSource(list, c.lng, c.lat, failed);
        if (!source) return;
        if (layer) map.removeLayer(layer);
        let errors = 0;
        layer = L.tileLayer(source.url, { attribution: source.attribution, maxZoom: source.max_zoom ?? 19 })
            .on('tileerror', () => {
                errors += 1;
                if (errors === 8) { failed.add(source.id); use(); }
            })
            .addTo(map);
    };
    if (map._loaded) use(); else map.whenReady(use);
};

// World map (Organisation ▸ Carte): only what places a section — water, borders, region and
// city names, major roads. Terrain, land use, buildings, points of interest and minor roads go.
const ROADS = ['motorway', 'trunk', 'primary'];
const PLACES = ['country', 'state', 'city'];
const keepLayer = (l) => {
    const sl = l['source-layer'];
    if (l.type === 'background') return true;
    if (!sl) return false; // hillshade, raster overlays
    if (sl === 'water' || sl === 'boundary') return true;
    if (sl === 'transportation') return !l.filter || ROADS.some((c) => JSON.stringify(l.filter).includes(`"${c}"`));
    if (sl === 'place') return PLACES.some((c) => JSON.stringify(l.filter ?? '').includes(`"${c}"`)) && !JSON.stringify(l.filter ?? '').includes('"village"');
    return false;
};
const roadClass = ['match', ['get', 'class'], ROADS, true, false];

// Theme colours (variables.css) mixed in JS: MapLibre reads hex, not color-mix().
const hex = (v, d) => (/^#[0-9a-f]{6}$/i.test(v) ? v : d);
const mix = (a, b, t) => '#' + [1, 3, 5].map((i) => Math.round(parseInt(a.slice(i, i + 2), 16) * (1 - t) + parseInt(b.slice(i, i + 2), 16) * t)
    .toString(16).padStart(2, '0')).join('');
const recolour = (l, c) => {
    const sl = l['source-layer'];
    const paint = { ...(l.paint ?? {}) };
    if (l.type === 'background') paint['background-color'] = c.land;
    else if (sl === 'water' && l.type === 'fill') { paint['fill-color'] = c.water; delete paint['fill-pattern']; }
    else if (sl === 'boundary') paint['line-color'] = c.border;
    else if (sl === 'transportation' && l.type === 'line') paint['line-color'] = l.id.includes('casing') ? c.land : c.road;
    else if (l.type === 'symbol') Object.assign(paint, { 'text-color': c.text, 'text-halo-color': c.land, 'text-halo-width': 1.2 });
    return { ...l, paint };
};

/**
 * Sparse base for the world map: the first worldwide vector plan style (no coverage box), thinned
 * with keepLayer and painted with the theme's colours, through MapLibre inside Leaflet. Falls back
 * to the raster base when no style can be read.
 */
export const leafletWorldBase = async (L, map) => {
    const source = mapSources().plan.find((s) => s.format === 'style' && !s.coverage?.length);
    try {
        if (!source) throw new Error('no style');
        const r = await fetch(source.url, { headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error(`style ${r.status}`);
        const style = await r.json();
        const css = getComputedStyle(map.getContainer());
        const land = hex(css.getPropertyValue('--ob-surface-solid').trim(), '#ffffff');
        const text = hex(css.getPropertyValue('--ob-text').trim(), '#1f2430');
        const ink = hex(css.getPropertyValue('--ob-ink').trim(), '#2b3a67');
        const c = { land, text, water: mix(land, ink, 0.18), border: mix(land, text, 0.45), road: mix(land, text, 0.3) };
        style.layers = style.layers.filter(keepLayer).map((l) => recolour(
            l['source-layer'] === 'transportation' ? { ...l, filter: l.filter ? ['all', l.filter, roadClass] : roadClass } : l, c,
        ));
        await import('maplibre-gl/dist/maplibre-gl.css');
        window.maplibregl = (await import('maplibre-gl')).default;
        await import('@maplibre/maplibre-gl-leaflet');
        L.maplibreGL({ style, attribution: source.attribution }).addTo(map);
        map.getContainer().classList.add('ob-map-vector'); // already in theme colours: no print tint
    } catch {
        leafletBase(L, map);
    }
};
