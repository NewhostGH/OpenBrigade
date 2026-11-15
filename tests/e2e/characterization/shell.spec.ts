// Shell workflows (UI migration plan §2/§4, phase 2): theme and rail saved on
// the server, menu search, one highlighted entry, groups fading with the role.
import { test, expect, type Browser } from '@playwright/test';
import { personas, stateFile, PASSWORD } from '../support/personas';

const as = async (browser: Browser, login: string) => {
    const context = await browser.newContext({ storageState: stateFile(login) });
    return { context, page: await context.newPage() };
};

test.describe.configure({ mode: 'serial' });

/** Below lg the sidebar is a drawer: open it first. */
async function openMenu(page: import('@playwright/test').Page) {
    const toggler = page.locator('button[data-bs-toggle="offcanvas"][data-bs-target="#obSidebar"]');
    if (await toggler.isVisible()) {
        await toggler.click();
        await expect(page.locator('#obSidebar')).toBeVisible();
    }
}

/** Below lg the user menu sits in the folded navbar panel. */
async function openUserMenu(page: import('@playwright/test').Page) {
    const more = page.locator('button[data-bs-target="#navbarMain"]');
    if ((await more.isVisible()) && (await more.getAttribute('aria-expanded')) !== 'true') {
        await more.click();
        await expect(page.locator('#navbarMain')).toHaveClass(/show/);
    }
    // Open it only when closed: a click on an open menu would fold it.
    const user = page.locator('.ob-user');
    if ((await user.getAttribute('aria-expanded')) !== 'true') await user.click();
}

test('S1 theme: the choice is applied at once and kept after reload', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/dashboard');
    const pick = async (theme: string) => {
        await openUserMenu(page);
        await Promise.all([page.waitForResponse((r) => r.url().includes('/preferences/ui')), page.locator(`[data-theme-choice="${theme}"]`).click()]);
    };
    await pick('nuit');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'nuit');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-theme-pref', 'nuit');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'nuit');
    await pick('transition');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'transition');
    await pick('auto');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-theme-pref', 'auto');
    await context.close();
});

test('S1b phone: the open account menu grows the panel, Déconnexion is on screen without scrolling', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('phone'), 'the folded panel is a phone and tablet state');
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/dashboard');
    await openUserMenu(page);
    const logout = page.locator('.ob-user-menu button[type="submit"]');
    await expect(logout).toBeInViewport();
    const panel = page.locator('#navbarMain');
    expect(await panel.evaluate((el) => el.scrollHeight - el.clientHeight)).toBeLessThanOrEqual(1);
    await page.screenshot({ path: info.outputPath('account-menu.png') });
    await context.close();
});

test('S1b2 phone: the open section and role menu grows the panel instead of floating over it', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('phone'), 'the folded panel is a phone and tablet state');
    const { context, page } = await as(browser, personas.chefCentre);
    await page.goto('/dashboard');
    await page.locator('button[data-bs-target="#navbarMain"]').click();
    await expect(page.locator('#navbarMain')).toHaveClass(/show/);
    await page.locator('[data-ctx-focus="role"]').click();
    const menu = page.locator('.ob-ctx-menu');
    await expect(menu).toBeVisible();
    // Two menus: the role part opens only the roles, the section part switches to the sections.
    await expect(menu.locator('[data-col="role"]')).toBeVisible();
    await expect(menu.locator('[data-col="section"]')).toBeHidden();
    await page.locator('[data-ctx-focus="section"]').click();
    await expect(menu.locator('[data-col="section"]')).toBeVisible();
    await expect(menu.locator('[data-col="role"]')).toBeHidden();
    expect(await menu.evaluate((el) => getComputedStyle(el).position)).toBe('static');
    const panel = await page.locator('#navbarMain').boundingBox();
    const open = await menu.boundingBox();
    expect(open!.y + open!.height).toBeLessThanOrEqual(panel!.y + panel!.height + 1);
    await page.screenshot({ path: info.outputPath('context-menu.png') });
    await context.close();
});

test('S1c account menu: links only, no name block, the theme slider at the bottom', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/dashboard');
    await openUserMenu(page);
    const menu = page.locator('.ob-user-menu');
    await expect(menu.locator('.ob-user-head')).toHaveCount(0);
    await expect(menu.locator('a[href*="/account/authentification"]')).toHaveCount(0);
    await expect(menu.getByRole('link', { name: 'Mon profil' })).toBeVisible();
    await expect(menu.getByRole('link', { name: 'Mes préférences' })).toBeVisible();
    await expect(menu.locator('> li').last().locator('.ob-theme-slider')).toHaveCount(1);
    await context.close();
});

