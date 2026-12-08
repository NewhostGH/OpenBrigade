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

// Tactical map (<x-ob-tacmap>): MapLibre GL with three bases (Plan, Satellite, Relief 2.5D) built
// from the map sources of Options ▸ Localisation (js/ob-map-sources.js): per type, the
// first source serving the map's centre, the next one when it fails. Names and icons can be
// hidden on every base; a click shows the data of the features under it and can ask the server
// for the OpenStreetMap object. Pages draw on top through el.obTacmap.map and re-add their layers
// on the ob:tacmap-style event. Texts from the tiles are inserted with textContent only.
import 'maplibre-gl/dist/maplibre-gl.css';
import { maplibregl } from './ob-maplibre';
import { mapSources, pickSource } from './ob-map-sources';

const STORE = 'ob.tacmap.show';
const NAME_KEYS = ['name:fr', 'name', 'nom', 'toponyme', 'texte'];
// Kind of a feature, from its vector tile layer (IGN PLAN / OpenMapTiles names).
const KINDS = {
    building: [/bati|building/i],
    road: [/route|troncon|transportation|road|voie/i],
    place: [/toponyme|place|lieu|commune|housenumber/i],
    poi: [/poi|equipement|zai|activite/i],
    water: [/water|eau|hydro|waterway/i],
    land: [/landuse|landcover|park|ocs|vegetation|zone/i],
    boundary: [/boundary|limite|admin/i],
    rail: [/rail|ferre/i],
};
// Key facts shown on the card: [label key, property names in priority order, unit].
const FIELDS = [
    ['use', ['usage_1', 'usage1', 'usage', 'nature', 'subclass', 'class', 'amenity', 'shop', 'building']],
    ['height', ['hauteur', 'render_height', 'height'], 'm'],
    ['levels', ['nombre_d_etages', 'nb_etages', 'building:levels', 'levels']],
    ['ground', ['alti_sol', 'altitude_minimale_sol', 'ele'], 'm'],
    ['ref', ['ref', 'numero', 'cpx_numero']],
    ['lanes', ['nombre_de_voies', 'lanes']],
    ['population', ['population']],
    ['operator', ['operator', 'gestionnaire']],
    ['phone', ['phone', 'contact:phone']],
    ['website', ['website', 'contact:website']],
    ['opening', ['opening_hours']],
    ['wheelchair', ['wheelchair']],
];
const TYPES = { plan: ['plan'], satellite: ['plan', 'satellite'], relief: ['plan', 'satellite', 'terrain', 'buildings'] };
const styleCache = new Map();

const fetchJson = (url) => {
    if (!styleCache.has(url)) {
        const p = fetch(url, { headers: { Accept: 'application/json' } }).then((r) => {
            if (!r.ok) throw new Error(`style ${r.status}`);
            return r.json();
        });
        p.catch(() => styleCache.delete(url));
        styleCache.set(url, p);
    }
    return styleCache.get(url).then((s) => structuredClone(s));
};

const raster = (s) => ({ type: 'raster', tiles: [s.url], tileSize: 256, maxzoom: s.max_zoom ?? 19, attribution: s.attribution });

/** Credits every source of a style that does not credit itself; tags them with our source id. */
const credit = (style, s, owners) => {
    Object.entries(style.sources ?? {}).forEach(([id, src]) => {
        if (!src.attribution) src.attribution = s.attribution;
        owners[id] = s.id;
    });
    return style;
};

/**
 * Builds the MapLibre style of a base from the chosen sources ({plan, satellite, terrain,
 * buildings}); `owners` maps each MapLibre source id to the map source it comes from.
 */
