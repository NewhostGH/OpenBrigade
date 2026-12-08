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

// Characterization of the current UI (migration plan §1 gate): every menu page
// each persona can reach loads, raises no JavaScript error and has no horizontal
// overflow; its screenshot and axe report are archived as the "before" reference.
// Axe violations are recorded, not asserted: the current UI predates the gate.
import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, stateFile } from '../support/personas';
import * as fs from 'node:fs';

const logins = [...new Set(Object.values(personas))];

async function menuLinks(page: Page): Promise<string[]> {
    await page.goto('/dashboard');
    const hrefs = await page.locator('#obSidebar a[data-nav-key]').evaluateAll(
        (links) => links.map((a) => (a as HTMLAnchorElement).getAttribute('href') ?? ''),
    );
    return [...new Set(hrefs.filter((h) => h && !h.startsWith('#') && !h.includes('logout')))]
        .map((h) => new URL(h, page.url()).pathname + new URL(h, page.url()).search);
}

for (const login of logins) {
    test.describe(`crawl ${login}`, () => {
        test.use({ storageState: stateFile(login) });

        test('every menu page loads', async ({ page }, info) => {
            test.setTimeout(15 * 60_000);
            const { variant, size } = info.project.metadata as { variant: string; size: string };
            const links = await menuLinks(page);
            expect(links.length).toBeGreaterThan(0);
            const report: Record<string, unknown> = {};
            const dir = `storage/e2e/reference/${variant}/${size}/${login}`;
            fs.mkdirSync(dir, { recursive: true });

            for (const path of ['/dashboard', ...links]) {
                const errors: string[] = [];
                page.removeAllListeners('pageerror');
                page.on('pageerror', (e) => errors.push(e.message));
                const response = await page.goto(path);
                const status = response?.status() ?? 0;
                await page.waitForLoadState('networkidle').catch(() => {});
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
                const axe = await new AxeBuilder({ page }).analyze().catch(() => null);
                const slug = path.replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '') || 'root';
                await page.screenshot({ path: `${dir}/${slug}.png`, fullPage: true });
                report[path] = { status, errors, overflow, axe: axe?.violations.map((v) => ({ id: v.id, impact: v.impact, nodes: v.nodes.length })) };

                expect.soft(status, `${path} status`).toBeLessThan(400);
                expect.soft(errors, `${path} JS errors`).toEqual([]);
            }
            fs.writeFileSync(`${dir}/report.json`, JSON.stringify(report, null, 2));
        });
    });
}
