// Desk object behaviors (UI migration plan phase 4), driven by data-*:
// split-flap digits flip when data-value changes, a local drawer brings the
// chosen folder forward, an org-chart card folds its children.

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Split-flap: rewrite the digits; only those that change flip. */
function setFlap(el) {
    const text = new Intl.NumberFormat('fr-FR').format(Number(el.dataset.value) || 0).replace(/\s/g, ' ');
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

// Local drawer: tabs switch panes, the folder slides forward.
document.querySelectorAll('[data-ob-drawer]').forEach((drawer) => {
    const folder = drawer.querySelector('.ob-folder');
    drawer.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-folder]');
        if (!tab) return;
        drawer.querySelectorAll('[data-folder]').forEach((t) => {
            t.classList.toggle('active', t === tab);
            t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        });
        drawer.querySelectorAll('[data-folder-pane]').forEach((p) => { p.hidden = p.dataset.folderPane !== tab.dataset.folder; });
        if (reduced()) return;
        folder.classList.remove('ob-pulled');
        void folder.offsetWidth;
        folder.classList.add('ob-pulled');
    });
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
