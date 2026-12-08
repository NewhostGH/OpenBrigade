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

// Magnetic duty boards (Garde du jour, Tableau de garde Journée / Semaine /
// Mois): drag a magnet onto a place, or tap it then tap the place (keyboard:
// Enter on the magnet, then Enter on the place). Each move is saved at once
// (POST data-ob-board); the board is then redrawn from the server, so a move
// refused or overtaken by someone else simply shows the board as it is.
//
// Markup: [data-ob-board] root, .ob-magnet[data-person][data-from] magnets,
// [data-drop] places (JSON, kinds in DutyBoardController), [data-board-role]
// select for new astreintes, [data-board-filter] tray search, .ob-crew-pick.

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const EASE = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
const json = (s) => { try { return JSON.parse(s); } catch { return null; } };
let held = null;

function toast(text) {
    let box = document.getElementById('obToasts');
    if (!box) {
        box = document.body.appendChild(Object.assign(document.createElement('div'), { id: 'obToasts', className: 'toast-container position-fixed top-0 start-50 translate-middle-x p-3 ob-toasts' }));
    }
    const t = document.createElement('div');
    t.className = 'toast align-items-center';
    t.setAttribute('role', 'alert');
    t.innerHTML = '<div class="toast-body"></div>';
    t.querySelector('.toast-body').textContent = text;
    box.append(t);
    if (window.bootstrap?.Toast) {
        window.bootstrap.Toast.getOrCreateInstance(t, { delay: 4000 }).show();
        t.addEventListener('hidden.bs.toast', () => t.remove());
    } else {
        setTimeout(() => t.remove(), 4000);
    }
}

/** The magnet travels from where it was to where it lands. */
function glide(el, from) {
    if (reduced() || !from) return;
    const to = el.getBoundingClientRect();
    el.animate([{ transform: `translate(${from.left - to.left}px, ${from.top - to.top}px)` }, { transform: 'none' }], { duration: 300, easing: EASE });
}

function release() {
    held?.classList.remove('ob-held');
    held = null;
    document.querySelectorAll('.ob-holding').forEach((b) => b.classList.remove('ob-holding'));
    document.querySelectorAll('.ob-no').forEach((s) => s.classList.remove('ob-no'));
    document.querySelectorAll('.ob-drop-ok').forEach((x) => x.classList.remove('ob-drop-ok'));
}

/** Crew columns: green "Armé" once every seat of the vehicle is taken. */
function crewCheck(board) {
    board.querySelectorAll('[data-crew-dot]').forEach((dot) => {
        const seats = [...board.querySelectorAll(`.ob-slot[data-crew="${dot.dataset.crewDot}"]`)];
        const full = seats.length > 0 && seats.every((s) => s.querySelector('.ob-magnet'));
        dot.classList.toggle('ob-dot-ok', full);
        dot.textContent = full ? dot.dataset.armed : dot.dataset.incomplete;
    });
}

/** Redraw one board from the server (same position among the page's boards). */
async function refresh(board) {
    const index = [...document.querySelectorAll('[data-ob-board]')].indexOf(board);
    const show = board.querySelector('.ob-board-grid')?.dataset.show;
    const scroll = board.querySelector('.ob-board-scroll')?.scrollLeft ?? 0;
    try {
        const html = await (await fetch(location.href, { headers: { Accept: 'text/html' } })).text();
        const fresh = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('[data-ob-board]')[index];
        if (!fresh) return;
        board.innerHTML = fresh.innerHTML;
        if (show !== undefined) pickCrew(board, show);
        const sc = board.querySelector('.ob-board-scroll');
        if (sc) sc.scrollLeft = scroll;
    } catch {
        location.reload();
    }
}

async function place(magnet, target) {
    const board = target.closest('[data-ob-board]');
    const from = json(magnet.dataset.from) ?? { kind: 'tray' };
    const to = json(target.dataset.drop);
    release();
    if (!board || !to || magnet.closest('[data-drop]') === target) return;
    if (from.kind === 'tray' && ['tray', 'eraser'].includes(to.kind)) return;

    const occupant = ['seat', 'oncall'].includes(to.kind) ? target.querySelector('.ob-magnet') : null;
    const role = target.querySelector('[data-board-role]') ?? board.querySelector('[data-board-role]');
    const body = {
        person: Number(magnet.dataset.person),
        from,
        to,
        expect: occupant ? Number(occupant.dataset.person) : (to.kind === 'seat' || to.kind === 'oncall' ? null : Number(magnet.dataset.person)),
        role: role ? Number(role.value) : null,
    };

    // Show the move at once; the server's board replaces it right after.
    const rect = magnet.getBoundingClientRect();
    const moving = from.kind === 'tray' ? magnet.cloneNode(true) : magnet;
    if (occupant && to.kind === 'seat') {
        const pool = board.querySelector('.ob-pool');
        const r = occupant.getBoundingClientRect();
        pool?.append(occupant);
        glide(occupant, r);
    } else if (occupant) {
        occupant.remove();
    }
    if (['tray', 'eraser'].includes(to.kind)) {
        moving.remove();
    } else {
        target.append(moving);
        glide(moving, rect);
    }
    crewCheck(board);

    let message = null;
    try {
        const res = await fetch(board.dataset.obBoard, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify(body),
        });
        if (!res.ok) message = (await res.json().catch(() => null))?.message ?? board.dataset.failed;
    } catch {
        message = board.dataset.failed;
    }
    if (message) toast(message);
    setTimeout(() => refresh(board), reduced() ? 0 : 320);
}

