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

// Hand-drawn charts: rough.js strokes and hachure fills in SVG, handwritten labels, rounded
// values. Precision lives in the reports; here « ~120 » is enough. The exact figures stay in the
// SVG's aria-label and in a <title> per mark.
import { intlLocale } from './ob-lang.js';
import rough from 'roughjs';

const NS = 'http://www.w3.org/2000/svg';

/** Rounded written value: exact up to 20, then « ~35 », « ~120 », « ~1 200 ». */
/** Rounded percentage: « ~70 % » (nearest 5). */
export function approxPercent(n) {
    return '~' + Math.round(Number(n) / 5) * 5 + ' %';
}

export function approx(n) {
    const v = Math.round(Number(n) || 0);
    if (v <= 20) return String(v);
    const step = v < 100 ? 5 : v < 1000 ? 10 : v < 10000 ? 50 : 500;
    return '~' + (Math.round(v / step) * step).toLocaleString(intlLocale());
}

export function token(name, fallback = '#2b3a67') {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
}

export const palette = () => ['--ob-ink', '--ob-red-ink', '--ob-ok-ink', '--ob-accent', '--ob-pink', '--ob-print-ink'].map((t) => token(t));

function svg(host, width, height, label) {
    host.replaceChildren();
    const el = document.createElementNS(NS, 'svg');
    el.setAttribute('viewBox', `0 0 ${width} ${height}`);
    el.setAttribute('width', '100%');
    el.setAttribute('role', 'img');
    el.setAttribute('aria-label', label);
    el.classList.add('ob-sketch');
    host.appendChild(el);
    return el;
}

function text(parent, str, x, y, { anchor = 'middle', size = 14, color, cls = '' } = {}) {
    const t = document.createElementNS(NS, 'text');
    t.setAttribute('x', x);
    t.setAttribute('y', y);
    t.setAttribute('text-anchor', anchor);
    t.setAttribute('font-size', size);
    t.setAttribute('class', `ob-sketch-text ${cls}`);
    if (color) t.setAttribute('fill', color);
    t.textContent = str;
    parent.appendChild(t);
    return t;
}

function mark(parent, node, title) {
    const g = document.createElementNS(NS, 'g');
    g.appendChild(node);
    if (title) {
        const t = document.createElementNS(NS, 'title');
        t.textContent = title;
        g.appendChild(t);
    }
    parent.appendChild(g);
}

/** Bars: labels[], values[], ink colour. Hachured rectangles on a pencilled baseline. */
export function bars(host, labels, values, color, { height = 230, unit = '', rotate = false } = {}) {
    if (rotate) height += 46;
    const width = Math.max(host.clientWidth || 480, 260);
    const label = labels.map((l, i) => `${l} : ${values[i]}${unit}`).join(', ');
    const el = svg(host, width, height, label);
    const rc = rough.svg(el);
    const top = 26;
    const base = height - (rotate ? 74 : 28);
    const max = Math.max(1, ...values);
    const slot = (width - 16) / labels.length;
    const bw = Math.min(34, slot * 0.62);

    el.appendChild(rc.line(6, base, width - 6, base, { stroke: token('--ob-sheet-text', '#1f2430'), strokeWidth: 1.4, roughness: 1.6, seed: 7 }));

    labels.forEach((l, i) => {
        const x = 8 + slot * i + (slot - bw) / 2;
        const h = Math.max(values[i] > 0 ? 4 : 0, ((base - top) * values[i]) / max);
        if (values[i] > 0) {
            mark(el, rc.rectangle(x, base - h, bw, h, {
                fill: color, fillStyle: 'hachure', fillWeight: 1.6, hachureGap: 5, hachureAngle: -41 + (i % 3) * 4,
                stroke: color, strokeWidth: 1.6, roughness: 1.4, seed: 11 + i,
            }), `${l} : ${values[i]}${unit}`);
            text(el, approx(values[i]), x + bw / 2, base - h - 7, { size: 21, color, cls: 'ob-sketch-marker' });
        }
        const name = text(el, l, x + bw / 2, base + (rotate ? 16 : 20), { size: 17, color: token('--ob-muted', '#5b6575'), anchor: rotate ? 'end' : 'middle' });
        if (rotate) name.setAttribute('transform', `rotate(-38 ${x + bw / 2} ${base + 16})`);
    });
}