export const buildStyle = async (base, chosen, buildingColor, owners = {}) => {
    const plan = chosen.plan;
    let vector = null;
    if (plan?.format === 'style') vector = credit(await fetchJson(plan.url), plan, owners);
    const planStyle = vector ?? (plan
        ? { version: 8, sources: { [`ob-${plan.id}`]: raster(plan) }, layers: [{ id: `ob-${plan.id}`, type: 'raster', source: `ob-${plan.id}` }] }
        : { version: 8, sources: {}, layers: [] });
    if (!vector && plan) owners[`ob-${plan.id}`] = plan.id;
    if (base === 'plan' || !chosen.satellite) return planStyle;

    const sat = chosen.satellite;
    const style = {
        version: 8,
        ...(vector ? { glyphs: vector.glyphs, sprite: vector.sprite } : {}),
        sources: { ...(vector?.sources ?? {}), [`ob-${sat.id}`]: raster(sat) },
        layers: [{ id: `ob-${sat.id}`, type: 'raster', source: `ob-${sat.id}` }],
    };
    owners[`ob-${sat.id}`] = sat.id;
    if (base === 'relief') {
        const dem = chosen.terrain;
        if (dem) {
            style.sources[`ob-${dem.id}`] = {
                type: 'raster-dem', tiles: [dem.url], tileSize: 256,
                encoding: dem.encoding ?? 'terrarium', maxzoom: dem.max_zoom ?? 15, attribution: dem.attribution,
            };
            // The relief and the shading each get their own source (MapLibre renders better).
            style.sources[`ob-${dem.id}-shade`] = { ...style.sources[`ob-${dem.id}`] };
            owners[`ob-${dem.id}`] = dem.id;
            owners[`ob-${dem.id}-shade`] = dem.id;
            style.terrain = { source: `ob-${dem.id}`, exaggeration: 1.3 };
            style.layers.push({ id: 'ob-hillshade', type: 'hillshade', source: `ob-${dem.id}-shade`, paint: { 'hillshade-exaggeration': 0.35 } });
        }
        const b = chosen.buildings;
        if (b) {
            style.sources[`ob-${b.id}`] = b.url.includes('{z}')
                ? { type: 'vector', tiles: [b.url], maxzoom: b.max_zoom ?? 18, attribution: b.attribution }
                : { type: 'vector', url: b.url, attribution: b.attribution };
            owners[`ob-${b.id}`] = b.id;
            style.layers.push({
                id: 'ob-buildings', type: 'fill-extrusion', source: `ob-${b.id}`, 'source-layer': b.layer,
                minzoom: 14,
                paint: {
                    'fill-extrusion-color': buildingColor,
                    'fill-extrusion-height': ['coalesce', ['to-number', ['get', b.height]], 6],
                    'fill-extrusion-opacity': 0.85,
                },
            });
        }
    }
    // Names and icons of the plan, drawn over the imagery.
    if (vector) style.layers.push(...vector.layers.filter((l) => l.type === 'symbol'));
    return style;
};

