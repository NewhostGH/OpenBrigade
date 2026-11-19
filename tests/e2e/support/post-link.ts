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

import type { Page } from '@playwright/test';

/**
 * Follows a state-changing link (a[data-ob-post], js/ob-post-link.js) the way the page does: a POST
 * with the CSRF token of the current page, its query string as the fields.
 */
export async function postLink(page: Page, href: string): Promise<void> {
    if (!page.url().startsWith('http')) await page.goto('/dashboard');
    await page.evaluate(async (h) => {
        const url = new URL(h, location.href);
        const body = new URLSearchParams(url.searchParams);
        body.set('_token', document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '');
        await fetch(url.origin + url.pathname, { method: 'POST', body, redirect: 'manual' });
    }, href);
}
