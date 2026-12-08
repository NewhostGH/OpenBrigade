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

// Characterization workflows on the current UI.
// They pin today's behaviour so the redesign keeps it; selectors use field
// names and visible French labels, which the new design keeps.
import fs from 'node:fs';
import { test, expect, type Browser, type Locator, type Page } from '@playwright/test';
import { personas, stateFile, PASSWORD } from '../support/personas';
import { postLink } from '../support/post-link';

const as = async (browser: Browser, login: string) => {
    const context = await browser.newContext({ storageState: stateFile(login) });
    return { context, page: await context.newPage() };
};
const day = (offset: number) => {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    return d.toISOString().slice(0, 10);
};

// Confirmations are the app's own dialog (ob-dialog.js): press its OK button whenever it shows.
const acceptDialogs = (page: Page) => page.addLocatorHandler(page.locator('dialog.ob-dialog[open]'), async () => {
    await page.locator('dialog.ob-dialog[open] [data-dialog-ok]').click();
});

test.describe.configure({ mode: 'serial' });

test('login: wrong password is refused, right one opens the dashboard', async ({ page }) => {
    test.setTimeout(240_000);
    // The login route is rate-limited per IP (the setup just used it): wait the window out when hit.
    const attempt = async (password: string) => {
        for (let i = 0; i < 3; i++) {
            await page.goto('/login');
            await page.fill('input[name="login"]', personas.membre);
            await page.fill('input[name="password"]', password);
            const [response] = await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/login') && r.request().method() === 'POST'),
                page.click('button[type="submit"]'),
            ]);
            if (response.status() !== 429) return;
            await page.waitForTimeout(61_000);
        }
    };
    await attempt('not-the-password');
    await expect(page).toHaveURL(/\/login/);
    await attempt(PASSWORD);
    await expect(page).toHaveURL(/\/dashboard/);
});

test('W3 absence: requested by a salaried member, validated by the chief', async ({ browser }, testInfo) => {
    // Absences with a validation circuit (CP) are for salaried staff only.
    const member = await as(browser, personas.salarie);
    await member.page.goto('/planning/absences?modal=add');
    await expect(member.page.locator('input[name="heure_debut"]')).toBeHidden();
    await member.page.locator('label[for="scope-hours"]').click();
    await expect(member.page.locator('input[name="heure_debut"]')).toBeVisible();
    await member.page.locator('label[for="scope-full"]').click();
    await member.page.selectOption('select[name="type"]', 'CP');
    await member.page.fill('input[name="debut"]', day(20));
    await member.page.fill('input[name="fin"]', day(22));
    await member.page.fill('input[name="comment"]', 'e2e-absence');
    await Promise.all([member.page.waitForURL(/\/planning\/absences(\?|$)/), member.page.locator('#obFormModal form[action$="/planning/absences"] button[type="submit"]').click()]);
    // The requester cannot decide their own absence.
    await expect(member.page.locator('tr:visible', { hasText: 'e2e-absence' }).first().locator('button[value="accept"]')).toHaveCount(0);
    await expect(member.page).toHaveURL(/\/planning\/absences$|\/planning\/absences\?/);
    await member.context.close();

    const chief = await as(browser, personas.chefCentre);
    await chief.page.goto('/planning/absences'); // default criteria: Ma section, En attente
    const row = chief.page.locator('tr:visible', { hasText: 'Morin' }).filter({ has: chief.page.locator('button[value="accept"]') }).first();
    await expect(row).toBeVisible();
    await Promise.all([
        chief.page.waitForResponse((r) => r.url().includes('/decide') && r.request().method() === 'POST'),
        row.locator('button[value="accept"]').click(),
    ]);
    await chief.page.waitForLoadState('load');
    await chief.page.goto('/planning/absences?c[0][f]=statut&c[0][o]=is&c[0][v]=VAL');
    await expect(chief.page.locator('tr', { hasText: 'Morin' }).first()).toBeVisible();
    await expect(chief.page.locator('.ob-stamp').first()).toBeVisible();
    // The « Actions » panel opens above the footer: « Modifier la sélection » is reachable on a short list.
    if (!testInfo.project.name.includes('phone')) {
        await chief.page.getByRole('button', { name: /Actions/ }).click();
        await chief.page.locator('.ob-bulk-edit > summary').click();
        await expect(chief.page.locator('select[data-ob-bulk-field]')).toBeVisible();
    }
    await chief.context.close();
});

test('W12 personnel list: search narrows the list, XLS and CSV export download', async ({ browser }) => {
    const { context, page } = await as(browser, personas.secretariat);
    await page.goto('/personnel');
    const rows = page.locator('table tbody tr:visible');
    const before = await rows.count();
    expect(before).toBeGreaterThan(1);
    // The list search (criteria rows) replaced the ?q= box.
    await page.goto('/personnel?c[0][f]=name&c[0][o]=contains&c[0][v]=Girard');
    await expect(page.locator('table tbody tr', { hasText: 'Girard' }).first()).toBeVisible();
    expect(await rows.count()).toBeLessThan(before);
    for (const format of ['xls', 'csv']) {
        const download = page.waitForEvent('download');
        await page.evaluate((f) => { window.location.href = `/personnel/export/${f}`; }, format);
        expect((await download).suggestedFilename()).toMatch(format === 'xls' ? /\.xlsx$/ : /\.csv$/);
    }
    await context.close();
});

test('W18 role switch: the menu follows the role, then comes back', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefCentre);
    const menu = async () => page.locator('#obSidebar a[data-nav-key]').evaluateAll((l) => l.map((a) => a.getAttribute('href')));
    await page.goto('/dashboard');
    const all = await menu();
    const roles = await page.locator('a[href*="/context/role?r="]').evaluateAll((l) => l.map((a) => (a as HTMLAnchorElement).href).filter((h) => !h.endsWith('r=all')));
    expect(roles.length).toBeGreaterThan(1);
    // Formateur (training role) has fewer rights than Chef de section.
    const sizes: number[] = [];
    for (const href of roles) {
        await postLink(page, href);
        await page.goto('/dashboard');
        sizes.push((await menu()).length);
    }
    expect(Math.min(...sizes)).toBeLessThan(all.length);
    await postLink(page, '/context/role?r=all');
    await page.goto('/dashboard');
    const back = await menu();
    expect({ missing: all.filter((h) => !back.includes(h)), extra: back.filter((h) => !all.includes(h)) }).toEqual({ missing: [], extra: [] });
    await context.close();
});

test('W23 pins: a menu item is pinned to the navbar and unpinned', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    const pin = () => page.locator('.ob-side-item:has(a.active) .ob-pin');
    // Below lg the sidebar is a drawer opened from the navbar.
    const openDrawer = async () => {
        const toggler = page.locator('button[data-bs-toggle="offcanvas"][data-bs-target="#obSidebar"]');
        if (await toggler.isVisible()) {
            await toggler.click();
            await expect(pin()).toBeVisible();
        }
    };
    await page.goto('/personnel');
    await openDrawer();
    const wasPinned = await pin().evaluate((b) => b.classList.contains('pinned'));
    await pin().hover();
    await Promise.all([page.waitForResponse((r) => r.url().includes('/shortcuts/toggle')), pin().click()]);
    await page.reload();
    await openDrawer();
    expect(await pin().evaluate((b) => b.classList.contains('pinned'))).toBe(!wasPinned);
    await pin().hover();
    await Promise.all([page.waitForResponse((r) => r.url().includes('/shortcuts/toggle')), pin().click()]);
    await context.close();
});

test('W24 board: news written by a writer reaches the board', async ({ browser }) => {
    const { context, page } = await as(browser, personas.admin);
    await page.goto('/communication/news?modal=add&kind=amicale');
    await page.fill('input[name="title"]', 'e2e-actualite');
    await page.fill('textarea[name="text"]', 'Texte de test');
    await page.locator('form[action$="/communication/news"] button[type="submit"]').click();
    await expect(page.getByText('e2e-actualite').first()).toBeVisible();
    await page.goto('/communication/news?tab=all');
    await expect(page.locator('.ob-noticeboard .ob-note').first()).toBeVisible();
    await page.goto('/communication/chat');
    await expect(page.locator('.ob-tome [data-view="summary"]')).toBeVisible();
    await context.close();
});

test('W19 annual report: the year switch reloads the report', async ({ browser }) => {
    const { context, page } = await as(browser, personas.admin);
    const response = await page.goto(`/statistics/annual-report?tab=activities&year=${new Date().getFullYear() - 1}`);
    expect(response?.status()).toBeLessThan(400);
    await context.close();
});

test('U14 direct URL to a page the menu hides: refused', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    const response = await page.goto('/admin/maintenance');
    expect(response?.status()).toBe(403);
    await context.close();
});

test('U15 eBrigade bookmark: a signed-in member lands on the dashboard', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/index.php');
    await expect(page).toHaveURL(/\/dashboard/);
    await context.close();
});

test('W6 month roster: created hidden, filled, published', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefGarde);
    await acceptDialogs(page);
    const d = new Date();
    d.setMonth(d.getMonth() + 3);
    const month = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    await page.goto(`/operations/duty/roster?month=${month}`);
    const create = page.locator('form[method="POST"][action$="/operations/duty/roster"]:not(:has(input[name="_method"]))');
    if (await create.count()) {
        await create.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
    }
    // A month left published by an earlier run is hidden again first.
    const hide = page.locator('form[action$="/operations/duty/roster/hide"] button[type="submit"]');
    if (await hide.count()) {
        await hide.click();
        await page.waitForLoadState('networkidle');
    }
    await page.locator('form[action$="/operations/duty/roster/fill"] button[type="submit"]').click();
    await page.waitForLoadState('networkidle');
    await page.locator('form[action$="/operations/duty/roster/publish"] button[type="submit"]').click();
    await expect(page.locator('form[action$="/operations/duty/roster/hide"]')).toBeVisible();
    await context.close();
});

