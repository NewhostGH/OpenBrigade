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

// Organisation ▸ Carte: outlines on the Leaflet world map (@amcharts/amcharts5-geodata).
// Every country is outlined (worldLow); the countries that hold a section also show their
// departments / regions, each country's file loaded on its own (Vite splits one chunk per file).
import world from '@amcharts/amcharts5-geodata/json/worldLow.json';
import countries from '@amcharts/amcharts5-geodata/data/countries2';

const files = import.meta.glob('/node_modules/@amcharts/amcharts5-geodata/json/*Low.json', { import: 'default' });

/** Ray casting on one ring of [lng, lat] points. */
const inRing = ([x, y], ring) => {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const [xi, yi] = ring[i];
        const [xj, yj] = ring[j];
        if ((yi > y) !== (yj > y) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) inside = !inside;
    }
    return inside;
};
const inFeature = (pt, f) => {
    const polys = f.geometry.type === 'Polygon' ? [f.geometry.coordinates] : f.geometry.coordinates;
    return polys.some((rings) => inRing(pt, rings[0]) && !rings.slice(1).some((hole) => inRing(pt, hole)));
};

/** The finest « Low » subdivision map of a country: departments first, then its regions. */
const regionFile = (code) => {
    const maps = (countries[code]?.maps ?? []).filter((m) => m.endsWith('Low'));
    const name = maps.find((m) => /Departments?Low$/.test(m)) ?? maps[0];
    return name ? files[`/node_modules/@amcharts/amcharts5-geodata/json/${name}.json`] : null;
};

/**
 * Rings crossing the 180° meridian (Russia, Fiji…) jump from +180 to -180: Leaflet would join the
 * two points with a line across the whole map. Unwrap them: each point stays within 180° of the
 * previous one, the ring runs past the edge instead.
 */
const unwrapRing = (ring) => {
    let shift = 0;
    return ring.map(([x, y], i) => {
        if (i > 0) {
            const prev = ring[i - 1][0];
            if (x - prev > 180) shift -= 360;
            else if (prev - x > 180) shift += 360;
        }
        return [x + shift, y];
    });
};
const unwrap = (geo) => ({
    ...geo,
    features: geo.features.map((f) => ({
        ...f,
        geometry: {
            ...f.geometry,
            coordinates: f.geometry.type === 'Polygon'
                ? f.geometry.coordinates.map(unwrapRing)
                : f.geometry.coordinates.map((poly) => poly.map(unwrapRing)),
        },
    })),
});

/** @param {import('leaflet')} L @param {import('leaflet').Map} map @param {{lat: number, lng: number}[]} points */
export async function drawOutlines(L, map, points) {
    const css = getComputedStyle(document.documentElement);
    const ink = css.getPropertyValue('--ob-ink').trim() || '#2b3a67';
    L.geoJSON(unwrap(world), { interactive: false, style: { color: ink, weight: 1, opacity: 0.6, fill: false } }).addTo(map);

    const codes = new Set();
    points.forEach((p) => {
        const hit = world.features.find((f) => inFeature([p.lng, p.lat], f));
        if (hit?.id) codes.add(hit.id);
    });
    for (const code of codes) {
        const load = regionFile(code);
        if (!load) continue;
        try {
            L.geoJSON(unwrap(await load()), { interactive: false, style: { color: ink, weight: 0.6, opacity: 0.45, dashArray: '3 3', fill: false } }).addTo(map);
        } catch {
            // the country outline stays
        }
    }
}
