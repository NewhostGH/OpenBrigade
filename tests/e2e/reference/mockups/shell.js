// Mockup shell: mirrors layout/app, navbar and sidebar of the real app.
// Loaded in <head> so the variant is set before first paint.
// Each page holds only <main>; set <body data-nav="file.html"> to pick the active menu item.

const VARIANTS = { soft: 'Transition', nuit: 'Nuit' };
const root = document.documentElement;

function pick(key, list, fallback) {
    const v = localStorage.getItem(key);
    return list[v] ? v : fallback;
}

function applyVariant(v) {
    root.dataset.theme = v;
    root.dataset.bsTheme = v === 'nuit' ? 'dark' : 'light';
    localStorage.setItem('ob-variant', v);
}

// URL hash may carry the variant, e.g. #nuit.
const hashVariant = location.hash.slice(1).split(',')[0];
applyVariant(VARIANTS[hashVariant] ? hashVariant : pick('ob-variant', VARIANTS, 'soft'));
if (sessionStorage.getItem('isCollapsed') === '1') root.classList.add('sk-rail');
// A page shown in a window loads with ?embed: no shell around it.
const EMBED = new URLSearchParams(location.search).has('embed');
if (EMBED) root.classList.add('sk-embed');

// Same groups, labels and icons as config/navigation.php, plus a module color.
const NAV = [
    ['Personnel', 'fa-users', 'personnel', [['personnel.html', 'fa-list', 'Liste'], ['#', 'fa-certificate', 'Compétences'], ['#', 'fa-receipt', 'Cotisations'], ['#', 'fa-map-marker-alt', 'Géolocalisation']]],
    ['Activités', 'fa-calendar-alt', 'activites', [['#', 'fa-list-ul', 'Liste'], ['main-courante.html', 'fa-ambulance', 'Main courante'], ['#', 'fa-newspaper', 'Actualités'], ['#', 'fa-map', 'Géolocalisation']]],
    ['Garde', 'fa-clipboard-list', 'garde', [['garde.html', 'fa-calendar-day', 'Garde du jour'], ['#', 'fa-calendar-week', 'Garde de la semaine'], ['#', 'fa-calendar-alt', 'Garde du mois'], ['#', 'fa-calendar', 'Calendrier']]],
    ['Planning', 'fa-calendar-check', 'planning', [['calendrier.html', 'fa-calendar', 'Calendrier'], ['#', 'fa-check-square', 'Disponibilités'], ['#', 'fa-clock', 'Horaires'], ['#', 'fa-user-times', 'Absences'], ['#', 'fa-bed', 'Repos'], ['#', 'fa-exchange-alt', 'Remplacements']]],
    ['Logistique', 'fa-truck', 'logistique', [['vehicules.html', 'fa-truck', 'Véhicules'], ['#', 'fa-toolbox', 'Matériels'], ['#', 'fa-boxes', 'Consommables']]],
    ['Communication', 'fa-envelope', 'communication', [['#', 'fa-comments', 'Chat'], ['#', 'fa-bell', 'Alerte'], ['#', 'fa-paper-plane', 'Message'], ['#', 'fa-sms', 'Historique SMS']]],
    ['Documents', 'fa-folder-open', 'documents', [['bibliotheque.html', 'fa-book', 'Bibliothèque'], ['#', 'fa-images', 'Album photos']]],
    ['Organisation', 'fa-sitemap', 'organisation', [['#', 'fa-layer-group', 'Sections'], ['organigramme.html', 'fa-project-diagram', 'Organigramme'], ['#', 'fa-map', 'Cartographie']]],
    ['Statistiques', 'fa-chart-bar', 'statistiques', [['#', 'fa-chart-line', 'Tableau de bord'], ['bilan.html', 'fa-chart-pie', 'Bilan annuel'], ['#', 'fa-file-export', 'Reporting']]],
    ['Administration', 'fa-cog', 'administration', [['#', 'fa-sliders-h', 'Options'], ['#', 'fa-toggle-on', 'Fonctionnalités'], ['competences.html', 'fa-wrench', 'Paramétrage'], ['#', 'fa-bell', 'Notifications'], '-', ['#', 'fa-shield-alt', 'Sécurité'], ['#', 'fa-id-badge', 'Permissions'], ['#', 'fa-history', 'Monitoring'], '-', ['#', 'fa-database', 'Sauvegarde'], ['#', 'fa-tools', 'Maintenance']]],
];

// Proposed menu: generic groups, built from the modules an organisation uses and named
// with its own vocabulary. Link entries: [href, icon, label, module]; no module = always.
const ORGS = { sdis: 'SDIS', asso: 'Association de secourisme', hopital: 'Hôpital', armee: 'Armée', entreprise: 'Entreprise' };
const VOCAB = {
    sdis: { personnel: 'Personnel', sections: 'Centres', tableau: 'Tableau de garde', garde: 'Garde du jour', activites: 'Activités', mc: 'Main courante', vehicules: 'Engins', formation: 'Formation', moyens: 'Logistique' },
    asso: { personnel: 'Membres', sections: 'Antennes', tableau: 'Planning des permanences', garde: 'Permanence du jour', activites: 'Activités', mc: 'Main courante', vehicules: 'Véhicules', formation: 'Formation', moyens: 'Logistique' },
    hopital: { personnel: 'Personnel', sections: 'Services', tableau: 'Tableau de service', garde: 'Garde du jour', activites: 'Activités', mc: 'Journal de service', vehicules: 'Véhicules sanitaires', formation: 'Formation continue', moyens: 'Équipements' },
    armee: { personnel: 'Effectifs', sections: 'Unités et bases', tableau: 'Tableau de service', garde: 'Service du jour', activites: 'Missions', mc: 'Journal des marches et opérations', vehicules: 'Véhicules', formation: 'Instruction', moyens: 'Logistique' },
    entreprise: { personnel: 'Collaborateurs', sections: 'Sites et services', tableau: 'Planning des astreintes', garde: 'Astreinte du jour', activites: 'Événements', mc: 'Journal', vehicules: 'Flotte', formation: 'Formation', moyens: 'Moyens généraux' },
};
// Module keys are the app's ob_feature flags ("gardes" stands for the duty pages, perm 61).
const MODULES = {
    sdis: ['gardes', 'main_courante', 'disponibilites', 'horaires', 'remplacements', 'competences', 'geolocalize_enabled', 'vehicules', 'materiel', 'consommables', 'multi_site', 'carte', 'grades', 'sms'],
    asso: ['gardes', 'main_courante', 'disponibilites', 'remplacements', 'competences', 'cotisations', 'client', 'vehicules', 'materiel', 'consommables', 'multi_site', 'carte', 'sms'],
    hopital: ['gardes', 'main_courante', 'disponibilites', 'horaires', 'remplacements', 'competences', 'materiel', 'consommables', 'multi_site'],
    armee: ['gardes', 'main_courante', 'disponibilites', 'competences', 'geolocalize_enabled', 'vehicules', 'materiel', 'consommables', 'multi_site', 'carte', 'grades', 'sms'],
    entreprise: ['gardes', 'disponibilites', 'horaires', 'remplacements', 'competences', 'vehicules', 'multi_site', 'client'],
};
const ORG = ORGS[localStorage.getItem('ob-org')] ? localStorage.getItem('ob-org') : 'sdis';