test('W5 garde board: a member put on today\'s shift from the week tray is seated on the day board, tap then tap', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefGarde);
    const move = (body: object) => page.evaluate(async (b) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        return (await fetch('/operations/duty/board/move', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(b) })).status;
    }, body);
    const moved = () => page.waitForResponse((r) => r.url().endsWith('/operations/duty/board/move') && r.request().method() === 'POST');

    await page.goto('/operations/duty');
    const pane = page.locator('.tab-pane.active');
    const shift = JSON.parse((await pane.locator('.ob-pool').getAttribute('data-drop')) ?? '{}') as { code: number; shift: number };
    expect(shift.code).toBeGreaterThan(0);

    // Week whiteboard: tap a member of the tray who is not on the shift yet, then the shift.
    await page.goto('/operations/duty/weekly');
    const cell = page.locator(`.ob-wb-shift[data-drop*='"code":${shift.code},"shift":${shift.shift}}']`);
    const present = await cell.locator('.ob-magnet').evaluateAll((ms) => ms.map((m) => (m as HTMLElement).dataset.person));
    const pick = page.locator('.ob-wb-tray .ob-magnet').filter({ hasNot: page.locator('[hidden]') });
    let person = '';
    for (const m of await pick.all()) {
        const id = (await m.getAttribute('data-person')) ?? '';
        if (!present.includes(id)) { person = id; await m.click(); break; }
    }
    expect(person).not.toBe('');
    const [added] = await Promise.all([moved(), cell.click({ position: { x: 4, y: 4 } })]);
    expect(added.status()).toBe(200);
    await expect(cell.locator(`.ob-magnet[data-person="${person}"]`)).toHaveCount(1);

    // Day board: the new member waits among the people present.
    await page.goto('/operations/duty');
    await expect(pane.locator(`.ob-pool .ob-magnet[data-person="${person}"]`)).toBeVisible();

    // Tap someone present, then a seat they can take (holding dims the others).
    let seated = '';
    let place: object = {};
    for (const m of await pane.locator('.ob-pool .ob-magnet').all()) {
        await m.click();
        const seat = pane.locator(`.ob-slot:visible[data-drop*='"kind":"seat"']:not(.ob-no):not(:has(.ob-magnet))`).first();
        if (!(await seat.count())) { await m.click(); continue; }
        seated = (await m.getAttribute('data-person')) ?? '';
        place = JSON.parse((await seat.getAttribute('data-drop')) ?? '{}');
        const [res] = await Promise.all([moved(), seat.click({ position: { x: 4, y: 4 } })]);
        expect(res.status()).toBe(200);
        break;
    }
    expect(seated).not.toBe('');
    await page.reload();
    await expect(pane.locator(`.ob-slot[data-drop='${JSON.stringify(place)}'] .ob-magnet[data-person="${seated}"]`)).toHaveCount(1);

    // Clean up only what this test made: the seat, then the member added to the shift.
    expect(await move({ person: Number(seated), expect: Number(seated), from: place, to: { ...shift, kind: 'pool' } })).toBe(200);
    expect(await move({ person: Number(person), from: { ...shift, kind: 'shift' }, to: { kind: 'tray' } })).toBe(200);
    await context.close();
});

test('W20 module off: the menu entry disappears and the route refuses, then back on', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    const toggle = () => page.locator('.ob-panel-cell:visible', { hasText: 'Horaires de travail' }).locator('input.ob-feature-toggle');
    const flip = async () => {
        await page.goto('/admin/features');
        await Promise.all([page.waitForResponse((r) => r.url().includes('/admin/features/') && r.request().method() !== 'GET'), toggle().click()]);
    };
    await flip(); // off
    await page.goto('/dashboard');
    await expect(page.locator('#obSidebar a[data-nav-key][href$="/planning/timesheet"]')).toHaveCount(0);
    expect((await page.goto('/planning/timesheet'))?.status()).toBeGreaterThanOrEqual(400);
    await flip(); // back on
    expect((await page.goto('/planning/timesheet'))?.status()).toBeLessThan(400);
    await context.close();
});

test('W14 vehicle: the inspection date is saved', async ({ browser }) => {
    const { context, page } = await as(browser, personas.logisticien);
    await page.goto('/logistics/vehicles');
    const first = page.locator('table tbody tr[data-href*="/logistics/vehicles/"]').first();
    const href = (await first.getAttribute('data-href')) ?? '';
    await page.goto(href.replace(/\/?$/, '?modal=edit'));
    await page.fill('input[name="V_CT_DATE"]', day(200));
    await page.locator('input[name="V_CT_DATE"]').evaluate((i) => (i as HTMLInputElement).form?.requestSubmit());
    await page.waitForLoadState('networkidle');
    await page.goto(href.replace(/\/?$/, '?modal=edit'));
    await expect(page.locator('input[name="V_CT_DATE"]')).toHaveValue(day(200));
    await context.close();
});

test('W8 main courante: the first entry of the day opens the day log; it is written in the logbook', async ({ browser }) => {
    const { context, page } = await as(browser, personas.admin);
    const title = `e2e-mc-${Date.now() % 100000}`;
    await page.goto('/operations/logbook');
    const opened = !(await page.locator('.ob-pagebar a[href*="/report"]').count()); // no print link: the day is not open yet
    const form = page.locator('form[action$="/operations/logbook/entries"]');
    await form.locator('select[name="TEL_CODE"]').selectOption('M');
    await form.locator('input[name="EL_TITLE"]').fill(title);
    await Promise.all([page.waitForURL(/\/operations\/logbook\?/), form.locator('button[type="submit"]').click()]);
    await expect(page.locator('.ob-logbook').getByText(title)).toBeVisible();

    // Clean up only what this test made: the entry, through the day log's dossier.
    const code = ((await page.locator('.ob-pagebar a[href*="/report"]').getAttribute('href')) ?? '').match(/events\/(\d+)\/report/)?.[1];
    expect(code).toBeTruthy();
    await page.goto(`/operations/events/${code}?tab=log`);
    const action = await page.locator(`#section-log tr:has-text("${title}") form[action*="/log/"]`).first().getAttribute('action');
    const remove = (url: string) => page.evaluate(async (u) => {
        const body = new URLSearchParams({ _method: 'DELETE', _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '' });
        return (await fetch(u, { method: 'POST', body })).status;
    }, url);
    expect(await remove(action ?? '')).toBeLessThan(400);
    // A day log this run opened goes away with its last entry.
    if (opened) expect((await page.goto(`/operations/events/${code}`))?.status()).toBe(404);
    await context.close();
});

test('W17 section switch: choosing a section narrows the personnel list', async ({ browser }) => {
    const { context, page } = await as(browser, personas.admin);
    await postLink(page, '/context/section?s=all');
    await page.goto('/personnel');
    const all = await page.locator('table tbody tr:visible').count();
    await postLink(page, '/context/section?s=911');
    await page.goto('/personnel');
    expect(await page.locator('table tbody tr:visible').count()).toBeLessThan(all);
    await postLink(page, '/context/section?s=all');
    await context.close();
});

test('W2 availability: a member declares a slot next month, it stays after reload', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/planning/availability?month=1');
    const first = page.locator('[data-av-slot]').first();
    await expect(first).toBeVisible();
    await expect(page.locator('#av-grid .ob-selfmonth-day').first()).toBeVisible();
    const date = await first.getAttribute('data-date');
    const period = await first.getAttribute('data-period');
    const slot = () => page.locator(`[data-av-slot][data-date="${date}"][data-period="${period}"]`);
    const before = await slot().evaluate((b) => b.classList.contains('is-on'));
    await Promise.all([page.waitForResponse((r) => r.url().includes('/planning/availability/toggle')), slot().click()]);
    await page.reload();
    expect(await slot().evaluate((b) => b.classList.contains('is-on'))).toBe(!before);
    await context.close();
});

test('W2b repos: a ticked half-day is saved at once, without a save button', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/planning/rest');
    await expect(page.getByRole('button', { name: 'Enregistrer' })).toHaveCount(0);
    const box = page.locator('input[name^="jour["]').first();
    const name = await box.getAttribute('name');
    const value = await box.getAttribute('value');
    const same = () => page.locator(`input[name="${name}"][value="${value}"]`);
    const before = await same().isChecked();
    await Promise.all([page.waitForResponse((r) => r.url().endsWith('/planning/rest') && r.request().method() === 'POST'), same().evaluate((el: HTMLInputElement) => el.click())]);
    await page.reload();
    expect(await same().isChecked()).toBe(!before);
    // Put it back.
    await Promise.all([page.waitForResponse((r) => r.url().endsWith('/planning/rest') && r.request().method() === 'POST'), same().evaluate((el: HTMLInputElement) => el.click())]);
    await context.close();
});

test('W2c planning PDFs: Disponibilités and Repos are served as real PDFs', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    for (const url of ['/planning/availability/print', '/planning/rest/pdf']) {
        const res = await page.request.get(url);
        expect(res.status(), url).toBe(200);
        expect(res.headers()['content-type'], url).toContain('application/pdf');
        expect((await res.body()).subarray(0, 4).toString(), url).toBe('%PDF');
    }
    await context.close();
});

