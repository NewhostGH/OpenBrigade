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

// Every feature switched off: no page may show any part of one (config/features.php). The
// server checks each page sent with X-OB-Feature-Check: 1 (DetectFeatureLeaks) and fails it
// lists in X-OB-Feature-Leaks every link to a switched-off feature's route or tab and every
// marker of one. A page of a switched-off feature answers 404, which is fine.
import { test, expect, type Browser, type Page } from '@playwright/test';
import { personas, stateFile } from '../support/personas';
import { MIGRATED } from '../support/pages';

const admin = async (browser: Browser) => {
    const context = await browser.newContext({ storageState: stateFile(personas.superadmin) });
    return { context, page: await context.newPage() };
};

/** Submit every feature switch that is not in the wanted state; returns the ids changed. */
const setAll = async (page: Page, enabled: boolean, only?: string[]): Promise<string[]> => {
    await page.goto('/admin/features');
    return page.evaluate(async ({ enabled, only }) => {
        const changed: string[] = [];
        const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement).content;
        for (const form of Array.from(document.querySelectorAll<HTMLFormElement>('form[action*="/admin/features/"]'))) {
            const input = form.querySelector<HTMLInputElement>('input[type="checkbox"][name="enabled"]');
            const id = form.action.split('/').pop() as string;
            if (!input || input.checked === enabled || (only && !only.includes(id))) continue;
            const body = new FormData();
            body.append('_token', token);
            body.append('_method', 'PATCH');
            if (enabled) body.append('enabled', '1');
            await fetch(form.action, { method: 'POST', body, credentials: 'same-origin', redirect: 'manual' });
            changed.push(id);
        }
        return changed;
    }, { enabled, only });
};

let switchedOff: string[] = [];

test.beforeAll(async ({ browser }) => {
    test.setTimeout(300_000);
    const { context, page } = await admin(browser);
    switchedOff = await setAll(page, false);
    await context.close();
});

test.afterAll(async ({ browser }) => {
    test.setTimeout(300_000);
    const { context, page } = await admin(browser);
    await setAll(page, true, switchedOff);
    await context.close();
});

test('features off: no page shows any part of a switched-off feature', async ({ browser }) => {
    test.setTimeout(MIGRATED.length * 20_000);
    const leaks: string[] = [];
    for (const [slug, url, login] of MIGRATED) {
        const context = await browser.newContext({ storageState: stateFile(login), extraHTTPHeaders: { 'X-OB-Feature-Check': '1' } });
        const page = await context.newPage();
        const response = await page.goto(url);
        const found = response?.headers()['x-ob-feature-leaks'];
        if (found) leaks.push(`${slug} (${url}): ${found}`);
        if ((response?.status() ?? 0) >= 500) leaks.push(`${slug} (${url}): HTTP ${response?.status()}`);
        await context.close();
    }
    expect(leaks, leaks.join('\n')).toEqual([]);
});