export const initTacmap = (el) => {
    if (el.obTacmap) return el.obTacmap;
    const c = JSON.parse(el.dataset.config);
    const t = JSON.parse(el.dataset.i18n);
    const sources = mapSources();
    const buildingColor = getComputedStyle(el).getPropertyValue('--ob-tacmap-building').trim() || 'gray';
    const section = el.closest('.ob-tacmap') ?? el.parentElement;
    const notice = section.querySelector('[data-tacmap-notice]');
    const show = { labels: true, icons: true, ...JSON.parse(localStorage.getItem(STORE) || '{}') };
    const originals = new Map(); // symbol layer id → its paint before any toggle
    const failed = new Set(); // map source ids that failed here
    let owners = {}; // MapLibre source id → map source id
    let chosen = {};
    let base = c.base;
    let failures = {};
    let loading = 0;

    const map = new maplibregl.Map({
        container: el,
        style: { version: 8, sources: {}, layers: [] },
        center: [c.center[1], c.center[0]],
        zoom: c.zoom,
        maxPitch: 70,
        attributionControl: { compact: true },
    });
    map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
    map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-left');

    const api = {
        map,
        inspect: true, // pages turn it off while a drawing tool owns the clicks
        popups: true, // false: a click on the map never opens the data card (SITAC on phones)
        get base() { return base; },
        /** Names of the sources in use, per type. */
        get sources() { return Object.fromEntries(Object.entries(chosen).filter(([, s]) => s).map(([k, s]) => [k, s.name])); },
        get show() { return { ...show }; },
        setBase: null,
    };

    const say = (text) => {
        if (!notice) return;
        notice.textContent = text ?? '';
        notice.hidden = !text;
    };

    // Names (text) and icons of every symbol layer, through their opacity so that a layer
    // holding both keeps the other one.
    const applyShow = () => {
        originals.forEach((paint, id) => {
            const layer = map.getLayer(id);
            if (!layer) return;
            if (layer.getLayoutProperty('text-field') !== undefined) map.setPaintProperty(id, 'text-opacity', show.labels ? (paint['text-opacity'] ?? 1) : 0);
            if (layer.getLayoutProperty('icon-image') !== undefined) map.setPaintProperty(id, 'icon-opacity', show.icons ? (paint['icon-opacity'] ?? 1) : 0);
        });
    };

    const choose = () => {
        const centre = map.getCenter();
        const next = {};
        TYPES[base].forEach((type) => { next[type] = pickSource(sources[type] ?? [], centre.lng, centre.lat, failed); });
        return next;
    };
    const same = (a, b) => TYPES[base].every((type) => (a[type]?.id ?? null) === (b[type]?.id ?? null));

    const load = async () => {
        const ticket = ++loading;
        const next = choose();
        const nextOwners = {};
        let style;
        try {
            style = await buildStyle(base, next, buildingColor, nextOwners);
        } catch {
            // The plan's style document cannot be read: next plan source.
            if (next.plan) { failed.add(next.plan.id); say(t.fallback); load(); }
            return;
        }
        if (ticket !== loading) return;
        chosen = next;
        owners = nextOwners;
        failures = {};
        originals.clear();
        style.layers.forEach((l) => { if (l.type === 'symbol') originals.set(l.id, { ...(l.paint ?? {}) }); });
        map.setStyle(style, { diff: false });
        map.easeTo(base === 'relief' ? { pitch: Math.max(map.getPitch(), 55), duration: 600 } : { pitch: 0, bearing: 0, duration: 400 });
    };

    // A burst of tile errors (or a refused one) from a source: use the next source of its type.
    map.on('error', (e) => {
        const owner = owners[e.sourceId];
        if (owner === undefined) return;
        const status = e.error?.status;
        failures[owner] = (failures[owner] ?? 0) + 1;
        if (status === 401 || status === 403 || (failures[owner] >= 8 && !map.areTilesLoaded())) {
            if (failed.has(owner)) return;
            failed.add(owner);
            say(t.fallback);
            load();
        }
    });

    api.setBase = (name) => {
        if (!TYPES[name] || name === base) return;
        base = name;
        say(null);
        load();
    };

    // Moving to a place served by another source (leaving France, say) switches to it.
    map.on('moveend', () => { if (!same(choose(), chosen)) load(); });

    map.on('style.load', () => {
        applyShow();
        el.dispatchEvent(new CustomEvent('ob:tacmap-style', { detail: { base, sources: api.sources, map } }));
    });

    // Click: a card for the place under the cursor (name, kind, coordinates, key facts), the
    // raw data folded away, and the OpenStreetMap object on request.
    const popup = new maplibregl.Popup({ maxWidth: '20rem', className: 'ob-tacmap-popup' });
    const el$ = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };
    const nameOf = (p) => NAME_KEYS.slice(0, 5).map((k) => p[k]).find((v) => v);
    const kindOf = (f) => {
        const layer = String(f.sourceLayer ?? f.layer.id);
        const key = Object.keys(KINDS).find((k) => KINDS[k].some((re) => re.test(layer)));
        return key ? t.kinds[key] : t.kinds.other;
    };
    /** The key facts a feature carries, labelled in French, in a fixed order. */
    const facts = (p) => FIELDS.map(([key, names, unit]) => {
        const name = names.find((n) => p[n] !== undefined && p[n] !== null && p[n] !== '');
        if (!name) return null;
        let v = p[name];
        if (unit === 'm') { const n = Number(v); if (!Number.isFinite(n) || n <= 0) return null; v = `${Math.round(n * 10) / 10} m`; }
        return [t.fields[key], String(v)];
    }).filter(Boolean);
    const table = (rows) => {
        const dl = el$('dl');
        rows.forEach(([k, v]) => dl.append(el$('dt', '', k), el$('dd', '', v)));
        return dl;
    };
    const dms = (v, pos, neg) => {
        const a = Math.abs(v);
        const d = Math.floor(a);
        const m = Math.floor((a - d) * 60);
        const sec = ((a - d - m / 60) * 3600).toFixed(1);
        return `${d}° ${m}′ ${sec}″ ${v >= 0 ? pos : neg}`;
    };
    const coords = (ll) => {
        const box = el$('div', 'ob-tacmap-coords');
        const dec = `${ll.lat.toFixed(5)}, ${ll.lng.toFixed(5)}`;
        const line = el$('div', 'd-flex align-items-center gap-2');
        line.append(el$('span', 'font-monospace', dec));
        const copy = el$('button', 'btn btn-link btn-sm p-0', t.copy);
        copy.type = 'button';
        copy.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(dec); copy.textContent = t.copied; } catch { /* clipboard refused */ }
        });
        line.append(copy);
        box.append(line, el$('div', 'small text-muted', `${dms(ll.lat, 'N', 'S')} · ${dms(ll.lng, 'E', 'O')}`));
        if (map.getTerrain()) {
            const h = map.queryTerrainElevation(ll, { exaggerated: false });
            if (h !== null && h !== undefined) box.append(el$('div', 'small text-muted', `${t.altitude} : ${Math.round(h)} m`));
        }
        return box;
    };
    const rawData = (groups) => {
        const det = el$('details', 'ob-tacmap-raw');
        det.append(el$('summary', 'small', t.all_data));
        groups.forEach(([title, props]) => {
            det.append(el$('div', 'small fw-semibold mt-1', title));
            det.append(table(Object.entries(props).filter(([, v]) => v !== null && v !== undefined && v !== '' && typeof v !== 'object').slice(0, 40).map(([k, v]) => [k, String(v)])));
        });
        return det;
    };
    const looked = new Map(); // rounded place → answer, so moving around asks the server once
    const lookup = async (lngLat, button) => {
        if (!button.isConnected) return;
        button.disabled = true;
        const out = el$('div', 'ob-tacmap-osm');
        try {
            const url = new URL(c.lookup_url, window.location.href);
            url.searchParams.set('lat', String(lngLat.lat));
            url.searchParams.set('lng', String(lngLat.lng));
            const key = `${lngLat.lat.toFixed(4)},${lngLat.lng.toFixed(4)}`;
            if (!looked.has(key)) {
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                looked.set(key, r.ok ? await r.json() : null);
            }
            const data = looked.get(key);
            if (!data || data.error) throw new Error('lookup');
            out.append(el$('div', 'ob-tacmap-data-source', 'OpenStreetMap'));
            out.append(el$('div', 'small', data.name));
            const rows = facts(data.tags ?? {});
            if (rows.length) out.append(table(rows));
            if (data.osm_type && data.osm_id) {
                const a = el$('a', 'small', t.open_osm);
                a.href = `https://www.openstreetmap.org/${encodeURIComponent(data.osm_type)}/${encodeURIComponent(data.osm_id)}`;
                a.target = '_blank';
                a.rel = 'noopener';
                out.append(a);
            }
            if (Object.keys(data.tags ?? {}).length) out.append(rawData([['OpenStreetMap', { type: `${data.category}/${data.type}`, ...data.tags }]]));
        } catch {
            out.textContent = t.lookup_error;
        }
        button.replaceWith(out);
    };
    const sourceName = (f) => Object.values(sources).flat().find((x) => x.id === owners[f.source])?.name ?? f.source;

    map.on('click', (e) => {
        if (!api.inspect || !api.popups) return;
        const seen = new Set();
        const features = map.queryRenderedFeatures(e.point)
            .filter((f) => f.properties && Object.keys(f.properties).length)
            .filter((f) => {
                const key = `${f.sourceLayer ?? f.layer.id}:${f.id ?? JSON.stringify(f.properties)}`;
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            })
            .slice(0, 6);
        // The card is about the most telling feature: a named one first, else a building, else the top one.
        const main = features.find((f) => nameOf(f.properties)) ?? features.find((f) => kindOf(f) === t.kinds.building) ?? features[0];
        const box = el$('div', 'ob-tacmap-data');
        const named = main ? nameOf(main.properties) : undefined;
        // Without a name, the kind is the title (« Bâtiment »), and the address comes from OSM below.
        box.append(el$('div', 'ob-tacmap-data-title', named ?? (main ? kindOf(main) : t.unnamed)));
        if (named) box.append(el$('div', 'ob-tacmap-data-kind', kindOf(main)));
        box.append(coords(e.lngLat));
        if (main) {
            const rows = facts(main.properties);
            if (rows.length) box.append(table(rows));
        }
        const others = features.filter((f) => f !== main).map((f) => [kindOf(f), nameOf(f.properties)]).filter(([, n]) => n);
        if (others.length) {
            box.append(el$('div', 'small fw-semibold mt-1', t.also_here));
            const ul = el$('ul', 'small mb-1 ps-3');
            others.slice(0, 3).forEach(([k, n]) => ul.append(el$('li', '', `${n} (${k.toLowerCase()})`)));
            box.append(ul);
        }
        if (features.length) {
            box.append(rawData(features.map((f) => [`${sourceName(f)} · ${f.sourceLayer ?? f.layer.id}`, f.properties])));
            box.append(el$('div', 'ob-tacmap-data-source', t.source.replace(':name', sourceName(main))));
        }
        if (c.lookup_url) {
            const b = el$('button', 'btn btn-link btn-sm p-0', t.lookup);
            b.type = 'button';
            b.dataset.tacmapLookup = '';
            b.addEventListener('click', () => lookup(e.lngLat, b));
            box.append(b);
            // Without a name, the address comes on its own, if the card is still open a moment later.
            if (!named) setTimeout(() => { if (popup.isOpen()) lookup(e.lngLat, b); }, 700);
        }
        popup.setLngLat(e.lngLat).setDOMContent(box).addTo(map);
    });

    section.querySelectorAll('[data-tacmap-base]').forEach((input) => {
        input.checked = input.value === base;
        input.addEventListener('change', () => { if (input.checked) api.setBase(input.value); });
    });
    section.querySelectorAll('[data-tacmap-toggle]').forEach((b) => {
        const what = b.dataset.tacmapToggle;
        b.setAttribute('aria-pressed', String(show[what]));
        b.addEventListener('click', () => {
            show[what] = !show[what];
            b.setAttribute('aria-pressed', String(show[what]));
            localStorage.setItem(STORE, JSON.stringify(show));
            applyShow();
        });
    });

    load();
    el.obTacmap = api;
    return api;
};

document.querySelectorAll('[data-tacmap]').forEach(initTacmap);