function pickCrew(board, show) {
    const grid = board.querySelector('.ob-board-grid');
    if (!grid) return;
    grid.dataset.show = show;
    // Narrow pages show one vehicle: its cells and the posts it has.
    grid.querySelectorAll('[data-col]').forEach((c) => c.classList.toggle('ob-off', c.dataset.col !== show));
    grid.querySelectorAll('.ob-br[data-cols]').forEach((r) => r.classList.toggle('ob-off', !r.dataset.cols.split(' ').includes(show)));
    board.querySelectorAll('.ob-crew-pick [data-show]').forEach((b) => {
        b.classList.toggle('active', b.dataset.show === show);
        b.setAttribute('aria-pressed', b.dataset.show === show ? 'true' : 'false');
    });
}

function hold(magnet) {
    const was = magnet === held;
    release();
    if (was) return;
    held = magnet;
    magnet.classList.add('ob-held');
    const board = magnet.closest('[data-ob-board]');
    board?.classList.add('ob-holding');
    // Seats needing a competence the person lacks (or for people off the shift) refuse it.
    const from = json(magnet.dataset.from);
    board?.querySelectorAll('.ob-slot[data-accepts]').forEach((s) => {
        const ok = from?.kind !== 'tray' && s.dataset.accepts.split(' ').includes(magnet.dataset.person);
        s.classList.toggle('ob-no', !ok);
    });
}

document.addEventListener('dragstart', (e) => {
    const m = e.target.closest?.('[data-ob-board] .ob-magnet[data-person]');
    if (!m) return;
    hold(m);
    // Dragging shows the places by itself: no keyboard buttons shifting the layout.
    m.closest('[data-ob-board]')?.classList.remove('ob-holding');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', m.dataset.person);
});
document.addEventListener('dragend', () => release());
document.addEventListener('dragover', (e) => {
    const t = held && e.target.closest?.('[data-ob-board] [data-drop]:not(.ob-no)');
    if (!t) return;
    e.preventDefault();
    document.querySelectorAll('.ob-drop-ok').forEach((x) => x !== t && x.classList.remove('ob-drop-ok'));
    t.classList.add('ob-drop-ok');
});
document.addEventListener('drop', (e) => {
    const t = held && e.target.closest?.('[data-ob-board] [data-drop]:not(.ob-no)');
    if (!t) return;
    e.preventDefault();
    place(held, t);
});

document.addEventListener('click', (e) => {
    if (!e.target.closest?.('[data-ob-board]')) return;
    const pick = e.target.closest('.ob-crew-pick [data-show]');
    if (pick) {
        pickCrew(pick.closest('[data-ob-board]'), pick.dataset.show);
        return;
    }
    if (e.target.closest('select, input')) return;
    const m = e.target.closest('.ob-magnet[data-person]');
    const t = e.target.closest('[data-drop]');
    // A held magnet tapped onto a taken seat or astreinte replaces its holder;
    // tapped onto another magnet in a list, that one is picked up instead.
    const taken = m && m !== held && ['seat', 'oncall'].includes(json(t?.dataset.drop)?.kind);
    if (held && t && !t.classList.contains('ob-no') && (!m || taken)) {
        e.preventDefault();
        place(held, t);
        return;
    }
    if (m) hold(m);
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && held) release();
});

document.addEventListener('input', (e) => {
    const box = e.target.closest?.('[data-board-filter]');
    if (!box) return;
    const q = box.value.trim().toLowerCase();
    box.closest('.ob-wb-tray')?.querySelectorAll('.ob-magnet').forEach((m) => {
        m.hidden = q !== '' && !m.getAttribute('aria-label').toLowerCase().includes(q) && !m.title.toLowerCase().includes(q);
    });
});

document.querySelectorAll('[data-ob-board]').forEach(crewCheck);
