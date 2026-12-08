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

// Activité ▸ Dimensionnement DPS: recompute on the server while the form changes.
const form = document.querySelector('[data-dps]');
if (form) {
    const box = form.querySelector('[data-dps-result]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const plural = (pattern, n) => {
        // Laravel trans_choice pattern "{1} :count x|[2,*] :count xs"
        const [one, many] = pattern.split('|').map((p) => p.replace(/^\{1\}\s*|^\[2,\*\]\s*/, ''));
        return (n === 1 ? one : many).replace(':count', n);
    };
    let timer;
    const refresh = async () => {
        const data = new FormData(form);
        data.delete('_method');
        const r = await fetch(form.dataset.preview, {
            method: 'POST', body: data, headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
        });
        if (!r.ok) return;
        const res = await r.json();
        box.querySelector('[data-k="RIS"]').textContent = res.RIS.toLocaleString((document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR'), { maximumFractionDigits: 3 });
        ['type', 'first_aiders', 'staff', 'comment'].forEach((k) => { box.querySelector(`[data-k="${k}"]`).textContent = res[k]; });
        const split = box.querySelector('[data-k="split"]');
        const parts = ['sectors', 'posts', 'teams', 'pairs'].filter((k) => res[k] > 0).map((k) => plural(split.dataset[k], res[k]));
        split.textContent = split.textContent.split(':')[0] + ': ' + (parts.join(', ') || '—');
    };
    form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 300); });
}
