// Review crawl: the screens of the app, each captured once, for the screenshot review site.
//   Navigation   sidebar, section selector, quick-add and user menus
//   per page     every sidebar page, its tabs, its « new » forms, every modal it holds, the dashboard widgets
// A screen already captured (by pages.spec or another persona) is skipped before any navigation;
// plugins are not captured. Output: storage/e2e/shots/<project>/ (see support/shots.ts).
// Run on demand only: E2E_REVIEW=1 .remote/e2e.sh --workers=4 --project='*-desktop' --project='*-phone' review.spec
import { test, type Page } from '@playwright/test';
import { personas, stateFile } from '../support/personas';
import { capture, claimUrl, slugOf } from '../support/shots';
import * as fs from 'node:fs';

const logins = [...new Set(Object.values(personas))];
const MAX_TABS = 6;
const MAX_FORMS = 2;
const MAX_MODALS = 8;
const SKIP_URL = /logout|\/plugins\/|\/admin\/plugins\//;

type Link = { href: string; group: string };

/**
 * Screens the menu crawl cannot reach by itself (review round 2): a click, a row or a mode first.
 * url = where to go; click = what to press there (first visible match); shoot = element to shoot
 * (whole page by default); at = the screen's URL in the graph when the click does not change it.
 */
type Extra = { slug: string; login: keyof typeof personas; url: string; click?: string; row?: boolean; shoot?: string; at?: string; kind: string; parent: string; label: string };
const EXTRAS: Extra[] = [
    { slug: 'dashboard--edit', login: 'chefCentre', url: '/dashboard', click: '#ob-dash-edit-toggle', at: '/dashboard#edit', kind: 'tab', parent: 'dashboard', label: 'Mode modification' },
    { slug: 'dashboard--widget-stats', login: 'chefCentre', url: '/dashboard', click: '#ob-dash-edit-toggle', shoot: '[data-widget="stats"]', at: '/dashboard#edit', kind: 'widget', parent: 'dashboard', label: 'Statistiques' },
    { slug: 'dashboard--widget-infos', login: 'chefCentre', url: '/dashboard', click: '#ob-dash-edit-toggle', shoot: '[data-widget="infos"]', at: '/dashboard#edit', kind: 'widget', parent: 'dashboard', label: 'Consignes & Actualités' },
    { slug: 'personnel-credentials', login: 'superadmin', url: '/personnel/9005/send-credentials', kind: 'page', parent: 'personnel-show', label: 'Identifiants' },
    { slug: 'timesheet-team', login: 'chefCentre', url: '/planning/timesheet?vue=equipe', kind: 'page', parent: 'timesheet', label: 'Mon équipe' },
    { slug: 'chat-general', login: 'superadmin', url: '/communication/chat?room=all', kind: 'page', parent: 'chat', label: 'Salon général' },
    { slug: 'documents-open', login: 'superadmin', url: '/documents', click: '[data-cab-toggle]', at: '/documents#open', kind: 'tab', parent: 'documents', label: 'Dossiers ouverts' },
    { slug: 'dues-sepa', login: 'superadmin', url: '/personnel/dues/sepa', kind: 'page', parent: 'dues', label: 'SEPA' },
    { slug: 'company-show', login: 'superadmin', url: '/clients/companies', row: true, kind: 'page', parent: 'companies', label: 'Fiche client' },
    { slug: 'section-show', login: 'superadmin', url: '/organization/sections/911', kind: 'page', parent: 'sections', label: 'Fiche section' },
    { slug: 'annual-report-activites', login: 'superadmin', url: '/statistics/annual-report?tab=activites', kind: 'tab', parent: 'annual-report', label: 'Activités' },
    { slug: 'annual-report-formations', login: 'superadmin', url: '/statistics/annual-report?tab=formations', kind: 'tab', parent: 'annual-report', label: 'Formations' },
    { slug: 'reports-drawer', login: 'superadmin', url: '/statistics/reports', click: '[data-cab-toggle]', at: '/statistics/reports#open', kind: 'tab', parent: 'reports', label: 'Tiroir ouvert' },
    { slug: 'reports-open', login: 'superadmin', url: '/statistics/reports', click: '.ob-rfolder-open', kind: 'page', parent: 'reports', label: 'Rapport ouvert' },
    { slug: 'calendar-list', login: 'chefCentre', url: '/planning/calendar?vue=moi', click: '.fc-listMonth-button', at: '/planning/calendar?vue=moi&mode=liste', kind: 'tab', parent: 'planning-calendar', label: 'Mode liste' },
];

/** Pages of the page gate this persona owns (desk documents, reference tables…): explored too, they are not all in the menu. */
function gateLinks(login: string): Link[] {
    const src = fs.readFileSync('tests/e2e/characterization/pages.spec.ts', 'utf8');
    const out: Link[] = [];
    for (const [, url, key] of src.matchAll(/\['[^']+', ['`]([^'`]+)['`], personas\.(\w+)\]/g)) {
        if (personas[key as keyof typeof personas] === login && !url.includes('#') && !url.includes('${') && !url.includes('first')) out.push({ href: url, group: '' });
    }
    return out;
}

