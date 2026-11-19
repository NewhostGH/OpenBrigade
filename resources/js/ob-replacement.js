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

// Replacement request slip (replacement/_slip.blade.php): each choice of boxes 1-3 reloads the
// candidates. On its page the GET form is sent; in a modal ([data-replacement-modal], activity desk)
// the slip is fetched again and swapped in place, so the page under the modal stays put.
document.addEventListener('change', async (e) => {
    const select = e.target.closest?.('[data-replacement-reload]');
    if (!select) return;
    const form = select.form;
    const box = form.closest('[data-replacement-modal]');
    if (!box) {
        form.submit();
        return;
    }
    const url = new URL(form.action, location.href);
    new FormData(form).forEach((v, k) => url.searchParams.set(k, String(v)));
    try {
        const res = await fetch(url, { headers: { Accept: 'text/html' } });
        if (!res.ok) throw new Error(String(res.status));
        box.innerHTML = await res.text();
    } catch {
        form.submit();
    }
});

// The desk's modal loads the slip when it opens (data-replacement-src), once.
document.addEventListener('show.bs.modal', async (e) => {
    const box = e.target.querySelector?.('[data-replacement-modal][data-replacement-src]');
    if (!box || box.dataset.loaded) return;
    box.dataset.loaded = '1';
    try {
        box.innerHTML = await (await fetch(box.dataset.replacementSrc, { headers: { Accept: 'text/html' } })).text();
    } catch {
        delete box.dataset.loaded;
    }
});
