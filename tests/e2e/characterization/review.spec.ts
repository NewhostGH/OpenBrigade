// Review crawl: every sidebar page each persona can reach, its tabs and the modals its buttons
// open, captured in the project's theme and width for the screenshot review site.
// Output: storage/e2e/review/<project>/<slug>.png and index.json (slug, url, persona, kind).
// Run on demand only (grep « review crawl »); it never writes data (modals are closed, not sent).
import { test, type Page } from '@playwright/test';
import { personas, stateFile } from '../support/personas';
import * as fs from 'node:fs';

const logins = [...new Set(Object.values(personas))];
const MAX_TABS = 6;
const MAX_MODALS = 4;

const slugOf = (path: string) => path.replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '').toLowerCase() || 'root';

async function menuLinks(page: Page): Promise<string[]> {
    await page.goto('/dashboard');
    const hrefs = await page.locator('#obSidebar a[data-nav-key]').evaluateAll(
        (links) => links.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? ''),
    );
    return [...new Set(hrefs.filter((h) => h && !h.startsWith('#') && !h.includes('logout')))]
        .map((h) => new URL(h, page.url()).pathname + new URL(h, page.url()).search);
}

for (const login of logins) {
    test.describe(`review crawl ${login}`, () => {
        test.skip(!process.env.E2E_REVIEW, 'on demand: E2E_REVIEW=1');
        test.use({ storageState: stateFile(login) });

        test('every menu page, its tabs and modals', async ({ page }, info) => {
            test.setTimeout(40 * 60_000);
            const dir = `storage/e2e/review/${info.project.name}`;
            fs.mkdirSync(dir, { recursive: true });
            const indexFile = `${dir}/index.json`;
            const index: Record<string, unknown>[] = fs.existsSync(indexFile) ? JSON.parse(fs.readFileSync(indexFile, 'utf8')) : [];
            const seen = new Set(index.map((e) => e.slug as string));
            const record = async (slug: string, url: string, kind: string, parent = '') => {
                if (seen.has(slug)) return;
                seen.add(slug);
                await page.screenshot({ path: `${dir}/${slug}.png`, fullPage: true }).catch(() => {});
                index.push({ slug, url, persona: login, kind, parent });
            };

            const links = ['/dashboard', ...(await menuLinks(page))];
            for (const path of links) {
                const slug = `menu-${slugOf(path)}`;
                if (seen.has(slug)) continue;
                const response = await page.goto(path).catch(() => null);
                if (!response || response.status() >= 400) continue;
                await page.waitForLoadState('networkidle').catch(() => {});
                await record(slug, path, 'page');

                // Tabs: same-page links of a tab bar, opened one by one.
                const tabs = await page.locator('ul.nav-tabs a.nav-link:not(.active):not(.disabled)').evaluateAll(
                    (as) => as.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? '').filter((h) => h && !h.startsWith('#') && !h.startsWith('javascript')),
                ).catch(() => [] as string[]);
                for (const href of [...new Set(tabs)].slice(0, MAX_TABS)) {
                    const url = new URL(href, page.url());
                    const tabPath = url.pathname + url.search;
                    const tabSlug = `${slug}--${slugOf(tabPath)}`;
                    if (seen.has(tabSlug)) continue;
                    const r = await page.goto(tabPath).catch(() => null);
                    if (!r || r.status() >= 400) continue;
                    await page.waitForLoadState('networkidle').catch(() => {});
                    await record(tabSlug, tabPath, 'tab', slug);
                }

                // Modals: the visible buttons that open one; closed again without sending.
                await page.goto(path).catch(() => null);
                const openers = page.locator('[data-bs-toggle="modal"]:visible');
                const count = Math.min(await openers.count().catch(() => 0), MAX_MODALS);
                for (let i = 0; i < count; i++) {
                    const opener = openers.nth(i);
                    const target = (await opener.getAttribute('data-bs-target').catch(() => null)) ?? `m${i}`;
                    const modalSlug = `${slug}--modal-${slugOf(target)}`;
                    if (seen.has(modalSlug)) continue;
                    await opener.click({ timeout: 3000 }).catch(() => {});
                    await page.waitForTimeout(500);
                    if (await page.locator('.modal.show').count()) {
                        await record(modalSlug, path, 'modal', slug);
                        await page.keyboard.press('Escape');
                        await page.waitForTimeout(300);
                    }
                }
            }
            fs.writeFileSync(indexFile, JSON.stringify(index, null, 1));
        });
    });
}
