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

// Pinned shortcuts (siglets): pin from the sidebar thumbtack, unpin from the
// sidebar or the navbar ×. Pinning flies the item up into the bar (motion
// explains the move, UI migration plan §2); reduced motion skips the flight.

const bar = document.getElementById('navSiglets');
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

async function toggle(key) {
    const res = await fetch('/shortcuts/toggle', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ key }),
    });
    if (!res.ok) throw new Error(String(res.status));
    return res.json();
}

function renderHint() {
    if (!bar) return;
    const hint = bar.querySelector('.ob-siglet-hint');
    const empty = bar.querySelector('.ob-siglet') === null;
    if (empty && !hint) {
        const span = document.createElement('span');
        span.className = 'ob-siglet-hint';
        span.textContent = bar.dataset.hint + ' ';
        span.insertAdjacentHTML('beforeend', '<i class="fas fa-thumbtack" aria-hidden="true"></i>');
        bar.append(span);
    } else if (!empty && hint) {
        hint.remove();
    }
}

function siglet(item) {
    const a = document.createElement('a');
    a.className = 'ob-siglet';
    a.href = item.url;
    a.dataset.key = item.key;
    if (item.icon) a.insertAdjacentHTML('beforeend', `<i class="fas fa-${item.icon}" aria-hidden="true"></i>`);
    const label = document.createElement('span');
    label.textContent = item.label;
    a.append(label);
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close ob-siglet-unpin';
    close.dataset.key = item.key;
    close.setAttribute('aria-label', `${bar.dataset.unpinLabel} : ${item.label}`);
    a.append(close);
    return a;
}

/** A ghost of the menu item travels to its new place in the bar. */
function fly(from, to) {
    if (reduced() || !from || !to || to.offsetParent === null) return;
    const a = from.getBoundingClientRect();
    const b = to.getBoundingClientRect();
    const ghost = to.cloneNode(true);
    Object.assign(ghost.style, { position: 'fixed', left: `${b.left}px`, top: `${b.top}px`, margin: 0, zIndex: 2000, pointerEvents: 'none' });
    document.body.append(ghost);
    to.style.visibility = 'hidden';
    ghost.animate(
        [{ transform: `translate(${a.left - b.left}px, ${a.top - b.top}px)`, opacity: 0.4 }, { transform: 'none', opacity: 1 }],
        { duration: 350, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' },
    ).finished.finally(() => {
        ghost.remove();
        to.style.visibility = '';
    });
}

function setPinButtons(key, pinned) {
    document.querySelectorAll(`.ob-pin[data-key="${CSS.escape(key)}"]`).forEach((btn) => {
        btn.classList.toggle('pinned', pinned);
        btn.setAttribute('aria-pressed', pinned ? 'true' : 'false');
        btn.setAttribute('aria-label', pinned ? btn.dataset.labelUnpin : btn.dataset.labelPin);
    });
}

function removeSiglet(key) {
    bar?.querySelector(`.ob-siglet[data-key="${CSS.escape(key)}"]`)?.remove();
    renderHint();
}

document.addEventListener('click', async (e) => {
    const pin = e.target.closest('.ob-pin');
    const unpin = e.target.closest('.ob-siglet-unpin');
    if (!pin && !unpin) return;
    e.preventDefault();
    e.stopPropagation();
    const key = (pin ?? unpin).dataset.key;
    try {
        const res = await toggle(key);
        setPinButtons(key, res.pinned);
        if (res.pinned && res.item && bar) {
            const el = siglet(res.item);
            bar.append(el);
            renderHint();
            fly(pin?.closest('.ob-side-item'), el);
        } else if (!res.pinned) {
            removeSiglet(key);
        }
    } catch {
        // keep the current state; the next page load shows the truth
    }
});
