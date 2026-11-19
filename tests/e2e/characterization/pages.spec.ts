// Pages migrated to the Transition design (UI migration plan phase 5, §7
// definition of done): each one loads without script errors, has no sideways
// overflow, passes axe (no serious or critical issue) and is captured in both
// variants at three widths for review (storage/e2e/pages/<project>/<slug>.png).
import { test, expect, type Browser } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { personas, stateFile } from '../support/personas';
import { capture, claimUrl, landedPath } from '../support/shots';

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
    ['personnel-edit', '/personnel/9005?modal=edit', personas.chefCentre],
    ['prefs-appearance', '/personnel/9006/preferences?tab=appearance', personas.membre],
    ['prefs-notifications', '/personnel/9006/preferences?tab=notifications', personas.membre],
    ['prefs-security', '/personnel/9006/preferences?tab=security', personas.membre],
    ['prefs-location', '/personnel/9006/preferences?tab=location', personas.membre],
    ['personnel-locate', '/personnel/9005?modal=add-location-request', personas.superadmin],
    ['members-map-locate', '/personnel/map?modal=add-location-request', personas.superadmin],
    ['personnel-skills', '/personnel/qualifications', personas.chefCentre],
    ['personnel-skills-bulk', '/personnel/qualifications?tab=bulk&competence=20', personas.chefCentre],
    ['events-list', '/operations/events', personas.chefCentre],
    ['activities-map', '/operations/map', personas.superadmin],
    // The fully stocked activity (DemoScenarioSeeder::fullActivity): every desk object filled.
    ['event-show-full', '/operations/events/960008', personas.superadmin],
    ...['programme', 'participants', 'crews', 'resources', 'log', 'reinforcements', 'options', 'documents', 'summary'].map((tab): [string, string, string] =>
        [`event-show-full-${tab}`, `/operations/events/960008?tab=${tab}`, personas.superadmin]),
    ['event-show-renfort', '/operations/events/960016', personas.superadmin],
    ['event-show-full-tactical-map', '/operations/events/960008?tab=tactical-map', personas.superadmin],
    ['event-show-full-victims', '/operations/events/960008?tab=victims', personas.superadmin],
    ['event-show-full-replacements', '/operations/events/960008?tab=replacements', personas.superadmin],
    ['event-edit-full', '/operations/events/960008?modal=edit', personas.superadmin],
    ['event-create', '/operations/events?modal=add', personas.chefCentre],
    ['main-courante', '/operations/logbook', personas.chefCentre],
    ['main-courante-history', '/operations/logbook/history', personas.chefCentre],
    ['duty-today', '/operations/duty/today', personas.chefGarde],
    ['duty-week', '/operations/duty/weekly', personas.chefGarde],
    ['duty-month', '/operations/duty/monthly', personas.chefCentre],
    ['duty-day', '/operations/duty', personas.chefGarde],
    ['duty-roster', '/operations/duty/roster', personas.chefGarde],
    // batch 3: every other menu page
    ['planning-calendar', '/planning/calendar?view=me', personas.chefCentre],
    ['planning-calendar-team', '/planning/calendar?view=team', personas.chefCentre],
    ['availability', '/planning/availability?view=me', personas.chefCentre],
    ['availability-team', '/planning/availability?view=team', personas.chefCentre],
    ['absences', '/planning/absences', personas.salarie],
    ['rest', '/planning/rest?view=me', personas.chefCentre],
    ['rest-team', '/planning/rest?view=team', personas.chefCentre],
    ['timesheet', '/planning/timesheet', personas.salarie],
    ['replacements', '/planning/replacements', personas.chefCentre],
    // Request slip: a participant asking for themselves, a manager choosing who (activity under way).
    ['replacement-create-member', '/planning/replacements?modal=add&event=960008', personas.membre],
    ['replacement-create-manager', '/planning/replacements?modal=add&event=960008&replaced=9003', personas.superadmin],
    ['expenses', '/personnel/expenses', personas.superadmin],
    ['expense-create', '/personnel/expenses?modal=add', personas.superadmin],
    ['expense-show', '/personnel/expenses/first', personas.superadmin],
    ['vehicles', '/logistics/vehicles', personas.logisticien],
    ['vehicle-show', '/logistics/vehicles/9001', personas.logisticien],
    ['vehicle-edit', '/logistics/vehicles/9001?modal=edit', personas.logisticien],
    ['equipment', '/logistics/equipment', personas.logisticien],
    ['consumables', '/logistics/consumables', personas.logisticien],
    ['compose', '/communication/compose', personas.superadmin],
    ['alert', '/communication/alert', personas.superadmin],
    ['chat', '/communication/chat', personas.superadmin],
    ['news', '/communication/news', personas.superadmin],
    ['sms-history', '/communication/sms-history', personas.superadmin],
    ['documents', '/documents', personas.superadmin],
    ['document-types', '/admin/references/document-type', personas.superadmin],
    ['dues', '/personnel/dues', personas.superadmin],
    ['photos', '/documents/photos', personas.superadmin],
    ['companies', '/clients/companies', personas.superadmin],
    ['billable', '/clients/billable-elements', personas.superadmin],
    ['sections', '/organization/sections', personas.superadmin],
    ['section-customization', '/organization/sections/911?tab=customization', personas.superadmin],
    ['org-chart', '/organization/org-chart', personas.superadmin],
    ['organization-map', '/organization/map', personas.superadmin],
    ['stats-dashboard', '/statistics/dashboard', personas.superadmin],
    ['annual-report', '/statistics/annual-report?tab=overview', personas.superadmin],
    ['financial-report', '/statistics/financial-report', personas.superadmin],
    ['reports', '/statistics/reports', personas.superadmin],
    ['billing-report', '/statistics/financial-report?tab=billing', personas.superadmin],
    ['expenses-report', '/statistics/financial-report?tab=expenses', personas.superadmin],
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
    ['ref-duty-types', '/admin/references/duty-types', personas.superadmin],
    ['ref-team', '/admin/references/team', personas.superadmin],
    ['ref-vehicle-function', '/admin/references/vehicle-function', personas.superadmin],
    ['ref-contact-type', '/admin/references/contact-type', personas.superadmin],
    ['ref-expense-type', '/admin/references/expense-type', personas.superadmin],
    ['ref-grade-category', '/admin/references/grade-category', personas.superadmin],
    ['ref-equipment-type', '/admin/references/equipment-type', personas.superadmin],
    ['ref-consumable-type', '/admin/references/consumable-type', personas.superadmin],
    ['admin-templates', '/admin/document-templates', personas.superadmin],
    ['document-model-edit', '/admin/document-templates?section=0&modal=edit&item=convention_dps', personas.superadmin],
    ['document-model-letterhead', '/admin/document-templates?section=911&modal=edit&item=letterhead', personas.superadmin],
    ['document-model-diploma', '/admin/document-templates?section=0&modal=edit&item=diploma:17', personas.superadmin],
    ['document-model-badge', '/admin/document-templates?section=911&modal=edit&item=badge', personas.superadmin],
    ['admin-notifications', '/admin/notifications', personas.superadmin],
    ['admin-security', '/admin/security', personas.superadmin],
    ['admin-permissions', '/admin/permissions', personas.superadmin],
    ['admin-permissions-roles', '/admin/permissions?tab=roles', personas.superadmin],
    ['admin-permissions-overrides', '/admin/permissions?tab=overrides&q=garnier', personas.superadmin],
    ['admin-permissions-groups', '/admin/permissions?tab=groups', personas.superadmin],
    ['admin-monitoring', '/admin/monitoring', personas.superadmin],
    ['connected-users', '/admin/monitoring?tab=connected-users', personas.superadmin],
    ['admin-backup', '/admin/maintenance?tab=backup', personas.superadmin],
    // /admin/maintenance redirects to this tab: the screen is the tab, not the bare URL.
    ['admin-maintenance', '/admin/maintenance?tab=general', personas.superadmin],
    ['admin-plugins', '/admin/plugins', personas.superadmin],
];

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
