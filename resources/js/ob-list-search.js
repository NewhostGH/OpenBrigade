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

// List search (UI plan D2.2): criteria cards, column tabs, saved-search panel.
// Works without JS as plain forms; this adds/removes cards, swaps the
// operator and value controls with the field, reorders the column tabs and
// opens the saved-search panel.

const renumber = (cards) => {
    [...cards.querySelectorAll('[data-ob-ls-card]')].forEach((card, i) => {
        card.querySelectorAll('[name^="c["]').forEach((el) => {
            el.name = el.name.replace(/^c\[[^\]]*\]/, `c[${i}]`);
        });
    });
};

const fromTemplate = (tpl, i) => {
    const html = tpl.innerHTML.replaceAll('__i__', String(i));
    return document.createRange().createContextualFragment(html);
};

const syncValue = (card) => {
    const op = card.querySelector('[data-ob-ls-op]');
    const value = card.querySelector('[data-ob-ls-value]');
    if (!op || !value) return;
    const none = op.value === 'empty' || op.value === 'not_empty';
    value.hidden = none;
    value.disabled = none;
};

document.querySelectorAll('[data-ob-ls]').forEach((root) => {
    const key = root.dataset.obLs;
    const cards = root.querySelector('[data-ob-ls-cards]');

    // ── Criteria cards ──────────────────────────────────────────────────
    cards.querySelectorAll('[data-ob-ls-card]').forEach(syncValue);

    root.querySelector('[data-ob-ls-add]')?.addEventListener('click', () => {
        const body = root.querySelector('[data-ob-ls-body]');
        if (body) body.open = true; // a new criterion unfolds the card
        const n = cards.querySelectorAll('[data-ob-ls-card]').length;
        cards.append(fromTemplate(root.querySelector('template[data-ob-ls-new]'), n));
        const card = cards.lastElementChild;
        syncValue(card);
        card.querySelector('[data-ob-ls-fieldsel]')?.focus();
    });

    cards.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-ob-ls-remove]');
        if (!btn) return;
        const card = btn.closest('[data-ob-ls-card]');
        const next = card.nextElementSibling ?? card.previousElementSibling;
        card.remove();
        renumber(cards);
        (next?.querySelector('[data-ob-ls-fieldsel]') ?? root.querySelector('[data-ob-ls-add]'))?.focus();
    });

    cards.addEventListener('change', (e) => {
        const card = e.target.closest('[data-ob-ls-card]');
        if (!card) return;
        if (e.target.matches('[data-ob-ls-fieldsel]')) {
            const tpl = root.querySelector(`template[data-ob-ls-field="${CSS.escape(e.target.value)}"]`);
            const i = [...cards.children].indexOf(card);
            if (tpl) card.querySelector('[data-ob-ls-controls]').replaceChildren(fromTemplate(tpl, i));
        }
        syncValue(card);
    });

    // ── Columns dropdown: divider tabs, applied when the panel closes ───
    const colForm = root.querySelector('[data-ob-ls-columns]');
    const strip = colForm?.querySelector('.ob-ls-col-list');
    const colBox = colForm?.querySelector('[data-ob-ls-cols]');
    const colBtn = colForm?.querySelector('[data-ob-ls-cols-toggle]');
    const colPanel = colForm?.querySelector('.ob-ls-cols-panel');
    if (colForm && strip && colBtn && colPanel) {
        let dirty = false;
        const submit = () => colForm.requestSubmit();
        const openCols = (open, focus = false) => {
            if (!open && dirty) { submit(); return; }
            colPanel.hidden = !open;
            colBtn.setAttribute('aria-expanded', String(open));
            if (open && focus) strip.querySelector('.ob-ls-tick')?.focus();
            if (!open && focus) colBtn.focus();
        };
        colBtn.addEventListener('click', () => openCols(colPanel.hidden, true));
        colBox.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !colPanel.hidden) { e.preventDefault(); openCols(false, true); }
        });
        document.addEventListener('click', (e) => {
            if (!colPanel.hidden && !colBox.contains(e.target)) openCols(false);
        });
        strip.addEventListener('change', () => { dirty = true; });

        strip.addEventListener('keydown', (e) => {
            const back = e.key === 'ArrowLeft' || e.key === 'ArrowUp';
            if (!e.altKey || !(back || e.key === 'ArrowRight' || e.key === 'ArrowDown')) return;
            const tab = e.target.closest('.ob-ls-col');
            if (!tab) return;
            e.preventDefault();
            if (back && tab.previousElementSibling) tab.previousElementSibling.before(tab);
            if (!back && tab.nextElementSibling) tab.nextElementSibling.after(tab);
            e.target.focus();
            dirty = true;
        });

        // Tags wrap in rows: drop before or after the tag under the pointer.
        const place = (dragged, x, y) => {
            const over = [...strip.children].find((li) => {
                if (li === dragged) return false;
                const r = li.getBoundingClientRect();
                return x >= r.left && x <= r.right && y >= r.top && y <= r.bottom;
            });
            if (!over) return;
            const r = over.getBoundingClientRect();
            if (x < r.left + r.width / 2) over.before(dragged); else over.after(dragged);
            dirty = true;
        };
        // Mouse: native drag of the whole tab.
        let dragged = null;
        strip.addEventListener('dragstart', (e) => {
            dragged = e.target.closest('.ob-ls-col');
            dragged?.classList.add('is-dragging');
        });
        strip.addEventListener('dragover', (e) => {
            if (!dragged) return;
            e.preventDefault();
            place(dragged, e.clientX, e.clientY);
        });
        strip.addEventListener('dragend', () => {
            dragged?.classList.remove('is-dragging');
            dragged = null;
        });
        // Touch and pen: drag by the grip (native drag does not fire there).
        strip.addEventListener('pointerdown', (e) => {
            const grip = e.target.closest('.ob-ls-grip');
            if (!grip || e.pointerType === 'mouse') return;
            const li = grip.closest('.ob-ls-col');
            e.preventDefault();
            grip.setPointerCapture(e.pointerId);
            li.classList.add('is-dragging');
            const move = (ev) => place(li, ev.clientX, ev.clientY);
            const end = () => {
                li.classList.remove('is-dragging');
                grip.removeEventListener('pointermove', move);
                grip.removeEventListener('pointerup', end);
                grip.removeEventListener('pointercancel', end);
            };
            grip.addEventListener('pointermove', move);
            grip.addEventListener('pointerup', end);
            grip.addEventListener('pointercancel', end);
        });
    }

    // ── Saved searches panel ────────────────────────────────────────────
    const panel = root.querySelector('.ob-ls-panel');
    const toggle = root.querySelector('[data-ob-ls-panel-toggle]');
    const pin = root.querySelector('[data-ob-ls-pin]');
    const pinKey = `ob-ls-pin:${key}`;
    const pinned = () => pin?.getAttribute('aria-pressed') === 'true';
    const setOpen = (open, focus = false) => {
        panel.hidden = !open;
        toggle?.setAttribute('aria-expanded', String(open));
        if (open && focus) panel.querySelector('[data-ob-ls-pick], input[name="name"]')?.focus();
        if (!open && focus) toggle?.focus();
    };
    if (panel && toggle) {
        if (localStorage.getItem(pinKey) === '1') {
            pin.setAttribute('aria-pressed', 'true');
            setOpen(true);
        }
        toggle.addEventListener('click', () => setOpen(panel.hidden, true));
        root.querySelector('[data-ob-ls-panel-close]')?.addEventListener('click', () => setOpen(false, true));
        pin?.addEventListener('click', () => {
            const on = !pinned();
            pin.setAttribute('aria-pressed', String(on));
            localStorage.setItem(pinKey, on ? '1' : '0');
        });
        const newToggle = root.querySelector('[data-ob-ls-new-toggle]');
        const saveForm = root.querySelector('.ob-ls-save');
        newToggle?.addEventListener('click', () => {
            saveForm.hidden = !saveForm.hidden;
            newToggle.setAttribute('aria-expanded', String(!saveForm.hidden));
            if (!saveForm.hidden) saveForm.querySelector('input[name="name"]')?.focus();
        });
        panel.addEventListener('click', (e) => {
            if (e.target.closest('[data-ob-ls-pick]') && !pinned()) setOpen(false);
        });
        panel.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !pinned()) setOpen(false, true);
        });
    }
});

// ── Mass « Modifier »: one value control per field, only the chosen one is sent.
document.querySelectorAll('[data-ob-bulk]').forEach((bulk) => {
    const field = bulk.querySelector('[data-ob-bulk-field]');
    if (!field) return;
    const show = () => {
        bulk.querySelectorAll('[data-ob-bulk-value]').forEach((box) => {
            const on = box.dataset.obBulkValue === field.value;
            box.hidden = !on;
            box.querySelectorAll('select, input').forEach((el) => { el.disabled = !on; });
        });
    };
    field.addEventListener('change', show);
    show();
});
