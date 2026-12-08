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

// SITAC symbols, after the French graphic chart of the operational tools (GOC, « charte
// graphique »): six elements, colours by family (green people, red fire, blue water, orange special
// risks, magenta command, black routes and default), solid = active, dashed = planned.
// Points are drawn as SVG (built with DOM calls, texts with textContent); lines and areas are
// MapLibre layers plus decorations (arrow heads, triangles, crosses) computed here.

export const FAMILIES = ['green', 'red', 'blue', 'orange', 'magenta', 'black'];

/**
 * The catalogue: element → groups → symbols. `kind` is what is drawn (point, line, area),
 * `colors` the families offered (the first is the default), `fields` the extra inputs.
 */
export const CATALOG = [
    { element: 'zi', groups: [
        { group: 'routes', items: [
            { code: 'route.access', kind: 'line', colors: ['black'] },
            { code: 'route.rocade', kind: 'line', colors: ['black'] },
            { code: 'route.penetrante', kind: 'line', colors: ['black'] },
            { code: 'route.limited', kind: 'line', colors: ['black'] },
            { code: 'route.oneway', kind: 'line', colors: ['black'] },
            { code: 'route.blocked', kind: 'line', colors: ['black'] },
        ] },
        { group: 'water', items: [
            { code: 'water.perennial', kind: 'point', colors: ['blue'], fields: ['label'] },
            { code: 'water.seasonal', kind: 'point', colors: ['blue'], fields: ['label'] },
            { code: 'water.air_refill', kind: 'point', colors: ['blue'], fields: ['label'] },
        ] },
        { group: 'terrain', items: [
            { code: 'terrain.spot_height', kind: 'point', colors: ['black'], fields: ['label'] },
            { code: 'terrain.level', kind: 'point', colors: ['black'], fields: ['label'] },
            { code: 'terrain.slope', kind: 'point', colors: ['black'], fields: ['level', 'rotation'] },
        ] },
        { group: 'danger', items: [
            { code: 'danger.source', kind: 'point', colors: ['red', 'green', 'orange', 'blue'], fields: ['label'] },
            { code: 'danger.target', kind: 'point', colors: ['green', 'red', 'orange', 'blue'], fields: ['label'] },
        ] },
    ] },
    { element: 'incident', groups: [
        { group: 'incident', items: [
            { code: 'incident.star', kind: 'point', colors: ['red', 'green', 'orange', 'blue'], fields: ['label'] },
            { code: 'incident.zone', kind: 'area', colors: ['red', 'green', 'orange', 'blue'], fields: ['label'] },
            { code: 'incident.building', kind: 'point', colors: ['red', 'green', 'orange', 'blue'], fields: ['label'] },
        ] },
    ] },
    { element: 'actions', groups: [
        { group: 'actions', items: [
            { code: 'action.recon', kind: 'line', colors: ['red', 'green', 'orange', 'blue'], fields: ['planned', 'position', 'time'] },
            { code: 'action.offensive', kind: 'line', colors: ['red', 'green', 'orange', 'blue', 'black'], fields: ['planned', 'code', 'position', 'time'] },
            { code: 'action.defense_line', kind: 'line', colors: ['red', 'green', 'orange', 'blue'], fields: ['planned', 'position', 'time'] },
            { code: 'action.defense_perimeter', kind: 'area', colors: ['red', 'green', 'orange', 'blue'], fields: ['planned', 'position', 'time'] },
            { code: 'action.noria', kind: 'line', colors: ['blue', 'red', 'green', 'orange'], fields: ['planned', 'label'] },
        ] },
    ] },
    { element: 'means', groups: [
        { group: 'means', items: [
            { code: 'means.unit', kind: 'point', colors: ['red', 'green', 'orange', 'blue', 'magenta'], fields: ['planned', 'level', 'label'] },
            { code: 'means.other', kind: 'point', colors: ['green', 'red', 'orange', 'blue'], fields: ['planned', 'label'] },
            { code: 'means.air', kind: 'point', colors: ['red', 'green', 'orange', 'blue', 'magenta'], fields: ['planned', 'label'] },
            { code: 'means.pc', kind: 'point', colors: ['magenta'], fields: ['planned', 'level', 'label'] },
            { code: 'means.transit', kind: 'point', colors: ['magenta'], fields: ['planned', 'label', 'rotation'] },
            { code: 'means.infra', kind: 'point', colors: ['green', 'red', 'orange', 'blue', 'black'], fields: ['planned', 'code', 'label'] },
        ] },
    ] },
    { element: 'organisation', groups: [
        { group: 'sectors', items: [
            { code: 'sector.geo', kind: 'area', colors: ['magenta'], fields: ['level', 'label'] },
            { code: 'sector.function', kind: 'point', colors: ['red', 'green', 'orange', 'blue'], fields: ['level', 'label'] },
        ] },
    ] },
    { element: 'context', groups: [
        { group: 'context', items: [
            { code: 'context.north', kind: 'point', colors: ['black'], fields: [] },
            { code: 'context.wind', kind: 'point', colors: ['black'], fields: ['label', 'rotation'] },
            { code: 'context.time', kind: 'point', colors: ['black'], fields: ['label'] },
            { code: 'free.text', kind: 'text', colors: ['black', 'red', 'green', 'blue', 'orange', 'magenta'], fields: ['label', 'rotation'] },
            { code: 'free.line', kind: 'line', colors: ['black', 'red', 'green', 'blue', 'orange', 'magenta'], fields: ['label'] },
            { code: 'free.area', kind: 'area', colors: ['black', 'red', 'green', 'blue', 'orange', 'magenta'], fields: ['label'] },
        ] },
    ] },
];

