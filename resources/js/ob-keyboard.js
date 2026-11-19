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

// Key board (<x-ob-keyboard>): a key that may move is dragged onto another rail, or moved with
// its own button. One POST per move ({out: bool} to data-move-url with the key's id); the board
// is then redrawn from the server, so a refused move simply shows the board as it is.
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function say(text) {
    if (text && window.obDialog) window.obDialog.alert(text);
}

// Each rail has an eye on its plate; hidden or shown is kept per browser (a long rail starts hidden).
function railKey(board, rail) {
    return `${board.dataset.store}:${rail.dataset.rail}`;
}

function showRail(rail, shown) {
    rail.classList.toggle('is-hidden', !shown);
    const eye = rail.querySelector('[data-rail-eye]');
    if (!eye) return;
    eye.setAttribute('aria-pressed', shown ? 'true' : 'false');
    eye.setAttribute('aria-label', shown ? eye.dataset.hide : eye.dataset.show);
    eye.querySelector('i')?.classList.replace(shown ? 'fa-eye-slash' : 'fa-eye', shown ? 'fa-eye' : 'fa-eye-slash');
}

function restoreRails(board) {
    board.querySelectorAll('[data-rail]').forEach((rail) => {
        let saved = null;
        try { saved = localStorage.getItem(railKey(board, rail)); } catch { /* private mode */ }
        showRail(rail, saved === null ? !rail.hasAttribute('data-fold-default') : saved === '1');
    });
}

// Fold the whole board behind its header; the choice is kept per browser.
function fold(board, folded) {
    board.classList.toggle('is-folded', folded);
    board.querySelector('[data-keyboard-fold]')?.setAttribute('aria-expanded', folded ? 'false' : 'true');
}

function folded(board) {
    try { return localStorage.getItem(board.dataset.store) === '1'; } catch { return false; }
}

function restoreFold() {
    document.querySelectorAll('[data-ob-keyboard]').forEach((board) => {
        fold(board, folded(board));
        restoreRails(board);
    });
}

async function redraw(board) {
    const index = [...document.querySelectorAll('[data-ob-keyboard]')].indexOf(board);
    try {
        const html = await (await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).text();
        const fresh = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('[data-ob-keyboard]')[index];
        if (fresh) {
            board.replaceChildren(...fresh.children);
            fold(board, board.classList.contains('is-folded'));
            restoreRails(board);
        }
    } catch { /* the next page load shows it */ }
}

async function move(board, key, to) {
    if (!board.dataset.moveUrl || key.dataset.moveTo !== to) return;
    const railBox = board.querySelector(`[data-rail="${CSS.escape(to)}"]`);
    if (railBox?.classList.contains('is-hidden')) {
        // The key must be seen arriving: open the rail it goes to.
        showRail(railBox, true);
        try { localStorage.setItem(railKey(board, railBox), '1'); } catch { /* private mode */ }
    }
    const rail = railBox?.querySelector('.ob-keyrail-hooks');
    const from = key.getBoundingClientRect();
    // The key goes to its new hook at once; the server has the last word.
    const hook = key.closest('.ob-keyhook');
    rail?.querySelectorAll('.is-empty').forEach((e) => e.remove());
    if (rail && hook) {
        rail.append(hook);
        if (!reduced()) {
            const now = key.getBoundingClientRect();
            key.classList.add('is-flying');
            key.animate([{ transform: `translate(${from.left - now.left}px, ${from.top - now.top}px)` }, { transform: 'none' }], { duration: 280, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' })
                .finished.then(() => key.classList.remove('is-flying'), () => key.classList.remove('is-flying'));
        }
    }
    let message = null;
    try {
        const res = await fetch(board.dataset.moveUrl.replace('{id}', encodeURIComponent(key.dataset.key)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ out: to === 'out' }),
        });
        if (!res.ok) message = (await res.json().catch(() => null))?.message ?? board.dataset.failed;
    } catch {
        message = board.dataset.failed;
    }
    await redraw(board);
    say(message);
}

restoreFold();

document.addEventListener('click', (e) => {
    const eye = e.target.closest('[data-rail-eye]');
    const eyeBoard = eye?.closest('[data-ob-keyboard]');
    if (eyeBoard) {
        const rail = eye.closest('[data-rail]');
        const shown = rail.classList.contains('is-hidden');
        showRail(rail, shown);
        try { localStorage.setItem(railKey(eyeBoard, rail), shown ? '1' : '0'); } catch { /* private mode */ }
        return;
    }
    const head = e.target.closest('[data-keyboard-fold]');
    const owner = head?.closest('[data-ob-keyboard]');
    if (owner) {
        const on = !owner.classList.contains('is-folded');
        fold(owner, on);
        try { localStorage.setItem(owner.dataset.store, on ? '1' : '0'); } catch { /* private mode */ }
        return;
    }
    const btn = e.target.closest('[data-key-move]');
    const board = btn?.closest('[data-ob-keyboard]');
    if (board) move(board, btn.closest('.ob-key'), btn.dataset.keyMove);
});

let dragged = null;
document.addEventListener('dragstart', (e) => {
    const key = e.target.closest?.('.ob-key[draggable="true"]');
    if (!key || !key.closest('[data-ob-keyboard]')) return;
    dragged = key;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', key.dataset.key);
    key.classList.add('is-dragged');
});
document.addEventListener('dragend', () => {
    dragged?.classList.remove('is-dragged');
    dragged = null;
    document.querySelectorAll('.ob-keyrail.is-drop').forEach((r) => r.classList.remove('is-drop'));
});
document.addEventListener('dragover', (e) => {
    const rail = dragged && e.target.closest?.('[data-key-drop]');
    if (!rail || rail.dataset.keyDrop !== dragged.dataset.moveTo || rail.closest('[data-ob-keyboard]') !== dragged.closest('[data-ob-keyboard]')) return;
    e.preventDefault();
    rail.classList.add('is-drop');
});
document.addEventListener('dragleave', (e) => {
    const rail = e.target.closest?.('[data-key-drop]');
    if (rail && !rail.contains(e.relatedTarget)) rail.classList.remove('is-drop');
});
document.addEventListener('drop', (e) => {
    const rail = dragged && e.target.closest?.('[data-key-drop]');
    if (!rail || rail.dataset.keyDrop !== dragged.dataset.moveTo) return;
    e.preventDefault();
    const key = dragged;
    move(rail.closest('[data-ob-keyboard]'), key, rail.dataset.keyDrop);
});
