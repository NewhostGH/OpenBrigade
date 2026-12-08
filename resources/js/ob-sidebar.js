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

// Shell behaviors (UI migration plan §2/§4): sidebar rail, menu search,
// section + role pill, theme slider. Markup: layout/sidebar and layout/navbar.

const root = document.documentElement;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** Save a shell preference (theme, rail) on the server; the page already shows it. */
function savePreference(url, body) {
    if (!url) return;
    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(body),
    }).catch(() => {});
}

// ── Rail (desktop) ──────────────────────────────────────────────────────────
function initRail() {
    const toggle = document.getElementById('railToggle');
    if (!toggle) return;
    const label = toggle.querySelector('.ob-side-label');
    const icon = toggle.querySelector('i');
    const render = () => {
        const rail = root.dataset.rail === '1';
        const text = rail ? toggle.dataset.labelExpand : toggle.dataset.labelCollapse;
        toggle.setAttribute('aria-pressed', rail ? 'true' : 'false');
        toggle.title = text;
        if (label) label.textContent = text;
        if (icon) icon.className = 'fas ' + (rail ? 'fa-angle-double-right' : 'fa-angle-double-left');
    };
    const set = (rail) => {
        root.dataset.rail = rail ? '1' : '0';
        render();
        savePreference(toggle.dataset.url, { rail });
    };
    toggle.addEventListener('click', () => set(root.dataset.rail !== '1'));
    // Mes préférences ▸ Apparence switch: same state, applied and saved at once.
    const railSwitch = document.querySelector('[data-rail-switch]');
    railSwitch?.addEventListener('change', () => set(railSwitch.checked));
    toggle.addEventListener('click', () => { if (railSwitch) railSwitch.checked = root.dataset.rail === '1'; });
    // In the rail, opening a group or the search unfolds the menu first.
    document.querySelectorAll('#obSidebar [data-bs-toggle="collapse"], #sidebarSearch').forEach((el) => {
        el.addEventListener('click', () => {
            if (root.dataset.rail === '1' && window.matchMedia('(min-width: 992px)').matches) set(false);
        });
    });
    // Rail flyout (CSS shows it on hover/focus): line it up with the group's icon,
    // kept inside the sidebar's height.
    const sidebar = document.getElementById('obSidebar');
    const place = (e) => {
        if (root.dataset.rail !== '1') return;
        const group = e.target.closest?.('.ob-navgroup');
        const fly = group?.querySelector(':scope > .collapse');
        if (!fly) return;
        const box = sidebar.getBoundingClientRect();
        const top = group.getBoundingClientRect().top - box.top;
        group.style.setProperty('--fly-top', '0px');
        const max = Math.max(0, box.height - fly.offsetHeight - 8);
        group.style.setProperty('--fly-top', `${Math.min(top, max)}px`);
    };
    sidebar?.addEventListener('mouseover', place);
    sidebar?.addEventListener('focusin', place);
    render();
}

// ── Menu search ─────────────────────────────────────────────────────────────
function initMenuSearch() {
    const input = document.getElementById('sidebarSearch');
    if (!input) return;
    const groups = [...document.querySelectorAll('#obSidebar .ob-navgroup')];
    const empty = document.querySelector('#obSidebar .ob-side-empty');
    const wasOpen = new Map(groups.map((g) => [g, g.querySelector('.collapse')?.classList.contains('show') ?? false]));
    const norm = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

    const filter = () => {
        const q = norm(input.value.trim());
        let shown = 0;
        groups.forEach((group) => {
            const collapse = group.querySelector('.collapse');
            const groupHit = q !== '' && norm(group.querySelector('.ob-side-label')?.textContent ?? '').includes(q);
            let hits = 0;
            group.querySelectorAll('.ob-side-item').forEach((li) => {
                const match = q === '' || groupHit || norm(li.textContent).includes(q);
                li.hidden = !match;
                hits += match ? 1 : 0;
            });
            const visible = q === '' || groupHit || hits > 0;
            group.hidden = !visible;
            shown += visible ? 1 : 0;
            if (collapse) collapse.classList.toggle('show', q === '' ? wasOpen.get(group) : visible);
            group.querySelector('[data-bs-toggle]')?.classList.toggle('collapsed', !collapse?.classList.contains('show'));
        });
        if (empty) empty.hidden = shown > 0;
    };
    input.addEventListener('input', filter);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && input.value !== '') {
            input.value = '';
            filter();
        }
    });
}

// ── Section + role pill ─────────────────────────────────────────────────────
function initContext() {
    const btn = document.querySelector('.ob-ctx-btn');
    if (!btn) return;
    const menu = document.querySelector('.ob-ctx-menu');
    const folded = window.matchMedia('(width < 992px)');
    const partOf = (e) => e.target.closest('[data-ctx-focus]')?.dataset.ctxFocus ?? 'section';
    const show = (part) => {
        if (menu) {
            menu.dataset.only = part;
            menu.classList.add('ob-split');
        }
        document.querySelectorAll('.ob-ctx-col').forEach((c) => c.classList.toggle('ob-col-off', c.dataset.col !== part));
        document.querySelectorAll('.ob-ctx-part').forEach((p) => p.classList.toggle('ob-open', p.dataset.ctxFocus === part));
        document.querySelectorAll('.ob-ctx-col').forEach((c) => c.classList.toggle('ob-focus', c.dataset.col === part));
        setTimeout(() => document.querySelector(`.ob-ctx-col[data-col="${part}"] .ob-pick.active`)?.focus(), 50);
    };
    // Folded panel (phone, tablet): section and role are two menus, each part of the pill opens its own.
    // Tapping the other part while one is open switches menus instead of folding.
    const dropdown = btn.closest('.dropdown');
    let switching = false;
    btn.addEventListener('pointerdown', (e) => {
        switching = folded.matches && !!menu?.classList.contains('show') && partOf(e) !== menu.dataset.only;
    }, true);
    dropdown?.addEventListener('hide.bs.dropdown', (e) => {
        if (switching) e.preventDefault();
    });
    btn.addEventListener('click', (e) => {
        if (switching) {
            switching = false;
            e.stopImmediatePropagation();
            e.preventDefault();
            menu?.classList.add('show');
        }
        show(partOf(e));
    }, true);
    document.querySelector('[data-ctx-search]')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.ob-pick[data-ctx="section"]').forEach((a) => {
            a.hidden = q !== '' && !(a.dataset.label ?? '').toLowerCase().includes(q);
        });
    });
}

// ── Theme slider (x-ob-theme-slider, user menu and Mes préférences) ───────────
function initThemeSliders() {
    document.querySelectorAll('.ob-theme-slider').forEach((slider) => {
        slider.addEventListener('change', (e) => {
            const theme = e.target.value;
            if (!theme) return;
            // Keep every slider on the page in step.
            document.querySelectorAll(`.ob-theme-slider input[value="${theme}"]`).forEach((i) => { i.checked = true; });
            root.dataset.themePref = theme;
            window.obApplyTheme?.();
            savePreference(slider.dataset.url, { theme });
        });
    });
}

initRail();
initMenuSearch();
initContext();
initThemeSliders();