test('S1d Mes préférences: one URL per tab, the old address opens Sécurité', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/account/authentification');
    await expect(page).toHaveURL(/\/preferences\?tab=security/);
    await expect(page.locator('.nav-tabs').first().locator('.nav-link.active')).toContainText('Sécurité');
    await page.locator('.nav-tabs').first().locator('.nav-link', { hasText: 'Apparence' }).click();
    await expect(page).toHaveURL(/tab=appearance/);
    await expect(page.locator('main .ob-theme-slider')).toHaveCount(1);
    // The folded-menu switch applies at once and is saved; put it back after.
    const rail = page.locator('[data-rail-switch]');
    const before = await rail.isChecked();
    await Promise.all([page.waitForResponse((r) => r.url().includes('/preferences/ui')), rail.click()]);
    await expect(page.locator('html')).toHaveAttribute('data-rail', before ? '0' : '1');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-rail', before ? '0' : '1');
    await Promise.all([page.waitForResponse((r) => r.url().includes('/preferences/ui')), page.locator('[data-rail-switch]').click()]);
    await expect(page.locator('html')).toHaveAttribute('data-rail', before ? '1' : '0');
    await context.close();
});

test('S2 rail: the menu folds to icons, groups fly out on hover, it stays folded (desktop)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'the rail is a desktop state');
    const { context, page } = await as(browser, personas.membre);
    await page.goto('/dashboard');
    const toggle = page.locator('#railToggle');
    const set = async () => Promise.all([page.waitForResponse((r) => r.url().includes('/preferences/ui')), toggle.click()]);
    await set();
    await expect(page.locator('html')).toHaveAttribute('data-rail', '1');
    // Polled: on the live screen (headed) the fold is still moving when the attribute is set.
    await expect.poll(async () => (await page.locator('#obSidebar').boundingBox())?.width ?? 999).toBeLessThan(100);
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-rail', '1');
    // Hovering a group icon flies its items out beside the rail, level with the icon.
    const group = page.locator('#obSidebar .ob-navgroup[data-group]').first();
    await group.locator('.ob-side-group').hover();
    const fly = group.locator(':scope > .collapse');
    await expect(fly).toBeVisible();
    await expect(fly.locator('.ob-side-flyhead')).toBeVisible();
    const [rail, out] = [await page.locator('#obSidebar').boundingBox(), await fly.boundingBox()];
    expect(out!.x).toBeGreaterThanOrEqual(rail!.x + rail!.width - 2);
    // The pointer crosses the menu's padding to reach an entry: the panel stays open.
    const from = (await group.locator('.ob-side-group').boundingBox())!;
    const entry = fly.locator('a.nav-link').first();
    const to = (await entry.boundingBox())!;
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.move(to.x + 20, to.y + to.height / 2, { steps: 12 });
    await expect(fly).toBeVisible();
    const href = await entry.getAttribute('href');
    await entry.click();
    await page.waitForURL(href!);
    await page.mouse.move(rail!.x + rail!.width + 600, 600);
    await expect(fly).toBeHidden();
    await set();
    await expect(page.locator('html')).toHaveAttribute('data-rail', '0');
    await context.close();
});

test('S3 menu search: only matching entries stay, Escape brings the menu back', async ({ browser }) => {
    const { context, page } = await as(browser, personas.admin);
    await page.goto('/dashboard');
    await openMenu(page);
    const visible = () => page.locator('#obSidebar .ob-side-item:visible');
    const before = await visible().count();
    await page.fill('#sidebarSearch', 'trombino');
    await expect(visible()).toHaveCount(1);
    await expect(visible().first()).toContainText('Trombinoscope');
    await page.fill('#sidebarSearch', 'zzzz');
    await expect(page.locator('#obSidebar .ob-side-empty')).toBeVisible();
    await page.locator('#sidebarSearch').press('Escape');
    await expect(visible()).toHaveCount(before);
    await context.close();
});

test('S4 one highlighted entry: related pages light up one menu item', async ({ browser }) => {
    const { context, page } = await as(browser, personas.chefCentre);
    for (const [url, key] of [['/duty/roster', 'duty.board'], ['/duty/today', 'duty.today'], ['/personnel', 'personnel.list']] as const) {
        await page.goto(url);
        await expect(page.locator('#obSidebar [data-nav-key].active')).toHaveCount(1);
        await expect(page.locator('#obSidebar [data-nav-key].active')).toHaveAttribute('data-nav-key', key);
    }
    await context.close();
});

test('S5 role switch: the groups the role never uses fade, then come back', async ({ browser }) => {
    const { context, page } = await as(browser, personas.formateur);
    await page.goto('/dashboard');
    await expect(page.locator('#obSidebar .ob-navgroup.ob-dim')).toHaveCount(0);
    const trainer = await page.locator('a.ob-pick[data-ctx="role"]', { hasText: 'Formateur' }).first().getAttribute('href');
    expect(trainer).toBeTruthy();
    await page.goto(trainer!);
    await page.goto('/dashboard');
    expect(await page.locator('#obSidebar .ob-navgroup.ob-dim').count()).toBeGreaterThan(0);
    await page.goto('/context/role?r=all');
    await page.goto('/dashboard');
    await expect(page.locator('#obSidebar .ob-navgroup.ob-dim')).toHaveCount(0);
    await context.close();
});

