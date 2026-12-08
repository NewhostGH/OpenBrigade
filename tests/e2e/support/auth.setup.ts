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

// Logs each persona in once and keeps its session for the other projects.
// A saved session that still opens the dashboard is reused, so repeated runs
// don't hit the login rate limit (per IP); when hit, wait for Retry-After.
import { existsSync } from 'node:fs';
import { test as setup, expect } from '@playwright/test';
import { PASSWORD, personas, stateFile } from './personas';

for (const login of new Set(Object.values(personas))) {
    setup(`login ${login}`, async ({ browser }) => {
        setup.setTimeout(180_000);
        const file = stateFile(login);

        if (existsSync(file)) {
            const saved = await browser.newContext({ storageState: file });
            const probe = await saved.newPage();
            await probe.goto('/dashboard');
            const valid = !/\/login/.test(probe.url());
            await saved.close();
            if (valid) return;
        }

        const context = await browser.newContext();
        const page = await context.newPage();
        for (let attempt = 0; attempt < 3; attempt++) {
            await page.goto('/login');
            await page.fill('input[name="login"]', login);
            await page.fill('input[name="password"]', PASSWORD);
            const [response] = await Promise.all([
                page.waitForResponse((r) => r.url().includes('/login') && r.request().method() === 'POST'),
                page.click('button[type="submit"]'),
            ]);
            if (response.status() === 429) {
                const retry = Number(response.headers()['retry-after'] ?? 60);
                await page.waitForTimeout((Number.isFinite(retry) ? retry : 60) * 1000 + 1000);
                continue;
            }
            break;
        }
        await expect(page).not.toHaveURL(/\/login$/);
        await context.storageState({ path: file });
        await context.close();
    });
}