/** Ring: { name: value }. Hachured arcs, then a handwritten key with rounded values and shares. */
export function ring(host, data, colors, { height = 220 } = {}) {
    const names = Object.keys(data);
    const values = names.map((n) => Number(data[n]));
    const total = values.reduce((a, b) => a + b, 0) || 1;
    const width = Math.max(host.clientWidth || 480, 260);
    const wide = width >= 440;
    const size = wide ? height : Math.min(width - 20, 200);
    const el = svg(host, width, wide ? height : size + names.length * 22 + 10, names.map((n, i) => `${n} : ${values[i]}`).join(', '));
    const rc = rough.svg(el);
    const cx = (wide ? size / 2 : width / 2) + 6;
    const cy = size / 2 + 4;
    const r = size / 2 - 10;

    let angle = -Math.PI / 2;
    values.forEach((v, i) => {
        const a = (v / total) * Math.PI * 2;
        const color = colors[i % colors.length];
        if (a > 0.02) {
            mark(el, rc.arc(cx, cy, r * 2, r * 2, angle, angle + a - 0.03, true, {
                fill: color, fillStyle: 'hachure', fillWeight: 1.5, hachureGap: 5, hachureAngle: -30 + i * 20,
                stroke: color, strokeWidth: 1.5, roughness: 1.3, seed: 31 + i,
            }), `${names[i]} : ${v}`);
        }
        angle += a;
    });
    // Hole: a paper-coloured scribble so it reads as a ring.
    el.appendChild(rc.circle(cx, cy, r * 0.9, { fill: token('--ob-sheet-bg', '#fffefa'), fillStyle: 'solid', stroke: token('--ob-sheet-bg', '#fffefa'), roughness: 1.2, seed: 5 }));
    text(el, approx(total), cx, cy + 8, { size: 30, color: token('--ob-ink'), cls: 'ob-sketch-marker' });

    const kx = wide ? size + 24 : 12;
    let ky = wide ? 22 : size + 24;
    const rows = Math.min(names.length, wide ? Math.floor((height - 10) / 24) : names.length);
    for (let i = 0; i < rows; i++) {
        el.appendChild(rc.rectangle(kx, ky - 11, 14, 12, { fill: colors[i % colors.length], fillStyle: 'hachure', stroke: colors[i % colors.length], roughness: 1.2, seed: 50 + i }));
        text(el, `${names[i]}  ${approx(values[i])}`, kx + 22, ky, { anchor: 'start', size: 19, color: token('--ob-sheet-text', '#1f2430') });
        ky += 24;
    }
}

/** Redraw when the host width changes (card resize, rotation). */
export function onResize(host, draw) {
    let last = host.clientWidth;
    new ResizeObserver(() => {
        if (Math.abs(host.clientWidth - last) > 8) {
            last = host.clientWidth;
            draw();
        }
    }).observe(host);
}

// ── Scribbles around and behind elements (napkin) ────────────────────────────

/** A transparent SVG laid first in `host`, sized to it; returns [svg, rough, width, height]. */
function overlay(host) {
    host.querySelector(':scope > .ob-scribble')?.remove();
    const w = host.offsetWidth;
    const h = host.offsetHeight;
    const el = document.createElementNS(NS, 'svg');
    el.setAttribute('class', 'ob-scribble');
    el.setAttribute('viewBox', `0 0 ${w} ${h}`);
    el.setAttribute('aria-hidden', 'true');
    host.prepend(el);
    return [el, rough.svg(el), w, h];
}

let seedCounter = 100;