test('S6 windows: open from the menu, reduce to the dock, restore, keep after reload, at most four', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    const { context, page } = await as(browser, personas.admin);
    await page.goto('/dashboard');
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await page.reload();
    const openFromMenu = async (key: string) => {
        const item = page.locator('#obSidebar .ob-side-item', { has: page.locator(`a[data-nav-key="${key}"]`) });
        const group = item.locator('xpath=ancestor::div[contains(@class,"ob-navgroup")]').locator('[data-bs-toggle="collapse"]');
        if (!(await item.isVisible())) await group.click();
        await item.hover();
        await item.locator('.ob-side-open').click();
    };
    await openFromMenu('personnel.list');
    const win = page.locator('.ob-win').first();
    await expect(win).toBeVisible();
    const frame = page.frameLocator('.ob-win iframe').first();
    await expect(frame.locator('html.ob-embed')).toHaveCount(1);
    await expect(frame.locator('.ob-navbar')).toHaveCount(0);
    await expect(page).toHaveURL(/\/dashboard/); // you stay where you are

    // A link followed inside the window stays in the window.
    await frame.locator('a[href*="/personnel/"]').first().click();
    await expect.poll(async () => page.locator('.ob-win iframe').first().evaluate((f) => (f as HTMLIFrameElement).contentWindow?.location.search ?? '')).toContain('embed=1');

    await win.locator('[data-win-min]').click();
    await expect(win).toBeHidden();
    await expect(page.locator('#winDock .ob-dock-win')).toHaveCount(1);
    await page.keyboard.press('Alt+1');
    await expect(win).toBeVisible();

    await page.reload();
    await expect(page.locator('.ob-win')).toHaveCount(1);

    for (const key of ['logistics.vehicles', 'docs.library', 'personnel.photos']) await openFromMenu(key);
    await expect(page.locator('.ob-win')).toHaveCount(4);
    await openFromMenu('planning.calendar');
    await expect(page.locator('.ob-win')).toHaveCount(4);
    await expect(page.locator('#obToasts .toast')).toBeVisible();

    while ((await page.locator('.ob-win').count()) > 0) {
        const before = await page.locator('.ob-win').count();
        await page.locator('.ob-win:visible [data-win-close]').last().click();
        await expect(page.locator('.ob-win')).toHaveCount(before - 1);
    }
    await expect(page.locator('.ob-win')).toHaveCount(0);
    await context.close();
});

// Windows U19-U23 (UI plan §4): desktop only. A test puts windows on the desk by writing the
// per-tab state the shell keeps (sessionStorage `ob-wins-v1`), then reloads.
const putWindows = async (page: import('@playwright/test').Page, hrefs: string[]) => {
    await page.goto('/dashboard');
    await page.evaluate((list) => sessionStorage.setItem('ob-wins-v1', JSON.stringify(list.map((href, i) => (
        { id: `t${i}`, href, title: href, icon: 'file-alt', w: 600, h: 620, x: 760 - i * 40, y: 16 + i * 40 }
    )))), hrefs);
    await page.reload();
    await expect(page.locator('.ob-win')).toHaveCount(hrefs.length);
};
const savedWindows = (page: import('@playwright/test').Page) => page.evaluate(() => (JSON.parse(sessionStorage.getItem('ob-wins-v1') ?? '[]') as { href: string }[]).map((w) => w.href));
const framePath = (page: import('@playwright/test').Page) => page.locator('.ob-win iframe').first().evaluate((f) => {
    const l = (f as HTMLIFrameElement).contentWindow!.location;
    return l.pathname + l.search;
});

test('S6b windows: detach the page from its breadcrumb row; a page already in a window comes forward (U21)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    const { context, page } = await as(browser, personas.admin);
    await page.goto('/dashboard');
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await page.goto('/personnel');
    await page.locator('.ob-detach').click();
    await expect(page.locator('.ob-win')).toHaveCount(1);
    await expect(page).not.toHaveURL(/\/personnel$/); // the main page went back, the list lives in its window
    expect(await savedWindows(page)).toEqual(['/personnel']);

    const open = (key: string) => page.locator(`#obSidebar .ob-side-item:has(a[data-nav-key="${key}"]) .ob-side-open`).evaluate((b) => (b as HTMLButtonElement).click());
    await open('logistics.vehicles');
    await expect(page.locator('.ob-win')).toHaveCount(2);
    expect((await savedWindows(page)).at(-1)).toBe('/vehicles');
    // Asked again, the personnel window is not opened twice: it comes to the front.
    await open('personnel.list');
    await expect(page.locator('.ob-win')).toHaveCount(2);
    expect((await savedWindows(page)).at(-1)).toBe('/personnel');
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await context.close();
});

