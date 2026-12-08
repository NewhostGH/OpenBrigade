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

/*
 * Submit feedback: when a POST form really submits (not cancelled by
 * data-confirm or a page's own AJAX handler), its submit button shows a
 * spinner and is disabled, which also blocks double submits.
 *
 * Opt out per form with `data-ob-no-busy`. Forms opening in another window
 * (target) and GET forms (filters, exports) are skipped.
 */
const RELEASE_AFTER_MS = 8000; // a download response never navigates away

function release(button) {
    button.classList.remove('ob-is-busy');
    button.removeAttribute('aria-busy');
    button.disabled = false;
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    if (form.target || 'obNoBusy' in form.dataset) return;

    const button = e.submitter ?? form.querySelector('[type="submit"]');
    if (!button) return;

    // After dispatch: every handler has had its say on defaultPrevented, and
    // the submitter's name/value is already in the submitted data.
    setTimeout(() => {
        if (e.defaultPrevented) return;
        button.classList.add('ob-is-busy');
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
        setTimeout(() => release(button), RELEASE_AFTER_MS);
    }, 0);
});

// Back/forward cache: never restore a page with a stuck button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.ob-is-busy').forEach(release);
});