// Every screen of the current menu has a place here (see information-architecture.md §5).
function buildProposed(org) {
    const v = VOCAB[org], has = m => !m || MODULES[org].includes(m);
    const groups = [
        ['Tableau de bord', 'fa-gauge-high', 'index.html'],
        ['Mon planning', 'fa-calendar-check', [['calendrier.html', 'fa-calendar', 'Calendrier'], ['#', 'fa-check-square', 'Disponibilités', 'disponibilites'], ['#', 'fa-user-times', 'Absences', 'disponibilites'], ['#', 'fa-bed', 'Repos', 'disponibilites'], ['#', 'fa-clock', 'Horaires', 'horaires'], ['#', 'fa-exchange-alt', 'Remplacements', 'remplacements']], ['membre', 'chef', 'adjoint', 'formation', 'logistique', 'secretariat']],
        ['Opérations', 'fa-bolt', [['#', 'fa-list-ul', v.activites], ['activite.html', 'fa-clipboard-list', v.garde, 'gardes'], ['garde.html', 'fa-table-cells', v.tableau, 'gardes'], ['main-courante.html', 'fa-book-open', v.mc, 'main_courante'], ['#', 'fa-map', 'Carte des ' + v.activites.toLowerCase(), 'geolocalize_enabled']], ['chef', 'adjoint']],
        [v.personnel, 'fa-users', [['personnel.html', 'fa-list', 'Annuaire'], ['#', 'fa-id-badge', 'Trombinoscope'], ['#', 'fa-certificate', 'Compétences', 'competences'], ['#', 'fa-receipt', 'Cotisations', 'cotisations'], ['#', 'fa-map-marker-alt', 'Géolocalisation', 'geolocalize_enabled']], ['chef', 'adjoint', 'secretariat']],
        [v.moyens, 'fa-truck', [['vehicules.html', 'fa-truck', v.vehicules, 'vehicules'], ['#', 'fa-toolbox', 'Matériels', 'materiel'], ['#', 'fa-boxes', 'Consommables', 'consommables']], ['logistique', 'chef']],
        ['Communication', 'fa-envelope', [['#', 'fa-paper-plane', 'Message'], ['#', 'fa-bell', 'Alerte'], ['#', 'fa-comments', 'Chat'], ['#', 'fa-newspaper', 'Actualités'], ['#', 'fa-sms', 'Historique SMS', 'sms']], ['chef', 'adjoint', 'secretariat']],
        ['Documents', 'fa-folder-open', [['bibliotheque.html', 'fa-book', 'Bibliothèque'], ['#', 'fa-images', 'Album photos']], ['secretariat', 'chef', 'membre']],
        ['Clients', 'fa-handshake', [['#', 'fa-building', 'Clients', 'client'], ['#', 'fa-file-invoice-dollar', 'Éléments facturables', 'client']], ['secretariat', 'chef']],
        ['Organisation', 'fa-sitemap', [['#', 'fa-layer-group', v.sections, 'multi_site'], ['organigramme.html', 'fa-project-diagram', 'Organigramme', 'multi_site'], ['#', 'fa-map', 'Cartographie', 'carte']], ['chef']],
        ['Statistiques', 'fa-chart-bar', [['#', 'fa-chart-line', 'Tableau de bord'], ['bilan.html', 'fa-chart-pie', 'Bilan annuel'], ['#', 'fa-coins', 'Bilan financier', 'cotisations'], ['#', 'fa-file-export', 'Reporting']], ['chef']],
        ['Administration', 'fa-cog', [['#', 'fa-sliders-h', 'Options'], ['#', 'fa-toggle-on', 'Fonctionnalités'], ['competences.html', 'fa-wrench', 'Paramétrage'], ['#', 'fa-clipboard-list', 'Types de garde', 'gardes'], ['#', 'fa-bell', 'Notifications'], '-', ['#', 'fa-shield-alt', 'Sécurité'], ['#', 'fa-id-badge', 'Permissions'], ['#', 'fa-history', 'Monitoring'], ['#', 'fa-users', 'Connexions'], '-', ['#', 'fa-database', 'Sauvegarde'], ['#', 'fa-tools', 'Maintenance'], ['#', 'fa-puzzle-piece', 'Plugins']], ['admin']],
    ];
    // Drop links whose module is off, then groups left empty (dividers alone count as empty).
    return groups.map(([t, i, links, owners]) => typeof links === 'string' ? [t, i, 'x', links, owners] : [t, i, 'x', links.filter(l => l === '-' || has(l[3])), owners])
        .filter(g => typeof g[3] === 'string' || g[3].some(l => l !== '-'));
}
const NAV_PROPOSED = buildProposed(ORG);
const MENUS = { actuel: 'Actuel', propose: 'Proposé' };
const MENU_KEY = localStorage.getItem('ob-menu') === 'propose' ? 'propose' : 'actuel';
const MENU = MENU_KEY === 'propose' ? NAV_PROPOSED : NAV;
const ARCHETYPE = { 'Tous mes rôles': null, 'Chef de centre': 'chef', 'Formateur': 'formation', 'Chef de garde': 'adjoint' };

const SECTIONS = [
    [0, 'fa-layer-group', 'Toutes mes sections', 'Vue consolidée', true, 'Toutes'],
    [0, 'fa-sitemap', 'SDIS', '4 sections', false, 'SDIS'],
    [1, 'fa-building', 'Section 1 - Centre', '24 personnels', false, 'S1 - Centre'],
    [2, 'fa-paw', 'Équipe cynophile', '6 personnels', false, 'Cynophile'],
    [1, 'fa-building', 'Section 2 - Nord', '18 personnels', false, 'S2 - Nord'],
];
const ROLES = [
    ['fa-users', 'Tous mes rôles', 'Droits cumulés', true, 'Tous rôles'],
    ['fa-user-tie', 'Chef de centre', 'Section 1 - Centre', false, 'Chef de centre'],
    ['fa-chalkboard-teacher', 'Formateur', 'Hérité du SDIS', false, 'Formateur'],
    ['fa-clipboard-check', 'Chef de garde', 'Section 2 - Nord', false, 'Chef de garde'],
];

// The new pages are pinned by default so they are easy to find.
const DEFAULT_PINS = [['calendrier.html', 'fa-calendar', 'Calendrier'], ['garde.html', 'fa-calendar-day', 'Garde du jour'], ['organigramme.html', 'fa-project-diagram', 'Organigramme'],
    ['main-courante.html', 'fa-book-open', 'Main courante'], ['activite.html', 'fa-folder-open', "Dossier d'activité"], ['bilan.html', 'fa-chart-pie', 'Bilan annuel'], ['bibliotheque.html', 'fa-book', 'Bibliothèque']];
const PIN_KEY = 'ob-pins-v4';
const pins = () => JSON.parse(localStorage.getItem(PIN_KEY) || JSON.stringify(DEFAULT_PINS));

function renderSiglets() {
    const el = document.getElementById('siglets');
    const list = pins();
    el.innerHTML = list.length
        ? list.map(([href, icon, label]) => `<a class="sk-siglet" href="${href}"><i class="fas ${icon}" aria-hidden="true"></i> ${label}<button type="button" class="btn-close" data-unpin="${label}" aria-label="Désépingler"></button></a>`).join('')
        : '<span class="sk-siglet-hint">Épinglez des raccourcis depuis le menu latéral <i class="fas fa-thumbtack" aria-hidden="true"></i></span>';
    document.querySelectorAll('.sk-pin').forEach(b => b.classList.toggle('pinned', list.some(p => p[0] === b.dataset.href && b.dataset.href !== '#')));
}

// Pinning flies the menu item up into the navbar; unpinning closes the gap.
function togglePin(entry, source) {
    let list = pins();
    const adding = !list.some(p => p[2] === entry[2]);
    list = adding ? [...list, entry] : list.filter(p => p[2] !== entry[2]);
    localStorage.setItem(PIN_KEY, JSON.stringify(list));
    const bar = document.getElementById('siglets');
    flip(bar, renderSiglets);
    if (adding && source) fly(source, bar.lastElementChild);
}