test('S6c windows: a form fails, then saves and redirects, all inside the window; a download leaves it (U19)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    const { context, page } = await as(browser, personas.chefCentre);
    await putWindows(page, ['/personnel/9005/edit']);
    const frame = page.frameLocator('.ob-win iframe').first();
    const name = frame.locator('input[name="P_NOM"]');
    const original = await name.inputValue();
    expect(original).not.toBe('');
    const submit = async (value: string) => {
        await name.evaluate((i, v) => {
            (i as HTMLInputElement).required = false;
            (i as HTMLInputElement).value = v;
            i.dispatchEvent(new Event('input', { bubbles: true }));
        }, value);
        await frame.locator('#editForm button[type="submit"]').first().click();
    };
    // Validation error: the form comes back in the window, still without the shell.
    await submit('');
    await expect(frame.locator('.ob-form-errors, .ob-form-errors-inline, .invalid-feedback').first()).toBeVisible();
    await expect(frame.locator('html.ob-embed')).toHaveCount(1);
    await expect(page).toHaveURL(/\/dashboard/);
    // Saved: the redirect to the profile stays in the window.
    await submit(original);
    await expect.poll(() => framePath(page)).toMatch(/^\/personnel\/9005\?.*embed=1/);
    await expect(frame.locator('.ob-navbar')).toHaveCount(0);
    await expect(frame.getByText('Fiche personnel mise à jour.')).toBeVisible();

    // A download started in a window reaches the visitor.
    await putWindows(page, ['/personnel']);
    const [file] = await Promise.all([
        page.waitForEvent('download'),
        page.frameLocator('.ob-win iframe').first().locator('.ob-ls-out-tab[href*="csv"]').first().evaluate((a) => (a as HTMLAnchorElement).click()),
    ]);
    expect(file.suggestedFilename()).toMatch(/\.csv$/);
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await context.close();
});

test('S6d windows: the session ends, the login takes the whole tab, the windows are back after it (U20)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    test.setTimeout(180_000);
    const { context, page } = await as(browser, personas.auditeur);
    await putWindows(page, ['/news']);
    await context.clearCookies(); // this tab only: the saved login of the persona is untouched
    await page.locator('.ob-win iframe').first().evaluate((f) => (f as HTMLIFrameElement).contentWindow!.location.reload());
    await expect(page).toHaveURL(/\/login/);
    await expect(page.locator('.ob-win')).toHaveCount(0);
    // Logging in again (the limiter may ask to wait) brings the desk back with its window.
    for (let i = 0; i < 3; i++) {
        await page.fill('input[name="login"]', personas.auditeur);
        await page.fill('input[name="password"]', PASSWORD);
        const [response] = await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/login') && r.request().method() === 'POST'),
            page.click('button[type="submit"]'),
        ]);
        if (response.status() !== 429) break;
        await page.waitForTimeout(61_000);
        await page.goto('/login');
    }
    await expect(page).not.toHaveURL(/\/login/);
    await expect(page.locator('.ob-win')).toHaveCount(1);
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await context.close();
});

test('S6e windows: hidden on a narrow screen and back when it widens; Nuit reaches open windows (U22)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    const { context, page } = await as(browser, personas.membre);
    await putWindows(page, ['/news']);
    const size = page.viewportSize()!;
    await page.setViewportSize({ width: 900, height: size.height });
    await expect(page.locator('.ob-win').first()).toBeHidden();
    await page.setViewportSize(size);
    await expect(page.locator('.ob-win').first()).toBeVisible();

    const frame = page.frameLocator('.ob-win iframe').first();
    const pick = async (theme: string) => {
        await openUserMenu(page);
        await Promise.all([page.waitForResponse((r) => r.url().includes('/preferences/ui')), page.locator(`[data-theme-choice="${theme}"]`).click()]);
    };
    await pick('nuit');
    await expect(frame.locator('html')).toHaveAttribute('data-theme', 'nuit');
    await pick('transition');
    await expect(frame.locator('html')).toHaveAttribute('data-theme', 'transition');
    await pick('auto');
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await context.close();
});

test('S6f windows: a page the member may not see shows its 403 inside the window, not the shell (U23)', async ({ browser }, info) => {
    test.skip(!info.project.name.endsWith('desktop'), 'windows are a desktop feature');
    const { context, page } = await as(browser, personas.membre);
    await putWindows(page, ['/admin/settings']);
    const frame = page.frameLocator('.ob-win iframe').first();
    await expect(frame.locator('.ob-error-code')).toHaveText('403');
    await expect(frame.locator('html.ob-embed')).toHaveCount(1);
    await expect(frame.locator('.ob-navbar')).toHaveCount(0);
    await expect(page).toHaveURL(/\/dashboard/);
    await page.evaluate(() => sessionStorage.removeItem('ob-wins-v1'));
    await context.close();
});

