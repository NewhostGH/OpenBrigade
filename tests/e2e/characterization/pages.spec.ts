// Pages migrated to the Transition design (UI migration plan phase 5, §7
// definition of done): each one loads without script errors, has no sideways
// overflow, passes axe (no serious or critical issue) and is captured in both
// variants at three widths for review (storage/e2e/pages/<project>/<slug>.png).
import { test, expect, type Browser } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, stateFile } from '../support/personas';
import { capture, claimUrl } from '../support/shots';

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
    ['prefs-appearance', '/personnel/9006/preferences?tab=appearance', personas.membre],
    ['prefs-notifications', '/personnel/9006/preferences?tab=notifications', personas.membre],
    ['prefs-security', '/personnel/9006/preferences?tab=security', personas.membre],
    ['personnel-skills', '/qualifications', personas.chefCentre],
    ['personnel-skills-bulk', '/qualifications/bulk?competence=20', personas.chefCentre],
    ['events-list', '/events', personas.chefCentre],
    ['event-show', '/events/960006', personas.chefCentre],
    ...['inscrits', 'equipage', 'moyens', 'renforts', 'options', 'log'].map((tab): [string, string, string] =>
        [`event-show-${tab}`, `/events/960006#${tab}`, personas.chefCentre]),
    ['event-show-member', '/events/960006', personas.membre],
    // The fully stocked activity (DemoScenarioSeeder::fullActivity): every desk object filled.
    ['event-show-full', '/events/960008', personas.superadmin],
    ...['programme', 'inscrits', 'log', 'renforts', 'options', 'documents', 'bilan'].map((tab): [string, string, string] =>
        [`event-show-full-${tab}`, `/events/960008#${tab}`, personas.superadmin]),
    ['event-show-renfort', '/events/960016', personas.superadmin],
    ['event-sitac', '/events/960008/sitac', personas.superadmin],
    ['event-show-full-sitac', '/events/960008#sitac', personas.superadmin],
    ['event-show-full-victimes', '/events/960008#victimes', personas.superadmin],
    ['event-show-full-remplacement', '/events/960008#remplacement', personas.superadmin],
    ['event-edit-full', '/events/960008/edit', personas.superadmin],
    ['event-create', '/events/create', personas.chefCentre],
    ['main-courante', '/main-courante', personas.chefCentre],
    ['main-courante-history', '/main-courante/history', personas.chefCentre],
    ['duty-today', '/duty/today', personas.chefGarde],
    ['duty-week', '/duty/weekly', personas.chefGarde],
    ['duty-month', '/duty/monthly', personas.chefCentre],
    ['duty-day', '/duty', personas.chefGarde],
    ['duty-roster', '/duty/roster', personas.chefGarde],
    // batch 3: every other menu page
    ['planning-calendar', '/calendar?vue=moi', personas.chefCentre],
    ['planning-calendar-team', '/calendar?vue=equipe', personas.chefCentre],
    ['availability', '/availability?vue=moi', personas.chefCentre],
    ['availability-team', '/availability?vue=equipe', personas.chefCentre],
    ['absences', '/unavailability', personas.salarie],
    ['rest', '/rest?vue=moi', personas.chefCentre],
    ['rest-team', '/rest?vue=equipe', personas.chefCentre],
    ['timesheet', '/timesheet', personas.salarie],
    ['replacements', '/replacements', personas.chefCentre],
    // Request slip: a participant asking for themselves, a manager choosing who (activity under way).
    ['replacement-create-member', '/replacements/create?event=960008', personas.membre],
    ['replacement-create-manager', '/replacements/create?event=960008&replaced=9003', personas.superadmin],
    ['expenses', '/expenses', personas.superadmin],
    ['expense-create', '/expenses/create', personas.superadmin],
    ['expense-show', '/expenses/first', personas.superadmin],
    ['vehicles', '/vehicles', personas.logisticien],
    ['vehicle-show', '/vehicles/9001', personas.logisticien],
    ['vehicle-edit', '/vehicles/9001/edit', personas.logisticien],
    ['equipment', '/equipment', personas.logisticien],
    ['consumables', '/consumables', personas.logisticien],
    ['compose', '/communication/compose', personas.superadmin],
    ['alert', '/communication/alert', personas.superadmin],
    ['chat', '/chat', personas.superadmin],
    ['news', '/news', personas.superadmin],
    ['sms-history', '/communication/sms-history', personas.superadmin],
    ['documents', '/documents', personas.superadmin],
    ['document-types', '/admin/references/document-type', personas.superadmin],
    ['dues', '/dues', personas.superadmin],
    ['photos', '/photos', personas.superadmin],
    ['companies', '/companies', personas.superadmin],
    ['billable', '/billable-elements', personas.superadmin],
    ['sections', '/organization/sections', personas.superadmin],
    ['org-chart', '/organization/org-chart', personas.superadmin],
    ['stats-dashboard', '/statistics/dashboard', personas.superadmin],
    ['annual-report', '/statistics/annual-report/overview', personas.superadmin],
    ['financial-report', '/statistics/financial-report', personas.superadmin],
    ['reports', '/statistics/reports', personas.superadmin],
    ['billing-report', '/statistics/financial-report/billing', personas.superadmin],
    ['expenses-report', '/statistics/financial-report/expenses', personas.superadmin],
    ['admin-settings', '/admin/settings', personas.superadmin],
    ['admin-features', '/admin/features', personas.superadmin],
    ['admin-references', '/admin/references', personas.superadmin],
    ['ref-event-type', '/admin/references/event-type', personas.superadmin],
    ['ref-vehicle-type', '/admin/references/vehicle-type', personas.superadmin],
    ['ref-custom-field', '/admin/references/custom-field', personas.superadmin],
    ['ref-position', '/admin/references/position', personas.superadmin],
    ['ref-participation-type', '/admin/references/participation-type', personas.superadmin],
    ['ref-equipment-category', '/admin/references/equipment-category', personas.superadmin],
    ['ref-consumable-category', '/admin/references/consumable-category', personas.superadmin],
    ['ref-grade', '/admin/references/grade', personas.superadmin],
    ['ref-competence-hierarchy', '/admin/references/competence-hierarchy', personas.superadmin],
    ['ref-duty-types', '/garde/types', personas.superadmin],
    ['ref-team', '/admin/references/team', personas.superadmin],
    ['ref-vehicle-function', '/admin/references/vehicle-function', personas.superadmin],
    ['ref-contact-type', '/admin/references/contact-type', personas.superadmin],
    ['ref-expense-type', '/admin/references/expense-type', personas.superadmin],
    ['ref-grade-category', '/admin/references/grade-category', personas.superadmin],
    ['ref-equipment-type', '/admin/references/equipment-type', personas.superadmin],
    ['ref-consumable-type', '/admin/references/consumable-type', personas.superadmin],
    ['admin-templates', '/admin/document-templates', personas.superadmin],
    ['admin-notifications', '/admin/notifications', personas.superadmin],
    ['admin-security', '/admin/security', personas.superadmin],
    ['admin-permissions', '/admin/permissions', personas.superadmin],
    ['admin-permissions-roles', '/admin/permissions?tab=roles', personas.superadmin],
    ['admin-permissions-overrides', '/admin/permissions?tab=overrides&q=garnier', personas.superadmin],
    ['admin-permissions-groups', '/admin/permissions?tab=groups', personas.superadmin],
    ['admin-monitoring', '/admin/monitoring', personas.superadmin],
    ['connected-users', '/admin/monitoring?tab=connected-users', personas.superadmin],
    ['admin-backup', '/admin/backup', personas.superadmin],
    ['admin-maintenance', '/admin/maintenance', personas.superadmin],
    ['admin-plugins', '/admin/plugins', personas.superadmin],
];

for (const [slug, firstUrl, login] of MIGRATED) {
    test(`page ${slug}`, async ({ browser }, info) => {
        let url = firstUrl;
        const { context, page } = await as(browser, login);
        const errors: string[] = [];
        page.on('pageerror', (e) => errors.push(e.message));
        if (url === '/expenses/first') {
            // Note ids change at every reseed: open the first note of the list.
            await page.goto('/expenses');
            url = (await page.locator("table a[href*=\"/expenses/\"]").first().getAttribute("href")) ?? url;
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
        claimUrl(info.project.name, url);
        await capture(page, info.project.name, { slug, url, persona: login, kind: 'page' }, { force: true });
        expect(serious, `${url} axe`).toEqual([]);
        expect(errors, `${url} script errors`).toEqual([]);
        await context.close();
    });
}
