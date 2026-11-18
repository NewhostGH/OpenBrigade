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
