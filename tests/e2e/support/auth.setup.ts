// Logs each persona in once and keeps its session for the other projects.
// The login route is rate-limited per IP: wait the window out when hit.
import { test as setup, expect } from '@playwright/test';
import { PASSWORD, personas, stateFile } from './personas';

for (const login of new Set(Object.values(personas))) {
    setup(`login ${login}`, async ({ page }) => {
        setup.setTimeout(180_000);
        for (let attempt = 0; attempt < 3; attempt++) {
            await page.goto('/login');
            await page.fill('input[name="login"]', login);
            await page.fill('input[name="password"]', PASSWORD);
            const [response] = await Promise.all([
                page.waitForResponse((r) => r.url().includes('/login') && r.request().method() === 'POST'),
                page.click('button[type="submit"]'),
            ]);
            if (response.status() === 429) {
                await page.waitForTimeout(61_000);
                continue;
            }
            break;
        }
        await expect(page).not.toHaveURL(/\/login$/);
        await page.context().storageState({ path: stateFile(login) });
    });
}
