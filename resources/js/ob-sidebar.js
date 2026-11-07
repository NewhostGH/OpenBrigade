// Shell behaviors (UI migration plan §2/§4): sidebar rail, menu search,
// section + role pill, theme picker. Markup: layout/sidebar and layout/navbar.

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
    btn.addEventListener('click', (e) => {
        const part = e.target.closest('[data-ctx-focus]')?.dataset.ctxFocus ?? 'section';
        document.querySelectorAll('.ob-ctx-col').forEach((c) => c.classList.toggle('ob-focus', c.dataset.col === part));
        setTimeout(() => document.querySelector(`.ob-ctx-col[data-col="${part}"] .ob-pick.active`)?.focus(), 50);
    });
    document.querySelector('[data-ctx-search]')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.ob-pick[data-ctx="section"]').forEach((a) => {
            a.hidden = q !== '' && !(a.dataset.label ?? '').toLowerCase().includes(q);
        });
    });
}

// ── Theme picker (user menu) ────────────────────────────────────────────────
function initThemePicker() {
    const picker = document.querySelector('.ob-theme-picker');
    if (!picker) return;
    picker.addEventListener('click', (e) => {
        const choice = e.target.closest('[data-theme-choice]');
        if (!choice) return;
        const theme = choice.dataset.themeChoice;
        picker.querySelectorAll('[data-theme-choice]').forEach((b) => {
            b.classList.toggle('active', b === choice);
            b.setAttribute('aria-pressed', b === choice ? 'true' : 'false');
        });
        root.dataset.themePref = theme;
        window.obApplyTheme?.();
        savePreference(picker.dataset.url, { theme });
    });
}

initRail();
initMenuSearch();
initContext();
initThemePicker();
