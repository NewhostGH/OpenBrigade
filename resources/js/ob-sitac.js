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

// Activité ▸ SITAC: an army planning map. The activity's drawing follows the
// graphic chart of the operational tools (js/ob-sitac-symbols.js): pick a symbol on the stencil,
// click the map (lines and areas: one click per vertex, double-click or « Terminer »). Select an
// element to change its text, family colour, planned / active state, level, code, rotation, size;
// drag it to move it; undo with Ctrl+Z. Teams, interventions and victim centres stay live.
// Panels fold away (kept in localStorage). The board is polled every 15 s (ETag).
// Frozen situations replay one by one on a timeline (read-only); « Imprimer en A3 » prints the
// map as shown, live or replayed (js/ob-sitac-print.js).
// Texts are inserted with textContent only.
import { intlLocale } from './ob-lang.js';
import { maplibregl } from './ob-maplibre';
import { initTacmap } from './ob-tacmap';
import { captureSitac } from './ob-sitac-print';
import { ACTION_CODES, CATALOG, FAMILIES, HIT_LAYERS, INFRA_CODES, ITEMS, addSymbolImages, displayData, pointSvg, symbolLayers } from './ob-sitac-symbols';

const root = document.querySelector('[data-sitac]');
const mapEl = document.getElementById('sitacMap');
if (root && mapEl) {
    const t = JSON.parse(root.dataset.i18n);
    // Phones: full screen and read-only, no data card on a map click.
    const small = window.matchMedia('(max-width: 575.98px)').matches;
    const editable = root.dataset.edit === '1' && !small;
    let edit = editable; // false while a frozen situation is replayed
    const code = root.dataset.code;
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const tac = initTacmap(mapEl);
    const map = tac.map;
    if (small) {
        tac.popups = false;
        root.classList.add('is-readonly');
        // No editing, no print and no full screen (the page is full screen already).
        root.querySelectorAll('[data-panel="stencil"], [data-panel="selection"], .ob-sitac-drawbar, [data-snapshot], [data-print], [data-fullscreen]').forEach((el) => el.remove());
        // In the desk's frame, the back arrow puts the window back on the desk.
        root.querySelector('[data-back]')?.addEventListener('click', (e) => {
            const close = window.frameElement?.closest('[data-desk-pane]')?.querySelector('[data-desk-close]');
            if (close) { e.preventDefault(); close.click(); }
        });
    }
    const hint = root.querySelector('[data-hint]');
    const defaultHint = hint.textContent;
    const centerKey = `sitac.view.${code}`;
    const PANELS_KEY = 'sitac.panels';
    const css = getComputedStyle(root);
    const palette = Object.fromEntries(FAMILIES.map((f) => [f, css.getPropertyValue(`--ob-sitac-${f}`).trim() || f]));
    const colorOf = (name) => palette[name] ?? palette.black;

    let board = null;
    let etag = null;
    let tool = 'select'; // select or a symbol code
    let live = null; // {type, id, label}: a team / intervention / centre being placed
    let draft = []; // vertices of the line or area being drawn
    let selected = null; // feature id
    let base = null; // geometry of the selection when rotation started
    let busy = 0; // drags and requests in flight: no polling meanwhile
    let replay = null; // {list, index, timer}: frozen situations being replayed
    let liveBoard = null; // the live board, kept while replaying
    let positioned = false; // start-up moves of the map are not a view to remember
    // Mode « carte » (pan, select) or « objets » (drag elements); drawing works in both.
    let mode = localStorage.getItem('sitac.mode') === 'objects' ? 'objects' : 'map';
    const moving = () => edit && tool === 'select' && mode === 'objects';
    const undo = [];
    const markers = new Map();

    const node = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };
    const phone = () => window.matchMedia('(max-width: 575.98px)').matches;
    const itemOf = (f) => ITEMS[f.symbol] ?? ITEMS[{ point: 'incident.star', text: 'free.text', line: 'free.line', area: 'free.area' }[f.kind]];

    // ── Server ──────────────────────────────────────────────────────────────────
    const send = async (url, method, body) => {
        busy++;
        try {
            const r = await fetch(url, {
                method,
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
                body: body ? JSON.stringify(body) : undefined,
            });
            if (!r.ok) { window.obDialog.alert(t.error); throw new Error('sitac'); }
            // Awaited, so the refresh stays held until the answer is read.
            return await r.json();
        } finally { busy--; }
    };
    const featureUrl = (id, suffix = '') => `${root.dataset.features}/${id}${suffix}`;
    const action = (body) => send(root.dataset.action, 'POST', body);
    const load = async () => {
        const r = await fetch(root.dataset.board, { headers: { Accept: 'application/json', ...(etag ? { 'If-None-Match': etag } : {}) } });
        if (r.status === 304 || !r.ok) return false;
        etag = r.headers.get('ETag');
        board = await r.json();
        render();
        return true;
    };

    // ── Geometry helpers (local plane around a centre, good at SITAC scale) ──────
    const coordsOf = (g) => (g.type === 'Polygon' ? g.coordinates[0] : g.type === 'LineString' ? g.coordinates : [g.coordinates]);
    const centroid = (g) => {
        const pts = g.type === 'Polygon' ? g.coordinates[0].slice(0, -1) : coordsOf(g);
        return pts.reduce((a, p) => [a[0] + p[0] / pts.length, a[1] + p[1] / pts.length], [0, 0]);
    };
    const transform = (g, fn) => {
        const c = centroid(g);
        const k = Math.cos((c[1] * Math.PI) / 180);
        const m = ([lng, lat]) => { const [x, y] = fn((lng - c[0]) * k, lat - c[1]); return [c[0] + x / k, c[1] + y]; };
        if (g.type === 'Polygon') return { type: 'Polygon', coordinates: [g.coordinates[0].map(m)] };
        if (g.type === 'LineString') return { type: 'LineString', coordinates: g.coordinates.map(m) };
        return g;
    };
    const rotate = (g, deg) => { const a = (-deg * Math.PI) / 180; return transform(g, (x, y) => [x * Math.cos(a) - y * Math.sin(a), x * Math.sin(a) + y * Math.cos(a)]); };
    const scale = (g, f) => transform(g, (x, y) => [x * f, y * f]);
    const translate = (g, dlng, dlat) => {
        const m = ([lng, lat]) => [lng + dlng, lat + dlat];
        if (g.type === 'Polygon') return { type: 'Polygon', coordinates: [g.coordinates[0].map(m)] };
        if (g.type === 'LineString') return { type: 'LineString', coordinates: g.coordinates.map(m) };
        return { type: 'Point', coordinates: m(g.coordinates) };
    };

    // ── Map layers (lines, areas, decorations, draft) ───────────────────────────
    const shapes = () => displayData((board?.features ?? []).map((f) => ({ ...f, selected: f.id === selected })), colorOf);
    const draftData = () => {
        const kind = ITEMS[tool]?.kind;
        const feats = draft.map((p) => ({ type: 'Feature', geometry: { type: 'Point', coordinates: p }, properties: {} }));
        if (draft.length > 1) feats.push({ type: 'Feature', geometry: { type: 'LineString', coordinates: kind === 'area' ? [...draft, draft[0]] : draft }, properties: {} });
        return { type: 'FeatureCollection', features: feats };
    };
    const ensureLayers = () => {
        addSymbolImages(map, palette);
        const d = shapes();
        if (!map.getSource('sitac-shapes')) map.addSource('sitac-shapes', { type: 'geojson', data: d.shapes });
        if (!map.getSource('sitac-marks')) map.addSource('sitac-marks', { type: 'geojson', data: d.marks });
        if (!map.getSource('sitac-draft')) map.addSource('sitac-draft', { type: 'geojson', data: draftData() });
        [...symbolLayers(),
            { id: 'sitac-draft-line', type: 'line', source: 'sitac-draft', filter: ['==', ['geometry-type'], 'LineString'], paint: { 'line-color': palette.black, 'line-width': 2, 'line-dasharray': [2, 2] } },
            { id: 'sitac-draft-pt', type: 'circle', source: 'sitac-draft', filter: ['==', ['geometry-type'], 'Point'], paint: { 'circle-radius': 4, 'circle-color': palette.black } },
        ].forEach((layer) => { if (!map.getLayer(layer.id)) map.addLayer(layer); });
    };
    const refreshSources = () => {
        const d = shapes();
        map.getSource('sitac-shapes')?.setData(d.shapes);
        map.getSource('sitac-marks')?.setData(d.marks);
        map.getSource('sitac-draft')?.setData(draftData());
    };
    mapEl.addEventListener('ob:tacmap-style', () => { ensureLayers(); refreshSources(); });
    if (map.isStyleLoaded()) ensureLayers();

    // ── Markers (point symbols, texts, labels of shapes, live positions) ────────
    const quiet = (el, fn) => {
        el.addEventListener('mousedown', () => { tac.inspect = false; });
        el.addEventListener('touchstart', () => { tac.inspect = false; }, { passive: true });
        el.addEventListener('click', (e) => { e.stopPropagation(); fn?.(); setTimeout(() => { tac.inspect = true; }, 0); });
        if (fn) {
            // A symbol you can select is a button, from the keyboard too.
            el.setAttribute('role', 'button');
            el.tabIndex = 0;
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fn(); }
            });
        }
    };
    const putMarker = (key, lngLat, el, opts = {}) => {
        const preset = el.getAttribute('aria-label');
        const m = new maplibregl.Marker({ element: el, draggable: !!opts.drag, anchor: opts.anchor ?? 'center', rotation: opts.rotation ?? 0, rotationAlignment: 'map' })
            .setLngLat(lngLat).addTo(map);
        const spoken = preset ?? (el.textContent.replace(/\s+/g, ' ').trim() || el.title);
        // MapLibre 6 leaves the role of a custom marker to the application: aria-label needs one.
        if (spoken) {
            el.setAttribute('aria-label', spoken);
            if (!el.hasAttribute('role')) el.setAttribute('role', 'img');
        } else {
            el.setAttribute('aria-hidden', 'true');
        }
        if (opts.drag) {
            m.on('dragstart', () => { busy++; });
            m.on('dragend', async () => { busy--; await opts.drag(m.getLngLat()); });
        }
        markers.set(key, m);
    };
    const shapeCaption = (f) => [f.style?.position, f.style?.code, f.label, f.style?.time ? `${f.style.time}|` : null].filter(Boolean).join(' · ');

    const featureMarker = (f) => {
        const item = itemOf(f);
        const color = colorOf(f.style?.color ?? item?.colors[0] ?? 'black');
        const drag = moving() ? (ll) => saveGeometry(f, { type: 'Point', coordinates: [ll.lng, ll.lat] }) : null;
        if (f.kind === 'point') {
            const el = node('div', 'ob-sitac-sym');
            el.style.setProperty('--sitac-s', String(f.style?.size ?? 1));
            el.append(pointSvg(f.symbol ?? 'incident.star', color, f.style ?? {}, f.label ?? ''));
            const caption = ['means.unit', 'means.other', 'means.pc', 'means.transit', 'means.infra', 'terrain.spot_height', 'terrain.level', 'context.wind', 'context.time'].includes(f.symbol) ? null : f.label;
            if (caption) el.append(node('span', 'ob-sitac-caption', caption));
            el.classList.toggle('is-selected', f.id === selected);
            el.title = t.symbols[f.symbol] ?? '';
            const visible = el.textContent.replace(/\s+/g, ' ').trim();
            el.setAttribute('aria-label', visible ? `${el.title} ${visible}` : el.title);
            quiet(el, () => select(f.id));
            putMarker(`f${f.id}`, f.geometry.coordinates, el, { rotation: ['terrain.slope', 'context.wind', 'means.transit'].includes(f.symbol) ? (f.style?.rotation ?? 0) : 0, drag });
        } else if (f.kind === 'text') {
            const el = node('div', 'ob-sitac-txt', f.label || '…');
            el.style.setProperty('--sitac-c', color);
            el.style.setProperty('--sitac-s', String(f.style?.size ?? 1));
            el.classList.toggle('is-selected', f.id === selected);
            quiet(el, () => select(f.id));
            putMarker(`f${f.id}`, f.geometry.coordinates, el, { rotation: f.style?.rotation ?? 0, drag });
        } else {
            const caption = shapeCaption(f);
            const dots = f.symbol === 'sector.geo' ? '●'.repeat(Math.max(2, f.style?.level ?? 2)) : '';
            if (!caption && !dots) return;
            const el = node('div', 'ob-sitac-caption ob-sitac-shape-caption');
            el.style.setProperty('--sitac-c', color);
            if (dots) el.append(node('span', 'ob-sitac-dots', dots));
            if (caption) el.append(node('span', '', caption));
            quiet(el, () => select(f.id));
            const cs = f.geometry.type === 'LineString' ? f.geometry.coordinates : null;
            putMarker(`f${f.id}`, cs ? cs[Math.floor(cs.length / 2)] : centroid(f.geometry), el, { anchor: cs ? 'bottom' : 'center' });
        }
    };

    // Engaged means drawn with the chart: a team is a unit (green, secours à personnes), an
    // intervention a green star, a victim centre a reception infrastructure.
    const liveMarker = (type, item, title, cls, caption) => {
        if (!item.at) return;
        const el = node('div', `ob-sitac-sym ob-sitac-live ${cls}`);
        const green = colorOf('green');
        el.append(type === 'Q' ? pointSvg('means.unit', green, { level: 1 }, title)
            : type === 'I' ? pointSvg('incident.star', green, {}, '')
                : pointSvg('means.infra', green, { code: 'CAV' }, ''));
        if (caption) {
            const cap = node('span', 'ob-sitac-caption ob-sitac-live-caption', caption);
            if (item.color) cap.style.setProperty('--sitac-c', item.color);
            el.append(cap);
        }
        el.title = title;
        quiet(el);
        putMarker(`${type}${item.id}`, [item.at[1], item.at[0]], el, {
            drag: edit && mode === 'objects' ? async (ll) => { await action({ action: 'move', type, id: item.id, lat: ll.lat, lng: ll.lng }); etag = null; await load(); } : null,
        });
    };

    const render = () => {
        if (!board) return;
        if (selected !== null && !board.features.some((f) => f.id === selected)) selected = null;
        markers.forEach((m) => m.remove());
        markers.clear();
        board.features.forEach(featureMarker);
        board.teams.forEach((x) => liveMarker('Q', x, x.name, 'is-team', x.status_label));
        board.interventions.forEach((x) => liveMarker('I', x, x.title, x.closed ? 'is-intervention is-closed' : 'is-intervention', x.title));
        board.cavs.forEach((x) => liveMarker('C', x, x.name, x.open ? 'is-cav' : 'is-cav is-closed', x.name));
        refreshSources();
        renderLists();
        renderSelection();
    };

    // ── Editing ─────────────────────────────────────────────────────────────────
    const find = (id) => board?.features.find((f) => f.id === id) ?? null;
    const replace = (f) => {
        const i = board.features.findIndex((x) => x.id === f.id);
        if (i >= 0) board.features[i] = f; else board.features.push(f);
        etag = null;
    };
    const setUndo = () => { root.querySelector('[data-undo]')?.toggleAttribute('disabled', undo.length === 0); };
    const remember = (entry) => { undo.push(entry); if (undo.length > 100) undo.shift(); setUndo(); };
    const create = async (data) => {
        const f = await send(root.dataset.features, 'POST', data);
        replace(f);
        remember({ op: 'create', id: f.id });
        selected = f.id;
        render();
    };
    const patch = async (f, changes, record = true) => {
        if (record) remember({ op: 'update', id: f.id, before: { geometry: f.geometry, label: f.label ?? '', style: f.style } });
        const next = await send(featureUrl(f.id), 'PATCH', changes);
        replace(next);
        render();
        return next;
    };
    const saveGeometry = (f, geometry) => patch(f, { geometry });
    let chain = Promise.resolve();
    const queue = (fn) => { chain = chain.then(fn, fn); return chain; };
    const remove = async (f) => {
        if (!(await window.obDialog.confirm(t.confirm_delete, { danger: true }))) return;
        await send(featureUrl(f.id), 'DELETE');
        board.features = board.features.filter((x) => x.id !== f.id);
        etag = null;
        remember({ op: 'delete', id: f.id });
        selected = null;
        render();
    };
    const undoLast = async () => {
        if (replay) return;
        const last = undo.pop();
        setUndo();
        if (!last) { hint.textContent = t.undo_empty; return; }
        if (last.op === 'create') {
            await send(featureUrl(last.id), 'DELETE');
            board.features = board.features.filter((x) => x.id !== last.id);
            if (selected === last.id) selected = null;
        } else if (last.op === 'delete') {
            replace(await send(featureUrl(last.id, '/restore'), 'POST'));
        } else if (find(last.id)) {
            replace(await send(featureUrl(last.id), 'PATCH', last.before));
        }
        etag = null;
        render();
    };

    // ── Selection panel: the fields of the selected symbol ──────────────────────
    const selPanel = root.querySelector('[data-selection-panel]');
    const selForm = root.querySelector('[data-selection]');
    const select = (id) => {
        if (!edit || tool !== 'select') return;
        selected = id;
        base = null;
        render();
    };
    const field = (labelText, input) => {
        const wrap = node('label', 'ob-sitac-field');
        wrap.append(node('span', 'small', labelText), input);
        return wrap;
    };
    const renderSelection = () => {
        if (!selPanel) return;
        const f = find(selected);
        selPanel.hidden = !f;
        if (!f || selForm.contains(document.activeElement)) return;
        const item = itemOf(f);
        root.querySelector('[data-selection-kind]').textContent = t.symbols[item.code] ?? t[`kind_${f.kind}`];
        const s = f.style ?? {};
        const fields = item.fields ?? [];
        const kids = [];
        // The card stays while its fields have the focus: read the element as it is now.
        const now = () => find(f.id) ?? f;
        // Changes are saved one after the other, each on top of the previous one.
        const setStyle = (key, value) => queue(() => { const cur = now(); return patch(cur, { style: { ...(cur.style ?? {}), [key]: value } }); });

        if (fields.includes('label') || f.kind === 'text') {
            const input = node('input', 'form-control form-control-sm');
            input.maxLength = 120;
            input.value = f.label ?? '';
            input.dataset.field = 'label';
            input.addEventListener('change', () => queue(() => patch(now(), { label: input.value })));
            kids.push(field(t.fields.label, input));
        }
        if (item.colors.length > 1) {
            const sel = node('select', 'form-select form-select-sm');
            sel.dataset.field = 'color';
            item.colors.forEach((c) => sel.append(new Option(t.colors[c], c, false, (s.color ?? item.colors[0]) === c)));
            sel.addEventListener('change', () => setStyle('color', sel.value));
            kids.push(field(t.color, sel));
        }
        if (fields.includes('planned')) {
            const box = node('input', 'form-check-input me-2');
            box.type = 'checkbox';
            box.checked = !!s.planned;
            box.dataset.field = 'planned';
            box.addEventListener('change', () => setStyle('planned', box.checked));
            const wrap = node('label', 'form-check small');
            wrap.append(box, t.fields.planned);
            kids.push(wrap);
        }
        if (fields.includes('level') && t.levels[item.code]) {
            const sel = node('select', 'form-select form-select-sm');
            sel.dataset.field = 'level';
            Object.entries(t.levels[item.code]).forEach(([v, l]) => sel.append(new Option(l, v, false, String(s.level ?? Object.keys(t.levels[item.code])[0]) === v)));
            sel.addEventListener('change', () => setStyle('level', Number(sel.value)));
            kids.push(field(t.fields.level, sel));
        }
        if (fields.includes('code')) {
            const sel = node('select', 'form-select form-select-sm');
            sel.dataset.field = 'code';
            const codes = item.code === 'means.infra' ? INFRA_CODES : ACTION_CODES;
            const names = item.code === 'means.infra' ? t.infra_codes : t.action_codes;
            sel.append(new Option('—', '', false, !s.code));
            codes.forEach((c) => sel.append(new Option(`${c} : ${names[c]}`, c, false, s.code === c)));
            sel.addEventListener('change', () => setStyle('code', sel.value));
            kids.push(field(t.fields.code, sel));
        }
        ['position', 'time'].filter((k) => fields.includes(k)).forEach((k) => {
            const input = node('input', 'form-control form-control-sm');
            input.maxLength = k === 'time' ? 5 : 8;
            input.value = s[k] ?? '';
            input.dataset.field = k;
            input.addEventListener('change', () => setStyle(k, input.value));
            kids.push(field(t.fields[k], input));
        });
        if (f.kind === 'line' && !item.code.startsWith('route.') && item.code !== 'action.offensive') {
            const r = node('input', 'form-range');
            Object.assign(r, { type: 'range', min: 1, max: 12, step: 1, value: s.width ?? 3 });
            r.dataset.field = 'width';
            r.addEventListener('change', () => setStyle('width', Number(r.value)));
            kids.push(field(t.width, r));
        }
        if (f.kind !== 'point' || fields.includes('rotation')) {
            const r = node('input', 'form-range');
            const now = f.kind === 'line' || f.kind === 'area' ? 0 : ((s.rotation ?? 0) > 180 ? (s.rotation ?? 0) - 360 : (s.rotation ?? 0));
            Object.assign(r, { type: 'range', min: -180, max: 180, step: 5, value: now });
            r.dataset.field = 'rotation';
            r.addEventListener('input', () => {
                if (f.kind !== 'line' && f.kind !== 'area') return;
                base ??= f.geometry;
                board.features = board.features.map((x) => (x.id === f.id ? { ...f, geometry: rotate(base, Number(r.value)) } : x));
                refreshSources();
            });
            r.addEventListener('change', async () => {
                const angle = Number(r.value);
                if (f.kind !== 'line' && f.kind !== 'area') { await setStyle('rotation', angle); return; }
                if (!base) return;
                const before = base;
                base = null;
                remember({ op: 'update', id: f.id, before: { geometry: before, label: f.label ?? '', style: s } });
                await patch(f, { geometry: rotate(before, angle) }, false);
            });
            kids.push(field(t.fields.rotation, r));
        }
        const sizes = node('div', 'd-flex align-items-center gap-1');
        sizes.append(node('span', 'small me-auto', t.size));
        [['0.8', 'fa-compress-alt', t.smaller], ['1.25', 'fa-expand-alt', t.larger]].forEach(([factor, icon, label]) => {
            const b = node('button', 'btn btn-sm ob-sitac-tool');
            b.type = 'button';
            b.setAttribute('aria-label', label);
            b.append(Object.assign(node('i', `fas ${icon}`), { ariaHidden: 'true' }));
            b.addEventListener('click', () => {
                const cur = now();
                if (cur.kind === 'line' || cur.kind === 'area') patch(cur, { geometry: scale(cur.geometry, Number(factor)) });
                else setStyle('size', Math.round(Math.max(0.5, Math.min(3, (cur.style?.size ?? 1) * Number(factor))) * 100) / 100);
            });
            sizes.append(b);
        });
        kids.push(sizes);
        kids.push(node('p', 'text-muted small mb-0', t.move_hint));
        const del = node('button', 'btn btn-sm btn-outline-danger');
        del.type = 'button';
        del.dataset.delete = '';
        del.append(Object.assign(node('i', 'fas fa-trash me-1'), { ariaHidden: 'true' }), t.delete);
        del.addEventListener('click', () => remove(now()));
        kids.push(del);
        selForm.replaceChildren(...kids);
    };

    // ── Stencil (catalogue) and tools ───────────────────────────────────────────
    const catalog = root.querySelector('[data-catalog]');
    const pickHint = (code) => (ITEMS[code].kind === 'line' ? t.pick_line : ITEMS[code].kind === 'area' ? t.pick_area : ITEMS[code].kind === 'text' ? t.pick_text : t.pick_point);
    const setTool = (next) => {
        tool = next;
        live = null;
        draft = [];
        if (tool !== 'select') selected = null;
        root.querySelectorAll('[data-tool]').forEach((b) => {
            b.classList.toggle('active', b.dataset.tool === tool);
            b.setAttribute('aria-pressed', String(b.dataset.tool === tool));
        });
        const kind = ITEMS[tool]?.kind;
        root.querySelector('[data-tool-cancel]')?.toggleAttribute('hidden', tool === 'select');
        root.querySelector('[data-finish]')?.toggleAttribute('hidden', kind !== 'line' && kind !== 'area');
        hint.textContent = tool === 'select' ? (edit ? t[`help_${mode}`] : defaultHint) : `${t.symbols[tool]} : ${pickHint(tool)}`;
        map.getCanvas().style.cursor = tool === 'select' ? '' : 'crosshair';
        if (kind === 'line' || kind === 'area') map.doubleClickZoom.disable(); else map.doubleClickZoom.enable();
        render();
    };
    const preview = (item) => {
        const box = node('span', 'ob-sitac-chip');
        if (item.kind === 'point') {
            box.append(pointSvg(item.code, colorOf(item.colors[0]), {}, ''));
        } else {
            const svgNs = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(svgNs, 'svg');
            svg.setAttribute('viewBox', '0 0 40 20');
            svg.setAttribute('width', '40');
            svg.setAttribute('height', '20');
            const path = document.createElementNS(svgNs, 'path');
            const c = colorOf(item.colors[0]);
            path.setAttribute('d', item.kind === 'area' ? 'M4 4 L36 3 L34 17 L6 16 Z' : item.code === 'action.recon' ? 'M2 14 L14 14 L14 6 L26 6 L26 14 L36 14' : 'M2 10 L36 10');
            path.setAttribute('fill', item.kind === 'area' && item.code === 'free.area' ? c : 'none');
            path.setAttribute('fill-opacity', '0.2');
            path.setAttribute('stroke', c);
            path.setAttribute('stroke-width', item.code === 'action.offensive' ? '5' : '2.5');
            if (item.code === 'sector.geo') path.setAttribute('stroke-dasharray', '6 2 1 2');
            if (item.code === 'route.limited') path.setAttribute('stroke-dasharray', '');
            svg.append(path);
            if (['route.penetrante', 'action.offensive', 'action.recon', 'route.oneway', 'action.noria'].includes(item.code)) {
                const head = document.createElementNS(svgNs, 'path');
                head.setAttribute('d', item.code === 'action.recon' ? 'M33 10 L40 14 L33 18 Z' : 'M32 4 L40 10 L32 16 Z');
                head.setAttribute('fill', c);
                svg.append(head);
            }
            if (item.code === 'route.blocked') {
                const x = document.createElementNS(svgNs, 'path');
                x.setAttribute('d', 'M14 2 L26 18 M26 2 L14 18');
                x.setAttribute('stroke', c);
                x.setAttribute('stroke-width', '3');
                svg.append(x);
            }
            box.append(svg);
        }
        return box;
    };
    if (catalog) {
        CATALOG.forEach((el) => {
            const det = node('details', 'ob-sitac-element');
            det.open = el.element === 'incident' || el.element === 'means';
            det.append(node('summary', '', t.elements[el.element]));
            el.groups.forEach((g) => {
                if (el.groups.length > 1) det.append(node('div', 'ob-sitac-group', t.groups[g.group]));
                const grid = node('div', 'ob-sitac-grid');
                g.items.forEach((item) => {
                    const b = node('button', 'ob-sitac-symbtn');
                    b.type = 'button';
                    b.dataset.tool = item.code;
                    b.setAttribute('aria-pressed', 'false');
                    b.title = t.symbols[item.code];
                    b.append(preview(item), node('span', 'ob-sitac-symname', t.symbols[item.code]));
                    b.addEventListener('click', () => {
                        setTool(tool === item.code ? 'select' : item.code);
                    });
                    grid.append(b);
                });
                det.append(grid);
            });
            catalog.append(det);
        });
        root.querySelector('[data-stencil-search]')?.addEventListener('input', (e) => {
            const q = e.target.value.trim().toLowerCase();
            catalog.querySelectorAll('.ob-sitac-symbtn').forEach((b) => { b.hidden = q !== '' && !b.title.toLowerCase().includes(q); });
            catalog.querySelectorAll('.ob-sitac-element').forEach((d) => {
                if (q) d.open = [...d.querySelectorAll('.ob-sitac-symbtn')].some((b) => !b.hidden);
            });
        });
    }
    const setMode = (next) => {
        mode = next;
        localStorage.setItem('sitac.mode', mode);
        root.querySelectorAll('[data-mode]').forEach((b) => {
            b.setAttribute('aria-checked', String(b.dataset.mode === mode));
            b.classList.toggle('active', b.dataset.mode === mode);
        });
        root.classList.toggle('is-objects', mode === 'objects');
        setTool('select');
    };
    root.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));
    root.querySelector('[data-tool-cancel]')?.addEventListener('click', () => setTool('select'));
    root.querySelector('[data-undo]')?.addEventListener('click', undoLast);

    const defaults = (code) => {
        const item = ITEMS[code];
        const style = { color: item.colors[0] };
        if (item.kind === 'line') style.width = 3;
        if (t.levels[code]) style.level = Number(Object.keys(t.levels[code])[0]);
        return style;
    };
    const finish = async () => {
        const code = tool;
        const kind = ITEMS[code]?.kind;
        const pts = draft;
        if ((kind === 'line' && pts.length < 2) || (kind === 'area' && pts.length < 3)) return;
        setTool('select');
        await create({
            kind,
            symbol: code,
            geometry: kind === 'line' ? { type: 'LineString', coordinates: pts } : { type: 'Polygon', coordinates: [[...pts, pts[0]]] },
            style: defaults(code),
        });
    };
    root.querySelector('[data-finish]')?.addEventListener('click', finish);
    const shapeAt = (point) => {
        const layers = HIT_LAYERS.filter((l) => map.getLayer(l));
        const hits = layers.length ? map.queryRenderedFeatures([[point.x - 5, point.y - 5], [point.x + 5, point.y + 5]], { layers }) : [];
        return hits.length ? Number(hits[0].properties.id) : null;
    };

    // Clicks: drawing, placing a live item, selecting; the data card only otherwise.
    map.on('mousedown', (e) => {
        if (!edit) return;
        const shape = tool === 'select' ? shapeAt(e.point) : null;
        tac.inspect = tool === 'select' && !live && shape === null;
        if (shape !== null && shape === selected && moving()) {
            const f = find(shape);
            const start = e.lngLat;
            const before = f.geometry;
            busy++;
            map.dragPan.disable();
            const moveFn = (ev) => {
                board.features = board.features.map((x) => (x.id === f.id ? { ...f, geometry: translate(before, ev.lngLat.lng - start.lng, ev.lngLat.lat - start.lat) } : x));
                refreshSources();
            };
            map.on('mousemove', moveFn);
            map.once('mouseup', async (ev) => {
                map.off('mousemove', moveFn);
                map.dragPan.enable();
                busy--;
                const dlng = ev.lngLat.lng - start.lng;
                const dlat = ev.lngLat.lat - start.lat;
                if (Math.abs(dlng) + Math.abs(dlat) < 1e-9) return;
                remember({ op: 'update', id: f.id, before: { geometry: before, label: f.label ?? '', style: f.style } });
                await patch(f, { geometry: translate(before, dlng, dlat) }, false);
            });
        }
    });
    map.on('click', async (e) => {
        setTimeout(() => { tac.inspect = true; }, 0);
        if (!edit) return;
        const at = [e.lngLat.lng, e.lngLat.lat];
        const kind = ITEMS[tool]?.kind;
        if (live) {
            const current = live;
            setTool('select');
            await action({ action: 'move', type: current.type, id: current.id, lat: e.lngLat.lat, lng: e.lngLat.lng });
            etag = null;
            await load();
        } else if (kind === 'point') {
            const code = tool;
            setTool('select');
            await create({ kind: 'point', symbol: code, geometry: { type: 'Point', coordinates: at }, style: defaults(code) });
        } else if (kind === 'text') {
            const label = await window.obDialog.prompt(t.text_prompt, '');
            const code = tool;
            setTool('select');
            if (label) await create({ kind: 'text', symbol: code, label, geometry: { type: 'Point', coordinates: at }, style: defaults(code) });
        } else if (kind === 'line' || kind === 'area') {
            draft.push(at);
            refreshSources();
        } else {
            const shape = shapeAt(e.point);
            if (shape !== selected) { selected = shape; base = null; render(); }
        }
    });
    map.on('dblclick', (e) => {
        const kind = ITEMS[tool]?.kind;
        if (kind !== 'line' && kind !== 'area') return;
        e.preventDefault();
        draft.pop(); // the second click of the double-click added a duplicate vertex
        finish();
    });
    document.addEventListener('keydown', (e) => {
        if (!edit || e.target.closest?.('input, textarea, select, [contenteditable]')) return;
        if (e.key === 'Escape') { if (tool !== 'select' || live) setTool('select'); else if (selected !== null) { selected = null; render(); } }
        else if (e.key === 'Enter' && ['line', 'area'].includes(ITEMS[tool]?.kind)) finish();
        else if ((e.key === 'Delete' || e.key === 'Backspace') && selected !== null) { e.preventDefault(); remove(find(selected)); }
        else if (e.key.toLowerCase() === 'z' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); undoLast(); }
    });

    // ── Panels: fold, kept per user ─────────────────────────────────────────────
    const folds = JSON.parse(localStorage.getItem(PANELS_KEY) || '{}');
    root.querySelectorAll('[data-panel]').forEach((panel) => {
        const btn = panel.querySelector('[data-panel-toggle]');
        const name = panel.dataset.panel;
        const apply = (open) => {
            btn.setAttribute('aria-expanded', String(open));
            btn.title = open ? t.panel_fold : t.panel_unfold;
            panel.classList.toggle('is-folded', !open);
        };
        // Phones start with the panels folded, the map first (the selected element's card opens).
        // Below 1200 px the right-hand cards start folded too, to leave the map its middle.
        const narrow = window.matchMedia('(max-width: 1199.98px)').matches;
        apply(folds[name] ?? (name === 'selection' || (!phone() && !(narrow && ['live', 'snapshots'].includes(name)))));
        panel.obFold = apply;
        btn.addEventListener('click', () => {
            const open = btn.getAttribute('aria-expanded') !== 'true';
            apply(open);
            folds[name] = open;
            localStorage.setItem(PANELS_KEY, JSON.stringify(folds));
        });
    });

    // ── Phones: the map only; « Résumé » opens a sheet with the names / icons switches,
    // the engaged means and the frozen situations. A tap on the map closes it.
    const summaryBtn = root.querySelector('[data-summary]');
    const showSummary = (open) => {
        root.classList.toggle('is-summary-open', open);
        summaryBtn?.setAttribute('aria-expanded', String(open));
        if (open) root.querySelectorAll('[data-panel]').forEach((p) => p.obFold?.(true));
    };
    summaryBtn?.addEventListener('click', () => showSummary(!root.classList.contains('is-summary-open')));
    const syncShow = () => root.querySelectorAll('[data-summary-toggle]').forEach((b) => b.setAttribute('aria-pressed', String(tac.show[b.dataset.summaryToggle] !== false)));
    root.querySelectorAll('[data-summary-toggle]').forEach((b) => b.addEventListener('click', () => {
        root.querySelector(`[data-tacmap-toggle="${CSS.escape(b.dataset.summaryToggle)}"]`)?.click();
        syncShow();
    }));
    syncShow();
    if (small) {
        root.classList.add('is-phone');
        map.on('click', () => showSummary(false));
    }

    // ── Full screen (this page; on the desk the window's title bar does it) ─────
    const fsBtn = root.querySelector('[data-fullscreen]');
    fsBtn?.addEventListener('click', () => { if (document.fullscreenElement) document.exitFullscreen(); else root.requestFullscreen?.(); });
    document.addEventListener('fullscreenchange', () => {
        const on = document.fullscreenElement === root;
        fsBtn?.setAttribute('aria-pressed', String(on));
        fsBtn?.querySelector('i')?.classList.toggle('fa-compress', on);
        fsBtn?.querySelector('i')?.classList.toggle('fa-expand', !on);
        map.resize();
    });
    window.addEventListener('resize', () => map.resize());

    // ── Lists (teams, interventions, centres, snapshots) ────────────────────────
    const placeButton = (type, id, name) => {
        const b = node('button', 'btn btn-link btn-sm p-0 ms-1 ob-sitac-place', t.place);
        b.type = 'button';
        b.addEventListener('click', () => {
            setTool('select');
            live = { type, id, label: name };
            hint.textContent = t.pick_live.replace(':what', name);
            map.getCanvas().style.cursor = 'crosshair';
            root.querySelector('[data-tool-cancel]')?.removeAttribute('hidden');
        });
        return b;
    };
    const fill = (key, items, empty, row) => {
        const ul = root.querySelector(`[data-list="${key}"]`);
        ul.replaceChildren();
        if (!items.length) ul.append(node('li', 'text-muted', empty));
        items.forEach((x) => ul.append(row(x)));
    };
    const renderLists = () => {
        fill('teams', board.teams, t.empty_teams, (x) => {
            const li = node('li', 'mb-2');
            const name = node('div', 'fw-semibold', x.name + (x.reinforcement ? ` (${t.reinforcement})` : ''));
            name.append(' ', node('small', 'text-muted', x.at ? t.placed : t.not_placed));
            if (edit) name.append(placeButton('Q', x.id, x.name));
            li.append(name);
            if (edit) {
                const sel = node('select', 'form-select form-select-sm mt-1');
                sel.setAttribute('aria-label', `${t.status} ${x.name}`);
                board.statuses.forEach((s) => sel.append(new Option(s.IS_DESCRIPTION, s.IS_ID, false, Number(s.IS_ID) === x.status)));
                sel.addEventListener('change', async () => { await action({ action: 'status', id: x.id, status: Number(sel.value) }); etag = null; await load(); });
                li.append(sel);
            } else if (x.status_label) {
                li.append(node('div', '', x.status_label));
            }
            return li;
        });
        fill('interventions', board.interventions, t.empty_interventions, (x) => {
            const li = node('li', '', x.title + (x.closed ? ` (${t.closed})` : ''));
            if (edit) li.append(placeButton('I', x.id, x.title));
            return li;
        });
        fill('cavs', board.cavs, '—', (x) => {
            const li = node('li', '', x.name);
            if (edit) li.append(placeButton('C', x.id, x.name));
            return li;
        });
    };
    const timeFmt = new Intl.DateTimeFormat(intlLocale(), { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
    const snapName = (s) => `${timeFmt.format(new Date(s.taken_at))} · ${s.label ?? (s.reason === 'log' ? t.snapshot_log : t.snapshot_manual)}`;
    let snapshotList = []; // oldest first
    const loadSnapshots = async () => {
        const r = await fetch(root.dataset.snapshots, { headers: { Accept: 'application/json' } });
        if (!r.ok) return;
        const list = await r.json();
        snapshotList = [...list].reverse();
        fill('snapshots', list, t.snapshots_empty, (s) => {
            const li = node('li', 'mb-1 d-flex align-items-center gap-1');
            li.append(node('span', 'flex-grow-1', snapName(s)));
            const b = node('button', 'btn btn-link btn-sm p-0 ob-sitac-place', t.replay);
            b.type = 'button';
            b.setAttribute('aria-label', `${t.replay} ${snapName(s)}`);
            b.addEventListener('click', () => showSnapshot(snapshotList.findIndex((x) => x.id === s.id)));
            li.append(b);
            return li;
        });
        if (timeline) {
            timeline.hidden = snapshotList.length === 0;
            range.max = String(Math.max(0, snapshotList.length - 1));
        }
    };

    // ── Timeline replay: a frozen situation shown read-only on the map ──────────
    const timeline = root.querySelector('[data-replay]');
    const range = root.querySelector('[data-replay-range]');
    const playBtn = root.querySelector('[data-replay-play]');
    const liveBtn = root.querySelector('[data-replay-live]');
    const fromSnapshot = (geo) => {
        const out = { ...liveBoard, features: [], teams: [], interventions: [], cavs: [] };
        (geo.features ?? []).forEach(({ geometry, properties: p }) => {
            const at = geometry?.type === 'Point' ? [geometry.coordinates[1], geometry.coordinates[0]] : null;
            if (p.live === 'team') out.teams.push({ id: p.id, name: p.label, status_label: p.status, at });
            else if (p.live === 'intervention') out.interventions.push({ id: p.id, title: p.label, closed: !!p.closed, at });
            else if (p.live === 'cav') out.cavs.push({ id: p.id, name: p.label, open: true, at });
            else out.features.push({ id: p.id, kind: p.kind, symbol: p.symbol, label: p.label, style: p.style ?? {}, geometry });
        });
        return out;
    };
    const stopPlay = () => {
        if (replay?.timer) clearInterval(replay.timer);
        if (replay) replay.timer = null;
        playBtn?.setAttribute('aria-pressed', 'false');
        playBtn?.querySelector('i')?.classList.replace('fa-pause', 'fa-play');
    };
    async function showSnapshot(index) {
        const s = snapshotList[index];
        if (!s) return;
        const r = await fetch(`${root.dataset.snapshots}/${s.id}`, { headers: { Accept: 'application/geo+json' } });
        if (!r.ok) { window.obDialog.alert(t.error); return; }
        const geo = await r.json();
        if (!replay) {
            setTool('select');
            liveBoard = board;
            replay = { index, timer: null };
            edit = false;
            selected = null;
            root.classList.add('is-replay');
            if (liveBtn) liveBtn.hidden = false;
        }
        replay.index = index;
        replay.snapshot = s;
        if (range) { range.value = String(index); range.setAttribute('aria-valuetext', snapName(s)); }
        board = fromSnapshot(geo);
        render();
        hint.textContent = t.replay_banner.replace(':time', snapName(s));
    }
    const leaveReplay = () => {
        if (!replay) return;
        stopPlay();
        replay = null;
        edit = editable;
        board = liveBoard ?? board;
        liveBoard = null;
        root.classList.remove('is-replay');
        if (liveBtn) liveBtn.hidden = true;
        hint.textContent = defaultHint;
        etag = null;
        render();
        load();
    };
    range?.addEventListener('input', () => { stopPlay(); showSnapshot(Number(range.value)); });
    liveBtn?.addEventListener('click', leaveReplay);
    playBtn?.addEventListener('click', async () => {
        if (replay?.timer) { stopPlay(); return; }
        const start = replay && replay.index < snapshotList.length - 1 ? replay.index : 0;
        await showSnapshot(start);
        playBtn.setAttribute('aria-pressed', 'true');
        playBtn.querySelector('i')?.classList.replace('fa-play', 'fa-pause');
        replay.timer = setInterval(() => {
            if (replay.index >= snapshotList.length - 1) stopPlay();
            else showSnapshot(replay.index + 1);
        }, 1800);
    });

    // ── A3 print of the map as shown (live or replayed) ─────────────────────────
    root.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', async () => {
        if (!board || b.disabled) return;
        const win = window.open('', '_blank');
        b.disabled = true;
        const before = hint.textContent;
        hint.textContent = t.print_busy;
        const keep = selected;
        selected = null;
        render();
        try {
            const body = await captureSitac(tac, mapEl, board, t, colorOf);
            if (replay?.snapshot) body.snapshot = replay.snapshot.id;
            const r = await fetch(root.dataset.printUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/pdf', 'Content-Type': 'application/json' },
                body: JSON.stringify(body),
            });
            if (!r.ok) throw new Error('print');
            const url = URL.createObjectURL(await r.blob());
            if (win) win.location.href = url;
            else Object.assign(document.createElement('a'), { href: url, download: `sitac-${code}.pdf` }).click();
            setTimeout(() => URL.revokeObjectURL(url), 60000);
        } catch {
            win?.close();
            window.obDialog.alert(t.print_failed);
        } finally {
            b.disabled = false;
            hint.textContent = before;
            if (!replay) { selected = keep; render(); }
        }
    }));
    root.querySelector('[data-snapshot]')?.addEventListener('click', async () => {
        const label = await window.obDialog.prompt(t.snapshot_label, '');
        if (label === null) return;
        await send(root.dataset.snapshots, 'POST', { label });
        // A replay started meanwhile keeps its banner.
        if (!replay) hint.textContent = t.snapshot_taken;
        loadSnapshots();
    });

    // ── View ────────────────────────────────────────────────────────────────────
    const fit = () => {
        const pts = [
            ...(board?.features ?? []).flatMap((f) => coordsOf(f.geometry)),
            ...[...(board?.teams ?? []), ...(board?.interventions ?? []), ...(board?.cavs ?? [])].filter((x) => x.at).map((x) => [x.at[1], x.at[0]]),
        ];
        if (pts.length) {
            const b = pts.reduce((acc, p) => acc.extend(p), new maplibregl.LngLatBounds(pts[0], pts[0]));
            map.fitBounds(b, { maxZoom: 17, padding: 60, duration: 0 });
        } else if (board?.view.center) {
            map.jumpTo({ center: [board.view.center[1], board.view.center[0]], zoom: board.view.zoom });
        }
    };
    root.querySelectorAll('[data-center]').forEach((b) => b.addEventListener('click', () => { localStorage.removeItem(centerKey); fit(); }));
    map.on('moveend', () => {
        if (!positioned) return;
        const c = map.getCenter();
        localStorage.setItem(centerKey, JSON.stringify([c.lng, c.lat, map.getZoom(), map.getBearing(), map.getPitch()]));
    });
    let zoomTimer;
    map.on('zoomend', () => {
        if (!edit || !board?.view.center) return;
        clearTimeout(zoomTimer);
        zoomTimer = setTimeout(() => action({ action: 'zoom', zoom: Math.max(1, Math.min(19, Math.round(map.getZoom()))) }).catch(() => {}), 800);
    });

    if (edit) setMode(mode);
    load().then(() => {
        const saved = JSON.parse(localStorage.getItem(centerKey) || 'null');
        if (saved) map.jumpTo({ center: [saved[0], saved[1]], zoom: saved[2], bearing: saved[3] ?? 0, pitch: saved[4] ?? 0 });
        else fit();
        positioned = true;
        loadSnapshots();
    });
    setInterval(() => {
        if (replay || busy || draft.length || live || document.hidden || selForm?.contains(document.activeElement)) return;
        load().then((changed) => { if (changed) loadSnapshots(); });
    }, 15000);
}