test('S7 framing: pages say only OpenBrigade may frame them', async ({ browser }) => {
    const { context, page } = await as(browser, personas.membre);
    const response = await page.goto('/dashboard');
    const csp = response?.headers()['content-security-policy'] ?? '';
    expect(csp).toContain("frame-ancestors 'self'");
    expect(response?.headers()['x-frame-options']).toBe('SAMEORIGIN');
    await context.close();
});

test('S8 gallery: every component and object renders without errors or overflow', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    const response = await page.goto('/dev/gallery');
    expect(response?.status()).toBe(200);
    for (const sel of ['.ob-sheet, .ob-commandbar-wrap', '.ob-stamp', '.ob-flap', '.ob-gauge', '.ob-wallcal', '.ob-board', '.ob-cork', '.ob-logbook', '.ob-folder', '.ob-dossier-cover', '.ob-wallmap .leaflet-container', '.ob-cab-steel', '.ob-rdossier', '.ob-rocker', '.ob-keyboard .ob-key', '.ob-plate']) {
        await expect(page.locator(sel).first()).toBeVisible();
    }
    await page.getByRole('button', { name: 'Changer les chiffres' }).click();
    await expect(page.locator('#galleryFlap')).toHaveAttribute('data-value', '1301');
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(1);
    // Wall map: four points, one of them a figurine; the sample document is drawn on two sheets.
    await expect(page.locator('.leaflet-marker-pane .ob-mappin')).toHaveCount(4);
    await expect(page.locator('.leaflet-marker-pane .ob-figurine')).toHaveCount(1);
    const [pdf] = await Promise.all([page.waitForEvent('download'), page.locator('[data-gallery-document]').click()]);
    expect(pdf.suggestedFilename()).toBe('galerie-document.pdf');
    await pdf.saveAs(`storage/e2e/gallery-document-${info.project.name}.pdf`);
    await page.screenshot({ path: `storage/e2e/gallery-${info.project.name}.png`, fullPage: true });
    expect(errors).toEqual([]);
    await context.close();
});

test('S8c tactical map: bases, names and icons toggles, feature data on click, next source abroad, tiles through the proxy', async ({ browser }, info) => {
    test.setTimeout(180000); // a cold map cache fetches every tile upstream once
    const { context, page } = await as(browser, personas.superadmin);
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await page.goto('/dev/gallery');
    const outside: string[] = [];
    page.on('request', (r) => { const u = new URL(r.url()); if (u.origin !== new URL(page.url()).origin && !u.protocol.startsWith('blob') && !u.protocol.startsWith('data')) outside.push(u.host); });
    const map = page.locator('#galleryTacmap');
    await map.scrollIntoViewIfNeeded();
    await expect(map.locator('canvas.maplibregl-canvas')).toBeVisible();
    type Tac = HTMLElement & { obTacmap: { base: string; sources: Record<string, string>; map: { loaded(): boolean; areTilesLoaded(): boolean; getPitch(): number; jumpTo(o: object): void; getStyle(): { layers: { id: string; type: string; layout?: Record<string, unknown> }[] }; getPaintProperty(id: string, p: string): unknown } } };
    const idle = () => expect.poll(() => map.evaluate((el) => (el as Tac).obTacmap.map.loaded() && (el as Tac).obTacmap.map.areTilesLoaded()), { timeout: 45000 }).toBe(true);
    await idle();
    expect(await map.evaluate((el) => (el as Tac).obTacmap.sources.plan)).toBe('Plan IGN');
    await map.screenshot({ path: `storage/e2e/tacmap-plan-${info.project.name}.png` });

    // Names off: every symbol layer with a text has a zero text opacity; back on afterwards.
    await page.locator('[data-tacmap-toggle="labels"]').click();
    await expect(page.locator('[data-tacmap-toggle="labels"]')).toHaveAttribute('aria-pressed', 'false');
    expect(await map.evaluate((el) => { const m = (el as Tac).obTacmap.map; return m.getStyle().layers.filter((l) => l.type === 'symbol' && l.layout?.['text-field'] !== undefined).every((l) => m.getPaintProperty(l.id, 'text-opacity') === 0); })).toBe(true);
    await page.locator('[data-tacmap-toggle="labels"]').click();

    // Click in the middle: a popup with the IGN data of what is there.
    await map.click();
    const card = page.locator('.ob-tacmap-popup');
    await expect(card).toContainText('Source : Plan IGN');
    await expect(card.locator('.ob-tacmap-data-title')).not.toBeEmpty();
    await expect(card.locator('.ob-tacmap-coords')).toContainText(/44\.9\d{4}, 4\.8\d{4}/);
    await expect(card.locator('.ob-tacmap-raw')).not.toHaveAttribute('open');
    await card.screenshot({ path: `storage/e2e/tacmap-popup-${info.project.name}.png` });
    // Night theme: the popup follows it (dark card, light text), not MapLibre's white.
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'nuit'));
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'nuit');
    // The theme change fades colours in: wait for the final ones.
    const content = page.locator('.ob-tacmap-popup .maplibregl-popup-content');
    await expect.poll(() => content.evaluate((el) => getComputedStyle(el).backgroundColor)).toBe('rgb(40, 44, 53)');
    await expect.poll(() => content.evaluate((el) => getComputedStyle(el).color)).toBe('rgb(230, 232, 238)');
    await page.locator('.ob-tacmap-popup').screenshot({ path: `storage/e2e/tacmap-popup-nuit-${info.project.name}.png` });
    await page.emulateMedia({ colorScheme: 'light' });
    await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'transition'));
    await page.keyboard.press('Escape');

    await page.locator('.ob-tacmap-base-satellite').click();
    expect(await map.evaluate((el) => (el as Tac).obTacmap.base)).toBe('satellite');
    await page.locator('.ob-tacmap-base-relief').click();
    await expect.poll(() => map.evaluate((el) => (el as Tac).obTacmap.map.getPitch()), { timeout: 15000 }).toBeGreaterThan(30);
    await idle();
    await map.screenshot({ path: `storage/e2e/tacmap-relief-${info.project.name}.png` });

    // Abroad (Berlin): the next sources take over, names stay on the imagery.
    await map.evaluate((el) => (el as Tac).obTacmap.map.jumpTo({ center: [13.405, 52.52], zoom: 16 }));
    await expect.poll(() => map.evaluate((el) => (el as Tac).obTacmap.sources.plan)).toBe('OpenFreeMap Liberty');
    expect(await map.evaluate((el) => (el as Tac).obTacmap.sources.satellite)).toBe('Sentinel-2 cloudless (EOX)');
    await idle();
    expect(await map.evaluate((el) => (el as Tac).obTacmap.map.getStyle().layers.some((l) => l.type === 'symbol'))).toBe(true);
    await map.screenshot({ path: `storage/e2e/tacmap-abroad-${info.project.name}.png` });
    // Every map request went through the server's proxy.
    expect([...new Set(outside)]).toEqual([]);
    expect(errors).toEqual([]);
    await context.close();
});

