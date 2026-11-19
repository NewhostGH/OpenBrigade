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

// Organigramme: fold / unfold every card at once. One card folds through ob-objects.js.
function setAll(open) {
    document.querySelectorAll('.ob-org li > ul').forEach((ul) => ul.classList.toggle('ob-folded', !open));
    document.querySelectorAll('.ob-org [data-ob-fold]').forEach((btn) => {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.querySelector('i').className = `fas fa-chevron-${open ? 'up' : 'down'}`;
    });
}

document.getElementById('obOrgExpandAll')?.addEventListener('click', () => setAll(true));
document.getElementById('obOrgCollapseAll')?.addEventListener('click', () => setAll(false));

// Cards the server sent folded show a closed button.
document.querySelectorAll('.ob-org ul.ob-folded').forEach((ul) => {
    const btn = ul.closest('li')?.querySelector(':scope > .ob-index [data-ob-fold]');
    if (!btn) return;
    btn.setAttribute('aria-expanded', 'false');
    btn.querySelector('i').className = 'fas fa-chevron-down';
});
