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

// Inside a window (html.ob-embed, UI migration plan §4): links and forms stay
// in the window (they carry embed=1), the host learns the page title and icon,
// and the page follows the host's theme.

const root = document.documentElement;

if (root.classList.contains('ob-embed')) {
    const sameOrigin = (url) => url.origin === window.location.origin;
    const withEmbed = (href) => {
        const url = new URL(href, window.location.href);
        if (!sameOrigin(url)) return null;
        url.searchParams.set('embed', '1');
        return url;
    };

    // Table rows open their page through data-href (ob-table): keep them in the window too.
    document.addEventListener('click', (e) => {
        const tr = e.target.closest('tbody tr[data-href]');
        const url = tr && withEmbed(tr.dataset.href);
        if (url) tr.dataset.href = url.toString();
    }, true);

    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || a.target || a.hasAttribute('download') || e.ctrlKey || e.metaKey || e.shiftKey) return;
        const raw = a.getAttribute('href') ?? '';
        if (raw.startsWith('#') || raw.startsWith('javascript:') || raw.startsWith('mailto:') || raw.startsWith('tel:')) return;
        const url = withEmbed(a.href);
        if (url) a.href = url.toString();
    }, true);

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.target) return;
        const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        if (!sameOrigin(action)) return;
        if ((form.method || 'get').toLowerCase() === 'get') {
            if (!form.querySelector('input[name="embed"]')) {
                form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'embed', value: '1' }));
            }
        } else if (!form.querySelector('input[name="_embed"]')) {
            form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: '_embed', value: '1' }));
        }
    }, true);

    // Title: the breadcrumb's last step, else the document title before " | ".
    const crumbs = [...document.querySelectorAll('.ob-breadcrumb-item')].map((el) => el.textContent.trim()).filter(Boolean);
    const last = crumbs.at(-1) ?? document.title.split('|')[0].trim();
    const title = last.length <= 8 && crumbs.length > 1 ? `${crumbs.at(-2)} · ${last}` : last;
    const icon = document.querySelector('meta[name="ob-page-icon"]')?.content || 'file-alt';
    const href = new URL(window.location.href);
    href.searchParams.delete('embed');

    if (window.parent !== window) {
        window.parent.postMessage({ ob: 'nav', id: window.name, href: href.pathname + href.search + href.hash, title, icon }, window.location.origin);
        document.addEventListener('pointerdown', () => window.parent.postMessage({ ob: 'focus', id: window.name }, window.location.origin));
    }
    window.addEventListener('message', (e) => {
        if (e.origin !== window.location.origin || e.data?.ob !== 'theme') return;
        root.dataset.themePref = e.data.pref;
        window.obApplyTheme?.();
    });
}