function toast(text) {
    let box = document.getElementById('sk-toasts');
    if (!box) {
        document.body.insertAdjacentHTML('beforeend', '<div id="sk-toasts" class="toast-container position-fixed top-0 start-50 translate-middle-x p-3" style="margin-top:56px"></div>');
        box = document.getElementById('sk-toasts');
    }
    box.insertAdjacentHTML('beforeend', `<div class="toast align-items-center" role="status" aria-live="polite"><div class="d-flex"><div class="toast-body d-flex align-items-center gap-2"><span class="sk-icon sk-icon-xs text-bg-success"><i class="fas fa-check" aria-hidden="true"></i></span> ${text}</div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div></div>`);
    const t = box.lastElementChild;
    bootstrap.Toast.getOrCreateInstance(t, { delay: 2500 }).show();
    t.addEventListener('hidden.bs.toast', () => t.remove());
}

const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const EASE = 'cubic-bezier(0.2, 0.8, 0.2, 1)';

// FLIP: animate children of a container from where they were to where they end up.
function flip(container, mutate) {
    const before = new Map([...container.children].map(el => [el, el.getBoundingClientRect()]));
    mutate();
    if (reduced()) return;
    [...container.children].forEach(el => {
        const old = before.get(el);
        if (!old) return;
        const now = el.getBoundingClientRect();
        const dx = old.left - now.left, dy = old.top - now.top;
        if (dx || dy) el.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], { duration: 280, easing: EASE });
    });
}

// Send a copy of `from` flying to `to`, then reveal `to`.
function fly(from, to) {
    const a = from.getBoundingClientRect(), b = to.getBoundingClientRect();
    if (reduced() || !b.width) return;
    const ghost = to.cloneNode(true);
    ghost.classList.add('sk-ghost');
    Object.assign(ghost.style, { left: b.left + 'px', top: b.top + 'px', width: b.width + 'px' });
    document.body.append(ghost);
    to.style.opacity = '0';
    ghost.animate([
        { transform: `translate(${a.left - b.left}px, ${a.top - b.top}px) scale(0.7)`, opacity: 0.4 },
        { transform: 'none', opacity: 1 },
    ], { duration: 520, easing: EASE });
    setTimeout(() => { ghost.remove(); to.style.opacity = ''; }, 520);
}

// Swap a label's text at once; the new value slides in from below so the change is noticed.
function swapText(el, text) {
    el.textContent = text;
    if (!reduced()) el.animate([{ opacity: 0, translate: '0 8px' }, { opacity: 1, translate: '0 0' }], { duration: 220, easing: EASE });
}

// Move a sliding thumb under the active item of a segmented strip or anchor menu.
function placeThumb(bar) {
    let thumb = bar.querySelector(':scope > .sk-thumb');
    if (!thumb) { thumb = document.createElement('span'); thumb.className = 'sk-thumb'; bar.prepend(thumb); }
    const active = bar.querySelector('.active');
    if (!active) return;
    Object.assign(thumb.style, { width: active.offsetWidth + 'px', height: active.offsetHeight + 'px', transform: `translate(${active.offsetLeft}px, ${active.offsetTop}px)` });
    const r = active.getBoundingClientRect(), br = bar.getBoundingClientRect();
    if (r.left < br.left || r.right > br.right) bar.scrollTo({ left: active.offsetLeft - 16, behavior: reduced() ? 'auto' : 'smooth' });
}

// Split-flap counter: changed digits flip.
function setFlap(el, value) {
    const text = Number(value).toLocaleString('fr-FR').replace(/\u202f|\u00a0/g, ' ');
    const cells = [...text].map(c => c === ' ' ? '<span class="sk-flap-gap"></span>' : `<span>${c}</span>`);
    const old = [...el.children].map(c => c.textContent);
    el.innerHTML = cells.join('');
    el.setAttribute('aria-label', text);
    // First fill shows the value as is; only later changes flip.
    if (reduced() || !old.length) return;
    [...el.children].forEach((c, i) => {
        if (c.textContent && c.textContent !== old[i - (el.children.length - old.length)]) {
            c.style.animationDelay = `${i * 40}ms`;
            c.classList.add('sk-flipping');
        }
    });
}

// Analog dial with a red/amber/green scale; the needle moves to --v.
function buildGauge(el) {
    const arc = (a0, a1, r) => {
        const p = a => [100 + r * Math.cos(Math.PI * (1 - a / 100)), 100 - r * Math.sin(Math.PI * (1 - a / 100))];
        const [x0, y0] = p(a0), [x1, y1] = p(a1);
        return `M${x0} ${y0} A${r} ${r} 0 0 1 ${x1} ${y1}`;
    };
    const ticks = Array.from({ length: 11 }, (_, i) => {
        const a = Math.PI * (1 - i / 10), r0 = i % 5 ? 78 : 72;
        return `<line x1="${100 + r0 * Math.cos(a)}" y1="${100 - r0 * Math.sin(a)}" x2="${100 + 86 * Math.cos(a)}" y2="${100 - 86 * Math.sin(a)}" stroke="currentColor" stroke-width="${i % 5 ? 1.5 : 2.5}"/>`;
    }).join('');
    el.insertAdjacentHTML('afterbegin', `<svg viewBox="0 0 200 118" preserveAspectRatio="xMidYMin meet" aria-hidden="true" style="color:var(--sk-ink)">
        <path d="${arc(0, 50, 92)}" stroke="#d64545" stroke-width="7" fill="none" opacity=".7"/>
        <path d="${arc(50, 75, 92)}" stroke="#e0a526" stroke-width="7" fill="none" opacity=".7"/>
        <path d="${arc(75, 100, 92)}" stroke="#2f9e55" stroke-width="7" fill="none" opacity=".7"/>
        ${ticks}
        <text x="14" y="116" font-size="10" fill="currentColor">0</text><text x="176" y="116" font-size="10" fill="currentColor">100</text>
        <g class="sk-needle"><line x1="100" y1="100" x2="100" y2="24" stroke="#c8372d" stroke-width="3" stroke-linecap="round"/></g>
        <circle cx="100" cy="100" r="7" fill="#3a3f48" stroke="#fff" stroke-width="1.5"/>
    </svg>`);
    setGauge(el, el.dataset.value);
}

function setGauge(el, v) {
    el.style.setProperty('--v', v);
    el.querySelector('.sk-gauge-value').textContent = `${v} %`;
    el.setAttribute('aria-label', `${el.dataset.label} : ${v} %`);
}

// A stamp that appears because a state became true.
function stamp(el, on) {
    el.hidden = !on;
    if (on && !reduced()) { el.classList.remove('sk-thump'); void el.offsetWidth; el.classList.add('sk-thump'); }
}

