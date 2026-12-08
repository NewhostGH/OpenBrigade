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

// URL state (docs/dev/conventions.md §11 URLs), in the query only, never in a hash:
//   ?tab=<key>[,<key>]       the open tab, or the open folders / parts of the page
//   ?modal=<verb>[-<thing>]  the open modal (add, edit, add-qualification, edit-vehicle…)
//   &item=<id>               the row or record the modal is about
// e.g. /personnel/9040?tab=info,skills&modal=add-qualification.
// Every Bootstrap modal gets its URL: opening writes it, closing removes it, loading opens it.
// A modal names its URL with data-ob-url="modal=add-qualification" (on the modal or on the button
// that opens it). A row of x-ob-table that opens a modal gives modal=edit&item=<data-row-key>.

const query = () => new URLSearchParams(location.search);
const write = (changes) => {
    const u = new URL(location.href);
    Object.entries(changes).forEach(([k, v]) => (v ? u.searchParams.set(k, v) : u.searchParams.delete(k)));
    history.replaceState(history.state, '', u.pathname + (u.search ? decodeURIComponent(u.search).replace(/ /g, '+') : '') + u.hash);
};

export const tabParam = () => query().get('tab');
export const tabParts = () => (tabParam() || '').split(',').filter(Boolean);
export const setTab = (key) => write({ tab: key || null });
export const setTabParts = (keys) => write({ tab: keys.filter(Boolean).join(',') || null });

/** The open modal of the URL: { modal, item } (empty strings when none). */
export const modalParams = () => ({ modal: query().get('modal') || '', item: query().get('item') || '' });
const setModal = (spec) => write({ modal: spec?.get('modal') || null, item: spec?.get('item') || null });

const rowKey = (tr) => tr.dataset.rowKey
    || String([...tr.parentElement.querySelectorAll('tr[data-row-modal]')].indexOf(tr) + 1);

const urlOf = (modal, opener) => {
    const spec = opener?.closest?.('[data-ob-url]')?.dataset.obUrl || modal.dataset.obUrl;
    const row = opener?.closest?.('tr[data-row-modal]');
    if (row) {
        const q = new URLSearchParams(spec && !spec.includes('item=') ? spec : 'modal=edit');
        q.set('item', rowKey(row));
        return q;
    }
    return spec ? new URLSearchParams(spec) : null;
};

let restoring = false;

document.addEventListener('show.bs.modal', (e) => {
    if (restoring || !(e.target instanceof HTMLElement) || e.target.closest('[data-ob-url-off]')) return;
    const params = urlOf(e.target, e.relatedTarget || e.target.obOpener);
    if (params) setModal(params);
});
document.addEventListener('hidden.bs.modal', (e) => {
    e.target.obOpener = null;
    if (modalParams().modal && !document.querySelector('.modal.show')) setModal(null);
});
// ob-table opens row modals without a relatedTarget: remember the row.
document.addEventListener('ob:row-modal', (e) => { e.detail.modal.obOpener = e.target; });

const openFromUrl = () => {
    const { modal, item } = modalParams();
    if (!modal) return;
    restoring = true;
    try {
        if (item) {
            const rows = [...document.querySelectorAll('tbody tr[data-row-modal]')];
            const row = rows.find((tr) => tr.dataset.rowKey === item) || (/^\d+$/.test(item) ? rows[Number(item) - 1] : null);
            const rowSpec = row?.closest('[data-ob-url]')?.dataset.obUrl;
            if (row && (!rowSpec || new URLSearchParams(rowSpec).get('modal') === modal || modal === 'edit')) { row.click(); return; }
        }
        const full = new URLSearchParams({ modal, ...(item ? { item } : {}) }).toString();
        const specs = [...document.querySelectorAll('[data-ob-url]')];
        const opener = specs.find((el) => el.dataset.obUrl === full) || specs.find((el) => el.dataset.obUrl === `modal=${modal}`);
        if (opener && !opener.classList.contains('modal')) { opener.click(); return; }
        if (opener?.classList.contains('modal')) window.bootstrap?.Modal.getOrCreateInstance(opener).show();
    } finally {
        restoring = false;
    }
};

// Bootstrap tab bars of the page (not inside a modal) are tabs too: ?tab=<pane id without "tab-">.
const bsTabs = [...document.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"]')].filter((b) => !b.closest('.modal'));
const keyOf = (b) => (b.dataset.bsTarget || b.getAttribute('href') || '').replace(/^#/, '').replace(/^tab-/, '');
const initTabs = () => {
    if (!bsTabs.length) return;
    const wanted = bsTabs.find((b) => keyOf(b) === tabParam());
    if (wanted) window.bootstrap?.Tab.getOrCreateInstance(wanted).show();
    else setTab(keyOf(bsTabs.find((b) => b.classList.contains('active')) || bsTabs[0]));
    bsTabs.forEach((b) => b.addEventListener('shown.bs.tab', () => setTab(keyOf(b))));
};

document.addEventListener('DOMContentLoaded', initTabs);
if (document.readyState === 'complete') openFromUrl();
else window.addEventListener('load', openFromUrl);
