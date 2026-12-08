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

// One screenshot per screen, whatever spec takes it. A shot is claimed by creating its meta file
// exclusively (flag wx), so parallel workers never capture the same screen twice, and a crawl
// skips every URL the page gate already captured.
// Output: storage/e2e/shots/<project>/<slug>.png + <slug>.json, read by the review site builder.
import * as fs from 'node:fs';
import type { Locator, Page } from '@playwright/test';

export type ShotKind = 'page' | 'tab' | 'form' | 'modal' | 'widget' | 'nav';
export type ShotMeta = {
    slug: string;
    url: string;
    persona: string;
    kind: ShotKind;
    parent?: string;
    component?: string;
    label?: string;
};

export const slugOf = (path: string) => path.replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '').toLowerCase() || 'root';
const dirOf = (project: string) => `storage/e2e/shots/${project}`;

/**
 * The screen the browser is on, as path + query. A screen is named by where it lands, not by the URL
 * asked for: /admin/maintenance redirects to /admin/maintenance?tab=general, one screen, one shot.
 */
export const landedPath = (page: Page) => {
    const u = new URL(page.url());
    return u.pathname + u.search;
};

/** True when a crawl already visited this URL (any persona). Claims it otherwise. */
export function claimUrl(project: string, url: string): boolean {
    const dir = `${dirOf(project)}/_urls`;
    fs.mkdirSync(dir, { recursive: true });
    try {
        fs.closeSync(fs.openSync(`${dir}/${slugOf(url)}`, 'wx'));
        return true;
    } catch {
        return false;
    }
}

export const hasShot = (project: string, slug: string) => fs.existsSync(`${dirOf(project)}/${slug}.json`);

/** Captures `target` (the page, or one element) unless the slug is taken; `force` overwrites (page gate). */
export async function capture(page: Page, project: string, meta: ShotMeta, opts: { target?: Locator; fullPage?: boolean; force?: boolean } = {}): Promise<boolean> {
    // A session that ended shows the login page: that is not the screen asked for.
    if (new URL(page.url()).pathname.startsWith('/login')) return false;
    const dir = dirOf(project);
    fs.mkdirSync(dir, { recursive: true });
    const file = `${dir}/${meta.slug}.json`;
    try {
        fs.writeFileSync(file, JSON.stringify(meta), { flag: opts.force ? 'w' : 'wx' });
    } catch {
        return false;
    }
    const path = `${dir}/${meta.slug}.png`;
    if (opts.target) await opts.target.screenshot({ path, timeout: 8000, animations: 'disabled' }).catch(() => {});
    else await page.screenshot({ path, fullPage: opts.fullPage ?? true, timeout: 15000, animations: 'disabled' }).catch(() => {});
    return true;
}