test('W31 timesheet: the week is a punch card, and the entry sits under Mon planning', async ({ browser }) => {
    const { context, page } = await as(browser, personas.salarie);
    await page.goto('/planning/timesheet?view=me');
    await expect(page.locator('.ob-punchcard')).toBeVisible();
    await expect(page.locator('.ob-punchcard #ts-grid')).toBeVisible();
    await expect(page.locator('#obSidebar a[data-nav-key="planning.timesheet"]')).toHaveCount(1);
    await expect(page.locator('#obSidebar a[data-nav-key="personnel.timesheet"]')).toHaveCount(0);
    await context.close();
});

test('W31b timesheet: Moi is the own card, Mon équipe (with the right) lists everyone and opens a card', async ({ browser }) => {
    const manager = await as(browser, personas.salarie);
    await manager.page.goto('/planning/timesheet?view=me');
    await expect(manager.page.locator('.ob-punchcard #ts-grid')).toBeVisible();
    await manager.page.goto('/planning/timesheet?view=team');
    await expect(manager.page.locator('.ob-punchcard #ts-grid')).toHaveCount(0);
    const open = manager.page.locator('.ob-punchcard').getByRole('link', { name: 'Ouvrir' }).first();
    await expect(open).toBeVisible();
    await open.click();
    await expect(manager.page.locator('.ob-punchcard #ts-grid')).toBeVisible();
    // The hand-drawn back arrow returns to the team list.
    await expect(manager.page.locator('a.ob-ts-back svg')).toBeVisible();
    await manager.page.locator('a.ob-ts-back').click();
    await expect(manager.page.locator('.ob-punchcard #ts-grid')).toHaveCount(0);
    await manager.page.goto('/planning/timesheet?view=me');
    await expect(manager.page.locator('a.ob-ts-back')).toHaveCount(0);
    await manager.context.close();

    // Without the right (permission 13): no switch, no team list.
    const member = await as(browser, personas.auditeur);
    await member.page.goto('/planning/timesheet?view=team');
    await expect(member.page.getByRole('link', { name: 'Mon équipe' })).toHaveCount(0);
    await expect(member.page.locator('.ob-punchcard').getByRole('link', { name: 'Ouvrir' })).toHaveCount(0);
    await member.context.close();
});

test('W2d print views: timesheet, calendar, on-call and event report are served as real PDFs', async ({ browser }) => {
    const pdf = async (login: string, urls: string[]) => {
        const { context, page } = await as(browser, login);
        for (const url of urls) {
            const res = await page.request.get(url);
            expect(res.status(), url).toBe(200);
            expect(res.headers()['content-type'], url).toContain('application/pdf');
            expect((await res.body()).subarray(0, 4).toString(), url).toBe('%PDF');
        }
        await context.close();
    };
    await pdf(personas.salarie, ['/planning/timesheet/print', '/planning/calendar/print']);
    await pdf(personas.admin, ['/operations/duty/monthly/print', '/operations/events/960006/report']);
});

test('W36 calendar legend: an item type is switched off and on from the legend', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefCentre);
    await page.goto('/planning/calendar?view=team');
    await page.locator('[data-sp-toggle="all"]').click();
    const events = page.locator('.fc-sp-ev');
    await expect(events.first()).toBeVisible();
    await page.locator('[data-sp-kind="activity"]').uncheck();
    await expect(events).toHaveCount(0);
    await page.locator('[data-sp-kind="activity"]').check();
    await expect(events.first()).toBeVisible();
    await context.close();
});

test('W16 documents: a file uploaded to the library is listed', async ({ browser }) => {
    const { context, page } = await as(browser, personas.secretariat);
    await page.goto('/documents');
    await page.locator('[data-bs-target="#docUploadModal"]').click();
    const modal = page.locator('#docUploadModal');
    await modal.locator('input[name="userfile[]"]').setInputFiles({ name: 'e2e-note.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n%%EOF\n') });
    await Promise.all([page.waitForResponse((r) => r.url().endsWith('/documents') && r.request().method() === 'POST'), modal.locator('button[type="submit"]').click()]);
    // The file sits in the « Sans dossier » drawer: open it.
    const loose = page.locator('.ob-cab-front[data-cab-toggle="0"]');
    if ((await loose.getAttribute('aria-expanded')) !== 'true') await loose.click();
    const sheet = page.locator('.ob-cab-sheet', { hasText: 'e2e-note.pdf' }).first();
    await expect(sheet).toBeVisible();
    // Clean up: the sheet's own delete form (the confirm dialog is a click handler, not part of the request).
    await Promise.all([page.waitForNavigation(), sheet.locator('form[action*="/documents/"]').evaluate((f) => (f as HTMLFormElement).submit())]);
    await context.close();
});

test('W16b documents: drawers slide open (several at once, sideways inside), drag and drop moves and uploads, search works', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.secretariat);
    await page.goto('/documents');
    await page.evaluate(() => window.sessionStorage.clear());
    await page.goto('/documents');
    const shot = (name: string) => page.screenshot({ path: `storage/e2e/pages/${info.project.name}/${name}.png`, fullPage: true });
    // Drawers slide for ~400 ms: drag only once everything has stopped moving.
    const settled = () => page.waitForFunction(() => document.getAnimations().every((a) => a.playState !== 'running'));
    // HTML5 drag and drop with real drag events and one shared DataTransfer (the mouse-driven dragTo
    // is at the mercy of the drawers' animations); the page reloads once a move is saved.
    const drag = async (source: Locator, target: Locator) => {
        const dt = await page.evaluateHandle(() => new DataTransfer());
        await source.dispatchEvent('dragstart', { dataTransfer: dt });
        await target.dispatchEvent('dragover', { dataTransfer: dt });
        await target.dispatchEvent('drop', { dataTransfer: dt });
        await source.dispatchEvent('dragend', { dataTransfer: dt });
    };
    const unit = (name: string) => page.locator('.ob-cab-unit, .ob-cab-sunit', { has: page.locator(':scope > [data-cab-toggle]', { hasText: name }) }).last();
    // Closed cabinet: one front per root folder, nothing inside is shown.
    await shot('documents-closed');
    const formation = unit('Formation');
    await expect(formation.locator('.ob-cab-sheet').first()).toBeHidden();
    // Several drawers open at once; a sub-folder drawer opens sideways inside.
    await formation.locator(':scope > [data-cab-toggle]').click();
    await unit('Administratif').locator(':scope > [data-cab-toggle]').click();
    await expect(formation).toHaveClass(/is-open/);
    await expect(unit('Administratif')).toHaveClass(/is-open/);
    await expect(page.getByText('Planning_des_recyclages.xlsx')).toBeVisible();
    await unit('Supports PSC1').locator(':scope > [data-cab-toggle]').click();
    await expect(page.getByText('Diaporama_PSC1.pptx')).toBeVisible();
    await shot('documents-open');
    try {
        // Drag and drop between folders, on folders made by this test only: a document goes from
        // « e2e-a » to « e2e-b », then the folder « e2e-b » goes into « e2e-a ». Cleaned up at the end.
        const makeFolder = async (name: string) => {
            await page.locator('[data-bs-target="#folderCreateModal"]').click();
            const m = page.locator('#folderCreateModal');
            await m.locator('input[name="name"]').fill(name);
            await Promise.all([page.waitForNavigation(), m.locator('button[type="submit"]').click()]);
        };
        await page.evaluate(() => window.sessionStorage.clear());
        await page.goto('/documents');
        await makeFolder('e2e-a');
        await makeFolder('e2e-b');
        const front = (name: string) => unit(name).locator(':scope > [data-cab-toggle]');
        await front('e2e-a').click();
        await front('e2e-b').click();
        await page.locator('[data-bs-target="#docUploadModal"]').click();
        const up = page.locator('#docUploadModal');
        await up.locator('input[name="folder_id"]').evaluate((i, id) => ((i as HTMLInputElement).value = id), (await front('e2e-a').getAttribute('data-cab-toggle')) ?? '');
        await up.locator('input[name="userfile[]"]').setInputFiles({ name: 'e2e-move.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n%%EOF\n') });
        await Promise.all([page.waitForNavigation(), up.locator('button[type="submit"]').click()]);
        await expect(unit('e2e-a').locator('.ob-cab-sheet', { hasText: 'e2e-move.pdf' })).toBeVisible();
        await front('e2e-b').click();
        await settled();
        await Promise.all([page.waitForNavigation(), drag(unit('e2e-a').locator('.ob-doc[data-cab-doc]', { hasText: 'e2e-move.pdf' }), front('e2e-b'))]);
        await expect(unit('e2e-b').locator('.ob-cab-sheet', { hasText: 'e2e-move.pdf' })).toBeVisible();
        await settled();
        await Promise.all([page.waitForNavigation(), drag(front('e2e-b'), front('e2e-a'))]);
        await expect(unit('e2e-a').locator('.ob-cab-sunit', { hasText: 'e2e-b' })).toBeVisible();
    } finally {
        // Clean up whatever this test made, even when it failed half way (by the app's own delete routes).
        await page.goto('/documents');
        const token = (await page.locator('meta[name="csrf-token"]').getAttribute('content')) ?? '';
        const ids = async (selector: string, attr: string) => page.locator(selector).evaluateAll((els, a) => els.map((e) => e.getAttribute(a)), attr);
        for (const doc of await ids('.ob-doc[data-cab-doc]:has-text("e2e-move.pdf")', 'data-cab-doc')) {
            await page.request.delete(`/documents/${doc}`, { headers: { 'X-CSRF-TOKEN': token } });
        }
        for (const name of ['e2e-b', 'e2e-a']) {
            const id = await page.locator('[data-cab-toggle]', { hasText: name }).first().getAttribute('data-cab-toggle').catch(() => null);
            if (id) await page.request.delete(`/documents/folders/${id}`, { headers: { 'X-CSRF-TOKEN': token } });
        }
    }
    // Drag and drop upload: a file dropped on a drawer front opens the upload form for that folder.
    const id = await formation.locator(':scope > [data-cab-toggle]').getAttribute('data-cab-toggle');
    const dt = await page.evaluateHandle(() => {
        const d = new DataTransfer();
        d.items.add(new File(['%PDF-1.4\n%%EOF\n'], 'e2e-drop.pdf', { type: 'application/pdf' }));
        return d;
    });
    await formation.locator(':scope > [data-cab-toggle]').dispatchEvent('drop', { dataTransfer: dt });
    const modal = page.locator('#docUploadModal');
    await expect(modal).toBeVisible();
    await expect(modal.locator('input[name="folder_id"]')).toHaveValue(id ?? '');
    expect(await modal.locator('input[name="userfile[]"]').evaluate((i) => (i as HTMLInputElement).files?.length)).toBe(1);
    await Promise.all([page.waitForResponse((r) => r.url().endsWith('/documents') && r.request().method() === 'POST'), modal.locator('button[type="submit"]').click()]);
    const dropped = page.locator('.ob-cab-sheet', { hasText: 'e2e-drop.pdf' }).first();
    await expect(dropped).toBeVisible();
    await Promise.all([page.waitForNavigation(), dropped.locator('form[action*="/documents/"]').evaluate((f) => (f as HTMLFormElement).submit())]);
    // Search: the bar (by name) and a criterion (by type) give one drawer of results.
    await page.goto('/documents?q=intérieur');
    await expect(page.locator('.ob-cab-sheet')).toHaveCount(1);
    await page.goto('/documents?cs=1&c[0][f]=type&c[0][o]=is&c[0][v]=CRAG');
    await expect(page.locator('.ob-cab-sheet').first()).toBeVisible();
    await shot('documents-search');
    await context.close();
});