/** Circle each [data-sketch="circle"] element and underline each [data-sketch-underline], redrawn on resize. */
export function scribbles(root = document) {
    const pen = token('--ob-ink');
    const draw = (host) => {
        const [el, rc, w, h] = overlay(host);
        const seed = Number(host.dataset.seed) || (host.dataset.seed = ++seedCounter);
        const opt = { stroke: pen, strokeWidth: 1.6, roughness: 1.8, seed: Number(host.dataset.seed), fill: 'none' };
        // Two loose laps of the pen around the figure.
        el.appendChild(rc.ellipse(w / 2, h / 2, w - 4, h - 2, { ...opt, strokeWidth: 2 }));
        el.appendChild(rc.ellipse(w / 2 + 2, h / 2 - 1, w - 8, h - 6, { ...opt, strokeWidth: 1.2, seed: seed + 3 }));
    };
    root.querySelectorAll('[data-sketch]').forEach((host) => {
        draw(host);
        let width = host.offsetWidth;
        new ResizeObserver(() => {
            if (Math.abs(host.offsetWidth - width) > 6) {
                width = host.offsetWidth;
                draw(host);
            }
        }).observe(host);
    });

    // A squiggle under each caption.
    root.querySelectorAll('[data-sketch-underline]').forEach((cap) => {
        const w = cap.offsetWidth;
        const el = document.createElementNS(NS, 'svg');
        el.setAttribute('class', 'ob-sketch ob-sketch-underline');
        el.setAttribute('viewBox', `0 0 ${w} 8`);
        el.setAttribute('width', w);
        el.setAttribute('height', 8);
        el.setAttribute('aria-hidden', 'true');
        el.appendChild(rough.svg(el).line(0, 4, w, 4, { stroke: token('--ob-red-ink'), strokeWidth: 2.2, roughness: 2.4, bowing: 3, seed: 9 }));
        cap.after(el);
    });
}

// ── Ruled sheets (Disponibilités, Repos): complete pencil lines ──────────────────────────────

/** Small seeded generator, so the lines are the same on every load. */
function prng(seed) {
    let x = seed * 9301 + 49297;
    return () => ((x = (x * 9301 + 49297) % 233280) / 233280) - 0.5;
}

/** A hand-ruled line: a curve through points about every 60px, nudged sideways, with a light second pass. */
function pencil(rc, x1, y1, x2, y2, color, seed, width = 1) {
    const rnd = prng(seed);
    const len = Math.hypot(x2 - x1, y2 - y1);
    const steps = Math.max(1, Math.round(len / 60));
    const nx = (y2 - y1) / len; // unit normal
    const ny = -(x2 - x1) / len;
    const points = [];
    let drift = 0;
    for (let i = 0; i <= steps; i++) {
        drift += rnd() * 1.2;
        drift *= 0.7;
        const off = drift + rnd() * 1.6;
        points.push([x1 + ((x2 - x1) * i) / steps + nx * off, y1 + ((y2 - y1) * i) / steps + ny * off]);
    }
    const g = document.createElementNS(NS, 'g');
    [width, width * 0.6].forEach((w, k) => {
        const path = rc.curve(points, { stroke: color, strokeWidth: w, roughness: 0.9 + k * 0.4, bowing: 1, seed: seed + k * 7, disableMultiStroke: true });
        path.setAttribute('stroke-opacity', k ? '0.35' : '0.6');
        g.appendChild(path);
    });
    return g;
}

function layer(cls, w, h) {
    const el = document.createElementNS(NS, 'svg');
    el.setAttribute('class', `ob-rules ${cls}`);
    el.setAttribute('viewBox', `0 0 ${w} ${h}`);
    el.setAttribute('width', w);
    el.setAttribute('height', h);
    el.setAttribute('aria-hidden', 'true');
    return el;
}

/**
 * One stroke per row across the whole table and one per day column (drawn once, redrawn when the
 * table changes size), plus a red margin strip that stays in view when the sheet slides.
 * Rows go above the sticky names column (a straight line looks the same whatever the scroll),
 * columns go under it.
 */
