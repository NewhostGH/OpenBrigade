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

// Pages migrated to the Transition design (UI migration plan phase 5, §7
// definition of done): each one loads without script errors, has no sideways
// overflow, passes axe (no serious or critical issue) and is captured in both
// variants at three widths for review (storage/e2e/pages/<project>/<slug>.png).
import { test, expect, type Browser } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, stateFile } from '../support/personas';
import { MIGRATED } from '../support/pages';
import { capture, claimUrl, landedPath } from '../support/shots';

const as = async (browser: Browser, login: string) => {
    const context = await browser.newContext({ storageState: stateFile(login) });
    return { context, page: await context.newPage() };
};


for (const [slug, firstUrl, login] of MIGRATED) {
    test(`page ${slug}`, async ({ browser }, info) => {
        let url = firstUrl;
        const { context, page } = await as(browser, login);
        const errors: string[] = [];
        page.on('pageerror', (e) => errors.push(e.message));
        if (url === '/personnel/expenses/first') {
            // Note ids change at every reseed: open the first note of the list.
            await page.goto('/personnel/expenses');
            url = (await page.locator("table a[href*=\"/personnel/expenses/\"]").first().getAttribute("href")) ?? url;
        }
        const response = await page.goto(url);
        expect(response?.status(), `${url} status`).toBeLessThan(400);
        await page.waitForLoadState('networkidle');
        // A desk document opened by the URL hash is still lifting (opacity animation): let it settle.
        if (url.includes('#')) await page.waitForTimeout(500);
        const overflow = await page.evaluate(() => {
            const width = document.documentElement.clientWidth;
            const over = document.documentElement.scrollWidth - width;
            if (over <= 1) return [];
            // Name the outermost elements that stick out, to fix them.
            const clipped = (el) => {
                for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
                    if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(p).overflowX)) return true;
                }
                return false;
            };
            return [...document.querySelectorAll('body *')].filter((el) => {
                const r = el.getBoundingClientRect();
                return r.right > width + 1 && r.width > 0 && getComputedStyle(el).position !== 'fixed' && !clipped(el);
            }).slice(0, 5).map((el) => `${el.tagName.toLowerCase()}.${[...el.classList].join('.')} (${Math.round(el.getBoundingClientRect().right)}px)`);
        });
        if (slug === 'personnel-skills-bulk') {
            await expect(page.locator('.ob-binder-table tbody tr').first(), 'filled list').toBeVisible();
        }
        if (slug === 'vehicle-show') {
            await expect(page.locator('#section-info .ob-plate').first(), 'registration on a plate').toBeVisible();
        }
        if (slug === 'compose') {
            await expect(page.locator('.ob-book .ob-book-entry').first(), 'yellow pages listing').toBeVisible();
        }
        if (slug === 'alert') {
            await expect(page.locator('.ob-sign .ob-sign-entry').first(), 'warning sign').toBeVisible();
        }
        if (slug === 'consumables') {
            await expect(page.locator('.ob-level').first(), 'stock level gauge').toBeAttached();
        }
        if (slug === 'billable') {
            await expect(page.locator('#beTable'), 'standard table').toBeVisible();
        }
        if (slug === 'annual-report') {
            await expect(page.locator('.ob-bilan-content .ob-sheet-kpi').first(), 'worksheet key figures').toBeVisible();
        }
        if (slug.startsWith('ref-')) {
            await expect(page.locator('[data-ob-ref] table, #cfTable, #dutyTypes'), 'reference table').toBeVisible();
        }
        if (slug === 'admin-references') {
            await expect(page.locator('.ob-catalogue a.ob-catdrawer').first(), 'catalogue drawer').toBeVisible();
        }
        if (slug === 'admin-permissions') {
            await expect(page.locator('.ob-hab-cell').first(), 'key cabinet hook').toBeAttached();
        }
        if (slug === 'admin-monitoring') {
            await expect(page.locator('.ob-logroll'), 'log roll').toBeVisible();
        }
        if (slug === 'admin-maintenance') {
            await expect(page.locator('form[action$="/admin/maintenance/clear-caches"] button'), 'action button').toBeVisible();
        }
        if (slug === 'admin-plugins') {
            await expect(page.locator('.ob-plugin').first(), 'rack module').toBeAttached();
        }
        expect(overflow, `${url} sideways overflow`).toEqual([]);
        const axe = await new AxeBuilder({ page }).analyze();
        const serious = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical')
            .map((v) => `${v.id} (${v.nodes.length}): ${v.nodes.slice(0, 2).map((n) => `${n.target.join(' ')} ${(n.failureSummary ?? '').split('\n').slice(1, 2).join('')}`).join(' | ')}`);
        // The screen as shown (after any redirect): the crawl claims the same key and skips it.
        const at = landedPath(page);
        claimUrl(info.project.name, at);
        await capture(page, info.project.name, { slug, url: at, persona: login, kind: 'page' }, { force: true });
        expect(serious, `${url} axe`).toEqual([]);
        expect(errors, `${url} script errors`).toEqual([]);
        await context.close();
    });
}
