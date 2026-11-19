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

// Bulk competence entry: only the rows the user touched are submitted, so a
// large section stays under PHP's max_input_vars.
document.querySelectorAll('[data-qualif-bulk]').forEach((form) => {
    form.addEventListener('change', (e) => {
        const row = e.target.closest('[data-row]');
        if (row) {
            row.querySelector('[data-changed]').disabled = false;
            row.classList.add('table-warning');
        }
    });
    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-row]').forEach((row) => {
            if (row.querySelector('[data-changed]').disabled) {
                row.querySelectorAll('input').forEach((i) => { i.disabled = true; });
            }
        });
    });
});