test('W16c photos: albums on the shelf, an album page with mounted photos, the lightbox opens', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.secretariat);
    const shot = (name: string) => page.screenshot({ path: `storage/e2e/pages/${info.project.name}/${name}.png`, fullPage: true });
    await page.goto('/documents/photos');
    await expect(page.locator('.ob-album').first()).toBeVisible();
    // The generated demo pictures really load (not broken, not still lazy).
    const cover = page.locator('.ob-album', { hasText: 'Crue de la Drôme, octobre' }).locator('.ob-photo-cover-img');
    await cover.scrollIntoViewIfNeeded();
    await expect.poll(() => cover.evaluate((i) => (i as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
    await shot('photos-shelf');
    // The search bar narrows the shelf (no section picker: the navbar's section decides).
    await expect(page.locator('select[name="section"]')).toHaveCount(0);
    await page.goto('/documents/photos?q=nautique');
    await expect(page.locator('.ob-album')).toHaveCount(1);
    await page.goto('/documents/photos');
    await page.locator('.ob-photo-album-name', { hasText: 'Crue de la Drôme, octobre' }).click();
    await expect(page.locator('.ob-photo-item').first()).toBeVisible();
    await expect.poll(() => page.locator('.ob-photo-thumb').first().evaluate((i) => (i as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
    await page.waitForFunction(() => [...document.images].every((i) => i.complete));
    await shot('photos-album');
    await page.locator('.ob-photo-thumb-link').first().click();
    await expect(page.locator('#ob-lb')).toBeVisible();
    await context.close();
});

test('W11 member: the secretariat edits a member and the change shows on the profile', async ({ browser }) => {
    const { context, page } = await as(browser, personas.secretariat);
    // The list search (criteria rows) replaced the ?q= box.
    await page.goto('/personnel?c[0][f]=name&c[0][o]=contains&c[0][v]=Girard');
    const row = page.locator('table tbody tr[data-href]', { hasText: /Girard/i }).filter({ hasText: 'Thomas' }).first();
    const profile = new URL((await row.getAttribute('data-href')) ?? '', page.url()).href;
    expect(profile).toMatch(/\/personnel\/\d+$/);
    await page.goto(profile.replace(/\/?$/, '?modal=edit'));
    // The field sits in another tab of the edit form.
    await page.locator('input[name="P_CITY"]').evaluate((i) => {
        (i as HTMLInputElement).value = 'Crest-e2e';
        i.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/personnel\/\d+$/.test(r.url())), page.locator('#editForm button[type="submit"]').first().click()]);
    await expect(page.getByText('Fiche personnel mise à jour.')).toBeVisible();
    await page.goto(profile);
    await expect(page.getByText('Crest-e2e').first()).toBeVisible();
    // H4: the file is an open folder, its sections are sheets behind coloured dividers.
    await expect(page.locator('.ob-casefile .ob-casefile-divider[data-folder]').first()).toBeVisible();
    // Several sheets can lie open: Cotisations joins Informations, then Informations is filed back.
    // A narrow folder shows one sheet at a time (views).
    await page.locator('.ob-casefile-divider[data-folder="dues"]').click();
    await expect(page.locator('[data-folder-pane="dues"]')).toBeVisible();
    if (await page.locator('[data-ob-casefile].is-single').count()) {
        await expect(page.locator('[data-folder-pane="info"]')).toBeHidden();
    } else {
        await expect(page.locator('[data-folder-pane="info"]')).toBeVisible();
        // Under Informations, the Cotisations divider sits level with the top of its sheet.
        await expect.poll(async () => {
            const tabTop = (await page.locator('.ob-casefile-divider[data-folder="dues"]').boundingBox())?.y ?? 0;
            const sheetTop = (await page.locator('[data-folder-pane="dues"]').boundingBox())?.y ?? 0;
            return Math.abs(tabTop - sheetTop);
        }).toBeLessThan(6);
        await page.locator('.ob-casefile-divider[data-folder="info"]').click();
        await expect(page.locator('[data-folder-pane="info"]')).toBeHidden();
        await expect(page.locator('[data-folder-pane="dues"]')).toBeVisible();
        // « Tout » opens every sheet, a second press puts back the ones open before.
        await page.locator('[data-casefile-all]').click();
        await expect(page.locator('[data-folder-pane="info"]')).toBeVisible();
        await page.locator('[data-casefile-all]').click();
        await expect(page.locator('[data-folder-pane="info"]')).toBeHidden();
        await expect(page.locator('[data-folder-pane="dues"]')).toBeVisible();
    }
    await context.close();
});

test('W30 wall maps: the map hangs in its frame, points are pins and figurines', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    // The organisation map is the whole world, one pin per section with a position.
    await page.goto('/organization/map');
    await expect(page.locator('#geoMap[data-world] .leaflet-tile-pane')).toBeAttached();
    await expect(page.locator('#geoMap .ob-mappin-section').first()).toBeVisible();
    // Country outlines plus the departments of France (sections sit there).
    await expect.poll(() => page.locator('#geoMap .leaflet-overlay-pane path').count()).toBeGreaterThan(150);
    for (const url of ['/personnel/map', '/operations/map']) {
        const response = await page.goto(url);
        if (response?.status() === 404 || response?.status() === 403) continue; // geolocation module off
        await expect(page.locator('.ob-wallmap .leaflet-container')).toBeVisible();
        const points = JSON.parse((await page.locator('#geoMap').getAttribute('data-markers')) ?? '[]') as { kind: string }[];
        await expect(page.locator('.leaflet-marker-pane .ob-mappin')).toHaveCount(points.length);
        if (points.length > 0) {
            await expect(page.locator('.ob-wallmap-legend li').first()).toBeVisible();
            await page.locator('.leaflet-marker-pane .ob-mappin').first().click({ force: true });
            await expect(page.locator('.ob-geo-popup strong')).toBeVisible();
        }
    }
    await context.close();
});

test('W33 key board: a key is taken with its button, shows who holds it, and is hung back', async ({ browser }) => {
    const { context, page } = await as(browser, personas.logisticien);
    await page.goto('/logistics/vehicles');
    const board = page.locator('[data-ob-keyboard]');
    const free = board.locator('[data-rail="in"] .ob-key').first();
    const id = await free.getAttribute('data-key');
    const moved = () => page.waitForResponse((r) => r.url().endsWith(`/logistics/vehicles/${id}/key`) && r.request().method() === 'POST');
    await Promise.all([moved(), free.locator('[data-key-move="out"]').click()]);
    const out = board.locator(`[data-rail="out"] .ob-key[data-key="${id}"]`);
    await expect(out.locator('.ob-key-by')).toContainText('depuis');
    // Hung back (the test leaves the board as it found it).
    await Promise.all([moved(), out.locator('[data-key-move="in"]').click()]);
    await expect(board.locator(`[data-rail="in"] .ob-key[data-key="${id}"]`)).toHaveCount(1);
    await context.close();
});

test('W29 activity documents: the attendance sheet and the call-ups are drawn from the activity (#127)', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events');
    const href = await page.evaluate(() => Array.from(document.querySelectorAll<HTMLElement>('tbody tr[data-href]')).map((r) => r.dataset.href ?? '').find((h) => /\/events\/\d+$/.test(h)) ?? '');
    expect(href).toMatch(/\/events\/\d+$/);
    await page.goto(href);
    const code = href.split('/').pop();
    const sheet = page.locator('[data-event-document="attendance"]');
    await expect(sheet).toHaveCount(1);
    const [file] = await Promise.all([page.waitForEvent('download'), sheet.evaluate((b) => (b as HTMLButtonElement).click())]);
    expect(file.suggestedFilename()).toBe(`fiche-presence-${code}.pdf`);
    // The server draws the PDF (its rows: tests/Feature/EventDocumentTest.php).
    const pdf = await (await page.request.get(`/operations/events/${code}/documents/attendance`)).body();
    expect(pdf.subarray(0, 5).toString()).toBe('%PDF-');
    await expect(page.locator('[data-event-document="callup"]')).toHaveCount(1);
    await context.close();
});

test('W28 rapports: a drawer slides open, a folder opens on the desk with its criteria, result and exports', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    const shot = (name: string) => page.screenshot({ path: `storage/e2e/pages/${info.project.name}/${name}.png`, fullPage: true });
    await page.goto('/statistics/reports');
    await expect(page.locator('.ob-rdossier')).toHaveCount(0);
    const front = page.locator('[data-cab-toggle="personnel"]');
    await front.click();
    await expect(front).toHaveAttribute('aria-expanded', 'true');
    // A blank form of the subject « Membres ».
    await page.locator('[data-cab-unit="personnel"] .ob-rfolder.is-blank .ob-rfolder-open').first().click();
    await expect(page.locator('.ob-rdossier #reportForm')).toBeVisible();
    await page.locator('#reportForm .btn-primary[type="submit"]').click();
    await expect(page.locator('.ob-rdossier table tbody tr').first()).toBeVisible();
    await shot('reports-open');
    // The three exports follow the folder's definition.
    for (const format of ['xls', 'csv', 'pdf']) {
        await expect(page.locator(`.ob-rdossier .ob-ls-out-tab[href*="/export/${format}?"]`)).toHaveCount(1);
    }
    const pdf = await page.request.get((await page.locator('.ob-rdossier .ob-ls-out-tab[href*="/export/pdf?"]').getAttribute('href')) ?? '');
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    // A ready-made report is a folder too.
    await page.locator('[data-cab-unit="personnel"] .ob-rfolder:not(.is-blank) .ob-rfolder-open').first().click();
    await expect(page.locator('.ob-rdossier-tab')).not.toBeEmpty();
    await page.locator('.ob-rdossier-close').click();
    await expect(page.locator('.ob-rdossier')).toHaveCount(0);
    await context.close();
});