/** Codes of the offensive actions and of the infrastructures (chart pages 23 and 30). */
export const ACTION_CODES = ['EMUL', 'VENT', 'MED', 'SR', 'RECH', 'SD', 'EPUIS', 'SAUV', 'ALIM', 'REC', 'TRAIT', 'MES', 'OBST'];
export const INFRA_CODES = ['P', 'DZ', 'PRV', 'PMA', 'H', 'MOR', 'MED', 'PSY', 'VET', 'PHAR', 'REST', 'MEC', 'OIL', 'ELEC', 'EMUL', 'CRM'];

export const ITEMS = Object.fromEntries(CATALOG.flatMap((e) => e.groups.flatMap((g) => g.items.map((i) => [i.code, { ...i, element: e.element, group: g.group }]))));

// ── SVG points ────────────────────────────────────────────────────────────────
const NS = 'http://www.w3.org/2000/svg';
const h = (tag, attrs = {}, children = []) => {
    const n = document.createElementNS(NS, tag);
    Object.entries(attrs).forEach(([k, v]) => { if (v !== undefined && v !== null) n.setAttribute(k, String(v)); });
    children.forEach((c) => n.append(c));
    return n;
};
const text = (x, y, value, attrs = {}) => {
    const t = h('text', { x, y, 'text-anchor': 'middle', 'dominant-baseline': 'central', 'font-size': 11, 'font-weight': 700, 'font-family': 'Arial, sans-serif', ...attrs });
    t.textContent = value;
    return t;
};
const dash = (planned) => (planned ? '4 3' : undefined);
const dots = (n, cx, y, c) => Array.from({ length: n }, (_, i) => h('circle', { cx: cx + (i - (n - 1) / 2) * 9, cy: y, r: 3.4, fill: c }));
const ticks = (n, cx, y0, y1, c) => Array.from({ length: n }, (_, i) => h('line', { x1: cx + (i - (n - 1) / 2) * 5, y1: y0, x2: cx + (i - (n - 1) / 2) * 5, y2: y1, stroke: c, 'stroke-width': 2.2 }));
const bowtie = (x, y, w, hh, c, filled) => h('path', { d: `M${x} ${y} L${x + w / 2} ${y + hh / 2} L${x} ${y + hh} Z M${x + w} ${y} L${x + w / 2} ${y + hh / 2} L${x + w} ${y + hh} Z`, fill: filled ? c : 'none', stroke: c, 'stroke-width': 1.6 });

/**
 * SVG of a point symbol. `c` is the resolved colour, `s` the feature style
 * ({planned, level, code, time, position, rotation}), `label` its text.
 */