async function menuLinks(page: Page): Promise<Link[]> {
    await page.goto('/dashboard');
    const links = await page.locator('#obSidebar a[data-nav-key]').evaluateAll((as) => as.map((a) => ({
        href: (a as HTMLAnchorElement).getAttribute('href') ?? '',
        group: (a.closest('.ob-navgroup')?.querySelector('.ob-side-label')?.textContent ?? '').trim(),
    })));
    const out: Link[] = [];
    for (const l of links) {
        if (!l.href || l.href.startsWith('#') || SKIP_URL.test(l.href)) continue;
        const u = new URL(l.href, page.url());
        out.push({ href: u.pathname + u.search, group: l.group || 'Autres' });
    }
    return out;
}

/** Every modal of the page and of its desk frames, one per family (editModal12 and editModal13 are one). */
async function modalIds(page: Page): Promise<{ frame: number; id: string }[]> {
    const found: { frame: number; id: string }[] = [];
    const seen = new Set<string>();
    const frames = page.frames();
    for (let i = 0; i < frames.length; i++) {
        const ids = await frames[i].evaluate(() => [...document.querySelectorAll('.modal[id]')].map((m) => m.id)).catch(() => [] as string[]);
        for (const id of ids) {
            const family = id.replace(/[-_]?[0-9a-f-]{1,36}$/i, '') || id;
            if (seen.has(family) || /^plugin|modal-plugin/i.test(id)) continue;
            seen.add(family);
            found.push({ frame: i, id });
        }
    }
    return found.slice(0, MAX_MODALS);
}

