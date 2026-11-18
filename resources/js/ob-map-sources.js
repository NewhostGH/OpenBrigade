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
        layer = L.tileLayer(source.url, { attribution: source.attribution, maxZoom: source.max_zoom ?? 19, noWrap: Boolean(map.options.maxBounds) })
            .on('tileerror', () => {
                errors += 1;
                if (errors === 8) { failed.add(source.id); use(); }
            })
            .addTo(map);
    };
    if (map._loaded) use(); else map.whenReady(use);
};