export const pointSvg = (code, c, s = {}, label = '') => {
    const p = !!s.planned;
    const box = (w, hh, kids) => h('svg', { xmlns: NS, viewBox: `0 0 ${w} ${hh}`, width: w, height: hh, class: 'ob-sym', overflow: 'visible' }, kids);
    const lbl = label ?? '';
    switch (code) {
        case 'water.perennial': return box(24, 24, [h('circle', { cx: 12, cy: 12, r: 10, fill: c })]);
        case 'water.seasonal': return box(24, 24, [h('circle', { cx: 12, cy: 12, r: 10, fill: 'none', stroke: c, 'stroke-width': 2.5 }), h('path', { d: 'M2 12 A10 10 0 0 0 22 12 Z', fill: c })]);
        case 'water.air_refill': return box(24, 24, [h('circle', { cx: 12, cy: 12, r: 10, fill: c }), bowtie(5, 7, 14, 10, 'white', true)]);
        case 'terrain.spot_height': return box(48, 18, [h('circle', { cx: 4, cy: 12, r: 2.2, fill: c }), text(28, 9, lbl || '151', { fill: c, 'font-size': 13, 'font-weight': 400 })]);
        case 'terrain.level': return box(40, 18, [text(20, 9, lbl || 'R+1', { fill: c, 'font-size': 13 })]);
        case 'terrain.slope': {
            const n = Math.max(1, Math.min(3, s.level || 1));
            return box(40, 24, [h('line', { x1: 2, y1: 12, x2: 36, y2: 12, stroke: c, 'stroke-width': 2 }), h('path', { d: 'M2 12 L9 8 L9 16 Z', fill: c }),
                ...Array.from({ length: n }, (_, i) => h('line', { x1: 28 - i * 4, y1: 5, x2: 32 - i * 4, y2: 19, stroke: c, 'stroke-width': 1.6 }))]);
        }
        case 'danger.source': return box(26, 24, [h('path', { d: 'M13 1 L25 23 L1 23 Z', fill: c, stroke: 'white', 'stroke-width': 1 })]);
        case 'danger.target': return box(26, 24, [h('path', { d: 'M1 1 L25 1 L13 23 Z', fill: c, stroke: 'white', 'stroke-width': 1 })]);
        case 'incident.star': return box(26, 26, [h('path', { d: 'M13 1 L16.5 9.5 L25.5 9.8 L18.4 15.4 L21 24.2 L13 19.2 L5 24.2 L7.6 15.4 L0.5 9.8 L9.5 9.5 Z', fill: c, stroke: 'white', 'stroke-width': 0.8 })]);
        case 'incident.building': return box(40, 30, [h('rect', { x: 6, y: 7, width: 28, height: 16, fill: 'none', stroke: c, 'stroke-width': 2 }), h('line', { x1: 20, y1: 1, x2: 20, y2: 29, stroke: c, 'stroke-width': 2 }), h('line', { x1: 0, y1: 15, x2: 40, y2: 15, stroke: c, 'stroke-width': 2 })]);
        case 'means.unit': {
            const n = Math.max(1, Math.min(3, s.level || 1));
            const w = Math.max(50, lbl.length * 7 + 14);
            return box(w, 40, [...ticks(n, w / 2, 0, 12, c), h('rect', { x: 1, y: 12, width: w - 2, height: 26, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), text(w / 2, 25, lbl || 'INC', { fill: c })]);
        }
        case 'means.other': {
            const w = Math.max(50, lbl.length * 7 + 14);
            return box(w, 28, [h('rect', { x: 1, y: 1, width: w - 2, height: 26, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), text(w / 2, 14, lbl || 'SAMU', { fill: c })]);
        }
        case 'means.air': return box(44, 40, [h('rect', { x: 1, y: 1, width: 42, height: 26, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), bowtie(8, 5, 28, 18, c, !p), ...(lbl ? [text(22, 35, lbl, { fill: c, 'font-size': 10 })] : [])]);
        case 'means.pc': {
            const n = (s.level || 3) >= 4 ? 4 : 3;
            const w = Math.max(44, lbl.length * 7 + 14);
            return box(w + 2, 62, [...dots(n, w / 2 + 1, 5, c), h('rect', { x: 1, y: 12, width: w, height: 24, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), h('line', { x1: 1, y1: 36, x2: 1, y2: 62, stroke: c, 'stroke-width': 2.4, 'stroke-dasharray': dash(p) }), text(w / 2 + 1, 24, lbl || 'PC', { fill: c })]);
        }
        case 'means.transit': return box(64, 26, [h('line', { x1: 0, y1: 13, x2: 18, y2: 13, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), h('circle', { cx: 30, cy: 13, r: 11, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), text(30, 13, lbl || '1', { fill: c, 'font-size': 12 }), h('line', { x1: 41, y1: 13, x2: 58, y2: 13, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), h('path', { d: 'M56 8 L64 13 L56 18 Z', fill: c })]);
        case 'means.infra': {
            const w = Math.max(36, (s.code || lbl || 'P').length * 8 + 14);
            return box(w, 34, [h('line', { x1: 4, y1: 2, x2: w - 4, y2: 2, stroke: c, 'stroke-width': 2.4 }), h('rect', { x: 1, y: 7, width: w - 2, height: 26, rx: 7, fill: 'white', 'fill-opacity': 0.85, stroke: c, 'stroke-width': 2, 'stroke-dasharray': dash(p) }), text(w / 2, 20, s.code || lbl || 'P', { fill: c, 'font-size': 12 })]);
        }
        case 'sector.function': {
            const n = Math.max(2, Math.min(3, s.level || 2));
            return box(34, 44, [...dots(n, 17, 4, FAMILY_FALLBACK.magenta), h('path', { d: 'M17 10 L33 26 L1 26 Z', fill: c }), h('path', { d: 'M1 26 L33 26 L17 42 Z', fill: FAMILY_FALLBACK.magenta }), h('path', { d: 'M17 10 L33 26 L17 42 L1 26 Z', fill: 'none', stroke: FAMILY_FALLBACK.magenta, 'stroke-width': 1.2 })]);
        }
        case 'context.north': return box(22, 46, [h('line', { x1: 8, y1: 46, x2: 8, y2: 6, stroke: c, 'stroke-width': 3 }), h('path', { d: 'M8 0 L13 9 L3 9 Z', fill: c }), text(17, 12, 'N', { fill: c, 'font-size': 11, 'font-weight': 400 })]);
        case 'context.wind': return box(70, 26, [h('line', { x1: 66, y1: 20, x2: 10, y2: 20, stroke: c, 'stroke-width': 3 }), h('path', { d: 'M2 20 L12 14 L12 26 Z', fill: c }), text(38, 8, lbl || '20 km/h', { fill: c, 'font-size': 11, 'font-weight': 400 })]);
        case 'context.time': {
            const w = Math.max(60, lbl.length * 7 + 12);
            return box(w, 22, [h('rect', { x: 0.5, y: 0.5, width: w - 1, height: 21, fill: 'white', 'fill-opacity': 0.85, stroke: c }), text(w / 2, 11, lbl || 'T0', { fill: c, 'font-style': 'italic' })]);
        }
        default: return box(22, 22, [h('circle', { cx: 11, cy: 11, r: 8, fill: c, stroke: 'white', 'stroke-width': 2 })]);
    }
};

// Colours used only when the CSS tokens are not there (gallery in tests).
const FAMILY_FALLBACK = { green: '#1fa33a', red: '#e0201b', blue: '#1f4fd6', orange: '#f28c0f', magenta: '#e030c8', black: '#1d1d1d' };

// ── Lines and areas ───────────────────────────────────────────────────────────
const toRad = (d) => (d * Math.PI) / 180;
/** Bearing (degrees, clockwise from north) of a segment, in a local plane. */
export const bearing = (a, b) => {
    const k = Math.cos(toRad((a[1] + b[1]) / 2));
    return (Math.atan2((b[0] - a[0]) * k, b[1] - a[1]) * 180) / Math.PI;
};
const lerp = (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];

/** A line with a square step in its middle (reconnaissance). */
const stepped = (coords) => {
    if (coords.length < 2) return coords;
    const i = Math.floor((coords.length - 1) / 2);
    const a = coords[i];
    const b = coords[i + 1];
    const k = Math.cos(toRad(a[1]));
    const dx = (b[0] - a[0]) * k;
    const dy = b[1] - a[1];
    const len = Math.hypot(dx, dy) || 1;
    const nx = (-dy / len) * len * 0.18 / k;
    const ny = (dx / len) * len * 0.18;
    const p1 = lerp(a, b, 0.4);
    const p2 = lerp(a, b, 0.6);
    return [...coords.slice(0, i + 1), p1, [p1[0] + nx, p1[1] + ny], [p2[0] + nx, p2[1] + ny], p2, ...coords.slice(i + 1)];
};

/** A jagged outline (incident zone): every edge cut in spikes pointing outward. */
const jagged = (ring) => {
    const pts = ring.slice(0, -1);
    const c = pts.reduce((acc, p) => [acc[0] + p[0] / pts.length, acc[1] + p[1] / pts.length], [0, 0]);
    const out = [];
    pts.forEach((a, i) => {
        const b = pts[(i + 1) % pts.length];
        const n = 6;
        for (let j = 0; j < n; j++) {
            const p = lerp(a, b, j / n);
            out.push(p);
            const m = lerp(a, b, (j + 0.5) / n);
            out.push(lerp(c, m, 1.12));
        }
    });
    out.push(out[0]);
    return out;
};

/**
 * Display data of the drawing for the map layers: the shapes (with the paint keys of the
 * symbol) and the decorations (arrow heads, crosses, end ticks) as points with a bearing.
 */
export const displayData = (features, colorOf) => {
    const shapes = [];
    const marks = [];
    features.forEach((f) => {
        if (f.kind !== 'line' && f.kind !== 'area') return;
        const s = f.style ?? {};
        const code = f.symbol ?? (f.kind === 'line' ? 'free.line' : 'free.area');
        const color = colorOf(s.color ?? ITEMS[code]?.colors[0] ?? 'black');
        const base = { id: f.id, kind: f.kind, code, color, planned: !!s.planned, width: s.width ?? 3, selected: !!f.selected };
        let geometry = f.geometry;
        if (code === 'action.recon') geometry = { type: 'LineString', coordinates: stepped(f.geometry.coordinates) };
        if (code === 'incident.zone') geometry = { type: 'Polygon', coordinates: [jagged(f.geometry.coordinates[0])] };
        const style = {
            'route.access': { width: 5 },
            'route.rocade': { width: 3, double: true },
            'route.penetrante': { width: 4 },
            'route.limited': { width: 4, under: true },
            'route.oneway': { width: 4 },
            'route.blocked': { width: 5 },
            'action.offensive': { width: 7 },
            'action.recon': { width: 3 },
            'action.defense_line': { width: 3, teeth: true },
            'action.defense_perimeter': { width: 2.5, teeth: true },
            'action.noria': { width: 4 },
            'sector.geo': { width: 3, dashdot: true },
            'incident.zone': { width: 2 },
        }[code] ?? {};
        shapes.push({ type: 'Feature', id: f.id, geometry, properties: { ...base, width: style.width ?? base.width, double: !!style.double, under: !!style.under, teeth: !!style.teeth, dashdot: !!style.dashdot, fill: f.kind === 'area' && code === 'free.area' } });
        if (f.kind !== 'line') return;
        const cs = geometry.coordinates;
        const end = cs[cs.length - 1];
        const prev = cs[cs.length - 2];
        const head = (icon, at, rot) => marks.push({ type: 'Feature', geometry: { type: 'Point', coordinates: at }, properties: { icon, color, rotation: rot, id: f.id } });
        if (['route.penetrante', 'action.offensive', 'action.recon', 'action.noria', 'route.oneway'].includes(code)) head(code === 'action.offensive' ? 'arrow-big' : 'arrow', end, bearing(prev, end));
        if (code === 'action.noria') head('arrow', cs[0], bearing(cs[1], cs[0]));
        if (code === 'route.blocked') {
            const i = Math.floor((cs.length - 1) / 2);
            head('cross', lerp(cs[i], cs[i + 1], 0.5), bearing(cs[i], cs[i + 1]));
        }
        if (s.time) head('tick', cs[0], bearing(cs[0], cs[1]));
    });
    return { shapes: { type: 'FeatureCollection', features: shapes }, marks: { type: 'FeatureCollection', features: marks } };
};

/** Canvas images for the line decorations, one per icon and colour, added to the map style. */
export const addSymbolImages = (map, colors) => {
    const draw = (name, color, size, fn) => {
        const id = `${name}-${color}`;
        if (map.hasImage(id)) return;
        const cv = document.createElement('canvas');
        cv.width = size;
        cv.height = size;
        const g = cv.getContext('2d');
        g.fillStyle = color;
        g.strokeStyle = color;
        fn(g, size);
        map.addImage(id, g.getImageData(0, 0, size, size), { pixelRatio: 2 });
    };
    Object.values(colors).forEach((c) => {
        draw('arrow', c, 40, (g, s) => { g.beginPath(); g.moveTo(s / 2, 2); g.lineTo(s - 6, s - 4); g.lineTo(6, s - 4); g.closePath(); g.fill(); });
        draw('arrow-big', c, 56, (g, s) => { g.beginPath(); g.moveTo(s / 2, 0); g.lineTo(s - 2, s - 6); g.lineTo(2, s - 6); g.closePath(); g.fill(); });
        draw('cross', c, 56, (g, s) => { g.lineWidth = 7; g.beginPath(); g.moveTo(8, 8); g.lineTo(s - 8, s - 8); g.moveTo(s - 8, 8); g.lineTo(8, s - 8); g.stroke(); });
        draw('tick', c, 40, (g, s) => { g.lineWidth = 6; g.beginPath(); g.moveTo(4, s / 2); g.lineTo(s - 4, s / 2); g.stroke(); });
        draw('tooth', c, 32, (g, s) => { g.beginPath(); g.moveTo(s / 2, 2); g.lineTo(s - 4, s - 2); g.lineTo(4, s - 2); g.closePath(); g.fill(); });
        draw('tooth-open', c, 32, (g, s) => { g.lineWidth = 3.5; g.beginPath(); g.moveTo(s / 2, 4); g.lineTo(s - 5, s - 3); g.lineTo(5, s - 3); g.closePath(); g.stroke(); });
    });
};

/** MapLibre layers of the drawing (sources sitac-shapes and sitac-marks). */
export const symbolLayers = () => [
    { id: 'sitac-area-fill', type: 'fill', source: 'sitac-shapes', filter: ['all', ['==', ['get', 'kind'], 'area'], ['get', 'fill']], paint: { 'fill-color': ['get', 'color'], 'fill-opacity': 0.18 } },
    { id: 'sitac-hit-fill', type: 'fill', source: 'sitac-shapes', filter: ['==', ['get', 'kind'], 'area'], paint: { 'fill-color': '#000', 'fill-opacity': 0.01 } },
    { id: 'sitac-under', type: 'line', source: 'sitac-shapes', filter: ['get', 'under'], paint: { 'line-color': ['get', 'color'], 'line-width': 2, 'line-offset': 7, 'line-dasharray': [2, 2] } },
    { id: 'sitac-double', type: 'line', source: 'sitac-shapes', filter: ['get', 'double'], paint: { 'line-color': ['get', 'color'], 'line-width': ['get', 'width'], 'line-offset': -4 } },
    { id: 'sitac-solid', type: 'line', source: 'sitac-shapes', filter: ['all', ['!', ['get', 'planned']], ['!', ['get', 'dashdot']]], layout: { 'line-cap': 'round', 'line-join': 'round' }, paint: { 'line-color': ['get', 'color'], 'line-width': ['get', 'width'], 'line-offset': ['case', ['get', 'double'], 4, 0] } },
    { id: 'sitac-planned', type: 'line', source: 'sitac-shapes', filter: ['all', ['get', 'planned'], ['!', ['get', 'dashdot']]], paint: { 'line-color': ['get', 'color'], 'line-width': ['get', 'width'], 'line-dasharray': [2, 1.4] } },
    { id: 'sitac-dashdot', type: 'line', source: 'sitac-shapes', filter: ['get', 'dashdot'], paint: { 'line-color': ['get', 'color'], 'line-width': ['get', 'width'], 'line-dasharray': [5, 1.5, 0.6, 1.5] } },
    { id: 'sitac-teeth', type: 'symbol', source: 'sitac-shapes', filter: ['get', 'teeth'], layout: { 'symbol-placement': 'line', 'symbol-spacing': 26, 'icon-image': ['concat', ['case', ['get', 'planned'], 'tooth-open', 'tooth'], '-', ['get', 'color']], 'icon-offset': [0, -9], 'icon-allow-overlap': true, 'icon-rotation-alignment': 'map' } },
    { id: 'sitac-selected', type: 'line', source: 'sitac-shapes', filter: ['get', 'selected'], paint: { 'line-color': '#0b84ff', 'line-width': ['+', ['get', 'width'], 6], 'line-opacity': 0.35 } },
    { id: 'sitac-marks', type: 'symbol', source: 'sitac-marks', layout: { 'icon-image': ['concat', ['get', 'icon'], '-', ['get', 'color']], 'icon-rotate': ['get', 'rotation'], 'icon-rotation-alignment': 'map', 'icon-allow-overlap': true, 'icon-ignore-placement': true } },
];

/** Layers whose features a click selects. */
export const HIT_LAYERS = ['sitac-solid', 'sitac-planned', 'sitac-dashdot', 'sitac-hit-fill', 'sitac-double'];
