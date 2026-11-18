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

/** @param {import('leaflet')} L @param {import('leaflet').Map} map @param {{lat: number, lng: number}[]} points */
export async function drawOutlines(L, map, points) {
    const css = getComputedStyle(document.documentElement);
    const ink = css.getPropertyValue('--ob-ink').trim() || '#2b3a67';
    L.geoJSON(world, { interactive: false, style: { color: ink, weight: 1, opacity: 0.6, fill: false } }).addTo(map);

    const codes = new Set();
    points.forEach((p) => {
        const hit = world.features.find((f) => inFeature([p.lng, p.lat], f));
        if (hit?.id) codes.add(hit.id);
    });
    for (const code of codes) {
        const load = regionFile(code);
        if (!load) continue;
        try {
            L.geoJSON(await load(), { interactive: false, style: { color: ink, weight: 0.6, opacity: 0.45, dashArray: '3 3', fill: false } }).addTo(map);
        } catch {
            // the country outline stays
        }
    }
}
