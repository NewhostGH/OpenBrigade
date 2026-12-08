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

// Postcode → city suggestions (#60, replaces eBrigade's zipcode.php):
// <input data-postal-code data-postal-city="#CityInputId">. Typing a code or a
// city lists the matches of the imported postal codes; picking one fills both.
// Silent when no list has been imported.

const url = document.querySelector('meta[name="postal-codes-url"]')?.content || '/postal-codes';

function attach(codeInput) {
    const cityInput = document.querySelector(codeInput.dataset.postalCity);
    if (!cityInput) return;
    const list = document.createElement('div');
    list.className = 'list-group position-absolute shadow-sm';
    list.style.cssText = 'z-index:1050;max-height:240px;overflow:auto;min-width:260px;';
    list.hidden = true;
    codeInput.parentElement.style.position = 'relative';
    codeInput.parentElement.appendChild(list);
    let timer = null;

    const close = () => { list.hidden = true; list.replaceChildren(); };
    const lookup = async (params) => {
        try {
            const resp = await fetch(`${url}?${new URLSearchParams(params)}`, { headers: { Accept: 'application/json' } });
            const rows = resp.ok ? await resp.json() : [];
            list.replaceChildren(...rows.map((r) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action py-1';
                item.style.fontSize = 'var(--font-size-sm)';
                item.textContent = `${r.code} · ${r.place}${r.region ? ` (${r.region})` : ''}`;
                item.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    codeInput.value = r.code;
                    cityInput.value = r.place;
                    close();
                });
                return item;
            }));
            list.hidden = rows.length === 0;
        } catch {
            close();
        }
    };
    const schedule = (params) => {
        clearTimeout(timer);
        timer = setTimeout(() => lookup(params), 250);
    };
    codeInput.addEventListener('input', () => (codeInput.value.trim().length >= 2 ? schedule({ code: codeInput.value.trim() }) : close()));
    cityInput.addEventListener('input', () => (cityInput.value.trim().length >= 3 && !codeInput.value.trim() ? schedule({ place: cityInput.value.trim() }) : close()));
    [codeInput, cityInput].forEach((el) => el.addEventListener('blur', () => setTimeout(close, 150)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
}

document.querySelectorAll('[data-postal-code]').forEach(attach);
