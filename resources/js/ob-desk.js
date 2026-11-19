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

// Desk (x-ob-desk): documents lie on a mat; one is brought forward full size
// at a time (« sur le dessus »), Esc or [data-desk-close] puts it back.
// The open document has its URL (?tab=key, docs/dev/conventions.md §11 URLs).
// Folded documents (strip only) are kept in localStorage, for every desk.

import { setTab, tabParts } from './ob-url-state.js';

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const FOLD_KEY = 'ob-desk-fold';

const readFolds = () => {
    try { return new Set(JSON.parse(localStorage.getItem(FOLD_KEY) || '[]')); } catch { return new Set(); }
};

document.querySelectorAll('[data-ob-desk]').forEach((desk) => {
    const pane = (key) => desk.querySelector(`[data-desk-pane="${CSS.escape(key)}"]`);
    let opener = null;

    const close = (keepUrl) => {
        const open = desk.querySelector('[data-desk-pane]:not([hidden])');
        if (!open) return;
        open.hidden = true;
        desk.classList.remove('ob-desk-has-top');
        document.documentElement.classList.remove('ob-desk-locked');
        if (!keepUrl) setTab(null);
        (opener || desk.querySelector(`[data-desk-open="${CSS.escape(open.dataset.deskPane)}"]`))?.focus();
        opener = null;
    };

    // A map shown in a frame (SITAC) is driven from the window's title bar: base, names, icons,
    // full screen. The frame is the same origin, its map API is el.obTacmap (js/ob-tacmap.js).
    const tacmapIn = (frame) => frame?.contentDocument?.querySelector('[data-tacmap]') ?? null;
    const syncRemote = (p, frame) => {
        const remote = p.querySelector('[data-tacmap-remote]');
        const el = tacmapIn(frame);
        if (!remote || !el?.obTacmap) return;
        remote.querySelectorAll('[data-remote-base]').forEach((b) => b.setAttribute('aria-checked', String(b.dataset.remoteBase === el.obTacmap.base)));
        remote.querySelectorAll('[data-remote-toggle]').forEach((b) => b.setAttribute('aria-pressed', String(el.obTacmap.show[b.dataset.remoteToggle] !== false)));
    };
    desk.querySelectorAll('[data-tacmap-remote]').forEach((remote) => {
        const p = remote.closest('[data-desk-pane]');
        const frame = () => p.querySelector('iframe');
        remote.addEventListener('click', (e) => {
            const b = e.target.closest('button');
            if (!b) return;
            const el = tacmapIn(frame());
            const doc = frame()?.contentDocument;
            if (b.dataset.remoteBase && el?.obTacmap) {
                doc.querySelector(`[data-tacmap-base][value="${CSS.escape(b.dataset.remoteBase)}"]`)?.click();
            } else if (b.dataset.remoteToggle) {
                doc?.querySelector(`[data-tacmap-toggle="${CSS.escape(b.dataset.remoteToggle)}"]`)?.click();
            } else if (b.hasAttribute('data-remote-print')) {
                doc?.querySelector('[data-print]')?.click();
                return;
            } else if (b.hasAttribute('data-remote-fullscreen')) {
                if (document.fullscreenElement) document.exitFullscreen(); else p.requestFullscreen?.();
                return;
            }
            syncRemote(p, frame());
        });
        document.addEventListener('fullscreenchange', () => {
            const on = document.fullscreenElement === p;
            const fs = remote.querySelector('[data-remote-fullscreen]');
            fs?.setAttribute('aria-pressed', String(on));
            fs?.querySelector('i')?.classList.toggle('fa-compress', on);
            fs?.querySelector('i')?.classList.toggle('fa-expand', !on);
            p.classList.toggle('ob-desk-pane-full', on);
        });
    });

    const open = (key, animate) => {
        const p = pane(key);
        if (!p) return false;
        desk.querySelectorAll('[data-desk-pane]').forEach((x) => { x.hidden = x !== p; });
        desk.classList.add('ob-desk-has-top');
        document.documentElement.classList.add('ob-desk-locked');
        // A page shown on the desk (embed) loads on first open.
        const frame = p.querySelector('iframe[data-src]');
        if (frame && !frame.src) {
            // Each page loaded in the frame is marked, so it drops its breadcrumb.
            frame.addEventListener('load', () => {
                frame.contentDocument?.documentElement.classList.add('ob-in-desk');
                syncRemote(p, frame);
            });
            frame.src = frame.dataset.src;
        }
        // Maps and charts drawn while hidden measure again.
        window.dispatchEvent(new Event('resize'));
        p.querySelector('.ob-desk-pane-title')?.setAttribute('tabindex', '-1');
        p.querySelector('.ob-desk-pane-title')?.focus({ preventScroll: true });
        if (animate && !reduced()) {
            p.classList.remove('ob-desk-lifted');
            void p.offsetWidth;
            p.classList.add('ob-desk-lifted');
        }
        return true;
    };

    const fromUrl = () => {
        const id = tabParts()[0];
        if (!id) { close(true); return; }
        if (open(id, false)) return;
        const target = document.getElementById(id);
        const p = target?.closest('[data-desk-pane]');
        if (p && desk.contains(p) && open(p.dataset.deskPane, false)) target.scrollIntoView();
    };

    desk.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-desk-open]');
        if (btn) {
            opener = btn;
            // A link into a page of the pane (e.g. an intervention of the log): point its frame there.
            if (btn.dataset.deskSrc) {
                const frame = pane(btn.dataset.deskOpen)?.querySelector('iframe[data-src]');
                if (frame) {
                    const target = new URL(btn.dataset.deskSrc, location.href);
                    target.searchParams.set('embed', '1');
                    frame.dataset.src = target.toString();
                    if (frame.src) frame.src = frame.dataset.src;
                }
            }
            if (open(btn.dataset.deskOpen, true)) setTab(btn.dataset.deskOpen);
            return;
        }
        if (e.target.closest('[data-desk-close]')) { close(false); return; }
        // A click on the mat around the lifted document puts it back.
        if (e.target.classList.contains('ob-desk-top')) close(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !desk.classList.contains('ob-desk-has-top')) return;
        if (document.querySelector('.modal.show, dialog[open]')) return; // the modal closes first
        close(false);
    });

    // Folding: the document keeps only its title strip, giving the others room.
    const folds = readFolds();
    const setFold = (doc, folded) => {
        const btn = doc.querySelector('[data-desk-fold]');
        doc.classList.toggle('ob-desk-folded', folded);
        btn.setAttribute('aria-pressed', folded ? 'true' : 'false');
        const word = folded ? btn.dataset.labelUnfold : btn.dataset.labelFold;
        btn.title = word;
        btn.setAttribute('aria-label', `${word} : ${doc.querySelector('.ob-desk-doc-title')?.textContent.trim() ?? ''}`);
    };
    desk.querySelectorAll('[data-desk-doc]').forEach((doc) => setFold(doc, folds.has(doc.dataset.deskDoc)));
    desk.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-desk-fold]');
        if (!btn) return;
        const key = btn.dataset.deskFold;
        const all = readFolds();
        all.has(key) ? all.delete(key) : all.add(key);
        localStorage.setItem(FOLD_KEY, JSON.stringify([...all]));
        setFold(btn.closest('[data-desk-doc]'), all.has(key));
    });

    // Full screen: the whole desk, keeping its shape.
    const fsBtn = desk.querySelector('[data-desk-fullscreen]');
    if (fsBtn && !document.fullscreenEnabled) fsBtn.hidden = true;
    fsBtn?.addEventListener('click', () => {
        if (document.fullscreenElement === desk) document.exitFullscreen();
        else desk.requestFullscreen?.();
    });
    document.addEventListener('fullscreenchange', () => {
        const on = document.fullscreenElement === desk;
        if (!fsBtn) return;
        fsBtn.querySelector('span').textContent = on ? fsBtn.dataset.labelOff : fsBtn.dataset.labelOn;
        fsBtn.querySelector('i').className = `fas ${on ? 'fa-compress' : 'fa-expand'}`;
        window.dispatchEvent(new Event('resize'));
    });
    // Modals sit in <body>, outside the full-screen desk: bring them in.
    document.addEventListener('show.bs.modal', (e) => {
        if (document.fullscreenElement === desk && !desk.contains(e.target)) desk.append(e.target);
    });

    // Controllers answer a form with back(), and the Referer carries no hash:
    // on any submit (modals sit outside the desk), remember the open document
    // so the reload brings it forward again.
    const memo = `ob-desk:${location.pathname}`;
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return; // handled in place (fetch), no reload
        const p = desk.querySelector('[data-desk-pane]:not([hidden])');
        if (p) sessionStorage.setItem(memo, p.dataset.deskPane);
    });
    const kept = sessionStorage.getItem(memo);
    sessionStorage.removeItem(memo);
    if (!tabParts().length && kept && open(kept, false)) setTab(kept);
    fromUrl();
});