for (const login of logins) {
    test.describe(`review crawl ${login}`, () => {
        test.skip(!process.env.E2E_REVIEW, 'on demand: E2E_REVIEW=1');
        test.use({ storageState: stateFile(login) });

        test('every screen once', async ({ page }, info) => {
            test.setTimeout(30 * 60_000);
            const project = info.project.name;
            const phone = info.project.metadata.size === 'phone';
            const shot = (meta: Parameters<typeof capture>[2], opts?: Parameters<typeof capture>[3]) =>
                capture(page, project, { persona: login, ...meta }, opts);

            // Navigation: one persona (the first to claim it) records the shell.
            if (claimUrl(project, '@navigation')) {
                await page.goto('/dashboard');
                await page.waitForLoadState('networkidle').catch(() => {});
                const open = async (sel: string, slug: string, label: string) => {
                    const btn = page.locator(sel).first();
                    if (!(await btn.isVisible().catch(() => false))) return;
                    await btn.click({ timeout: 3000 }).catch(() => {});
                    await page.waitForTimeout(400);
                    await shot({ slug, url: '/dashboard', kind: 'nav', component: 'Navigation', label }, { fullPage: false });
                    await page.keyboard.press('Escape');
                    await page.waitForTimeout(250);
                };
                if (phone) {
                    await page.locator('button[data-bs-target="#obSidebar"]').first().click({ timeout: 3000 }).catch(() => {});
                    await page.waitForTimeout(500);
                    await shot({ slug: 'nav-sidebar', url: '/dashboard', kind: 'nav', component: 'Navigation', label: 'Menu latéral' }, { fullPage: false });
                    await page.keyboard.press('Escape');
                    await page.waitForTimeout(300);
                    await page.locator('button[data-bs-target="#navbarMain"]').first().click({ timeout: 3000 }).catch(() => {});
                    await page.waitForTimeout(400);
                } else {
                    await shot({ slug: 'nav-sidebar', url: '/dashboard', kind: 'nav', component: 'Navigation', label: 'Menu latéral' }, { target: page.locator('#obSidebar') });
                }
                await open('.ob-ctx-btn', 'nav-section-selector', 'Sélecteur de section et de rôle');
                await open('.ob-round[data-bs-toggle="dropdown"]', 'nav-quick-add', 'Ajout rapide');
                await open('.ob-user[data-bs-toggle="dropdown"]', 'nav-user-menu', 'Menu du compte');
            }

            for (const x of EXTRAS.filter((e) => personas[e.login] === login)) {
                if (!claimUrl(project, `@extra:${x.slug}`)) continue;
                const r = await page.goto(x.url).catch(() => null);
                if (!r || r.status() >= 400) continue;
                await page.waitForLoadState('load').catch(() => {});
                if (x.row) await page.locator('tbody tr[data-href]').first().click().catch(() => {});
                if (x.click) await page.locator(x.click).filter({ visible: true }).first().click().catch(() => {});
                await page.waitForLoadState('load').catch(() => {});
                await page.waitForTimeout(450);
                const u = new URL(page.url());
                const target = x.shoot ? page.locator(x.shoot).first() : undefined;
                await shot({ slug: x.slug, url: x.at ?? u.pathname + u.search + u.hash, kind: x.kind, parent: x.parent, label: x.label }, target ? { target } : {});
            }

            const links = [...(await menuLinks(page)), ...gateLinks(login)];
            for (const { href: path, group } of links) {
                // Explored once (tabs, forms, modals); the page itself only when the gate did not capture it.
                if (!claimUrl(project, `@explore${path}`)) continue;
                const slug = `p-${slugOf(path)}`;
                const gated = !claimUrl(project, path);
                const response = await page.goto(path).catch(() => null);
                if (!response || response.status() >= 400) continue;
                await page.waitForLoadState('load').catch(() => {});
                await page.waitForTimeout(250);
                if (!gated) await shot({ slug, url: path, kind: 'page', ...(group ? { component: group } : {}) });

                // Dashboard: every widget on its own.
                if (path === '/dashboard') {
                    const widgets = page.locator('.ob-widget-wrapper:not(.ob-widget-hidden)[data-widget]');
                    for (let i = 0; i < Math.min(await widgets.count(), 12); i++) {
                        const w = widgets.nth(i);
                        const key = (await w.getAttribute('data-widget')) ?? `w${i}`;
                        await shot({ slug: `${slug}--widget-${key}`, url: path, kind: 'widget', parent: slug, ...(group ? { component: group } : {}), label: (await w.getAttribute('data-label')) ?? key }, { target: w });
                    }
                }

                // Tabs: same-page links of a tab bar, one by one.
                const tabs = await page.locator('ul.nav-tabs a.nav-link:not(.active):not(.disabled)').evaluateAll(
                    (as) => as.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? '').filter((h) => h && !h.startsWith('#') && !h.startsWith('javascript')),
                ).catch(() => [] as string[]);
                for (const href of [...new Set(tabs)].slice(0, MAX_TABS)) {
                    const u = new URL(href, page.url());
                    const tabPath = u.pathname + u.search;
                    if (!claimUrl(project, tabPath)) continue;
                    const r = await page.goto(tabPath).catch(() => null);
                    if (!r || r.status() >= 400) continue;
                    await page.waitForLoadState('load').catch(() => {});
                    await shot({ slug: `${slug}--${slugOf(tabPath)}`, url: tabPath, kind: 'tab', parent: slug, ...(group ? { component: group } : {}) });
                }

                // « New » forms: the creation links of the page.
                await page.goto(path).catch(() => null);
                const forms = await page.locator('main a[href$="/create"], main a[href*="/create?"], main a[href$="/new"]').evaluateAll(
                    (as) => as.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? ''),
                ).catch(() => [] as string[]);
                for (const href of [...new Set(forms)].slice(0, MAX_FORMS)) {
                    const u = new URL(href, page.url());
                    const formPath = u.pathname + u.search;
                    if (!claimUrl(project, formPath)) continue;
                    const r = await page.goto(formPath).catch(() => null);
                    if (!r || r.status() >= 400) continue;
                    await page.waitForLoadState('load').catch(() => {});
                    await shot({ slug: `${slug}--${slugOf(formPath)}`, url: formPath, kind: 'form', parent: slug, ...(group ? { component: group } : {}) });
                }

                // Modals: every one the page holds, shown by script (no opener to find), closed unsent.
                await page.goto(path).catch(() => null);
                await page.waitForLoadState('load').catch(() => {});
                for (const { frame, id } of await modalIds(page)) {
                    const f = page.frames()[frame];
                    if (!f) continue;
                    // Open it as a user would (its button, its row, or a [data-ob-opens] link) so it is filled;
                    // by script only when nothing opens it. Its URL (js/ob-url-state.js) names the screen.
                    const shown = await f.evaluate((mid) => {
                        const el = document.getElementById(mid);
                        const b = (window as unknown as { bootstrap?: { Modal: { getOrCreateInstance: (e: Element) => { show: () => void } } } }).bootstrap;
                        if (!el || !b) return false;
                        const opener = [...document.querySelectorAll<HTMLElement>(`[data-bs-target="#${mid}"], [href="#${mid}"], tr[data-row-modal="#${mid}"], [data-ob-opens="${mid}"]`)]
                            .find((o) => o.offsetParent !== null);
                        if (opener) opener.click(); else b.Modal.getOrCreateInstance(el).show();
                        return true;
                    }, id).catch(() => false);
                    if (!shown) continue;
                    await page.waitForTimeout(450);
                    const at = new URL(f.url());
                    await shot({ slug: `${slug}--modal-${slugOf(id)}`, url: at.pathname + at.search + at.hash, kind: 'modal', parent: slug, ...(group ? { component: group } : {}), label: id }, { fullPage: false });
                    await f.evaluate((mid) => {
                        const b = (window as unknown as { bootstrap?: { Modal: { getInstance: (e: Element) => { hide: () => void } | null } } }).bootstrap;
                        const el = document.getElementById(mid);
                        if (el) b?.Modal.getInstance(el)?.hide();
                    }, id).catch(() => {});
                    await page.waitForTimeout(250);
                }
            }
        });
    });
}