test('W34 rapports: build a report from scratch (fields, filter, grouping), save, reopen, export, delete', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    await acceptDialogs(page);
    const name = `E2E rapport ${Date.now()}`;
    await page.goto('/statistics/reports?subject=membres');
    const builder = page.locator('#obReportBuilder');
    await expect(builder.locator('.ob-rrow').first()).toBeVisible();
    // Group members by section and count them, keep the sections whose count is at least 1.
    await builder.getByRole('button', { name: /Ajouter un regroupement/ }).click();
    await builder.locator('#rpGroup ~ .ob-rrow select').first().selectOption('section');
    await builder.getByRole('button', { name: /Ajouter un filtre/ }).click();
    await builder.locator('#rpFilters ~ .ob-rrow select').first().selectOption('*');
    await builder.locator('#rpFilters ~ .ob-rrow select').nth(1).selectOption('gte');
    await builder.locator('#rpFilters ~ .ob-rrow input').first().fill('1');
    await page.locator('#reportForm .btn-primary[type="submit"]').click();
    await expect(page.locator('.ob-rdossier table tbody tr').first()).toBeVisible();
    await expect(page.locator('#obReportSql')).toContainText('group by');
    await expect(page.locator('#obReportSql')).toContainText('« Section »');
    await page.screenshot({ path: `storage/e2e/pages/${info.project.name}/reports-builder.png`, fullPage: true });
    // The panel switch draws the same numbers.
    await page.locator('#obReportBuilder').getByRole('button', { name: 'Barres' }).click();
    await expect(page.locator('#obReportOut .ob-rchart-host svg')).toBeVisible();
    // Save, reopen from the cabinet, export CSV.
    await page.locator('[data-bs-target="#saveReport"]').click();
    await page.locator('#reportName').fill(name);
    await page.locator('#saveReport button[type="submit"]').click();
    await expect(page.locator('.ob-rdossier-tab')).toHaveText(name);
    await expect(page.locator('#obReportOut .ob-rchart-host svg')).toBeVisible(); // reopened as saved: bars
    const csv = await page.request.get((await page.locator('.ob-rdossier .ob-ls-out-tab[href*="/export/csv?"]').getAttribute('href')) ?? '');
    expect(csv.headers()['content-type']).toContain('csv');
    expect(await csv.text()).toContain('Nombre de lignes');
    // Delete it from its drawer.
    await page.goto('/statistics/reports');
    const front = page.locator('[data-cab-toggle="personnel"]');
    if ((await front.getAttribute('aria-expanded')) !== 'true') await front.click(); // the cabinet remembers its open drawer
    const folder = page.locator('[data-cab-unit="personnel"] .ob-rfolder', { hasText: name });
    await folder.locator('button[type="submit"], .ob-rfolder-tools button').first().click();
    await expect(page.locator('[data-cab-unit="personnel"] .ob-rfolder', { hasText: name })).toHaveCount(0);
    await context.close();
});

test('W1 member: signs up for an upcoming activity and unregisters', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await acceptDialogs(page);
    await page.goto('/operations/events');
    // Rows open their activity through data-href (ob-table), some cells hold links.
    const links = await page.evaluate(() => [...new Set([
        ...Array.from(document.querySelectorAll<HTMLElement>('tbody tr[data-href]')).map((r) => r.dataset.href ?? ''),
        ...Array.from(document.querySelectorAll<HTMLAnchorElement>('tbody a[href*="/operations/events/"]')).map((a) => a.href),
    ].filter((h) => /\/events\/\d+$/.test(h)))]);
    let found = false;
    for (const href of links) {
        await page.goto(href);
        // In the page bar: a button, or a small form when slots or instructions need a choice.
        const register = page.locator('form[data-self-register] button[type="submit"]');
        if (!(await register.count())) continue;
        const toggle = page.locator('[data-self-toggle]');
        if (await toggle.count()) await toggle.click();
        const instructions = page.locator('#selfInstructions');
        if (await instructions.count()) await instructions.check();
        await Promise.all([page.waitForURL(href), register.click()]);
        await page.locator('form[action$="/registration"] button[type="submit"]', { hasText: 'Me désinscrire' }).click();
        await expect(page.locator('.ob-pagebar').getByRole('button', { name: "Je m'inscris" })).toBeVisible();
        found = true;
        break;
    }
    expect(found, 'an upcoming activity open to the member').toBe(true);
    await context.close();
});

test('W21 ledger: hiding a line strikes it out and lowers the total, the folds stay open', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/statistics/financial-report');
    const total = page.locator('.ob-ledger-total .ob-ledger-num').nth(1);
    const before = await total.innerText();

    const section = page.locator('details.ob-ledger-section').first();
    await section.locator('summary').first().click();
    const type = section.locator('details.ob-ledger-type').first();
    await type.locator('summary').click();
    await expect(type).toHaveAttribute('open', '');

    await type.locator('.ob-ledger-line').first().hover();
    await type.locator('.ob-ledger-line .ob-ledger-eye').first().click();
    await expect(page.locator('.ob-ledger-line.is-hidden')).toHaveCount(1);
    await expect(page.locator('details.ob-ledger-section').first()).toHaveAttribute('open', '');
    await expect(page.locator('details.ob-ledger-type').first()).toHaveAttribute('open', '');
    expect(await total.innerText()).not.toBe(before);
    await expect(page.locator('a.ob-ls-out-tab').first()).toHaveAttribute('href', /hide/);

    await page.locator('.ob-ledger-line.is-hidden .ob-ledger-eye').click();
    await expect(page.locator('.ob-ledger-line.is-hidden')).toHaveCount(0);

    // Any level can be hidden: a category, then the whole section; the folds stay open.
    await type.locator('summary .ob-ledger-eye').click();
    await expect(page.locator('details.ob-ledger-type.is-hidden')).toHaveCount(1);
    await section.locator('summary .ob-ledger-eye').first().click();
    await expect(page.locator('details.ob-ledger-section.is-hidden')).toHaveCount(1);
    await expect(page.locator('details.ob-ledger-section').first()).toHaveAttribute('open', '');
    await page.locator('details.ob-ledger-section.is-hidden > summary .ob-ledger-eye').click();
    await expect(page.locator('details.ob-ledger-section.is-hidden')).toHaveCount(0);
    await page.locator('details.ob-ledger-type.is-hidden > summary .ob-ledger-eye').click();
    await expect(page.locator('.is-hidden')).toHaveCount(0);

    // An entry opens the record behind it.
    await expect(page.locator('.ob-ledger-line .ob-ledger-open').first()).toHaveAttribute('href', /\/(personnel|events|expenses)\/\d+/);
    await context.close();
});

