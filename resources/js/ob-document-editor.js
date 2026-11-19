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

// Unified document editor (#118): placed items of a model, dragged on a page drawn to scale.
// The items live as JSON in the hidden [data-dm-items] field: {kind, x, y, w, h, html} in mm;
// kind is text, or on a member card photo / qr.

const SIZES = { A4: [210, 297], A5: [148, 210], ID1: [54, 85.6] };
const SCALE_WIDTH = 220; // px of the page preview

function mount(form) {
    const field = form.querySelector('[data-dm-items]');
    const page = form.querySelector('[data-dm-page]');
    const list = form.querySelector('[data-dm-items-list]');
    const format = form.querySelector('[data-dm-format]');
    const orientation = form.querySelector('[data-dm-orientation]');
    if (!field || !page || !list) return;

    let items = [];
    try {
        items = JSON.parse(field.value || '[]');
    } catch {
        items = [];
    }

    const size = () => {
        const [a, b] = SIZES[format.value] || SIZES.A4;
        return orientation.value === 'L' ? [Math.max(a, b), Math.min(a, b)] : [Math.min(a, b), Math.max(a, b)];
    };
    const save = () => { field.value = JSON.stringify(items); };
    const t = (key) => page.closest('[data-ob-docmodel]').dataset[key] || '';

    function drawPage() {
        const [w, h] = size();
        const k = SCALE_WIDTH / w;
        page.style.width = `${SCALE_WIDTH}px`;
        page.style.height = `${h * k}px`;
        page.replaceChildren();
        const margins = Object.fromEntries([...form.querySelectorAll('[data-dm-margin]')].map((i) => [i.dataset.dmMargin, Number(i.value) || 0]));
        const box = document.createElement('div');
        box.className = 'ob-dm-margin';
        Object.assign(box.style, { left: `${margins.left * k}px`, top: `${margins.top * k}px`, right: `${margins.right * k}px`, bottom: `${margins.bottom * k}px` });
        page.append(box);
        items.forEach((item, index) => {
            const el = document.createElement('div');
            el.className = 'ob-dm-item';
            el.textContent = String(index + 1);
            Object.assign(el.style, { left: `${item.x * k}px`, top: `${item.y * k}px`, width: `${Math.max(item.w * k, 14)}px` });
            if (item.kind !== 'text' && item.h) el.style.height = `${Math.max(item.h * k, 14)}px`;
            el.addEventListener('pointerdown', (event) => drag(event, index, k));
            page.append(el);
        });
    }

    function drag(event, index, k) {
        event.preventDefault();
        const start = { x: event.clientX, y: event.clientY, ix: items[index].x, iy: items[index].y };
        const [w, h] = size();
        const move = (e) => {
            items[index].x = Math.round(Math.min(w - 5, Math.max(0, start.ix + (e.clientX - start.x) / k)) * 2) / 2;
            items[index].y = Math.round(Math.min(h - 5, Math.max(0, start.iy + (e.clientY - start.y) / k)) * 2) / 2;
            drawPage();
            syncRow(index);
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            save();
        };
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);
    }

    function syncRow(index) {
        const row = list.querySelector(`[data-dm-row="${index}"]`);
        if (!row) return;
        row.querySelector('[data-k="x"]').value = items[index].x;
        row.querySelector('[data-k="y"]').value = items[index].y;
    }

    function drawList() {
        list.replaceChildren();
        items.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'ob-dm-row d-flex flex-wrap align-items-end gap-2 mb-2';
            row.dataset.dmRow = String(index);
            const number = document.createElement('span');
            number.className = 'badge text-bg-secondary';
            number.textContent = String(index + 1);
            row.append(number);
            const kindLabel = document.createElement('label');
            kindLabel.className = 'small';
            kindLabel.textContent = t('dmKind');
            const kind = document.createElement('select');
            kind.className = 'form-select form-select-sm';
            [['text', t('dmKindText')], ['photo', t('dmKindPhoto')], ['qr', t('dmKindQr')]].forEach(([value, label]) => {
                kind.append(Object.assign(document.createElement('option'), { value, textContent: label, selected: (item.kind || 'text') === value }));
            });
            kind.addEventListener('change', () => { items[index].kind = kind.value; if (kind.value !== 'text' && !items[index].h) items[index].h = items[index].w; save(); drawAll(); });
            kindLabel.append(kind);
            row.append(kindLabel);
            [['x', 'X (mm)'], ['y', 'Y (mm)'], ['w', t('dmWidth') || 'L (mm)'], ...(item.kind && item.kind !== 'text' ? [['h', t('dmHeight') || 'H (mm)']] : [])].forEach(([key, label]) => {
                const wrap = document.createElement('label');
                wrap.className = 'small';
                wrap.textContent = label;
                const input = document.createElement('input');
                input.type = 'number';
                input.step = '0.5';
                input.min = '0';
                input.className = 'form-control form-control-sm';
                input.style.width = '5.5rem';
                input.value = item[key];
                input.dataset.k = key;
                input.addEventListener('input', () => { items[index][key] = Number(input.value) || 0; save(); drawPage(); });
                wrap.append(input);
                row.append(wrap);
            });
            const textLabel = document.createElement('label');
            textLabel.className = 'small flex-grow-1';
            textLabel.hidden = (item.kind || 'text') !== 'text';
            textLabel.textContent = t('dmText');
            const text = document.createElement('input');
            text.type = 'text';
            text.className = 'form-control form-control-sm';
            text.value = item.html || '';
            text.setAttribute('data-tag-target', '');
            text.addEventListener('input', () => { items[index].html = text.value; save(); });
            textLabel.append(text);
            row.append(textLabel);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-outline-danger';
            remove.setAttribute('aria-label', t('dmRemove'));
            remove.innerHTML = '<i class="fas fa-trash" aria-hidden="true"></i>';
            remove.addEventListener('click', () => { items.splice(index, 1); save(); drawAll(); });
            row.append(remove);
            list.append(row);
        });
    }

    function drawAll() {
        drawPage();
        drawList();
    }

    form.querySelector('[data-dm-add]')?.addEventListener('click', () => {
        items.push({ kind: 'text', x: 20, y: 20, w: 60, h: 0, html: '' });
        save();
        drawAll();
    });
    [format, orientation, ...form.querySelectorAll('[data-dm-margin]')].forEach((el) => el?.addEventListener('input', drawPage));
    drawAll();
}

document.querySelectorAll('[data-ob-docmodel]').forEach(mount);