test('S8d map sources: Localisation lists main and fallback sources per map type', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/admin/settings');
    await page.locator('#tab-6-btn').click();
    const plan = page.locator('[data-map-type="plan"]');
    await expect(page.getByRole('heading', { name: 'Fonds de carte' })).toBeVisible();
    await expect(plan.locator('[data-map-source]').first()).toContainText('Principale');
    await expect(plan.locator('[data-map-source]').nth(1)).toContainText('Secours 1');
    await expect(page.locator('[data-map-type="buildings"] [data-map-source]')).toHaveCount(2);
    await page.locator('#tab-6').screenshot({ path: `storage/e2e/map-sources-${info.project.name}.png` });
    await plan.locator('[data-map-source]').first().getByRole('button', { name: /^Modifier/ }).click();
    await expect(plan.locator('[data-map-form]').nth(1)).toBeVisible();
    await page.locator('.ob-map-sources').screenshot({ path: `storage/e2e/map-sources-edit-${info.project.name}.png` });
    await context.close();
});

test('S8b message box: alert, confirm and prompt are the app\'s own dialog; a switch is a real checkbox', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/dev/gallery');
    const box = page.locator('dialog.ob-dialog[open]');
    await page.locator('[data-gallery-dialog="alert"]').click();
    await expect(box.locator('[data-dialog-cancel]')).toBeHidden();
    await box.locator('[data-dialog-ok]').click();
    await expect(box).toHaveCount(0);

    const confirm = page.locator('[data-gallery-dialog="confirm"]');
    await confirm.click();
    await expect(box.locator('[data-dialog-ok]')).toHaveClass(/btn-danger/);
    await page.keyboard.press('Escape');
    await expect(confirm).toHaveAttribute('data-answer', 'no');
    await confirm.click();
    await box.locator('[data-dialog-ok]').click();
    await expect(confirm).toHaveAttribute('data-answer', 'yes');

    const prompt = page.locator('[data-gallery-dialog="prompt"]');
    await prompt.click();
    await box.locator('[data-dialog-input]').fill('PMA');
    await page.keyboard.press('Enter');
    await expect(prompt).toHaveAttribute('data-answer', 'PMA');

    const sw = page.locator('input[name="gallery_switch_off"]');
    await expect(sw).not.toBeChecked();
    await page.locator('label[for="' + (await sw.getAttribute('id')) + '"]').click();
    await expect(sw).toBeChecked();
    await context.close();
});

