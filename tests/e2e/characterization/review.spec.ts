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

// Review crawl: the screens of the app, each captured once, for the screenshot review site.
//   Navigation   sidebar, section selector, quick-add and user menus
//   per page     every sidebar page, its tabs, its « new » forms, every modal it holds, the dashboard widgets
// A screen already captured (by pages.spec or another persona) is skipped before any navigation;
// plugins are not captured. Output: storage/e2e/shots/<project>/ (see support/shots.ts).
// Run on demand only: E2E_REVIEW=1 .remote/e2e.sh --workers=4 --project='*-desktop' --project='*-phone' review.spec
import { test, type Page } from '@playwright/test';
import { PASSWORD, personas, stateFile } from '../support/personas';
import { capture, claimUrl, landedPath, slugOf } from '../support/shots';
import * as fs from 'node:fs';

const logins = [...new Set(Object.values(personas))];
const MAX_TABS = 6;
const MAX_FORMS = 2;
const MAX_MODALS = 8;
// Each persona's crawl runs as SHARDS parallel tests; a URL belongs to the shard its hash picks.
const SHARDS = Number(process.env.E2E_REVIEW_SHARDS ?? 24);
const shardOf = (path: string) => [...path].reduce((h, c) => (h * 31 + c.charCodeAt(0)) >>> 0, 7) % SHARDS;
const SKIP_URL = /logout|\/plugins\/|\/admin\/plugins\//;

type Link = { href: string; group: string; own?: boolean };

/**
 * Screens the menu crawl cannot reach by itself (review round 2): a click, a row or a mode first.
 * url = where to go; click = what to press there (first visible match); shoot = element to shoot
 * (whole page by default); at = the screen's URL in the graph when the click does not change it.
 */
type Extra = { slug: string; login: keyof typeof personas; url: string; click?: string; row?: boolean; shoot?: string; at?: string; kind: string; parent: string; label: string };
const EXTRAS: Extra[] = [
    { slug: 'dashboard--edit', login: 'chefCentre', url: '/dashboard', click: '#ob-dash-edit-toggle', kind: 'tab', parent: 'dashboard', label: 'Mode modification' },
    { slug: 'personnel-credentials', login: 'superadmin', url: '/personnel/9005/send-credentials', kind: 'page', parent: 'personnel-show', label: 'Identifiants' },
    { slug: 'timesheet-team', login: 'chefCentre', url: '/planning/timesheet?view=team', kind: 'page', parent: 'timesheet', label: 'Mon équipe' },
    { slug: 'chat-general', login: 'superadmin', url: '/communication/chat?room=all', kind: 'page', parent: 'chat', label: 'Salon général' },
    { slug: 'documents-open', login: 'superadmin', url: '/documents', click: '[data-cab-toggle]', kind: 'tab', parent: 'documents', label: 'Dossiers ouverts' },
    { slug: 'dues-sepa', login: 'superadmin', url: '/personnel/dues/sepa', kind: 'page', parent: 'dues', label: 'SEPA' },
    { slug: 'company-show', login: 'superadmin', url: '/clients/companies', row: true, kind: 'page', parent: 'companies', label: 'Fiche client' },
    { slug: 'section-show', login: 'superadmin', url: '/organization/sections/911', kind: 'page', parent: 'sections', label: 'Fiche section' },
    { slug: 'annual-report-activities', login: 'superadmin', url: '/statistics/annual-report?tab=activities', kind: 'tab', parent: 'annual-report', label: 'Activités' },
    { slug: 'annual-report-training', login: 'superadmin', url: '/statistics/annual-report?tab=training', kind: 'tab', parent: 'annual-report', label: 'Formations' },
    { slug: 'reports-drawer', login: 'superadmin', url: '/statistics/reports', click: '[data-cab-toggle]', kind: 'tab', parent: 'reports', label: 'Tiroir ouvert' },
    { slug: 'reports-open', login: 'superadmin', url: '/statistics/reports', click: '.ob-rfolder-open', kind: 'page', parent: 'reports', label: 'Rapport ouvert' },
    { slug: 'calendar-list', login: 'chefCentre', url: '/planning/calendar?view=me', click: '.fc-listMonth-button', kind: 'tab', parent: 'planning-calendar', label: 'Mode liste' },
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


/** Sample record of each route parameter (demo data, DemoScenarioSeeder); other parameters are skipped. */
const SAMPLES: Record<string, string> = { code: '960008', personnel: '9005', vehicule: '9001', section: '911', document: '1' };
/** GET routes that are not screens: files, feeds, data for scripts, actions. */
const NOT_A_SCREEN = /sitac\.(board|snapshots)|postal-codes|export|pdf|print|-data$|\.data$|file|download|serve|proxy|lookup|legacy|feed|health|login|logout|password|totp|setup|search|columns|rooms|messages$|\.events$|photo$|qr-code|vcard|preview|badges|ical|attachment|logbook|merge|duplicata|diploma|attestation|welcome-letter|invoice|sepa\.download|maps\./;

/**
 * Every GET screen of the app, from the route table (.remote/review.sh writes storage/e2e/routes.json
 * with `php artisan route:list --json --method=GET`): parameters filled from SAMPLES, the rest skipped.
 */
function routeLinks(): Link[] {
    const file = 'storage/e2e/routes.json';
    if (!fs.existsSync(file)) return [];
    const routes = JSON.parse(fs.readFileSync(file, 'utf8')) as { uri: string; name: string | null; middleware: string[] }[];
    const out: Link[] = [];
    for (const r of routes) {
        if (!r.middleware.some((m) => /Authenticate|^auth$/.test(m)) || NOT_A_SCREEN.test(`${r.name ?? ''} ${r.uri}`)) continue;
        let ok = true;
        const path = '/' + r.uri.replace(/^\//, '').replace(/\{(\w+)\??\}/g, (_m, p: string) => {
            if (SAMPLES[p] === undefined) ok = false;
            return SAMPLES[p] ?? '';
        });
        if (ok && !SKIP_URL.test(path)) out.push({ href: path, group: '' });
    }
    return out;
}

