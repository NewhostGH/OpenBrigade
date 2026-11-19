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

// SITAC A3 print: the page captures the map as the user sees it (base map canvas plus the
// HTML markers: symbols, texts, captions), north up, cropped to the A3 map frame, builds the
// legend of the symbols on the map, and posts both; the server lays out the sheet (PdfService).
import { ITEMS, pointSvg } from './ob-sitac-symbols';

const MAP_RATIO = 300 / 277; // App\Services\SitacPrintService::MAP_RATIO
const MAX_WIDTH = 3200; // px of the printed map image (≈ 270 dpi over 300 mm)

const nextFrame = (map) => new Promise((resolve) => {
    // The WebGL buffer is only readable right after a frame is drawn.
    map.once('render', () => {
        const c = map.getCanvas();
        const copy = document.createElement('canvas');
        copy.width = c.width;
        copy.height = c.height;
        copy.getContext('2d').drawImage(c, 0, 0);
        resolve(copy);
    });
    map.triggerRepaint();
});
const idle = (map) => new Promise((resolve) => {
    if (map.loaded() && map.areTilesLoaded()) resolve();
    else map.once('idle', resolve);
});

const svgImage = (svg) => new Promise((resolve) => {
    const clone = svg.cloneNode(true);
    const cs = getComputedStyle(svg);
    clone.setAttribute('width', parseFloat(cs.width));
    clone.setAttribute('height', parseFloat(cs.height));
    const url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(clone)], { type: 'image/svg+xml' }));
    const img = new Image();
    img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
    img.onerror = () => { URL.revokeObjectURL(url); resolve(null); };
    img.src = url;
});

const transparent = (c) => !c || c === 'transparent' || /rgba\([^)]*,\s*0\)$/.test(c);

