// URL state (docs/dev/conventions.md §11 URLs). Tabs live in the query (?tab=<key>); the hash
// holds the open parts of the page (#a,b) and then the open modal (?add=<thing>, ?edit=<row>,
// ?modal=<id>): /personnel/9040#info,competences?add=qualification.
// Every Bootstrap modal gets its URL: opening writes it, closing removes it, loading opens it.
// A modal names its URL with data-ob-url="add=qualification" (on the modal or on the button that
// opens it); without one it is ?modal=<id>. A row of x-ob-table that opens a modal gives
// ?edit=<data-row-key, or the row's place in the table>.

const raw = () => decodeURIComponent(location.hash.slice(1));

export const hashParts = () => raw().split('?')[0].split(',').filter(Boolean);
export const hashModal = () => new URLSearchParams(raw().split('?')[1] || '');

const write = (parts, modal) => {
    const q = modal ? modal.toString() : '';
    const h = parts.join(',') + (q ? `?${q}` : '');
    history.replaceState(history.state, '', location.pathname + location.search + (h ? `#${h}` : ''));
};
export const setHashParts = (parts) => write(parts, hashModal());
export const setHashModal = (params) => write(hashParts(), params);

export const tabParam = () => new URLSearchParams(location.search).get('tab');
export const setTab = (key) => {
    const u = new URL(location.href);
    if (key) u.searchParams.set('tab', key); else u.searchParams.delete('tab');
    history.replaceState(history.state, '', u);
};

const rowKey = (tr) => tr.dataset.rowKey
    || String([...tr.parentElement.querySelectorAll('tr[data-row-modal]')].indexOf(tr) + 1);

const urlOf = (modal, opener) => {
    const spec = opener?.closest?.('[data-ob-url]')?.dataset.obUrl || modal.dataset.obUrl;
    if (spec) return new URLSearchParams(spec);
    const row = opener?.closest?.('tr[data-row-modal]');
    if (row) return new URLSearchParams({ edit: rowKey(row) });
    return modal.id ? new URLSearchParams({ modal: modal.id }) : null;
};

let restoring = false;

document.addEventListener('show.bs.modal', (e) => {
    if (restoring || !(e.target instanceof HTMLElement) || e.target.closest('[data-ob-url-off]')) return;
    const params = urlOf(e.target, e.relatedTarget || e.target.obOpener);
    if (params) setHashModal(params);
});
document.addEventListener('hidden.bs.modal', (e) => {
    e.target.obOpener = null;
    if (hashModal().toString() && !document.querySelector('.modal.show')) setHashModal(null);
});
// ob-table opens row modals without a relatedTarget: remember the row.
document.addEventListener('ob:row-modal', (e) => { e.detail.modal.obOpener = e.target; });

const openFromUrl = () => {
    const q = hashModal();
    const [[key, value] = []] = [...q.entries()];
    if (!key) return;
    restoring = true;
    try {
        if (key === 'edit') {
            const rows = [...document.querySelectorAll('tbody tr[data-row-modal]')];
            const row = rows.find((tr) => tr.dataset.rowKey === value) || (/^\d+$/.test(value) ? rows[Number(value) - 1] : null);
            if (row) { row.click(); return; }
        }
        const spec = q.toString();
        const opener = [...document.querySelectorAll('[data-ob-url]')].find((el) => el.dataset.obUrl === spec);
        if (opener && !opener.classList.contains('modal')) { opener.click(); return; }
        const modal = opener || (key === 'modal' ? document.getElementById(value) : null);
        if (modal?.classList.contains('modal')) window.bootstrap?.Modal.getOrCreateInstance(modal).show();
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