test('W22 dues: a change is saved live (no save button), the payment method is chosen in the table, per page and CSV are there', async ({ browser }, testInfo) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/personnel/dues');
    // Mass actions (row ticks + « Actions ») are a desktop tool; on a phone the paid checkmark of the row is used.
    const phone = testInfo.project.name.includes('phone');
    await expect(page.getByRole('button', { name: 'Enregistrer' })).toHaveCount(0);
    await expect(page.locator('select[name="perPage"]')).toHaveCount(1);
    await expect(page.locator('a.ob-ls-out-tab', { hasText: 'CSV' })).toHaveCount(1);
    await expect(page.locator('[data-dues-mode]').first()).toBeVisible();

    // An unpaid row: tick it, wait for the saved mark, reload: still paid. Then put it back.
    const unpaid = page.locator('tr[data-paid="0"]').first();
    const pid = await unpaid.getAttribute('data-pid');
    await expect(page.locator('a.ob-ls-out-tab', { hasText: 'PDF' })).toHaveCount(1);
    await expect(page.locator('#checkAllBox')).toHaveCount(0);
    if (phone) {
        await unpaid.locator('.paid-check').check();
    } else {
        await unpaid.locator('.cotisationsTable-row-check').check();
        await page.getByRole('button', { name: /Actions/ }).click();
        await page.locator('[data-dues-pay-selected]').click();
    }
    await expect(page.locator(`#row-${pid} .ob-dues-state.is-saved`)).toBeVisible();
    await page.reload();
    await expect(page.locator(`#row-${pid} .paid-check`)).toBeChecked();
    await page.locator(`#row-${pid} .paid-check`).uncheck();
    await expect(page.locator(`#row-${pid} .ob-dues-state.is-saved`)).toBeVisible();
    await page.reload();
    await expect(page.locator(`#row-${pid} .paid-check`)).not.toBeChecked();

    // Direct debits: the batch form sits with the mass actions (not submitted: demo data stays).
    if (phone) {
        await context.close();

        return;
    }
    await page.getByRole('button', { name: /Actions/ }).click();
    await expect(page.locator('form[action$="/personnel/dues/debits"] input[name="date"]')).toBeHidden();
    await page.locator('summary', { hasText: 'Enregistrer les prélèvements' }).click();
    await expect(page.locator('form[action$="/personnel/dues/debits"] input[name="date"]')).toBeVisible();
    await expect(page.locator('form[action$="/personnel/dues/debits"]').getByRole('button', { name: 'Enregistrer', exact: true })).toBeVisible();
    await context.close();
});

test('W22b documents: membership receipt, dues invoice and welcome letter from the profile, bulletin from Rapports (#127)', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/personnel/dues');
    const pid = ((await page.locator('tr[id^="row-"]').first().getAttribute('id')) ?? '').replace('row-', '');
    expect(pid).toMatch(/^\d+$/);
    await page.goto(`/personnel/${pid}?tab=dues`);

    // Server PDFs on the section letterhead.
    const receipt = page.locator('a[href$="/attestations/membership"]');
    await expect(receipt).toHaveCount(1);
    const receiptPdf = await page.request.get((await receipt.getAttribute('href')) ?? '');
    expect(receiptPdf.headers()['content-type']).toContain('application/pdf');
    expect(receiptPdf.headers()['content-disposition']).toContain(`recu-adhesion-${pid}.pdf`);
    expect((await receiptPdf.body()).subarray(0, 5).toString()).toBe('%PDF-');

    const invoice = page.locator('a[href$="/invoice"]').first();
    if (await invoice.count()) {
        const invoicePdf = await page.request.get((await invoice.getAttribute('href')) ?? '');
        expect(invoicePdf.headers()['content-type']).toContain('application/pdf');
        expect((await invoicePdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
    }

    // The letter to a new member comes from its template (Modèles de documents).
    // A server PDF on the section's model (unified editor).
    const letterUrl = (await page.locator('a[href$="/welcome-letter"]').first().getAttribute('href')) ?? '';
    const letter = await page.request.get(letterUrl);
    expect(letter.headers()['content-type']).toContain('application/pdf');
    expect(letter.headers()['content-disposition']).toContain(`courrier-nouvel-adherent-${pid}.pdf`);
    expect((await letter.body()).subarray(0, 5).toString()).toBe('%PDF-');

    // Bulletin de renseignement: a folder of the « Activités » drawer of Rapports, the server draws the PDF.
    await page.goto('/statistics/reports');
    await page.locator('[data-cab-toggle="activites"]').click();
    await page.locator('[data-bulletin]').click();
    await expect(page.locator('.ob-rdossier .ob-timepicker')).toBeVisible();
    const bulletin = await page.request.get('/statistics/reports/bulletin');
    expect(bulletin.headers()['content-type']).toContain('application/pdf');
    expect((await bulletin.body()).subarray(0, 5).toString()).toBe('%PDF-');
    await context.close();
});

test('W35 activity desk: a document is lifted on top, Esc puts it back, the hash and folds are kept', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefCentre);
    await page.goto('/operations/events/960006');
    const doc = page.locator('[data-desk-open="participants"]');
    const pane = page.locator('[data-desk-pane="participants"]');
    await expect(doc).toBeVisible();
    await expect(pane).toBeHidden();
    await doc.click();
    await expect(pane).toBeVisible();
    expect(new URL(page.url()).searchParams.get('tab')).toBe('participants');
    await page.keyboard.press('Escape');
    await expect(pane).toBeHidden();
    expect(new URL(page.url()).searchParams.get('tab')).toBeNull();
    // A hash naming an element inside a pane lifts that document.
    await page.goto('/operations/events/960006?tab=reinforcements');
    await expect(page.locator('[data-desk-pane="reinforcements"]')).toBeVisible();
    await page.locator('[data-desk-pane="reinforcements"] [data-desk-close]').click();
    // A page of its own (SITAC) opens on the desk, not elsewhere.
    const sitac = page.locator('[data-desk-open="tactical-map"]');
    if (await sitac.count()) {
        await sitac.click();
        expect(new URL(page.url()).pathname).toBe('/operations/events/960006');
        await expect(page.locator('[data-desk-pane="tactical-map"] iframe')).toHaveAttribute('src', /tab=tactical-map&embed=1/);
        await page.keyboard.press('Escape');
    }
    // Folding survives a reload.
    const fold = page.locator('[data-desk-fold="resources"]');
    if (await fold.isVisible()) {
        await fold.click();
        await page.reload();
        await expect(page.locator('[data-desk-doc="resources"]')).toHaveClass(/ob-desk-folded/);
        await page.locator('[data-desk-fold="resources"]').click();
    }
    await context.close();
});