// Section and role: one small pill with two halves, one panel with two columns.
// The half you click decides which column gets focus; the two choices stay independent.
const contextPicker = () => {
    const active = (list, flag, i) => list.find(x => x[flag] === true)[i];
    const sections = SECTIONS.map(([lvl, ic, label, sub, on, short]) =>
        `<button class="sk-pick${on ? ' active' : ''}" style="--lvl:${lvl}" data-ctx="section" data-label="${label}" data-short="${short}"><i class="fas ${ic} fa-fw" aria-hidden="true"></i><span>${label}<small>${sub}</small></span><i class="fas fa-check sk-check" aria-hidden="true"></i></button>`).join('');
    const roles = ROLES.map(([ic, label, sub, on, short]) =>
        `<button class="sk-pick${on ? ' active' : ''}" data-ctx="role" data-label="${label}" data-short="${short}"><i class="fas ${ic} fa-fw" aria-hidden="true"></i><span>${label}<small>${sub}</small></span><i class="fas fa-check sk-check" aria-hidden="true"></i></button>`).join('');
    return `
<div class="dropdown sk-ctx">
    <button class="sk-ctx-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Section et rôle actifs">
        <span class="sk-ctx-part" data-ctx-focus="section" title="Section active"><i class="fas fa-sitemap" aria-hidden="true"></i><b data-ctx-label="section">${active(SECTIONS, 4, 5)}</b></span>
        <span class="sk-ctx-part" data-ctx-focus="role" title="Rôle actif"><i class="fas fa-user-tie" aria-hidden="true"></i><b data-ctx-label="role">${active(ROLES, 3, 4)}</b></span>
        <i class="fas fa-chevron-down sk-chev" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end sk-ctx-menu">
        <div class="sk-ctx-col" data-col="section">
            <div class="sk-menu-head"><i class="fas fa-sitemap me-1" aria-hidden="true"></i> Section active</div>
            <input class="form-control form-control-sm mb-2 rounded-pill" type="search" placeholder="Rechercher une section…" aria-label="Rechercher une section" data-ctx-search>
            ${sections}
        </div>
        <div class="sk-ctx-col" data-col="role">
            <div class="sk-menu-head"><i class="fas fa-user-tie me-1" aria-hidden="true"></i> Agir en tant que</div>
            ${roles}
        </div>
    </div>
</div>`;
};