/** Goes to a URL; a session that ended (login page) logs in again, so no login page is ever shot. */
async function go(page: Page, url: string, login: string) {
    let response = await page.goto(url).catch(() => null);
    if (new URL(page.url()).pathname.startsWith('/login')) {
        await page.fill('input[name="login"]', login);
        await page.fill('input[name="password"]', PASSWORD);
        await Promise.all([page.waitForLoadState('load'), page.click('button[type="submit"]')]).catch(() => {});
        response = await page.goto(url).catch(() => null);
    }
    return response;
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
        // No action may wait forever (the config sets no actionTimeout): a missing element fails fast.
        test.use({ storageState: stateFile(login), actionTimeout: 5_000 });
        test.describe.configure({ mode: 'parallel' });

        for (let shard = 0; shard < SHARDS; shard++) test(`every screen once, part ${shard + 1}`, async ({ page }, info) => {
            test.setTimeout(120 * 60_000);
            const project = info.project.name;
            const phone = info.project.metadata.size === 'phone';
            const shot = (meta: Parameters<typeof capture>[2], opts?: Parameters<typeof capture>[3]) =>
                capture(page, project, { persona: login, ...meta }, opts);

            // Navigation: one persona (the first to claim it) records the shell.
            if (shard === 0 && claimUrl(project, '@navigation')) {
                await go(page, '/dashboard', login);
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

            for (const x of EXTRAS.filter((e) => shard === 0 && personas[e.login] === login)) {
                if (!claimUrl(project, `@extra:${x.slug}`)) continue;
                const r = await go(page, x.url, login).catch(() => null);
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

            const links = [...(await menuLinks(page)), ...gateLinks(login), ...(login === personas.superadmin ? routeLinks() : [])];
            for (const { href: asked, group, own } of links) {
                if (!own && shardOf(asked) !== shard) continue;
                // Explored once (tabs, forms, modals); the page itself only when the gate did not capture it.
                if (!claimUrl(project, `@explore${asked}`)) continue;
                const response = await go(page, asked, login).catch(() => null);
                if (!response || response.status() >= 400) continue;
                // A JSON feed (calendar events…) or a file is not a screen.
                if (!(response.headers()['content-type'] ?? '').includes('text/html')) continue;
                await page.waitForLoadState('load').catch(() => {});
                await page.waitForTimeout(250);
                if (new URL(page.url()).pathname.startsWith('/login')) continue;
                // The screen is where the page settles: a redirect (/admin/maintenance → ?tab=general) is the
                // same screen, so it is explored and shot once, under the URL it lands on.
                const path = landedPath(page);
                if (path !== asked && !claimUrl(project, `@explore${path}`)) continue;
                const slug = `p-${slugOf(path)}`;
                const gated = !claimUrl(project, path);
                if (!gated) await shot({ slug, url: path, kind: 'page', ...(group ? { component: group } : {}) });
                // A list: its first record is a screen too (explored like the others).
                const firstRow = page.locator('tbody tr[data-href]').first();
                const row = (await firstRow.count()) ? await firstRow.getAttribute('data-href').catch(() => null) : null;
                if (row) {
                    const r = new URL(row, page.url());
                    links.push({ href: r.pathname + r.search, group, own: true });
                }

                // Dashboard: every widget on its own.
                if (path === '/dashboard') {
                    const widgets = page.locator('.ob-widget-wrapper:not(.ob-widget-hidden)[data-widget]');
                    for (let i = 0; i < Math.min(await widgets.count(), 30); i++) {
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
                    const r = await go(page, tabPath, login).catch(() => null);
                    if (!r || r.status() >= 400) continue;
                    await page.waitForLoadState('load').catch(() => {});
                    await shot({ slug: `${slug}--${slugOf(tabPath)}`, url: tabPath, kind: 'tab', parent: slug, ...(group ? { component: group } : {}) });
                }

                // Forms: the ?modal=add / ?modal=edit links of the page (docs/dev/conventions.md §11).
                await go(page, path, login).catch(() => null);
                const forms = await page.locator('main a[href*="modal="]').evaluateAll(
                    (as) => as.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? ''),
                ).catch(() => [] as string[]);
                for (const href of [...new Set(forms)].slice(0, MAX_FORMS)) {
                    const u = new URL(href, page.url());
                    const formPath = u.pathname + u.search;
                    if (!claimUrl(project, formPath)) continue;
                    const r = await go(page, formPath, login).catch(() => null);
                    if (!r || r.status() >= 400) continue;
                    await page.waitForLoadState('load').catch(() => {});
                    await shot({ slug: `${slug}--${slugOf(formPath)}`, url: formPath, kind: 'form', parent: slug, ...(group ? { component: group } : {}) });
                }

                // Modals: every one the page holds, shown by script (no opener to find), closed unsent.
                await go(page, path, login).catch(() => null);
                await page.waitForLoadState('load').catch(() => {});
                for (const { frame, id } of await modalIds(page)) {
                    const f = page.frames()[frame];
                    if (!f) continue;
                    // Open it as a user would (its button, its row, or a [data-ob-opens] link) so it is filled;
                    // by script only when nothing opens it. Its URL (js/ob-url-state.js) names the screen.
                    const shown = await f.evaluate((mid) => {
                        const el = document.getElementById(mid);
                        if (!el) return false;
                        // Only a modal this screen can open: one with a visible opener (the modals of other
                        // tabs of the same record stay in the page, hidden).
                        const opener = [...document.querySelectorAll<HTMLElement>(`[data-bs-target="#${mid}"], [href="#${mid}"], tr[data-row-modal="#${mid}"], [data-ob-opens="${mid}"]`)]
                            .find((o) => o.offsetParent !== null);
                        if (!opener) return false;
                        opener.click();
                        return true;
                    }, id).catch(() => false);
                    if (!shown) continue;
                    // Shot only once it is open and filled (a failed open must not shoot the page under it).
                    const open = await f.locator(`[id="${id}"].show .modal-content`).waitFor({ state: 'visible', timeout: 3000 }).then(() => true).catch(() => false);
                    if (!open) continue;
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
