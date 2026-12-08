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

import { intlLocale } from './ob-lang.js';
import { setTab, tabParts } from './ob-url-state.js';
// Desk object behaviors, driven by data-*:
// split-flap digits flip when data-value changes, a local drawer brings the
// chosen folder forward, an org-chart card folds its children.

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Split-flap: rewrite the digits; only those that change flip. */
function setFlap(el) {
    const text = new Intl.NumberFormat(intlLocale()).format(Number(el.dataset.value) || 0).replace(/\s/g, ' ');
    const cells = [...el.children];
    const chars = [...text];
    if (cells.length !== chars.length) {
        el.replaceChildren(...chars.map((c) => Object.assign(document.createElement('span'), {
            className: c === ' ' ? 'ob-flap-gap' : '',
            textContent: c === ' ' ? '' : c,
        })));
        [...el.children].forEach((c) => c.setAttribute('aria-hidden', 'true'));
        return;
    }
    chars.forEach((c, i) => {
        const cell = cells[i];
        const next = c === ' ' ? '' : c;
        if (cell.textContent === next) return;
        cell.textContent = next;
        if (reduced()) return;
        cell.classList.remove('ob-flipping');
        void cell.offsetWidth;
        cell.classList.add('ob-flipping');
    });
}

const flapObserver = new MutationObserver((records) => records.forEach((r) => setFlap(r.target)));
document.querySelectorAll('[data-ob-flap]').forEach((el) => flapObserver.observe(el, { attributes: true, attributeFilter: ['data-value'] }));

// Local drawer: tabs switch panes, the folder slides forward. Each folder has
// its own URL (#key); a hash naming an element inside a pane (#section-log,
// as redirects use) opens that pane and scrolls to the element.
document.querySelectorAll('[data-ob-drawer]').forEach((drawer) => {
    const folder = drawer.querySelector('.ob-folder');
    const open = (key, animate) => {
        const tab = drawer.querySelector(`[data-folder="${CSS.escape(key)}"]`);
        if (!tab) return false;
        drawer.querySelectorAll('[data-folder]').forEach((t) => {
            t.classList.toggle('active', t === tab);
            t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        });
        drawer.querySelectorAll('[data-folder-pane]').forEach((p) => { p.hidden = p.dataset.folderPane !== key; });
        // Maps and charts drawn while hidden measure again.
        window.dispatchEvent(new Event('resize'));
        if (!animate || reduced()) return true;
        folder.classList.remove('ob-pulled');
        void folder.offsetWidth;
        folder.classList.add('ob-pulled');
        return true;
    };
    const fromUrl = () => {
        const id = tabParts()[0];
        if (!id || open(id, false)) return;
        const target = document.getElementById(id);
        const pane = target?.closest('[data-folder-pane]');
        if (pane && drawer.contains(pane) && open(pane.dataset.folderPane, false)) target.scrollIntoView();
    };
    drawer.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-folder]');
        if (!tab) return;
        open(tab.dataset.folder, true);
        if (drawer.hasAttribute('data-ob-drawer-url')) setTab(tab.dataset.folder);
    });
    drawer.querySelector('.ob-folder-tabs')?.addEventListener('keydown', (e) => {
        const tabs = [...drawer.querySelectorAll('.ob-folder-tabs [data-folder]')];
        const i = tabs.indexOf(document.activeElement);
        const next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (i < 0 || next === undefined) return;
        e.preventDefault();
        tabs[(next + tabs.length) % tabs.length].focus();
        tabs[(next + tabs.length) % tabs.length].click();
    });
    if (drawer.hasAttribute('data-ob-drawer-url')) {
        // Controllers answer a form with back(), and the Referer carries no
        // hash: on any submit (modals sit outside the drawer), remember the open
        // pane so the reload reopens it.
        const memo = `ob-drawer:${location.pathname}`;
        document.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return; // handled in place (fetch), no reload
            const pane = drawer.querySelector('[data-folder-pane]:not([hidden])');
            if (pane) sessionStorage.setItem(memo, pane.dataset.folderPane);
        });
        const kept = sessionStorage.getItem(memo);
        sessionStorage.removeItem(memo);
        if (!tabParts().length && kept && open(kept, false)) setTab(kept);
        fromUrl();
        // The bare URL names its first tab.
        if (!tabParts().length) setTab(drawer.querySelector('[data-folder-pane]:not([hidden])')?.dataset.folderPane || drawer.querySelector('[data-folder]')?.dataset.folder);
    }
});

// Org chart: a card's children fold into it and unfold out of it.
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-ob-fold]');
    const ul = btn?.closest('li')?.querySelector(':scope > ul');
    if (!ul) return;
    const open = ul.classList.toggle('ob-folded') === false;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.querySelector('i').className = `fas fa-chevron-${open ? 'up' : 'down'}`;
    if (open && !reduced()) {
        ul.classList.remove('ob-unfolding');
        void ul.offsetWidth;
        ul.classList.add('ob-unfolding');
    }
});