test('W37 SITAC: the army map loads the drawing (read-only, full screen on a phone); a chief draws chart symbols, labels, deletes, undoes, traces an action and freezes the situation', async ({ browser }, info) => {
    test.setTimeout(150000);
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events/960008?tab=tactical-map&embed=1');
    const map = page.locator('#sitacMap');
    await expect(map.locator('canvas.maplibregl-canvas')).toBeVisible();
    const board = async () => (await (await page.request.get('/operations/events/960008/tactical-map/board')).json()) as { features: { id: number; kind: string; symbol: string | null; label: string | null; style: Record<string, unknown> }[] };
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const drop = async (ids: number[]) => { for (const id of ids) await page.request.delete(`/operations/events/960008/tactical-map/features/${id}`, { headers: { 'X-CSRF-TOKEN': token ?? '' } }); };
    // What an earlier, failed run left behind.
    const seeded = ['means.pc', 'means.infra', 'danger.target', 'action.defense_perimeter', 'route.penetrante', 'free.text', 'context.north'];
    const leftovers = (await board()).features.filter((f) => !seeded.includes(f.symbol ?? '')).map((f) => f.id);
    if (leftovers.length) { await drop(leftovers); await page.reload(); }
    // Seeded drawing (graphic chart): PC, PRV, sensitive point, north; a text; teams placed live.
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)')).toHaveCount(4);
    await expect(page.locator('.ob-sitac-txt')).toHaveText('Secteur Ouest');
    await expect(page.locator('.ob-sitac-live').first()).toBeVisible();
    // Opened without a saved view, the map frames the drawing (Crest), not France.
    await expect.poll(() => map.evaluate((el) => (el as HTMLElement & { obTacmap: { map: { getZoom(): number } } }).obTacmap.map.getZoom())).toBeGreaterThan(14);
    await page.locator('[data-sitac]').screenshot({ path: `storage/e2e/sitac-board-${info.project.name}.png` });
    const before = (await board()).features.length;
    // Desktop: unfold the panel; phone: open its sheet from the tab bar.
    const unfold = async (name: string) => {
        const tab = page.locator(`[data-sheet="${name}"]`);
        if (await tab.isVisible()) {
            if ((await tab.getAttribute('aria-pressed')) !== 'true') await tab.click();
            return;
        }
        const toggle = page.locator(`[data-panel="${name}"] [data-panel-toggle]`);
        if ((await toggle.getAttribute('aria-expanded')) === 'false') await toggle.click();
    };

    if (info.project.name.endsWith('-phone')) {
        // S35: on a phone the map covers the screen, read-only, and a click opens no data card.
        const vp = page.viewportSize();
        const box = await page.locator('#sitacMap').boundingBox();
        expect(Math.round(box?.width ?? 0)).toBe(vp?.width);
        expect(Math.round(box?.height ?? 0)).toBe(vp?.height);
        await expect(page.locator('[data-panel="stencil"], [data-panel="selection"], [data-snapshot]')).toHaveCount(0);
        // On the map: base switch, back arrow (top right), « Résumé »; no zoom, print or full screen.
        await expect(page.locator('[data-tacmap-base]').first()).toBeAttached();
        const back = await page.locator('.ob-sitac-back').boundingBox();
        expect((back?.x ?? 0) + (back?.width ?? 0)).toBeGreaterThan((vp?.width ?? 0) - 20);
        await expect(page.locator('.maplibregl-ctrl-zoom-in')).toBeHidden();
        // Recentre: away from the drawing, then back on it.
        const zoomOf = () => map.evaluate((el) => (el as HTMLElement & { obTacmap: { map: { getZoom(): number } } }).obTacmap.map.getZoom());
        await map.evaluate((el) => (el as HTMLElement & { obTacmap: { map: { jumpTo(o: object): void } } }).obTacmap.map.jumpTo({ zoom: 8 }));
        await page.locator('.ob-sitac-recenter').click();
        await expect.poll(zoomOf).toBeGreaterThan(14);
        await expect(page.locator('[data-print]')).toBeHidden();
        await expect(page.locator('[data-panel="live"]')).toBeHidden();
        await page.locator('[data-sitac]').screenshot({ path: `storage/e2e/sitac-phone-map-${info.project.name}.png` });
        const mb = await map.boundingBox();
        await page.mouse.click((mb?.x ?? 0) + (mb?.width ?? 0) / 2, (mb?.y ?? 0) + (mb?.height ?? 0) / 3);
        await page.waitForTimeout(800);
        await expect(page.locator('.maplibregl-popup')).toHaveCount(0);
        expect((await board()).features.length).toBe(before);
        // « Résumé »: names and icons switches, engaged means, frozen situations (replay).
        await page.locator('[data-summary]').click();
        await expect(page.locator('[data-panel="live"]')).toBeVisible();
        await page.locator('[data-summary-toggle="labels"]').click();
        await expect(page.locator('[data-summary-toggle="labels"]')).toHaveAttribute('aria-pressed', 'false');
        await expect.poll(() => map.evaluate((el) => (el as HTMLElement & { obTacmap: { show: { labels: boolean } } }).obTacmap.show.labels)).toBe(false);
        await page.locator('[data-summary-toggle="labels"]').click();
        await page.locator('[data-replay-range]').fill('0');
        await expect(page.locator('[data-sitac]')).toHaveClass(/is-replay/);
        await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)')).toHaveCount(2);
        await page.locator('[data-replay-live]').click();
        await page.locator('[data-sitac]').screenshot({ path: `storage/e2e/sitac-phone-${info.project.name}.png` });
        await page.locator('.ob-sitac-back').click();
        await expect(page).toHaveURL(/\/events\/960008$/);
        await context.close();
        return;
    }

    // Panels fold (phones start folded): open the stencil.
    await unfold('stencil');
    await page.locator('[data-panel="stencil"]').screenshot({ path: `storage/e2e/sitac-stencil-${info.project.name}.png` });

    // Clicks land in the middle band of the map, between the floating panels.
    const box = (await map.boundingBox())!;
    // Mouse clicks where the map itself is under the pointer (not a panel or a marker).
    const free = async (count: number) => page.evaluate(({ x, y, w, h, count }) => {
        const out: [number, number][] = [];
        for (let fy = 0.1; fy < 0.9 && out.length < count; fy += 0.04) {
            const row: [number, number][] = [];
            for (let fx = 0.3; fx < 0.8; fx += 0.04) {
                const px = x + w * fx;
                const py = y + h * fy;
                const el = document.elementFromPoint(px, py);
                if (el?.classList.contains('maplibregl-canvas')) row.push([px, py]); else row.length = 0;
                if (row.length === count * 2) { out.push(...row.filter((_, i) => i % 2 === 0)); break; }
            }
        }
        return out;
    }, { x: box.x, y: box.y, w: box.width, h: box.height, count });

    // A sinister star from the stencil, then its text from the selection card.
    await page.locator('[data-tool="incident.star"]').click();
    const [spot] = await free(1);
    await page.mouse.click(spot[0], spot[1]);
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)')).toHaveCount(5);
    const label = page.locator('[data-selection] [data-field="label"]');
    await expect(label).toBeVisible();
    await label.fill('Feu de stand');
    await label.press('Tab');
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)', { hasText: 'Feu de stand' })).toBeVisible();

    // Delete, then undo brings it back.
    await page.locator('[data-selection] [data-delete]').click();
    await page.locator('dialog.ob-dialog[open] [data-dialog-ok]').click();
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)')).toHaveCount(4);
    await unfold('stencil');
    await page.locator('[data-undo]').click();
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)', { hasText: 'Feu de stand' })).toBeVisible();

    // An offensive action (arrow) of three vertices, planned, with its code.
    await page.locator('[data-stencil-search]').fill('offensive');
    await page.locator('[data-tool="action.offensive"]').click();
    for (const [px, py] of await free(3)) await page.mouse.click(px, py);
    await page.locator('[data-finish]').click();
    await expect.poll(async () => (await board()).features.length).toBe(before + 2);
    await page.locator('[data-selection] [data-field="planned"]').check();
    await page.locator('[data-selection] [data-field="code"]').selectOption('EMUL');
    await expect.poll(async () => (await board()).features.at(-1)?.style.code).toBe('EMUL');
    const last = (await board()).features.at(-1);
    expect(last?.symbol).toBe('action.offensive');
    expect(last?.style.planned).toBe(true);
    await map.screenshot({ path: `storage/e2e/sitac-${info.project.name}.png` });

    // Freeze the situation.
    await unfold('snapshots');
    await page.locator('[data-snapshot]').click();
    await page.locator('dialog.ob-dialog[open] input').fill('Test e2e');
    await page.locator('dialog.ob-dialog[open] [data-dialog-ok]').click();
    await expect(page.locator('[data-list="snapshots"]')).toContainText('Test e2e');

    // Replay: the seeded timeline starts with only the PC and the PRV, read-only.
    await expect(page.locator('[data-replay]')).toBeVisible();
    await page.locator('[data-replay-range]').fill('0');
    await expect(page.locator('[data-sitac]')).toHaveClass(/is-replay/);
    await expect(page.locator('.ob-sitac-hint')).toContainText('Relecture');
    await expect(page.locator('.ob-sitac-sym:not(.ob-sitac-live)')).toHaveCount(2);
    await map.screenshot({ path: `storage/e2e/sitac-replay-${info.project.name}.png` });

    // A3 print of the replayed situation: a PDF built from the captured map.
    const printed = page.waitForResponse((r) => r.url().endsWith('/tactical-map/print'));
    await page.locator('[data-print]').click();
    const pdf = await printed;
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    // The page read the body itself: post the captured request again to keep the sheet.
    const sent = pdf.request().postDataJSON() as { map: string; legend: { label: string }[]; snapshot?: number };
    expect(sent.map.length).toBeGreaterThan(50000); // the captured map image
    expect(sent.legend.map((l) => l.label)).toContain('Poste de commandement');
    expect(sent.snapshot).toBeGreaterThan(0);
    const again = await page.request.post('/operations/events/960008/tactical-map/print', { data: sent, headers: { 'X-CSRF-TOKEN': token ?? '', Accept: 'application/pdf' } });
    const bytes = await again.body();
    expect(bytes.subarray(0, 4).toString()).toBe('%PDF');
    fs.writeFileSync(`storage/e2e/sitac-a3-${info.project.name}.pdf`, bytes);
    for (const p of context.pages().slice(1)) await p.close();

    await page.locator('[data-replay-live]').click();
    await expect(page.locator('[data-sitac]')).not.toHaveClass(/is-replay/);

    // Clean up for the next project.
    await drop((await board()).features.slice(before).map((f) => f.id));
    await context.close();
});

test('W38 SITAC on the desk: the map base, names and full screen sit in the window title bar (phone: the map alone)', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events/960008?tab=tactical-map');
    const pane = page.locator('[data-desk-pane="tactical-map"]');
    await expect(pane).toBeVisible();
    const frame = page.frameLocator('[data-desk-pane="tactical-map"] iframe');
    await expect(frame.locator('canvas.maplibregl-canvas')).toBeVisible();
    if (info.project.name.endsWith('-phone')) {
        // S35: no title bar, the frame covers the screen; base switch and « Résumé » at the bottom.
        await expect(pane.locator('.ob-desk-pane-head')).toBeHidden();
        const vp = page.viewportSize();
        const fb = await pane.locator('iframe').boundingBox();
        expect(Math.round(fb?.y ?? -1)).toBe(0);
        expect(Math.round(fb?.height ?? 0)).toBe(vp?.height);
        const bar = await frame.locator('.ob-tacmap-bar').boundingBox();
        expect(bar?.y ?? 0).toBeGreaterThan((vp?.height ?? 0) / 2);
        await expect(frame.locator('[data-print], [data-fullscreen], [data-tacmap-toggle="labels"]:visible')).toHaveCount(0);
        await frame.locator('[data-summary]').click();
        await expect(frame.locator('#sitacSummary')).toBeVisible();
        await page.screenshot({ path: `storage/e2e/sitac-desk-phone-${info.project.name}.png` });
        await frame.locator('.ob-sitac-back').click();
        await expect(pane).toBeHidden();
        await context.close();
        return;
    }
    // The map's own rail is hidden in the window; the title bar drives it.
    await expect(frame.locator('.ob-tacmap-bar')).toBeHidden();
    // No page bar, no padding: the map case starts at the top of the frame.
    await expect(frame.locator('.ob-pagebar')).toHaveCount(0);
    expect(await frame.locator('[data-sitac]').evaluate((el) => el.getBoundingClientRect().top)).toBeLessThanOrEqual(1);
    await pane.locator('[data-remote-base="satellite"]').click();
    await expect(pane.locator('[data-remote-base="satellite"]')).toHaveAttribute('aria-checked', 'true');
    await expect.poll(() => frame.locator('#sitacMap').evaluate((el) => (el as HTMLElement & { obTacmap: { base: string } }).obTacmap.base)).toBe('satellite');
    await pane.locator('[data-remote-toggle="labels"]').click();
    await expect(pane.locator('[data-remote-toggle="labels"]')).toHaveAttribute('aria-pressed', 'false');
    await pane.locator('[data-remote-toggle="labels"]').click();
    await pane.locator('[data-remote-base="plan"]').click();
    await context.close();
});

