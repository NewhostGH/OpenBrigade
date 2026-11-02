// Pages migrated to the Transition design (UI migration plan phase 5, §7
// definition of done): each one loads without script errors, has no sideways
// overflow, passes axe (no serious or critical issue) and is captured in both
// variants at three widths for review (storage/e2e/pages/<project>/<slug>.png).
import { test, expect, type Browser } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, stateFile } from '../support/personas';

const as = async (browser: Browser, login: string) => {
    const context = await browser.newContext({ storageState: stateFile(login) });
    return { context, page: await context.newPage() };
};

/** [slug, url, persona]: grows module by module. */
export const MIGRATED: [string, string, string][] = [
    ['dashboard', '/dashboard', personas.chefCentre],
    ['dashboard-member', '/dashboard', personas.membre],
    ['personnel-list', '/personnel', personas.chefCentre],
    ['personnel-photos', '/personnel/photos', personas.chefCentre],
    ['personnel-show', '/personnel/9005', personas.chefCentre],
    ['personnel-edit', '/personnel/9005/edit', personas.chefCentre],
    ['personnel-skills', '/qualifications', personas.chefCentre],
    ['events-list', '/events', personas.chefCentre],
    ['event-show', '/events/960006', personas.chefCentre],
    ['event-create', '/events/create', personas.chefCentre],
    ['main-courante', '/main-courante', personas.chefCentre],
    ['duty-today', '/duty/today', personas.chefGarde],
    ['duty-week', '/duty', personas.chefGarde],
    ['duty-month', '/duty/monthly', personas.chefCentre],
    ['duty-calendar', '/duty/calendar', personas.chefGarde],
    ['duty-roster', '/duty/roster', personas.chefGarde],
];

for (const [slug, url, login] of MIGRATED) {
    test(`page ${slug}`, async ({ browser }, info) => {
        const { context, page } = await as(browser, login);
        const errors: string[] = [];
        page.on('pageerror', (e) => errors.push(e.message));
        const response = await page.goto(url);
        expect(response?.status(), `${url} status`).toBeLessThan(400);
        await page.waitForLoadState('networkidle');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `${url} sideways overflow`).toBeLessThanOrEqual(1);
        const axe = await new AxeBuilder({ page }).analyze();
        const serious = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical')
            .map((v) => `${v.id} (${v.nodes.length}): ${v.nodes.slice(0, 2).map((n) => `${n.target.join(' ')} ${(n.failureSummary ?? '').split('\n').slice(1, 2).join('')}`).join(' | ')}`);
        await page.screenshot({ path: `storage/e2e/pages/${info.project.name}/${slug}.png`, fullPage: true });
        expect(serious, `${url} axe`).toEqual([]);
        expect(errors, `${url} script errors`).toEqual([]);
        await context.close();
    });
}