test('S9 list search: criteria cards, saved search marker, delete', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.superadmin);
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await page.goto('/dev/gallery');
    const ls = page.locator('[data-ob-ls="gallery"]');
    await ls.getByRole('button', { name: 'Ajouter un critère' }).click();
    await ls.getByRole('button', { name: 'Ajouter un critère' }).click();
    await ls.locator('[data-ob-ls-card]').nth(1).getByLabel('Champ').selectOption('state');
    await ls.screenshot({ path: `storage/e2e/list-search-${info.project.name}.png` });
    await ls.locator('[data-ob-ls-card]').nth(1).getByRole('button', { name: 'Retirer ce critère' }).click();
    const card = ls.locator('[data-ob-ls-card]').first();
    await card.getByLabel('Champ').selectOption('since');
    await expect(card.locator('input[type="date"]')).toBeVisible();
    await card.getByLabel('Condition').selectOption('after');
    await card.getByLabel('Valeur').fill('2026-01-01');
    await ls.getByRole('button', { name: 'Rechercher' }).click();
    await expect(page).toHaveURL(/c%5B0%5D%5Bf%5D=since/);
    await expect(ls.locator('[data-ob-ls-card]')).toHaveCount(1);
    await expect(ls.getByRole('link', { name: 'Exporter en XLS (Excel)', includeHidden: true }).first())
        .toHaveAttribute('href', /export=xls&(cs=1&)?c%5B0%5D.*%5Bf%5D=since/);

    const name = `e2e-S9-${Date.now()}`;
    await ls.getByRole('button', { name: /Recherches enregistrées/ }).click();
    const panel = ls.getByRole('complementary', { name: 'Recherches enregistrées' });
    await expect(panel).toBeVisible();
    await panel.getByRole('button', { name: 'Enregistrer la recherche actuelle' }).click();
    await panel.getByLabel('Nom').fill(name);
    await panel.getByRole('button', { name: 'Enregistrer', exact: true }).click();

    await page.goto('/dev/gallery');
    await ls.getByRole('button', { name: /Recherches enregistrées/ }).click();
    await panel.getByRole('button', { name: `Ouvrir la liste avec « ${name} »` }).click();
    await ls.getByRole('button', { name: /Recherches enregistrées/ }).click();
    await expect(panel.getByRole('button', { name: `Ouvrir la liste avec « ${name} »` })).toHaveAttribute('aria-pressed', 'true');
    await ls.screenshot({ path: `storage/e2e/list-search-panel-${info.project.name}.png` });
    await panel.getByRole('link', { name }).click();
    await expect(page).toHaveURL(/c%5B0%5D%5Bo%5D=after/);
    await expect(panel).toBeHidden();

    await ls.getByRole('button', { name: /Recherches enregistrées/ }).click();
    await panel.getByRole('button', { name: `Supprimer « ${name} »` }).click();
    await ls.getByRole('button', { name: /Recherches enregistrées/ }).click();
    await expect(panel.getByRole('link', { name })).toHaveCount(0);
    expect(errors).toEqual([]);
    await context.close();
});

test('S9b Véhicules on the list search: a criterion narrows the list, exports follow it', async ({ browser }, info) => {
    const { context, page } = await as(browser, personas.logisticien);
    await page.goto('/vehicles');
    const ls = page.locator('[data-ob-ls="vehicle"]');
    const colBtn = ls.getByRole('button', { name: /^Colonnes \d/ });
    await colBtn.click();
    await expect(colBtn).toHaveAttribute('aria-expanded', 'true');
    await expect(ls.locator('.ob-ls-cols-panel')).toBeVisible();
    await page.screenshot({ path: `storage/e2e/list-search-columns-${info.project.name}.png` });
    await page.keyboard.press('Escape');
    await expect(ls.locator('.ob-ls-cols-panel')).toBeHidden();
    await ls.getByRole('button', { name: 'Ajouter un critère' }).click();
    const card = ls.locator('[data-ob-ls-card]').first();
    await card.getByLabel('Champ').selectOption('indicatif');
    await card.getByLabel('Condition').selectOption('contains');
    await card.getByLabel('Valeur').fill('zz-aucun-vehicule');
    await ls.getByRole('button', { name: 'Rechercher' }).click();
    await expect(page).toHaveURL(/c%5B0%5D%5Bf%5D=indicatif/);
    await expect(page.locator('#vehiculeTable tbody a[href*="/vehicles/"]')).toHaveCount(0);
    await expect(ls.getByRole('link', { name: 'Exporter en CSV', includeHidden: true }).first())
        .toHaveAttribute('href', /vehicles\/export\/csv\?(cs=1&)?c%5B0%5D/);
    // D4.1: the PDF tab prints the same search with the server PDF engine.
    const pdfLink = ls.getByRole('link', { name: 'Exporter en PDF', includeHidden: true }).first();
    await expect(pdfLink).toHaveAttribute('href', /vehicles\/export\/pdf\?(cs=1&)?c%5B0%5D/);
    const pdf = await page.request.get((await pdfLink.getAttribute('href'))!);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
    // Narrow page: the tabs fold into one « Exporter » dropdown (D4.1 follow-up).
    const menu = ls.locator('.ob-ls-out-menu');
    if (info.project.metadata.size === 'desktop') {
        await expect(menu).toBeHidden();
    } else if (info.project.metadata.size === 'phone') {
        await expect(ls.locator('.ob-ls-out')).toBeHidden();
        await menu.locator('summary').click();
        await expect(menu.getByRole('link', { name: /PDF/ })).toBeVisible();
    }
    await context.close();
});