document.addEventListener('DOMContentLoaded', () => {
    const page = document.body.dataset.nav || location.pathname.split('/').pop() || 'index.html';
    const main = document.querySelector('main');
    const file = href => href.split('#')[0];
    const entries = MENU.flatMap(g => typeof g[3] === 'string' ? [[g[3]]] : g[3]);
    const keyOf = (gi, l) => `${gi}:${l[2] ?? l[0]}`;
    const picked = sessionStorage.getItem('ob-nav-key');
    // Several entries may open the same page; the one the user clicked wins, then the page's own hint.
    const candidates = [];
    MENU.forEach((g, gi) => (typeof g[3] === 'string' ? [[g[3], null, g[0]]] : g[3]).forEach(l => {
        if (l !== '-' && file(l[0]) === page) candidates.push([keyOf(gi, l), l[2]]);
    }));
    const activeKey = (candidates.find(([k]) => k === picked) || candidates.find(([, label]) => label === document.body.dataset.navKey) || candidates[0] || [null])[0];
    const isActive = (gi, l) => keyOf(gi, l) === activeKey;
    const activeGroup = MENU.find((g, gi) => typeof g[3] !== 'string' && g[3].some(l => l !== '-' && isActive(gi, l)));
    if (activeGroup) document.body.classList.add('mod-' + activeGroup[2]);

    document.body.insertAdjacentHTML('afterbegin', `
<nav class="navbar navbar-expand-lg fixed-top sk-navbar">
    <div class="d-flex align-items-center gap-2 w-100 flex-wrap">
        <a class="btn" href="index.html" title="Accueil" aria-label="Accueil"><i class="fas fa-home" aria-hidden="true"></i></a>
        <button class="btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" title="Menu" aria-label="Menu"><i class="fas fa-bars" aria-hidden="true"></i></button>
        <div class="sk-siglets flex-grow-1 d-none d-md-flex" id="siglets"></div>
        <div class="sk-dock d-none d-lg-flex" id="winDock" role="group" aria-label="Fenêtres réduites" hidden></div>
        <button class="btn d-lg-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" title="Plus" aria-label="Plus"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
        <div class="collapse navbar-collapse flex-grow-0" id="navbarMain">
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
                ${contextPicker()}
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-primary sk-round" type="button" data-bs-toggle="dropdown" title="Ajout rapide" aria-label="Ajout rapide"><i class="fas fa-plus" aria-hidden="true"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">Ajout rapide</h6></li>
                            <li><a class="dropdown-item" href="personnel-edit.html"><i class="fas fa-user-plus fa-fw me-1" aria-hidden="true"></i> Ajouter un personnel</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-calendar-plus fa-fw me-1" aria-hidden="true"></i> Ajouter une activité</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-truck fa-fw me-1" aria-hidden="true"></i> Ajouter un véhicule</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-toolbox fa-fw me-1" aria-hidden="true"></i> Ajouter un matériel</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-boxes fa-fw me-1" aria-hidden="true"></i> Ajouter un consommable</a></li>
                        </ul>
                    </div>
                    <a class="btn sk-round" href="#" title="Aide" aria-label="Aide"><i class="fas fa-question" aria-hidden="true"></i></a>
                    <div class="dropdown ms-auto ms-lg-0">
                        <button class="btn sk-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="sk-avatar sk-avatar-sm">CM</span><span class="d-none d-xl-inline">Camille MARTIN</span><i class="fas fa-chevron-down sk-chev" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="min-width:16rem">
                            <li class="sk-user-head"><span class="sk-avatar sk-avatar-lg" style="width:3rem;height:3rem;font-size:1rem">CM</span><div><div class="fw-bold">Camille MARTIN</div><div class="small text-muted d-flex align-items-center gap-1"><span class="sk-grade">SGT</span> Section 1 - Centre</div></div></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-user fa-fw me-1" aria-hidden="true"></i> Mon profil</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-id-card fa-fw me-1" aria-hidden="true"></i> Mes droits</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-shield-alt fa-fw me-1" aria-hidden="true"></i> Authentification</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-sliders-h fa-fw me-1" aria-hidden="true"></i> Mes préférences</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-building fa-fw me-1" aria-hidden="true"></i> Ma section</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="#"><i class="fas fa-power-off fa-fw me-1" aria-hidden="true"></i> Déconnexion</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="offcanvas-lg offcanvas-start sk-sidebar" id="sidebar" tabindex="-1" aria-label="Menu principal">
    <div class="offcanvas-header">
        <span class="d-flex align-items-center gap-2 fw-bold"><span class="sk-icon sk-icon-sm text-bg-danger"><i class="fas fa-fire-flame-curved" aria-hidden="true"></i></span> OpenBrigade</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer"></button>
    </div>
    <div class="offcanvas-body">
        <a href="index.html" class="d-none d-lg-flex align-items-center gap-2 mb-3 px-1 fw-bold" style="color:inherit;text-decoration:none">
            <span class="sk-icon sk-icon-sm text-bg-danger"><i class="fas fa-fire-flame-curved" aria-hidden="true"></i></span><span class="sk-label">OpenBrigade</span>
        </a>
        <div class="sk-side-search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input class="form-control form-control-sm" type="search" placeholder="Rechercher…" aria-label="Rechercher dans le menu" id="sideSearch">
        </div>
        ${MENU.map(([title, icon, mod, links, owners], i) => {
            // A group may be a single direct link (e.g. the dashboard).
            if (typeof links === 'string') return `
        <div class="sk-navgroup"><a class="sk-side-group sk-side-direct${isActive(i, [links, null, title]) ? ' active' : ''}" href="${links}" data-nav-key="${keyOf(i, [links, null, title])}"><span class="sk-mod"><i class="fas ${icon}" aria-hidden="true"></i></span><span class="sk-label">${title}</span></a></div>`;
            const open = links.some(l => l !== '-' && isActive(i, l));
            return `
        <div class="mod-${mod} sk-navgroup" data-owners="${(owners || []).join(' ')}">
            <button class="sk-side-group${open ? '' : ' collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#g${i}" aria-expanded="${open}">
                <span class="sk-mod"><i class="fas ${icon}" aria-hidden="true"></i></span><span class="sk-label">${title}</span><i class="fas fa-chevron-down sk-chevron" aria-hidden="true"></i>
            </button>
            <div class="collapse${open ? ' show' : ''}" id="g${i}">
                <ul class="sk-side-list">
                    ${links.map(l => l === '-' ? '<li><hr class="my-1 opacity-25"></li>' : `
                    <li><a class="nav-link${isActive(i, l) ? ' active' : ''}" href="${l[0]}" data-nav-key="${keyOf(i, l)}"><i class="fas ${l[1]} fa-fw" aria-hidden="true"></i><span>${l[2]}</span>
                        <button type="button" class="sk-pin" data-href="${l[0]}" data-icon="${l[1]}" data-label="${l[2]}" title="Épingler" aria-label="Épingler"><i class="fas fa-thumbtack" aria-hidden="true"></i></button></a></li>`).join('')}
                </ul>
            </div>
        </div>`;
        }).join('')}
        <div class="sk-side-collapse d-none d-lg-block">
            <button class="sk-side-group" type="button" id="railToggle"><span class="sk-mod" style="background:none;box-shadow:none;color:inherit"><i class="fas fa-angle-double-left" aria-hidden="true"></i></span><span class="sk-label">Réduire le menu</span></button>
        </div>
    </div>
</div>

<div class="sk-panel sk-picker">
    <label for="menuPick" class="small fw-semibold">Menu</label>
    <select class="form-select form-select-sm rounded-pill" id="menuPick">
        ${Object.entries(MENUS).map(([k, l]) => `<option value="${k}"${k === MENU_KEY ? ' selected' : ''}>${l}</option>`).join('')}
    </select>
    ${MENU_KEY === 'propose' ? `<label for="orgPick" class="small fw-semibold">Organisation</label>
    <select class="form-select form-select-sm rounded-pill" id="orgPick">
        ${Object.entries(ORGS).map(([k, l]) => `<option value="${k}"${k === ORG ? ' selected' : ''}>${l}</option>`).join('')}
    </select>` : ''}
    <label for="variant" class="small fw-semibold">Variante</label>
    <select class="form-select form-select-sm rounded-pill" id="variant">
        ${Object.entries(VARIANTS).map(([k, l]) => `<option value="${k}"${k === root.dataset.theme ? ' selected' : ''}>${l}</option>`).join('')}
    </select>
</div>`);

    const content = document.createElement('div');
    content.className = 'sk-content';
    main.before(content);
    content.append(main);

    renderSiglets();


    const swap = fn => {
        root.classList.add('sk-theming');
        fn();
        setTimeout(() => root.classList.remove('sk-theming'), 400);
        history.replaceState(null, '', `#${root.dataset.theme}`);
    };
    document.getElementById('variant').addEventListener('change', e => swap(() => applyVariant(e.target.value)));

    const railIcon = () => document.querySelector('#railToggle i').className = 'fas ' + (root.classList.contains('sk-rail') ? 'fa-angle-double-right' : 'fa-angle-double-left');
    document.getElementById('menuPick').addEventListener('change', e => { localStorage.setItem('ob-menu', e.target.value); location.reload(); });
    document.getElementById('orgPick')?.addEventListener('change', e => { localStorage.setItem('ob-org', e.target.value); location.reload(); });

    // Proposed menu: the role you act as brings its own groups forward.
    const showRole = label => {
        const arch = ARCHETYPE[label];
        document.querySelectorAll('.sk-navgroup[data-owners]').forEach(g => {
            const owners = g.dataset.owners.split(' ').filter(Boolean);
            g.classList.toggle('sk-dim', MENU_KEY === 'propose' && !!arch && owners.length > 0 && !owners.includes(arch));
        });
    };

    document.getElementById('railToggle').addEventListener('click', () => {
        sessionStorage.setItem('isCollapsed', root.classList.toggle('sk-rail') ? '1' : '0');
        railIcon();
    });
    railIcon();

    // In the rail, clicking a group expands the sidebar again.
    document.querySelectorAll('.sk-side-group[data-bs-toggle]').forEach(b => b.addEventListener('click', () => {
        if (root.classList.contains('sk-rail')) document.getElementById('railToggle').click();
    }));

    document.addEventListener('click', e => {
        const navLink = e.target.closest('[data-nav-key]');
        if (navLink && !e.target.closest('.sk-pin')) sessionStorage.setItem('ob-nav-key', navLink.dataset.navKey);
        const pin = e.target.closest('.sk-pin');
        if (pin) { e.preventDefault(); togglePin([pin.dataset.href, pin.dataset.icon, pin.dataset.label], pin.closest('.nav-link')); }
        const unpin = e.target.closest('[data-unpin]');
        if (unpin) { e.preventDefault(); togglePin([null, null, unpin.dataset.unpin]); }
        const ctx = e.target.closest('[data-ctx]');
        if (ctx) {
            document.querySelectorAll(`[data-ctx="${ctx.dataset.ctx}"]`).forEach(b => b.classList.toggle('active', b === ctx));
            swapText(document.querySelector(`[data-ctx-label="${ctx.dataset.ctx}"]`), ctx.dataset.short);
            if (ctx.dataset.ctx === 'role') showRole(ctx.dataset.label);
            toast(ctx.dataset.ctx === 'section' ? `Section active : « ${ctx.dataset.label} ».` : `Rôle actif : « ${ctx.dataset.label} ».`);
        }
        const t = e.target.closest('[data-sk-toast]');
        if (t) toast(t.dataset.skToast);
    });

    document.querySelector('.sk-ctx-btn').addEventListener('click', e => {
        const part = e.target.closest('[data-ctx-focus]')?.dataset.ctxFocus || 'section';
        document.querySelectorAll('.sk-ctx-col').forEach(c => c.classList.toggle('sk-focus', c.dataset.col === part));
        setTimeout(() => document.querySelector(`.sk-ctx-col[data-col="${part}"] .sk-pick.active`)?.focus(), 50);
    });

    // Section picker search.
    document.querySelector('[data-ctx-search]').addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('[data-ctx="section"]').forEach(b => b.hidden = q && !b.dataset.label.toLowerCase().includes(q));
    });

    // Menu search: filter items, open matching groups.
    document.getElementById('sideSearch').addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.sk-side-list').forEach(list => {
            let hits = 0;
            list.querySelectorAll('li').forEach(li => {
                const match = !q || li.textContent.toLowerCase().includes(q);
                li.hidden = !match;
                hits += match && li.textContent.trim() ? 1 : 0;
            });
            const group = list.parentElement;
            group.previousElementSibling.hidden = q && !hits;
            if (q) group.classList.toggle('show', hits > 0);
        });
    });

    // Segmented tabs: thumb follows the chosen tab, pane enters from its side.
    document.querySelectorAll('.sk-segmented').forEach(bar => {
        placeThumb(bar);
        bar.addEventListener('show.bs.tab', e => {
            const tabs = [...bar.querySelectorAll('.nav-link')];
            const dir = tabs.indexOf(e.target) > tabs.indexOf(e.relatedTarget) ? 'sk-in-right' : 'sk-in-left';
            const pane = document.querySelector(e.target.dataset.bsTarget);
            pane.classList.remove('sk-in-right', 'sk-in-left');
            void pane.offsetWidth;
            pane.classList.add(dir);
        });
        bar.addEventListener('shown.bs.tab', () => placeThumb(bar));
    });

    // Tooltips on anything with data-tip (chart bars, magnets…).
    let tip;
    document.addEventListener('pointerover', e => {
        const t = e.target.closest('[data-tip]');
        if (!t) return;
        tip ??= document.body.appendChild(Object.assign(document.createElement('div'), { className: 'sk-tip', role: 'tooltip' }));
        tip.textContent = t.dataset.tip;
        tip.hidden = false;
    });
    document.addEventListener('pointermove', e => { if (tip && !tip.hidden) Object.assign(tip.style, { left: e.clientX + 12 + 'px', top: e.clientY - 34 + 'px' }); });
    document.addEventListener('pointerout', e => { if (tip && e.target.closest('[data-tip]')) tip.hidden = true; });

    document.querySelectorAll('.sk-flap[data-value]').forEach(el => setFlap(el, el.dataset.value));
    document.querySelectorAll('.sk-gauge[data-value]').forEach(buildGauge);

    // Filing drawer: the chosen folder slides forward out of the drawer.
    document.querySelectorAll('.sk-folder-tab').forEach(tab => tab.addEventListener('click', () => {
        document.querySelectorAll('.sk-folder-tab').forEach(t => { t.classList.toggle('active', t === tab); t.setAttribute('aria-selected', t === tab); });
        document.querySelectorAll('[data-folder-pane]').forEach(p => p.hidden = p.dataset.folderPane !== tab.dataset.folder);
        const folder = tab.closest('.sk-drawer').querySelector('.sk-folder');
        folder.classList.remove('sk-pulled'); void folder.offsetWidth; folder.classList.add('sk-pulled');
    }));

    // Org chart: a card's children unfold out of it.
    document.querySelectorAll('[data-fold]').forEach(btn => btn.addEventListener('click', () => {
        const ul = btn.closest('li').querySelector(':scope > ul');
        const open = ul.classList.toggle('sk-folded') === false;
        btn.setAttribute('aria-expanded', open);
        btn.querySelector('i').className = 'fas ' + (open ? 'fa-chevron-up' : 'fa-chevron-down');
        if (open && !reduced()) { ul.classList.remove('sk-unfolding'); void ul.offsetWidth; ul.classList.add('sk-unfolding'); }
    }));

    // Duty board: drag a magnet (or tap it, then tap a slot) to assign it.
    const board = document.querySelector('.sk-board');
    if (board) {
        let held = null;
        const tray = board.querySelector('.sk-pool');
        // Each crew column has a button magnet: red "Incomplet", green "Armé".
        const crewCheck = () => board.querySelectorAll('[data-status]').forEach(dot => {
            const full = [...board.querySelectorAll(`.sk-slot[data-crew="${dot.dataset.status}"]`)].every(sl => sl.querySelector('.sk-magnet'));
            if (full === dot.classList.contains('sk-dot-ok')) return;
            dot.classList.toggle('sk-dot-ok', full);
            dot.lastChild.textContent = full ? 'Armé' : 'Incomplet';
            if (!reduced()) { dot.classList.add('sk-snap'); setTimeout(() => dot.classList.remove('sk-snap'), 250); }
        });
        const place = (magnet, target) => {
            if (!target || target === magnet.parentElement) return;
            const from = magnet.getBoundingClientRect();
            const occupant = target.matches('.sk-slot') && target.querySelector('.sk-magnet');
            if (occupant) { const r = occupant.getBoundingClientRect(); tray.append(occupant); glide(occupant, r); }
            target.append(magnet);
            glide(magnet, from);
            crewCheck();
        };
        // The magnet travels from where it was to where it lands.
        const glide = (el, from) => {
            if (reduced()) return;
            const to = el.getBoundingClientRect();
            el.animate([{ transform: `translate(${from.left - to.left}px, ${from.top - to.top}px)` }, { transform: 'none' }], { duration: 300, easing: EASE });
        };
        board.addEventListener('dragstart', e => { held = e.target.closest('.sk-magnet'); held?.classList.add('sk-held'); });
        board.addEventListener('dragend', () => { held?.classList.remove('sk-held'); board.querySelectorAll('.sk-drop-ok').forEach(x => x.classList.remove('sk-drop-ok')); held = null; });
        board.addEventListener('dragover', e => {
            const t = e.target.closest('.sk-slot, .sk-pool');
            if (!t || !held) return;
            e.preventDefault();
            board.querySelectorAll('.sk-drop-ok').forEach(x => x !== t && x.classList.remove('sk-drop-ok'));
            t.classList.add('sk-drop-ok');
        });
        board.addEventListener('drop', e => { e.preventDefault(); if (held) place(held, e.target.closest('.sk-slot, .sk-pool')); });
        board.addEventListener('click', e => {
            const m = e.target.closest('.sk-magnet');
            if (m) {
                const was = m.classList.contains('sk-held');
                board.querySelectorAll('.sk-held').forEach(x => x.classList.remove('sk-held'));
                if (!was) { m.classList.add('sk-held'); held = m; } else held = null;
                return;
            }
            const t = e.target.closest('.sk-slot, .sk-pool');
            if (held && t) { held.classList.remove('sk-held'); place(held, t); held = null; }
        });
        crewCheck();
    }

    // Phones: pick which vehicle column of the board is shown.
    document.querySelectorAll('.sk-crew-pick').forEach(pick => pick.addEventListener('click', e => {
        const b = e.target.closest('[data-show]');
        if (!b) return;
        pick.querySelectorAll('[data-show]').forEach(x => { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
        pick.nextElementSibling.querySelector('.sk-board-grid').dataset.show = b.dataset.show;
    }));

    // Logbook: a new entry is written in on the next free line.
    document.querySelectorAll('[data-log-add]').forEach(form => form.addEventListener('submit', e => {
        e.preventDefault();
        const input = form.querySelector('input');
        if (!input.value.trim()) { input.focus(); return; }
        const now = new Date().toTimeString().slice(0, 5);
        const row = document.createElement('div');
        row.className = 'sk-log-row sk-written';
        row.innerHTML = `<span class="sk-log-time">${now}</span><span class="sk-log-text"></span><span></span>`;
        row.querySelector('.sk-log-text').textContent = input.value;
        form.before(row);
        input.value = '';
    }));

    // Calendar: a tape opens its event; the modal grows out of it.
    document.addEventListener('show.bs.modal', e => {
        const tape = e.relatedTarget?.closest('.sk-tape');
        if (!tape) return;
        e.target.querySelectorAll('[data-ev]').forEach(el => el.textContent = tape.dataset[el.dataset.ev] || '');
    });

    // Detail pages: the menu thumb follows the section in view; a jump flashes its target.
    const nav = document.querySelector('.sk-sidenav');
    if (nav) {
        const links = [...nav.querySelectorAll('a')];
        placeThumb(nav);
        let jumping = null;
        const spy = new IntersectionObserver(entries => entries.forEach(en => {
            if (!en.isIntersecting || jumping) return;
            links.forEach(a => a.classList.toggle('active', a.hash === '#' + en.target.id));
            placeThumb(nav);
        }), { rootMargin: '-30% 0px -60% 0px' });
        document.querySelectorAll('[data-section]').forEach(s => spy.observe(s));
        links.forEach(a => a.addEventListener('click', () => {
            links.forEach(l => l.classList.toggle('active', l === a));
            placeThumb(nav);
            const target = document.querySelector(a.hash);
            clearTimeout(jumping);
            jumping = setTimeout(() => {
                jumping = null;
                target.classList.remove('sk-arrive');
                void target.offsetWidth;
                target.classList.add('sk-arrive');
            }, reduced() ? 0 : 450);
        }));
    }
    addEventListener('resize', () => document.querySelectorAll('.sk-segmented, .sk-sidenav').forEach(placeThumb));

    // Modals open out of the button that triggered them.
    document.addEventListener('show.bs.modal', e => {
        const btn = e.relatedTarget;
        if (!btn) return;
        const r = btn.getBoundingClientRect();
        e.target.style.setProperty('--sk-from-x', `${r.left + r.width / 2 - innerWidth / 2}px`);
        e.target.style.setProperty('--sk-from-y', `${r.top + r.height / 2 - innerHeight / 2}px`);
    });

    // Row selection: highlighter on the row, counter and bulk buttons react.
    document.querySelectorAll('.sk-sheet').forEach(sheet => {
        const boxes = [...sheet.querySelectorAll('tbody input[type=checkbox]')];
        const all = sheet.querySelector('thead input[type=checkbox]');
        const count = sheet.querySelector('[data-sel-count]');
        const bulk = sheet.querySelector('.sk-bulk');
        if (!boxes.length || !count) return;
        const sync = () => {
            const n = boxes.filter(b => b.checked).length;
            boxes.forEach(b => b.closest('tr').classList.toggle('sk-selected', b.checked));
            if (count.textContent !== `${n} sélectionné(s)`) swapText(count, `${n} sélectionné(s)`);
            bulk?.classList.toggle('sk-idle', n === 0);
            if (all) { all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
        };
        boxes.forEach(b => b.addEventListener('change', sync));
        all?.addEventListener('change', () => { boxes.forEach(b => b.checked = all.checked); sync(); });
        bulk?.classList.add('sk-idle');
    });

    // Switches inside list sheets save on change: a tick confirms next to the switch.
    document.querySelectorAll('.sk-sheet .form-switch input').forEach(input => input.addEventListener('change', () => {
        const host = input.closest('.form-switch');
        host.querySelector('.sk-saved')?.remove();
        host.insertAdjacentHTML('beforeend', '<span class="sk-saved"><i class="fas fa-check" aria-hidden="true"></i> Enregistré</span>');
        const tick = host.lastElementChild;
        if (reduced()) { setTimeout(() => tick.remove(), 1500); return; }
        tick.animate([{ opacity: 0, translate: '-6px 0' }, { opacity: 1, translate: '0 0' }], { duration: 180, easing: EASE });
        setTimeout(() => { tick.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 400, fill: 'forwards' }); setTimeout(() => tick.remove(), 400); }, 1300);
    }));

    // Hierarchy chips: removed chips shrink away and the rest close ranks; added chips grow from the + button.
    document.addEventListener('click', e => {
        const x = e.target.closest('.sk-chip button');
        if (x) {
            const chip = x.closest('.sk-chip'), list = chip.parentElement;
            const done = () => flip(list, () => {
                const sep = chip.previousElementSibling?.matches('i') ? chip.previousElementSibling : chip.nextElementSibling?.matches('i') ? chip.nextElementSibling : null;
                sep?.remove();
                chip.remove();
                [...list.querySelectorAll('.sk-chip b')].forEach((b, i) => b.textContent = `Niv.${i + 1}`);
            });
            if (reduced()) { done(); return; }
            chip.animate([{ opacity: 1, scale: 1 }, { opacity: 0, scale: 0.6 }], { duration: 160, easing: 'ease-in', fill: 'forwards' });
            setTimeout(done, 160);
        }
        const add = e.target.closest('[data-chip-add]');
        if (add) {
            const group = add.closest('.input-group'), sel = group.querySelector('select');
            if (sel.selectedIndex <= 0) { sel.focus(); return; }
            const list = group.previousElementSibling;
            const lvl = list.querySelectorAll('.sk-chip').length + 1;
            flip(list, () => list.insertAdjacentHTML('beforeend', `${lvl > 1 ? '<i class="fas fa-angle-right small opacity-50" aria-hidden="true"></i>' : ''}<span class="sk-chip"><b>Niv.${lvl}</b><span>${sel.value}</span><button type="button" title="Retirer" aria-label="Retirer ${sel.value}"><i class="fas fa-times" aria-hidden="true"></i></button></span>`));
            fly(add, list.lastElementChild);
            sel.selectedIndex = 0;
            group.querySelector('input').value = lvl + 1;
        }
    });

    windows(main);
});

