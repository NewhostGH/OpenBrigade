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

// Windows (UI migration plan §4): up to four pages open over the desk, desktop
// only. Open one from the sidebar (window button next to the pin: you stay
// where you are) or detach the current page from its breadcrumb row (the main
// area goes back to the previous page). Reduced windows wait in the navbar
// dock (Alt+1…9). State lasts for the browser tab (sessionStorage).

const root = document.documentElement;
const layer = document.getElementById('obWindows');
const dock = document.getElementById('winDock');

if (layer && dock && !root.classList.contains('ob-embed')) {
    const KEY = 'ob-wins-v1';
    const LANDED = 'ob-win-new';
    const MAX = Number(layer.dataset.max) || 4;
    const EASE = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
    const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const desktop = () => window.matchMedia('(min-width: 992px)').matches;
    const keep = (key, value) => {
        if (value === undefined) {
            try { return JSON.parse(sessionStorage.getItem(key) ?? 'null'); } catch { return null; }
        }
        if (value === null) sessionStorage.removeItem(key);
        else sessionStorage.setItem(key, JSON.stringify(value));
        return value;
    };
    const embedUrl = (href) => {
        const url = new URL(href, window.location.href);
        url.searchParams.set('embed', '1');
        return url.pathname + url.search + url.hash;
    };
    const pathOf = (href) => {
        const url = new URL(href, window.location.href);
        url.searchParams.delete('embed');
        return url.pathname + url.search;
    };

    let wins = keep(KEY) ?? [];
    const save = () => keep(KEY, wins);
    const elOf = (id) => layer.querySelector(`[data-win="${CSS.escape(id)}"]`);
    const iconOf = (id) => dock.querySelector(`[data-id="${CSS.escape(id)}"]`);
    const topWin = () => [...wins].reverse().find((w) => !w.min);

    function toast(text) {
        const box = document.getElementById('obToasts');
        if (!box || !window.bootstrap?.Toast) return;
        const t = document.createElement('div');
        t.className = 'toast align-items-center';
        t.setAttribute('role', 'status');
        t.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button></div>';
        t.querySelector('.toast-body').textContent = text;
        t.querySelector('.btn-close').setAttribute('aria-label', layer.querySelector('[data-win-close]')?.getAttribute('aria-label') ?? '');
        box.append(t);
        window.bootstrap.Toast.getOrCreateInstance(t, { delay: 3000 }).show();
        t.addEventListener('hidden.bs.toast', () => t.remove());
    }

    /** A ghost sheet travels between two rectangles. */
    function morph(a, b, [o1, o2] = [0.95, 0.3]) {
        if (reduced() || !a || !b || !a.width || !b.width) return;
        const g = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'ob-morph' }));
        Object.assign(g.style, { left: `${a.left}px`, top: `${a.top}px`, width: `${a.width}px`, height: `${a.height}px` });
        g.animate([
            { transform: 'none', opacity: o1 },
            { transform: `translate(${b.left - a.left}px, ${b.top - a.top}px) scale(${b.width / a.width}, ${b.height / a.height})`, opacity: o2 },
        ], { duration: 420, easing: EASE }).onfinish = () => g.remove();
    }

    function drawDock() {
        const small = wins.filter((w) => w.min);
        dock.hidden = small.length === 0;
        dock.replaceChildren(...small.map((w, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'ob-dock-win';
            b.dataset.id = w.id;
            b.title = w.title;
            b.setAttribute('aria-label', `${layer.dataset.reopen} : ${w.title}`);
            if (i < 9) b.setAttribute('aria-keyshortcuts', `Alt+${i + 1}`);
            b.innerHTML = `<i class="fas fa-${w.icon} fa-fw" aria-hidden="true"></i>`;
            return b;
        }));
    }

    function place(w) {
        const el = elOf(w.id);
        if (!el) return;
        w.x = Math.min(Math.max(w.x, 0), window.innerWidth - 120);
        w.y = Math.min(Math.max(w.y, 0), window.innerHeight - 140);
        Object.assign(el.style, { left: `${w.x}px`, top: `${w.y}px`, width: `${w.w}px`, height: `${w.h}px`, zIndex: wins.indexOf(w) + 1 });
        el.hidden = !!w.min;
    }

    function build(w) {
        const el = document.getElementById('obWindowTemplate').content.firstElementChild.cloneNode(true);
        el.dataset.win = w.id;
        el.setAttribute('aria-label', w.title);
        el.querySelector('.ob-clip-title').textContent = w.title;
        el.querySelector('.ob-clip > i').className = `fas fa-${w.icon} fa-fw`;
        const frame = el.querySelector('iframe');
        frame.name = w.id;
        frame.title = w.title;
        frame.src = embedUrl(w.href);
        layer.append(el);
        place(w);
    }

    function raise(w) {
        wins = [...wins.filter((x) => x !== w), w];
        w.min = false;
        wins.forEach(place);
        save();
        drawDock();
    }

    /** New window, cascading from the top right; null when already open (brought forward) or the desk is full. */
    function addWin(href, title, icon) {
        const path = pathOf(href);
        const same = wins.find((w) => pathOf(w.href) === path);
        if (same) {
            raise(same);
            return null;
        }
        if (wins.length >= MAX) {
            toast(layer.dataset.full);
            return null;
        }
        const n = wins.length;
        const w = Math.round(Math.min(560, window.innerWidth * 0.42));
        const h = Math.round(Math.min(620, window.innerHeight - 160));
        const win = { id: `w${Date.now()}`, href: path, title, icon, w, h, x: window.innerWidth - w - 32 - n * 32, y: 12 + n * 32 };
        wins.push(win);
        save();
        return win;
    }

    function pageTitle() {
        const crumbs = [...document.querySelectorAll('.ob-breadcrumb-item')].map((e) => e.textContent.trim()).filter(Boolean);
        const last = crumbs.at(-1) ?? document.title.split('|')[0].trim();
        return last.length <= 8 && crumbs.length > 1 ? `${crumbs.at(-2)} · ${last}` : last;
    }

    function detach() {
        const icon = document.querySelector('meta[name="ob-page-icon"]')?.content || 'file-alt';
        const win = addWin(window.location.href, pageTitle(), icon);
        if (!win) return;
        const main = document.getElementById('ob-space-left').getBoundingClientRect();
        keep(LANDED, { id: win.id, from: { left: main.left, top: Math.max(main.top, 52), width: main.width, height: Math.min(main.height, window.innerHeight) } });
        const back = document.referrer && new URL(document.referrer).origin === window.location.origin && window.history.length > 1;
        if (back) window.history.back();
        else window.location.href = '/dashboard';
    }

    function restore(id) {
        const w = wins.find((x) => x.id === id);
        if (!w) return;
        const from = iconOf(id)?.getBoundingClientRect();
        raise(w);
        morph(from, elOf(id)?.getBoundingClientRect(), [0.4, 0.9]);
    }

    function minimize(w) {
        const r = elOf(w.id).getBoundingClientRect();
        w.min = true;
        place(w);
        save();
        drawDock();
        morph(r, iconOf(w.id)?.getBoundingClientRect());
    }

    function shut(w) {
        const el = elOf(w.id);
        const done = () => {
            el.remove();
            wins = wins.filter((x) => x !== w);
            save();
            drawDock();
        };
        if (reduced()) {
            done();
            return;
        }
        el.animate([{ opacity: 1, scale: 1 }, { opacity: 0, scale: 0.92 }], { duration: 160, easing: 'ease-in', fill: 'forwards' }).onfinish = done;
    }

    // Restore the desk of this tab.
    wins.forEach(build);
    drawDock();
    const landed = keep(LANDED);
    keep(LANDED, null);
    if (landed && elOf(landed.id)) morph(landed.from, elOf(landed.id).getBoundingClientRect());

    // Detach button on the breadcrumb row.
    const crumb = document.querySelector('#ob-space-left .ob-pagebar-actions');
    const tpl = document.getElementById('obDetachTemplate');
    if (crumb && tpl) {
        const btn = tpl.content.firstElementChild.cloneNode(true);
        crumb.append(btn);
        btn.addEventListener('click', detach);
    }

    // Sidebar window buttons.
    document.addEventListener('click', (e) => {
        const o = e.target.closest('[data-win-open]');
        if (!o) return;
        e.preventDefault();
        e.stopPropagation();
        if (!desktop()) {
            window.location.href = o.dataset.winOpen;
            return;
        }
        if (pathOf(o.dataset.winOpen) === pathOf(window.location.href)) {
            detach();
            return;
        }
        const win = addWin(o.dataset.winOpen, o.dataset.label, o.dataset.icon);
        if (!win) return;
        build(win);
        raise(win);
        morph(o.closest('.ob-side-item')?.getBoundingClientRect(), elOf(win.id).getBoundingClientRect());
    }, true);

    dock.addEventListener('click', (e) => {
        const b = e.target.closest('[data-id]');
        if (b) restore(b.dataset.id);
    });
    window.addEventListener('keydown', (e) => {
        if (!e.altKey || !/^[1-9]$/.test(e.key)) return;
        const b = dock.querySelectorAll('[data-id]')[Number(e.key) - 1];
        if (b) {
            e.preventDefault();
            restore(b.dataset.id);
        }
    });

    layer.addEventListener('click', (e) => {
        const w = wins.find((x) => x.id === e.target.closest('[data-win]')?.dataset.win);
        if (!w) return;
        if (e.target.closest('[data-win-min]')) minimize(w);
        if (e.target.closest('[data-win-close]')) shut(w);
        if (e.target.closest('[data-win-main]')) {
            wins = wins.filter((x) => x !== w);
            save();
            window.location.href = w.href;
        }
    });

    // Drag by the clip, resize by the corner.
    layer.addEventListener('pointerdown', (e) => {
        const el = e.target.closest('[data-win]');
        const w = el && wins.find((x) => x.id === el.dataset.win);
        if (!w) return;
        if (w !== topWin()) raise(w);
        const grab = e.target.closest('.ob-win-bar') && !e.target.closest('button');
        const size = e.target.closest('.ob-win-size');
        if (!grab && !size) return;
        e.preventDefault();
        const sx = e.clientX;
        const sy = e.clientY;
        const start = { ...w };
        root.classList.add('ob-resizing');
        const move = (ev) => {
            if (grab) {
                w.x = start.x + ev.clientX - sx;
                w.y = start.y + ev.clientY - sy;
            } else {
                w.w = Math.max(340, start.w + ev.clientX - sx);
                w.h = Math.max(260, start.h + ev.clientY - sy);
            }
            place(w);
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            root.classList.remove('ob-resizing');
            save();
        };
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up, { once: true });
    });

    // The page in a window tells where it went.
    window.addEventListener('message', (e) => {
        if (e.origin !== window.location.origin) return;
        const w = wins.find((x) => x.id === e.data?.id);
        if (!w) return;
        if (e.data.ob === 'focus' && w !== topWin()) raise(w);
        if (e.data.ob !== 'nav') return;
        Object.assign(w, { href: e.data.href, title: e.data.title, icon: e.data.icon });
        const el = elOf(w.id);
        el.setAttribute('aria-label', w.title);
        el.querySelector('.ob-clip-title').textContent = w.title;
        el.querySelector('.ob-clip > i').className = `fas fa-${w.icon} fa-fw`;
        el.querySelector('iframe').title = w.title;
        save();
        drawDock();
    });

    // Theme picked in the user menu: open windows follow.
    new MutationObserver(() => {
        layer.querySelectorAll('iframe').forEach((f) => f.contentWindow?.postMessage({ ob: 'theme', pref: root.dataset.themePref }, window.location.origin));
    }).observe(root, { attributes: true, attributeFilter: ['data-theme-pref'] });
}