// D2.4: every list on the list search shows its slip and « Colonnes » panel;
// a search keeps the page params (the dues period…) in the URL.
const searchLists: [string, string, string, string?][] = [
    ['/equipment', 'equipment', personas.logisticien],
    ['/consumables', 'consumable', personas.logisticien],
    ['/personnel', 'personnel', personas.chefCentre],
    ['/qualifications', 'qualification', personas.chefCentre],
    ['/events', 'event', personas.chefCentre],
    ['/replacements', 'replacement', personas.chefCentre],
    ['/unavailability', 'unavailability', personas.salarie],
    ['/companies', 'company', personas.superadmin],
    ['/documents', 'document', personas.superadmin],
    ['/admin/references/document-type', 'document_type', personas.superadmin],
    ['/dues?year=2026', 'dues', personas.superadmin, 'year=2026'],
    ['/duty/monthly', 'on_call', personas.chefCentre],
    ['/communication/sms-history', 'sms_history', personas.superadmin],
    ['/admin/monitoring', 'monitoring_log', personas.superadmin],
];

test('S9c the lists on the list search: slip, columns panel, toggles kept by a search', async ({ browser }) => {
    for (const [url, key, login, kept] of searchLists) {
        const { context, page } = await as(browser, login);
        const errors: string[] = [];
        page.on('pageerror', (e) => errors.push(`${url}: ${e.message}`));
        await page.goto(url);
        const ls = page.locator(`[data-ob-ls="${key}"]`);
        await expect(ls, url).toBeVisible();
        // The library draws its documents as sheets in drawers: no « Colonnes » tab there.
        if (key !== 'document') {
            await ls.getByRole('button', { name: /^Colonnes \d/ }).click();
            await expect(ls.locator('.ob-ls-cols-panel'), url).toBeVisible();
            await page.keyboard.press('Escape');
            await expect(ls.locator('.ob-ls-cols-panel'), url).toBeHidden();
        }
        await ls.getByRole('button', { name: 'Ajouter un critère' }).click();
        const card = ls.locator('[data-ob-ls-card]').first();
        const field = card.getByLabel('Champ');
        await field.selectOption({ index: 0 });
        await card.getByLabel('Condition').selectOption({ index: 0 });
        const value = card.getByLabel('Valeur');
        if (await value.evaluate((el) => el.tagName === 'SELECT')) {
            await value.selectOption({ index: 0 });
        } else {
            const type = await value.getAttribute('type');
            await value.fill(type === 'date' ? '2026-01-01' : type === 'number' ? '1' : 'zz');
        }
        await ls.getByRole('button', { name: 'Rechercher' }).click();
        await expect(page, url).toHaveURL(/c%5B0%5D%5Bf%5D=/);
        if (kept) {
            await expect(page, url).toHaveURL(new RegExp(kept));
        }
        // D4.1: lists with a PDF export serve a real PDF for the searched list.
        const pdfLink = ls.getByRole('link', { name: 'Exporter en PDF', includeHidden: true }).first();
        if (await pdfLink.count()) {
            const pdf = await page.request.get((await pdfLink.getAttribute('href'))!);
            expect(pdf.status(), url).toBe(200);
            expect((await pdf.body()).subarray(0, 5).toString(), url).toBe('%PDF-');
        }
        await context.close();
        expect(errors).toEqual([]);
    }
});

test('Bilan financier carries Facturation and Notes de frais as tabs; the Rapports page has none', async ({ browser }) => {
    const { context, page } = await as(browser, personas.superadmin);
    await page.goto('/statistics/financial-report');
    const tabs = page.locator('.nav-tabs').first().locator('.nav-link');
    await expect(tabs).toHaveText([/Bilan financier/, /Facturation/, /Notes de frais/]);
    await tabs.filter({ hasText: 'Facturation' }).click();
    await expect(page).toHaveURL(/\/statistics\/financial-report\/billing/);
    await page.locator('.nav-tabs').first().locator('.nav-link', { hasText: 'Notes de frais' }).click();
    await expect(page).toHaveURL(/\/statistics\/financial-report\/expenses/);
    // The menu keeps Bilan financier lit on all three.
    await expect(page.locator('#obSidebar .active, #obSidebar [aria-current]').first()).toBeAttached();
    await page.goto('/statistics/reports');
    await expect(page.locator('.nav-tabs').first()).toHaveCount(0);
    await context.close();
});
