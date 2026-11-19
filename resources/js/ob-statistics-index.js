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

import '@fontsource-variable/caveat';
import { approx, approxPercent, bars, ring, onResize, palette, scribbles, token } from './ob-sketch.js';

const MONTH_LABELS = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];

function draw(id, render) {
    const el = document.getElementById(id);
    if (!el) return;
    const data = JSON.parse(el.dataset.values || '[]');
    const go = () => render(el, data);
    go();
    onResize(el, go);
}

document.addEventListener('DOMContentLoaded', () => {
    // Written numbers: rounded, the exact figure stays in the tooltip.
    document.querySelectorAll('[data-sketch-number]').forEach((n) => {
        const v = Number(n.dataset.sketchNumber);
        const kind = n.dataset.sketchKind;
        n.title = kind === 'percent' ? `${v} %` : String(v);
        n.textContent = kind === 'percent' ? approxPercent(v) : kind === 'years' ? `${approx(v)} ans` : approx(v);
    });

    draw('chart-events-month', (el, d) => bars(el, MONTH_LABELS, d, token('--ob-ink')));
    draw('chart-participants-month', (el, d) => bars(el, MONTH_LABELS, d, token('--ob-ok-ink')));
    draw('chart-weekdays', (el, d) => bars(el, JSON.parse(el.dataset.labels), d, token('--ob-accent'), { height: 190 }));
    draw('chart-ages', (el, d) => bars(el, Object.keys(d), Object.values(d).map(Number), token('--ob-print-ink'), { height: 190 }));
    draw('chart-top', (el, d) => bars(el, JSON.parse(el.dataset.labels), d, token('--ob-ink'), { height: 210, rotate: true }));
    ['chart-skills', 'chart-vehicles'].forEach((id) => draw(id, (el, d) => {
        ring(el, d, el.dataset.colors.split(',').map((t) => token(t)));
    }));
    draw('chart-new-members', (el, d) => bars(el, Object.keys(d), Object.values(d).map(Number), token('--ob-red-ink'), { height: 190 }));
    draw('chart-events-type', (el, d) => {
        if (!Object.keys(d).length) {
            el.closest('.ob-napkin-fig')?.remove();
            return;
        }
        ring(el, d, palette());
    });

    // Frames, circles and underlines go last: they size themselves to the laid-out page.
    scribbles();
});