/** Draws one HTML text box (caption, free text) at its rectangle, with its colours and font. */
const drawText = (ctx, el, r) => {
    const cs = getComputedStyle(el);
    if (!transparent(cs.backgroundColor)) {
        ctx.fillStyle = cs.backgroundColor;
        ctx.fillRect(r.x, r.y, r.w, r.h);
    }
    ctx.font = `${cs.fontStyle} ${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
    ctx.fillStyle = cs.color;
    ctx.textBaseline = 'middle';
    ctx.textAlign = 'center';
    const shadow = cs.textShadow && cs.textShadow !== 'none';
    if (shadow) { ctx.strokeStyle = 'white'; ctx.lineWidth = 3; ctx.lineJoin = 'round'; ctx.strokeText(el.textContent, r.x + r.w / 2, r.y + r.h / 2, r.w + 4); }
    ctx.fillText(el.textContent, r.x + r.w / 2, r.y + r.h / 2, r.w + 4);
};

/** Paints the markers (symbols, texts, captions) of the map on the captured canvas. */
const drawMarkers = async (ctx, mapEl, k) => {
    const box = mapEl.getBoundingClientRect();
    for (const marker of mapEl.querySelectorAll('.maplibregl-marker')) {
        // Measure without the marker's own rotation, then draw rotated around its centre.
        const tf = marker.style.transform;
        const angle = Number(/rotateZ\((-?[\d.]+)deg\)/.exec(tf)?.[1] ?? 0);
        marker.style.transform = tf.replace(/rotateZ\([^)]*\)/, '').replace(/rotateX\([^)]*\)/, '');
        const m = marker.getBoundingClientRect();
        const parts = [];
        marker.querySelectorAll(':scope > svg.ob-sym, :scope > .ob-sitac-caption').forEach((el) => {
            const r = el.getBoundingClientRect();
            parts.push({ el, r: { x: r.left - m.left, y: r.top - m.top, w: r.width, h: r.height } });
        });
        if (marker.classList.contains('ob-sitac-txt') || marker.classList.contains('ob-sitac-caption')) parts.push({ el: marker, r: { x: 0, y: 0, w: m.width, h: m.height } });
        marker.style.transform = tf;
        if (m.right < box.left || m.left > box.right || m.bottom < box.top || m.top > box.bottom) continue;

        ctx.save();
        ctx.scale(k, k);
        ctx.translate(m.left - box.left + m.width / 2, m.top - box.top + m.height / 2);
        ctx.rotate((angle * Math.PI) / 180);
        ctx.translate(-m.width / 2, -m.height / 2);
        for (const { el, r } of parts) {
            if (el.tagName.toLowerCase() === 'svg') {
                const img = await svgImage(el);
                if (img) ctx.drawImage(img, r.x, r.y, r.w, r.h);
            } else {
                drawText(ctx, el, r);
            }
        }
        ctx.restore();
    }
};

const toDataUrl = (svg, scale = 2) => new Promise((resolve) => {
    document.body.append(svg); // computed size needs the node in the page
    svgImage(svg).then((img) => {
        const w = Math.ceil(parseFloat(getComputedStyle(svg).width) * scale) || 44;
        const h = Math.ceil(parseFloat(getComputedStyle(svg).height) * scale) || 44;
        svg.remove();
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        if (img) c.getContext('2d').drawImage(img, 0, 0, w, h);
        resolve(c.toDataURL('image/png'));
    });
});

/** A small swatch of a line or area: a stroke, dashed when planned, or a framed area. */
const swatch = (kind, color, planned) => {
    const c = document.createElement('canvas');
    c.width = 88;
    c.height = 44;
    const ctx = c.getContext('2d');
    ctx.strokeStyle = color;
    ctx.lineWidth = 5;
    if (planned) ctx.setLineDash([10, 7]);
    if (kind === 'area') {
        ctx.fillStyle = color;
        ctx.globalAlpha = 0.18;
        ctx.fillRect(8, 8, 72, 28);
        ctx.globalAlpha = 1;
        ctx.strokeRect(8, 8, 72, 28);
    } else {
        ctx.beginPath();
        ctx.moveTo(6, 22);
        ctx.lineTo(82, 22);
        ctx.stroke();
    }
    return c.toDataURL('image/png');
};

/**
 * Legend rows: one per symbol and colour on the map (and per kind of live position), in the
 * order of the graphic chart's families.
 */
const legendOf = async (board, t, colorOf) => {
    const rows = new Map();
    board.features.forEach((f) => {
        const code = f.symbol ?? { point: 'incident.star', text: 'free.text', line: 'free.line', area: 'free.area' }[f.kind];
        if (f.kind === 'text') return;
        const family = f.style?.color ?? ITEMS[code]?.colors[0] ?? 'black';
        const key = `${code}|${family}|${f.style?.planned ? 1 : 0}`;
        if (!rows.has(key)) rows.set(key, { code, kind: f.kind, family, planned: !!f.style?.planned, style: f.style ?? {} });
    });
    const out = [];
    for (const r of rows.values()) {
        if (out.length >= 36) break;
        const color = colorOf(r.family);
        const label = (t.symbols[r.code] ?? t[`kind_${r.kind}`] ?? r.code) + (r.planned ? ` (${t.print_planned})` : '');
        const image = r.kind === 'point'
            ? await toDataUrl(pointSvg(r.code, color, { planned: r.planned, level: r.style.level, code: r.style.code }, ''))
            : swatch(r.kind, color, r.planned);
        out.push({ label, image });
    }
    const green = colorOf('green');
    if (board.teams.some((x) => x.at)) out.push({ label: t.print_live_team, image: await toDataUrl(pointSvg('means.unit', green, { level: 1 }, '')) });
    if (board.interventions.some((x) => x.at)) out.push({ label: t.print_live_intervention, image: await toDataUrl(pointSvg('incident.star', green, {}, '')) });
    if (board.cavs.some((x) => x.at)) out.push({ label: t.print_live_cav, image: await toDataUrl(pointSvg('means.infra', green, { code: 'CAV' }, '')) });
    return out;
};

/**
 * Captures the map and returns the request body of the print route.
 *
 * @param {object} tac x-ob-tacmap API (js/ob-tacmap.js)
 */
export const captureSitac = async (tac, mapEl, board, t, colorOf) => {
    const map = tac.map;
    const view = { bearing: map.getBearing(), pitch: map.getPitch() };
    const turned = Math.abs(view.bearing) > 0.01 || view.pitch > 0.01;
    if (turned) map.jumpTo({ bearing: 0, pitch: 0 });
    try {
        await idle(map);
        const frame = await nextFrame(map);
        const ctx = frame.getContext('2d');
        const k = frame.width / mapEl.getBoundingClientRect().width; // canvas px per CSS px
        await drawMarkers(ctx, mapEl, k);

        // Crop to the A3 map frame, centred, then bring down to MAX_WIDTH.
        let [w, h] = [frame.width, frame.height];
        if (w / h > MAP_RATIO) w = Math.round(h * MAP_RATIO); else h = Math.round(w / MAP_RATIO);
        const out = document.createElement('canvas');
        const down = Math.min(1, MAX_WIDTH / w);
        out.width = Math.round(w * down);
        out.height = Math.round(h * down);
        const o = out.getContext('2d');
        o.fillStyle = 'white';
        o.fillRect(0, 0, out.width, out.height);
        o.drawImage(frame, (frame.width - w) / 2, (frame.height - h) / 2, w, h, 0, 0, out.width, out.height);

        // Metres per pixel of the printed image, at the centre's latitude (web mercator, 512 px tiles).
        const lat = map.getCenter().lat;
        const mppCss = (40075016.686 * Math.cos((lat * Math.PI) / 180)) / (512 * 2 ** map.getZoom());
        const attribution = mapEl.querySelector('.maplibregl-ctrl-attrib-inner')?.textContent?.trim() ?? '';

        return {
            map: out.toDataURL('image/jpeg', 0.9),
            legend: await legendOf(board, t, colorOf),
            mpp: mppCss / k / down,
            base: Object.values(tac.sources ?? {}).join(' · ').slice(0, 60),
            attribution: attribution.slice(0, 300),
        };
    } finally {
        if (turned) map.jumpTo(view);
    }
};