test('W25 org chart: a card folds its children and opens its section', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/organization/org-chart');
    const cork = page.locator('.ob-cork');
    await expect(cork.locator('.ob-index').first()).toBeVisible();
    const fold = cork.locator('[data-ob-fold]').first();
    if (await fold.count()) {
        const children = cork.locator('.ob-org > li > ul').first();
        await page.locator('#obOrgCollapseAll').click();
        await expect(fold).toHaveAttribute('aria-expanded', 'false');
        await expect(children).toHaveClass(/ob-folded/);
        await page.locator('#obOrgExpandAll').click();
        await expect(fold).toHaveAttribute('aria-expanded', 'true');
        await fold.click();
        await expect(children).toHaveClass(/ob-folded/);
        await fold.click();
        await expect(children).not.toHaveClass(/ob-folded/);
    }
    // The cards go down to the members.
    await page.locator('#obOrgExpandAll').click();
    const members = cork.locator('.ob-org-members').first();
    await members.locator('summary').click();
    await expect(members.locator('a').first()).toBeVisible();
    await cork.locator('.ob-index a').first().click();
    await expect(page).toHaveURL(/\/organization\/sections\/\d+/);
    await context.close();
});

test('W26 photo directory: a badge opens the member', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefCentre);
    await page.goto('/personnel/photos');
    const badge = page.locator('a.ob-idbadge').first();
    await expect(badge).toBeVisible();
    await Promise.all([page.waitForURL(/\/personnel\/\d+/), badge.click()]);
    await context.close();
});

test('W39 organisation types: the type changes the menu words and the seeded type is restored', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    const sidebarText = async () => (await page.locator('#obSidebar').textContent()) ?? '';
    const setType = async (value: string) => {
        await page.goto('/admin/organization-type');
        await page.locator('#type_organisation').selectOption(value);
        await page.getByRole('button', { name: /Enregistrer le type/ }).click();
        await expect(page.locator('#type_organisation')).toHaveValue(value);
    };
    await page.goto('/admin/organization-type');
    const seeded = await page.locator('#type_organisation').inputValue();
    try {
        // Association (1) names its people « Membres »; the others read the SDIS wording.
        await setType('1');
        await page.goto('/');
        const asAssociation = await sidebarText();
        expect(asAssociation).toContain('Membres');
        await setType('4');
        await page.goto('/');
        const asArmy = await sidebarText();
        expect(asArmy).toContain('Effectifs');
        expect(asArmy).not.toBe(asAssociation);
    } finally {
        await setType(seeded);
        await context.close();
    }
});

test('W40 reference table: a type is added from the « + » modal, edited from its row, filtered and deleted', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    const name = `Zz test ${Date.now()}`;
    await page.goto('/admin/references/team');
    await page.getByRole('button', { name: /Nouveau/ }).first().click();
    const create = page.locator('#teamTableCreate');
    await expect(create).toBeVisible();
    await create.locator('[name="EQ_NOM"]').fill(name);
    await create.getByRole('button', { name: 'Ajouter' }).click();
    const row = page.locator('#teamTable tbody tr', { hasText: name });
    await expect(row).toBeVisible();
    try {
        await row.locator('td').first().click();
        const edit = page.locator('#teamTableEdit');
        await expect(edit.locator('[name="EQ_NOM"]')).toHaveValue(name);
        await edit.locator('[name="EQ_NOM"]').fill(`${name} bis`);
        await edit.getByRole('button', { name: 'Enregistrer' }).click();
        await expect(page.locator('#teamTable tbody tr', { hasText: `${name} bis` })).toBeVisible();
        await page.locator('[data-ob-ref-filter]').fill('introuvable-xyz');
        await expect(page.locator('#teamTable tbody tr', { hasText: `${name} bis` })).toBeHidden();
        await page.locator('[data-ob-ref-filter]').fill('');
    } finally {
        await acceptDialogs(page);
        await page.goto('/admin/references/team');
        const last = page.locator('#teamTable tbody tr', { hasText: 'Zz test' });
        for (let i = 0; i < 6 && (await last.count()); i++) {
            await last.first().locator('td').first().click();
            await page.locator('#teamTableEdit').getByRole('button', { name: 'Supprimer' }).click({ noWaitAfter: true });
            await page.waitForLoadState('networkidle');
            await page.goto('/admin/references/team');
        }
        await context.close();
    }
});

test('W41 billable elements: added from the modal, edited, found by the search bar and deleted', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    const name = `Zz tarif ${Date.now()}`;
    await page.goto('/clients/billable-elements');
    await page.getByRole('button', { name: /Nouvel élément/ }).click();
    const modal = page.locator('#beCreateModal');
    await modal.locator('[name="EF_NAME"]').fill(name);
    await modal.locator('[name="EF_PRICE"]').fill('12,5');
    await modal.getByRole('button', { name: 'Ajouter' }).click();
    const row = page.locator('#beTable tbody tr', { hasText: name });
    await expect(row).toBeVisible();
    if (await page.locator('#beTable thead').isVisible()) { // the table, not the cards of a narrow screen
        await expect(page.locator('#beTable thead input[type="checkbox"]').first()).toBeVisible();
    }
    try {
        await row.locator('td').nth(2).click();
        await page.locator('#beEditModal [name="EF_PRICE"]').fill('20');
        await page.locator('#beEditModal').getByRole('button', { name: 'Enregistrer' }).click();
        await expect(page.locator('#beTable tbody tr', { hasText: name })).toContainText('20,00');
    } finally {
        await acceptDialogs(page);
        await page.locator('#beTable tbody tr', { hasText: name }).locator('td').nth(2).click();
        await page.locator('#beEditModal').getByRole('button', { name: 'Supprimer' }).click();
        await expect(page.locator('#beTable tbody tr', { hasText: name })).toHaveCount(0);
        await context.close();
    }
});

test('W42 permissions sheet: a click on a cell cycles the right and three clicks restore it', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/admin/permissions?tab=groups');
    const sheet = page.locator('.ob-hab-sheet');
    await expect(sheet.locator('.nav-tabs')).toBeVisible();
    // The « accès interdit » group (-1) is reserved: pick a column that can be edited.
    const cell = () => page.locator('.ob-hab-cell:not([data-col="-1"]):has(select.ob-hab-effect)').last();
    const state = async () => cell().locator('select').inputValue();
    const initial = await state();
    const seen = [initial];
    for (let i = 0; i < 3; i++) {
        await Promise.all([page.waitForLoadState('load'), cell().click()]);
        await page.waitForLoadState('networkidle');
        seen.push(await state());
    }
    expect(new Set(seen).size).toBe(3);
    expect(seen[3]).toBe(initial);
    await context.close();
});

test('W43 bilan annuel: every section can be chosen, the sheet shows its figures and the PDF downloads', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/statistics/annual-report?tab=overview&section=');
    await expect(page.locator('.ob-sheet-kpi').first()).toBeVisible();
    await expect(page.locator('select[name="section"] option', { hasText: 'Toutes les sections' })).toHaveCount(1);
    await expect(page.locator('[data-bilan-chart]').first()).toBeAttached();
    const pdf = await page.request.get('/statistics/annual-report/pdf/activities?section=');
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
    await context.close();
});

test('W44 event options: an option is added to an activity that has no group', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events/960016?tab=options');
    await page.waitForLoadState('networkidle');
    const title = `Zz option ${Date.now()}`;
    await page.locator('[data-desk-pane="options"] button', { hasText: /^\s*Option\s*$/ }).first().click();
    const form = page.locator('form[action$="/operations/events/960016/options"]');
    await form.locator('[name="EO_TITLE"]').fill(title);
    await form.getByRole('button', { name: /Ajouter|Enregistrer|Créer/ }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('body')).not.toContainText('Undefined array key');
    await expect(page.locator('body')).toContainText(title);
    // clean up
    await acceptDialogs(page);
    await page.locator('tr', { hasText: title }).locator('form[data-confirm] button').click();
    await context.close();
});

test('W39 victims on the desk: a row opens the victim sheet inside the window, the form takes the full width with a back button', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events/960008?tab=victims');
    const pane = page.locator('[data-desk-pane="victims"]');
    await expect(pane).toBeVisible();
    const frame = page.frameLocator('[data-desk-pane="victims"] iframe');
    await frame.locator('#victimTable tbody tr[data-href]').first().click();
    await expect(frame.locator('html.ob-embed')).toHaveCount(1);
    await expect(frame.locator('a:has-text("Retour")').first()).toBeVisible();
    await expect(frame.locator('.ob-widget-card-header a:has-text("Retour")')).toBeVisible();
    await expect(frame.locator('button[form="victimDelete"] ~ button[form="victimForm"]')).toBeVisible();
    // No page of its own and no redirect (docs/dev/conventions.md §11): the old address is gone.
    expect((await page.goto('/operations/events/960008/victims'))?.status()).toBe(404);
    await context.close();
});

test('W45 replacement on the desk: « Demander un remplacement » opens the request slip in a modal with its own URL; reloading it opens it again', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/operations/events/960008?tab=replacements');
    const pane = page.locator('[data-desk-pane="replacements"]');
    await expect(pane).toBeVisible();
    await expect(pane.locator('iframe')).toHaveCount(0);
    await pane.getByRole('button', { name: 'Demander un remplacement' }).click();
    const modal = page.locator('#replacementModal');
    await expect(modal.locator('.ob-slip')).toBeVisible();
    expect(new URL(page.url()).searchParams.get('modal')).toBe('add-replacement');
    await page.reload();
    await expect(page.locator('#replacementModal .ob-slip')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#replacementModal')).toBeHidden();
    expect(new URL(page.url()).searchParams.get('modal')).toBeNull();
    await context.close();
});

test('W46 URLs: a bare page with tabs names its first tab', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/admin/monitoring');
    await expect(page).toHaveURL(/\/admin\/monitoring\?tab=logs$/);
    await page.goto('/admin/notifications');
    await expect(page).toHaveURL(/\/admin\/notifications\?tab=settings$/);
    await page.goto('/admin/settings');
    await expect(page).toHaveURL(/\/admin\/settings\?tab=/);
    await context.close();
});