function ruleTable(host) {
    const table = host.querySelector('.ob-sp-table');
    if (!table) return;
    const ink = token('--ob-sheet-ink');
    const red = token('--ob-red-ink', '#c0392b');
    const draw = () => {
        host.querySelectorAll(':scope > .ob-rules, :scope > .ob-margin').forEach((n) => n.remove());
        const w = table.offsetWidth;
        const h = table.offsetHeight;
        const rows = layer('ob-rules-h', w, h);
        const cols = layer('ob-rules-v', w, h);
        const rch = rough.svg(rows);
        const rcv = rough.svg(cols);
        let seed = 20;
        table.querySelectorAll('tr').forEach((tr) => {
            if (tr.offsetParent === null) return;
            const y = tr.offsetTop + tr.offsetHeight - 1;
            rows.appendChild(pencil(rch, 0, y, w, y, ink, seed++));
        });
        const head = table.querySelector('thead tr');
        Array.from(head ? head.children : []).slice(1).forEach((th) => {
            cols.appendChild(pencil(rcv, th.offsetLeft, 0, th.offsetLeft, h, ink, seed++));
        });
        const margin = document.createElement('div');
        margin.className = 'ob-margin';
        const m = layer('ob-rules-m', 6, h);
        m.appendChild(pencil(rough.svg(m), 3, 0, 3, h, red, 60, 1.6));
        margin.appendChild(m);
        host.prepend(margin, cols, rows);
    };
    draw();
    new ResizeObserver(draw).observe(table);
}

/** Pencil rules for every `.ob-ruled` sheet on the page. */
export function ruledPaper(root = document) {
    root.querySelectorAll('.ob-ruled').forEach((host) => {
        if (host.classList.contains('ob-sp-wrap')) ruleTable(host);
    });
    const ink = token('--ob-sheet-ink');
    // The roster's rows: one long stroke each, as a background (the list scrolls on its own).
    const line = (seed) => {
        const el = document.createElementNS(NS, 'svg');
        el.setAttribute('xmlns', NS);
        el.setAttribute('viewBox', '0 0 240 6');
        el.setAttribute('preserveAspectRatio', 'none');
        el.appendChild(pencil(rough.svg(el), 1, 3, 239, 3, ink, seed));
        el.querySelectorAll('path').forEach((p) => p.setAttribute('vector-effect', 'non-scaling-stroke'));
        return `url("data:image/svg+xml,${encodeURIComponent(new XMLSerializer().serializeToString(el))}")`;
    };
    root.querySelectorAll('.ob-roster').forEach((host) => {
        host.style.setProperty('--ob-pencil-h2', line(22));
        host.style.setProperty('--ob-pencil-h3', line(23));
    });
}

/** A hand-drawn left arrow (back link) in every `[data-sketch-arrow]` element, in the element's text colour. */
export function arrows(root = document) {
    root.querySelectorAll('[data-sketch-arrow]').forEach((host) => {
        host.replaceChildren();
        const w = host.clientWidth || 40;
        const h = host.clientHeight || 22;
        const el = document.createElementNS(NS, 'svg');
        el.setAttribute('viewBox', `0 0 ${w} ${h}`);
        el.setAttribute('width', w);
        el.setAttribute('height', h);
        el.setAttribute('aria-hidden', 'true');
        const rc = rough.svg(el);
        const color = getComputedStyle(host).color;
        const opt = { stroke: color, strokeWidth: 2, roughness: 1.6, bowing: 2, seed: 8 };
        el.appendChild(rc.line(w - 3, h / 2, 4, h / 2, opt));
        el.appendChild(rc.line(4, h / 2, h * 0.55, 3, { ...opt, seed: 9 }));
        el.appendChild(rc.line(4, h / 2, h * 0.55, h - 3, { ...opt, seed: 10 }));
        host.appendChild(el);
    });
}