// 12. Windows =================================================================
// Any page can leave the main area and lie on a small clipboard over the desk, so several
// pages stay at hand while you browse. Reduced windows wait as icons in the navbar dock.
const keep = (key, value) => value === undefined
    ? JSON.parse(sessionStorage.getItem(key) || 'null')
    : value === null ? sessionStorage.removeItem(key) : sessionStorage.setItem(key, JSON.stringify(value));
const embedUrl = href => `${href.split('#')[0].split('?')[0]}?embed=1#${root.dataset.theme}`;
const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

// A ghost sheet travels between two rectangles: where a page went, or where it came from.
function morph(a, b, [o1, o2] = [0.95, 0.3]) {
    if (reduced() || !a || !b || !a.width || !b.width) return;
    const g = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'sk-morph' }));
    Object.assign(g.style, { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px' });
    g.animate([
        { transform: 'none', opacity: o1 },
        { transform: `translate(${b.left - a.left}px, ${b.top - a.top}px) scale(${b.width / a.width}, ${b.height / a.height})`, opacity: o2 },
    ], { duration: 420, easing: EASE }).onfinish = () => g.remove();
}

// The part of an element you can see: a long page leaves from what is on screen.
function seen(el) {
    const r = el.getBoundingClientRect();
    const top = Math.max(r.top, 52), bottom = Math.min(r.bottom, innerHeight);
    return { left: r.left, top, width: r.width, height: Math.max(bottom - top, 40) };
}

function windows(main) {
    const here = location.pathname.split('/').pop() || 'index.html';
    const crumbs = [...document.querySelectorAll('.sk-breadcrumb > a, .sk-breadcrumb > span')].map(e => e.textContent.trim()).filter(Boolean);
    const last = crumbs.at(-1) || document.title.split('|')[0].trim();
    const title = last.length <= 8 && crumbs.length > 1 ? `${crumbs.at(-2)} · ${last}` : last;
    const iconEl = document.querySelector('.sk-side-list .nav-link.active > i, .sk-side-direct.active .sk-mod i');
    const icon = [...(iconEl?.classList || [])].find(c => c.startsWith('fa-') && c !== 'fa-fw') || 'fa-file-alt';

    // Inside a window: links stay inside, the host learns where we are.
    if (EMBED) {
        document.addEventListener('click', e => {
            const a = e.target.closest('a[href]');
            const href = a?.getAttribute('href') || '';
            if (!a || a.target || !/\.html/.test(href)) return;
            e.preventDefault();
            location.href = embedUrl(href);
        });
        document.addEventListener('pointerdown', () => parent.postMessage({ ob: 'focus', id: window.name }, '*'));
        addEventListener('message', e => { if (e.data?.ob === 'theme') applyVariant(e.data.theme); });
        parent.postMessage({ ob: 'nav', id: window.name, href: here, title, icon }, '*');
        return;
    }

    document.getElementById('variant').addEventListener('change', () => document.querySelectorAll('iframe').forEach(f => f.contentWindow.postMessage({ ob: 'theme', theme: root.dataset.theme }, '*')));

    const WK = 'ob-wins-v1';
    let wins = keep(WK) || [];
    const save = () => keep(WK, wins);
    const dock = document.getElementById('winDock');
    const layer = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'sk-winlayer' }));
    const elOf = id => layer.querySelector(`[data-win="${id}"]`);
    const iconOf = id => dock.querySelector(`[data-id="${CSS.escape(id)}"]`);
    const top = () => [...wins].reverse().find(w => !w.min);

    const drawDock = () => {
        const reducedWins = wins.filter(w => w.min);
        const tip = document.querySelector('.sk-tip');
        if (tip) tip.hidden = true;
        dock.hidden = !reducedWins.length;
        dock.innerHTML = reducedWins.map((w, i) => `<button type="button" class="sk-dock-win" data-id="${esc(w.id)}" data-tip="${esc(w.title)}" aria-label="Rouvrir la fenêtre « ${esc(w.title)} »"${i < 9 ? ` aria-keyshortcuts="Alt+${i + 1}"` : ''}><i class="fas ${w.icon} fa-fw" aria-hidden="true"></i></button>`).join('');
    };
    const place = w => {
        const el = elOf(w.id);
        w.x = Math.min(Math.max(w.x, 0), innerWidth - 120);
        w.y = Math.min(Math.max(w.y, 0), innerHeight - 140);
        Object.assign(el.style, { left: w.x + 'px', top: w.y + 'px', width: w.w + 'px', height: w.h + 'px', zIndex: wins.indexOf(w) + 1 });
        el.hidden = !!w.min;
    };
    const build = w => {
        layer.insertAdjacentHTML('beforeend', `
        <section class="sk-win sk-clipboard" data-win="${w.id}" aria-label="${esc(w.title)}">
            <div class="sk-clip sk-win-bar"><i class="fas ${w.icon} fa-fw" aria-hidden="true"></i><span class="sk-clip-title">${esc(w.title)}</span>
                <button type="button" class="btn btn-sm" data-win-min title="Réduire" aria-label="Réduire"><i class="fas fa-window-minimize" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-sm" data-win-main title="Ouvrir en page principale" aria-label="Ouvrir en page principale"><i class="fas fa-expand" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-sm" data-win-close title="Fermer" aria-label="Fermer"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <iframe name="${w.id}" title="${esc(w.title)}" src="${embedUrl(w.href)}"></iframe>
            <span class="sk-win-size" aria-hidden="true"></span>
        </section>`);
        place(w);
    };
    const raise = w => { wins = [...wins.filter(x => x !== w), w]; w.min = false; wins.forEach(place); save(); drawDock(); };
    wins.forEach(build);
    drawDock();

    // A page detached on the previous screen lands in its window.
    const landed = keep('ob-win-new');
    keep('ob-win-new', null);
    if (landed && elOf(landed.id)) morph(landed.from, elOf(landed.id).getBoundingClientRect());

    // Breadcrumb row: detach the current page into a window.
    const bar = document.querySelector('.sk-pagebar');
    let actions = bar?.querySelector(':scope > .sk-actions');
    if (bar && !actions) actions = bar.appendChild(Object.assign(document.createElement('div'), { className: 'sk-actions' }));
    actions?.insertAdjacentHTML('beforeend', '<button type="button" class="btn btn-sm sk-detach" data-detach title="Ouvrir en fenêtre" aria-label="Ouvrir cette page en fenêtre"><i class="fas fa-window-restore" aria-hidden="true"></i></button>');
    // New window, cascading from the top right; null when the page is already open or the desk is full.
    const addWin = (href, label, ic) => {
        const same = wins.find(w => w.href === href);
        if (same) { raise(same); return null; }
        if (wins.length >= 4) { toast('Quatre fenêtres au plus : fermez-en une d\'abord.'); return null; }
        const n = wins.length, w = Math.round(Math.min(560, innerWidth * 0.42)), h = Math.round(Math.min(620, innerHeight - 220));
        const win = { id: 'w' + Date.now(), href, title: label, icon: ic, w, h, x: innerWidth - w - 32 - n * 32, y: 64 + n * 32 };
        wins.push(win);
        save();
        return win;
    };
    const detach = () => {
        const win = addWin(here, title, icon);
        if (!win) return;
        keep('ob-win-new', { id: win.id, from: seen(main) });
        // The page now lives in its window: the main area goes back to where you came from.
        const back = document.referrer && new URL(document.referrer).origin === location.origin && history.length > 1;
        if (back) history.back(); else location.href = 'index.html';
    };
    actions?.querySelector('[data-detach]').addEventListener('click', detach);

    // Sidebar: next to the pin, open any page in a window without leaving the current one.
    document.querySelectorAll('.sk-side-list .sk-pin').forEach(p => {
        if (p.dataset.href !== '#') p.insertAdjacentHTML('beforebegin', `<button type="button" class="sk-side-open" data-win-open="${p.dataset.href}" data-icon="${p.dataset.icon}" data-label="${esc(p.dataset.label)}" title="Ouvrir en fenêtre" aria-label="Ouvrir en fenêtre : ${esc(p.dataset.label)}"><i class="fas fa-window-restore" aria-hidden="true"></i></button>`);
    });
    document.addEventListener('click', e => {
        const o = e.target.closest('[data-win-open]');
        if (!o) return;
        e.preventDefault();
        e.stopPropagation();
        const href = o.dataset.winOpen.split('#')[0];
        if (href === here) { detach(); return; }
        const win = addWin(href, o.dataset.label, o.dataset.icon);
        if (!win) return;
        build(win);
        raise(win);
        morph(o.closest('.nav-link').getBoundingClientRect(), elOf(win.id).getBoundingClientRect());
    }, true);

    const restore = id => {
        const w = wins.find(x => x.id === id);
        const from = iconOf(id)?.getBoundingClientRect();
        raise(w);
        morph(from, elOf(id).getBoundingClientRect(), [0.4, 0.9]);
    };
    dock.addEventListener('click', e => { const b = e.target.closest('[data-id]'); if (b) restore(b.dataset.id); });
    addEventListener('keydown', e => {
        if (!e.altKey || !/^[1-9]$/.test(e.key)) return;
        const b = dock.querySelectorAll('[data-id]')[e.key - 1];
        if (b) { e.preventDefault(); restore(b.dataset.id); }
    });

    // Reducing shrinks the window into its icon in the navbar.
    const minimize = w => {
        const r = elOf(w.id).getBoundingClientRect();
        w.min = true;
        place(w);
        save();
        drawDock();
        morph(r, iconOf(w.id)?.getBoundingClientRect());
    };
    const shut = w => {
        const el = elOf(w.id);
        const done = () => { el.remove(); wins = wins.filter(x => x !== w); save(); drawDock(); };
        if (reduced()) { done(); return; }
        el.animate([{ opacity: 1, scale: 1 }, { opacity: 0, scale: 0.92 }], { duration: 160, easing: 'ease-in', fill: 'forwards' }).onfinish = done;
    };

    layer.addEventListener('click', e => {
        const w = wins.find(x => x.id === e.target.closest('[data-win]')?.dataset.win);
        if (!w) return;
        if (e.target.closest('[data-win-min]')) minimize(w);
        if (e.target.closest('[data-win-close]')) shut(w);
        if (e.target.closest('[data-win-main]')) { wins = wins.filter(x => x !== w); save(); location.href = w.href; }
    });
    // Drag a window by its clip; resize it by the corner.
    layer.addEventListener('pointerdown', e => {
        const el = e.target.closest('[data-win]');
        const w = el && wins.find(x => x.id === el.dataset.win);
        if (!w) return;
        if (w !== top()) raise(w);
        const grab = e.target.closest('.sk-win-bar') && !e.target.closest('button');
        const size = e.target.closest('.sk-win-size');
        if (!grab && !size) return;
        e.preventDefault();
        const sx = e.clientX, sy = e.clientY, start = { ...w };
        root.classList.add('sk-resizing');
        const move = ev => {
            if (grab) { w.x = start.x + ev.clientX - sx; w.y = start.y + ev.clientY - sy; }
            else { w.w = Math.max(340, start.w + ev.clientX - sx); w.h = Math.max(260, start.h + ev.clientY - sy); }
            place(w);
        };
        const up = () => { removeEventListener('pointermove', move); root.classList.remove('sk-resizing'); save(); };
        addEventListener('pointermove', move);
        addEventListener('pointerup', up, { once: true });
    });
    addEventListener('message', e => {
        const w = wins.find(x => x.id === e.data?.id);
        if (!w) return;
        if (e.data.ob === 'focus' && w !== top()) raise(w);
        if (e.data.ob !== 'nav') return;
        Object.assign(w, { href: e.data.href, title: e.data.title, icon: e.data.icon });
        const el = elOf(w.id);
        el.querySelector('.sk-clip-title').textContent = w.title;
        el.querySelector('.sk-clip > i').className = `fas ${w.icon} fa-fw`;
        save();
        drawDock();
    });
}

window.sk = { setFlap, setGauge, stamp, toast, flip, fly };
