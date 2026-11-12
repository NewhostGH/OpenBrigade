// Open personnel folder (personnel/show, personnel/form): each divider tab pulls its
// sheet out of the folder or files it back, so several sheets can lie open side by
// side. [data-folder] tabs, [data-folder-pane] sheets. With data-casefile-hash the
// open sheets are in the URL (#info,cotisations); a hash naming an element inside a
// sheet (#section-cotisations, as redirects use) opens that sheet.
const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

export function initCasefile(root) {
    if (!root) return null;
    const tabs = [...root.querySelectorAll('[data-folder]')];
    const pane = (key) => root.querySelector(`[data-folder-pane="${CSS.escape(key)}"]`);
    const tabOf = (key) => tabs.find((t) => t.dataset.folder === key);
    const useHash = root.hasAttribute('data-casefile-hash');
    const label = root.dataset.closeLabel || '';
    const memo = `ob-casefile:${location.pathname}`;
    const all = root.querySelector('[data-casefile-all]');
    let before = null; // sheets open before « Tout » was pressed
    const index = root.querySelector('[role="tablist"]');
    // Dividers along the top (narrow folder, ob-personnel.css) = views, one sheet
    // at a time; dividers down the side = several sheets can lie open.
    const single = () => getComputedStyle(index).flexDirection === 'row';

    // Each open sheet's divider sits level with the top of its sheet; closed
    // dividers file in right after the one before them.
    const align = () => {
        const items = [...index.children];
        items.forEach((t) => { t.style.marginTop = ''; });
        if (single()) return;
        const base = index.getBoundingClientRect().top;
        let cursor = null;
        items.forEach((t) => {
            const r = t.getBoundingClientRect();
            const natural = r.top - base;
            if (cursor === null) cursor = natural;
            const p = t.dataset.folder ? pane(t.dataset.folder) : null;
            const want = p && !p.hidden ? Math.max(cursor, p.getBoundingClientRect().top - base) : cursor;
            // Earlier dividers already moved this one: `natural` includes their shift.
            const shift = Math.max(0, Math.round(want - natural));
            if (shift > 1) t.style.marginTop = `${shift - 1}px`;
            cursor = natural + shift + r.height - 1;
        });
    };
    const openKeys = () => tabs.filter((t) => t.classList.contains('active')).map((t) => t.dataset.folder);

    const show = (key, on) => {
        const tab = tabOf(key);
        const p = pane(key);
        if (!tab || !p) return false;
        tab.classList.toggle('active', on);
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        p.hidden = !on;
        return true;
    };
    const only = (keys) => tabs.forEach((t) => show(t.dataset.folder, keys.includes(t.dataset.folder)));
    const setAll = (on) => {
        all?.classList.toggle('active', on);
        all?.setAttribute('aria-selected', on ? 'true' : 'false');
    };
    const remember = () => {
        requestAnimationFrame(align);
        root.classList.toggle('is-alone', openKeys().length === 1);
        root.classList.toggle('is-single', single());
        if (useHash) history.replaceState(null, '', `#${openKeys().join(',')}`);
    };

    const toggle = (key, on) => {
        if (single()) {
            if (!on) return;
            only([key]);
        } else {
            // One sheet always stays out of the folder.
            if (!on && openKeys().length === 1) return;
            if (!show(key, on)) return;
        }
        before = null;
        setAll(false);
        remember();
        if (!on) return;
        const p = pane(key);
        // Maps and charts drawn while hidden measure again.
        window.dispatchEvent(new Event('resize'));
        if (!reduced()) {
            p.classList.remove('ob-pulled-out');
            void p.offsetWidth;
            p.classList.add('ob-pulled-out');
        }
        p.scrollIntoView({ block: 'nearest', behavior: reduced() ? 'auto' : 'smooth' });
    };

    // Each sheet: the colour of its divider, and a button to file it back.
    tabs.forEach((tab) => {
        const p = pane(tab.dataset.folder);
        if (!p) return;
        p.classList.add('ob-casefile-sheet');
        p.style.setProperty('--tab', getComputedStyle(tab).getPropertyValue('--tab'));
        const back = document.createElement('button');
        back.type = 'button';
        back.className = 'ob-casefile-file-back';
        back.title = label;
        back.setAttribute('aria-label', `${label} : ${tab.firstChild?.textContent?.trim() ?? ''}`);
        back.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
        back.addEventListener('click', () => toggle(tab.dataset.folder, false));
        p.prepend(back);
    });

    all?.addEventListener('click', () => {
        if (before === null) {
            before = openKeys();
            only(tabs.map((t) => t.dataset.folder));
            setAll(true);
        } else {
            only(before);
            before = null;
            setAll(false);
        }
        remember();
        window.dispatchEvent(new Event('resize'));
    });

    root.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-folder]');
        if (!tab || !root.contains(tab)) return;
        e.preventDefault();
        toggle(tab.dataset.folder, !tab.classList.contains('active'));
    });

    root.querySelector('[role="tablist"]')?.addEventListener('keydown', (e) => {
        const i = tabs.indexOf(document.activeElement);
        const next = { ArrowDown: i + 1, ArrowRight: i + 1, ArrowUp: i - 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
        if (i < 0 || next === undefined) return;
        e.preventDefault();
        tabs[(next + tabs.length) % tabs.length].focus();
    });

    const fromHash = () => {
        const ids = decodeURIComponent(location.hash.slice(1)).split(',').filter(Boolean);
        const keys = [];
        ids.forEach((id) => {
            if (pane(id)) {
                keys.push(id);
                return;
            }
            const p = document.getElementById(id)?.closest('[data-folder-pane]');
            if (p && root.contains(p)) keys.push(p.dataset.folderPane);
        });
        if (keys.length === 0) return;
        only(keys);
        if (!pane(ids[0])) document.getElementById(ids[0])?.scrollIntoView();
    };

    // Controllers answer a form with back(): on any submit, remember the open
    // sheets so the reload lays them out again.
    document.addEventListener('submit', (e) => {
        if (!e.defaultPrevented) sessionStorage.setItem(memo, openKeys().join(','));
    });
    const kept = sessionStorage.getItem(memo);
    sessionStorage.removeItem(memo);
    if (!location.hash && kept) only(kept.split(',').filter((k) => pane(k)));
    fromHash();
    if (single() && openKeys().length > 1) only(openKeys().slice(0, 1));
    root.classList.toggle('is-alone', openKeys().length === 1);
    root.classList.toggle('is-single', single());
    new ResizeObserver(() => {
        requestAnimationFrame(align);
        if (single() && openKeys().length > 1) {
            only(openKeys().slice(0, 1));
            before = null;
            setAll(false);
        }
        root.classList.toggle('is-single', single());
    }).observe(root);
    const pages = root.querySelector('.ob-casefile-pages');
    if (pages) new ResizeObserver(() => requestAnimationFrame(align)).observe(pages);
    requestAnimationFrame(align);
    window.addEventListener('hashchange', () => {
        fromHash();
        root.classList.toggle('is-alone', openKeys().length === 1);
    });

    return { open: (key) => show(key, true), tabOf };
}
