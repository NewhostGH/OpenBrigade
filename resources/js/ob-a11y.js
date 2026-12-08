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

// Accessibility safety net (UI migration plan §7, axe clean): a form control
// in a table row with no name of its own is named after its row and column
// ("Lundi · Début"), else after its placeholder. New code labels its fields;
// this only covers the older row-per-setting tables.

const named = (el) => el.hasAttribute('aria-label') || el.hasAttribute('aria-labelledby') || el.hasAttribute('title')
    || (el.id && document.querySelector(`label[for="${CSS.escape(el.id)}"]`)) || el.closest('label');

const text = (el) => (el?.textContent ?? '').replace(/\s+/g, ' ').trim().slice(0, 80);

function nameFromTable(el) {
    const cell = el.closest('td, th');
    const row = el.closest('tr');
    if (!cell || !row) return '';
    const first = row.querySelector('th, td');
    const rowName = first && first !== cell ? text(first) : '';
    const table = el.closest('table');
    const head = table?.querySelectorAll('thead tr:last-child > *')[cell.cellIndex];
    const colName = head && cell.cellIndex > 0 ? text(head) : '';
    return [rowName, colName].filter(Boolean).join(' · ');
}

export function nameControls(root = document) {
    root.querySelectorAll('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea').forEach((el) => {
        if (named(el)) return;
        const name = nameFromTable(el) || el.getAttribute('placeholder') || '';
        if (name) el.setAttribute('aria-label', name);
    });
}

nameControls();

// A region that scrolls sideways must be reachable by keyboard (axe scrollable-region-focusable).
export function focusableScrollers(root = document) {
    root.querySelectorAll('.table-responsive, .ob-board-scroll, .ob-widget-card-body.p-0').forEach((el) => {
        if (el.scrollWidth > el.clientWidth + 1 && !el.hasAttribute('tabindex')) el.setAttribute('tabindex', '0');
    });
}

focusableScrollers();
window.addEventListener('resize', () => focusableScrollers());
