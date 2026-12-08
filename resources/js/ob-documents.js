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

// Document library cabinet: drawers slide open (several at once, sub-folders
// open sideways), files dropped on a drawer upload, documents dragged onto a drawer move.
document.querySelectorAll('[data-ob-cab]').forEach((cab) => {
    const store = window.sessionStorage;
    // Each cabinet remembers its own drawers (data-store; the library is the default).
    const key = cab.dataset.store || 'obCab';
    const units = new Map([...cab.querySelectorAll('[data-cab-unit]')].map((u) => [u.dataset.cabUnit, u]));
    const open = new Set(JSON.parse(cab.dataset.open || '[]').map(String));
    let current = cab.dataset.current && cab.dataset.current !== '0' ? cab.dataset.current : null;

    // Opened by `?folder=` (the path to it) plus the way the visitor left the cabinet.
    try {
        JSON.parse(store.getItem(`${key}Open`) || '[]').forEach((id) => open.add(String(id)));
        if (current === null) { current = store.getItem(`${key}Cur`) || null; }
    } catch { /* private mode: start shut */ }
    // Folders that no longer exist (deleted, moved out of reach) are forgotten.
    open.forEach((id) => { if (!units.has(id)) { open.delete(id); } });

    const front = (unit) => unit.querySelector(':scope > [data-cab-toggle]');

    const paint = () => {
        units.forEach((unit, id) => {
            const on = open.has(id);
            unit.classList.toggle('is-open', on);
            front(unit)?.setAttribute('aria-expanded', on ? 'true' : 'false');
        });
        cab.dataset.current = current ?? '0'; // « Nouveau dossier » and « Ajouter » go to the last opened folder
        try {
            store.setItem(`${key}Open`, JSON.stringify([...open]));
            store.setItem(`${key}Cur`, current ?? '');
        } catch { /* ignore */ }
    };

    const toggle = (id, force) => {
        const on = force ?? !open.has(id);
        on ? open.add(id) : open.delete(id);
        // Opening something inside shut drawers opens them too, so it can be seen.
        for (let u = on ? units.get(id)?.parentElement?.closest('[data-cab-unit]') : null; u; u = u.parentElement?.closest('[data-cab-unit]')) { open.add(u.dataset.cabUnit); }
        if (on) { current = id; } else if (current === id) { current = null; }
        paint();
    };

    cab.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-cab-toggle]');
        if (btn) { toggle(btn.dataset.cabToggle); }
    });
    // Fronts are role=button divs (a button cannot be dragged in every browser).
    cab.addEventListener('keydown', (e) => {
        const btn = e.target.closest?.('[data-cab-toggle]');
        if (btn && btn === e.target && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            toggle(btn.dataset.cabToggle);
        }
    });

    // Edit mode: tick boxes and the bottom bar of mass actions appear.
    const wrap = cab.closest('.ob-commandbar-wrap') || cab;
    const edit = document.querySelector('[data-cab-edit]');
    edit?.addEventListener('click', () => {
        const on = wrap.classList.toggle('is-editing');
        edit.setAttribute('aria-pressed', on ? 'true' : 'false');
        edit.querySelector('span').textContent = on ? edit.dataset.done : edit.dataset.label;
    });
    const count = document.getElementById('docTable_selCount');
    cab.addEventListener('change', (e) => {
        if (!e.target.matches('.docTable-row-check')) { return; }
        e.target.closest('.ob-doc').classList.toggle('is-picked', e.target.checked);
        if (count) { count.textContent = cab.querySelectorAll('.docTable-row-check:checked').length; }
    });

    // ── Drag and drop ────────────────────────────────────────────────────
    // A file dropped on a drawer, a sub-drawer or an open folder opens the upload form
    // for that folder; a document dropped on one moves there.
    const modalEl = document.getElementById('docUploadModal');
    const clear = () => document.querySelectorAll('.is-drop').forEach((n) => n.classList.remove('is-drop'));
    const spot = (e) => e.target.closest('[data-cab-drop]');
    const kind = (e) => {
        const types = e.dataTransfer ? [...e.dataTransfer.types] : [];
        if (types.includes('text/x-ob-doc')) { return 'doc'; }
        if (types.includes('text/x-ob-folder')) { return 'folder'; }
        return types.includes('Files') ? 'file' : null;
    };
    let hover = null;

    cab.addEventListener('dragstart', (e) => {
        const folder = e.target.closest?.('[data-cab-folder]');
        if (folder) {
            e.dataTransfer.setData('text/x-ob-folder', folder.dataset.cabFolder);
            e.dataTransfer.effectAllowed = 'move';
            return;
        }
        const doc = e.target.closest?.('[data-cab-doc]');
        if (!doc) { return; }
        e.dataTransfer.setData('text/x-ob-doc', doc.dataset.cabDoc);
        e.dataTransfer.effectAllowed = 'move';
    });

    cab.addEventListener('dragover', (e) => {
        const k = kind(e);
        const where = spot(e);
        if (!k || !where) { return; }
        e.preventDefault();
        clear();
        where.classList.add('is-drop');
        // Hovering a shut drawer for a moment opens it.
        const id = where.dataset.cabDrop;
        if (hover?.id !== id) {
            clearTimeout(hover?.timer);
            hover = { id, timer: setTimeout(() => { if (units.has(id) && !open.has(id)) { toggle(id, true); } }, 700) };
        }
    });
    cab.addEventListener('dragleave', (e) => { if (!cab.contains(e.relatedTarget)) { clear(); clearTimeout(hover?.timer); hover = null; } });

    cab.addEventListener('drop', async (e) => {
        const k = kind(e);
        const where = spot(e);
        clearTimeout(hover?.timer);
        hover = null;
        clear();
        if (!k) { return; }
        e.preventDefault();
        if (k === 'file') {
            if (!modalEl || !e.dataTransfer.files.length) { return; }
            document.getElementById('docUploadFiles').files = e.dataTransfer.files;
            modalEl.dataset.fxTarget = where ? where.dataset.cabDrop : (current ?? '0');
            // Bootstrap loads after this module: look it up when the file lands.
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }
        if (!where) { return; }
        const isFolder = k === 'folder';
        // The drag carries only an id: the move URL is read from that item on this page, so a
        // drop from elsewhere (another tab, another site) finds nothing and does nothing.
        const id = e.dataTransfer.getData(isFolder ? 'text/x-ob-folder' : 'text/x-ob-doc');
        const source = id && document.querySelector(isFolder ? `[data-cab-folder="${CSS.escape(id)}"]` : `[data-cab-doc="${CSS.escape(id)}"]`);
        if (!source?.dataset.moveUrl) { return; }
        const item = { id, url: source.dataset.moveUrl };
        const target = where.dataset.cabDrop;
        let field;
        if (isFolder) {
            // Not onto itself or something inside it; not where it already is.
            const own = cab.querySelector(`[data-cab-unit="${item.id}"]`);
            if (target === item.id || own?.contains(where)) { return; }
            const parent = own?.parentElement?.closest('[data-cab-pane]');
            if ((parent ? parent.dataset.cabPane : '0') === target) { return; }
            field = 'parent_id';
        } else {
            const sourcePane = document.querySelector(`[data-cab-doc="${item.id}"]`)?.closest('[data-cab-pane]');
            if (sourcePane && sourcePane.dataset.cabPane === target) { return; }
            field = 'folder_id';
        }
        const body = new FormData();
        body.append(field, target);
        const res = await fetch(item.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
            body,
        });
        if (!res.ok) {
            const msg = (await res.json().catch(() => ({}))).message;
            window.obDialog.alert(msg || res.statusText);
            return;
        }
        toggle(target, true);
        window.location.reload();
    });
    modalEl?.addEventListener('hidden.bs.modal', () => { delete modalEl.dataset.fxTarget; });

    paint();
});
