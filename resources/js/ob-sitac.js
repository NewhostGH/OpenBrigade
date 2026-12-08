// Activité ▸ SITAC (#55): Leaflet board of an activity. Flags, four coloured
// traces, teams, interventions and victim centres, saved through one JSON
// endpoint. Texts are inserted with textContent only.
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';

const root = document.querySelector('[data-sitac]');
if (root) {
    const t = JSON.parse(root.dataset.i18n);
    const edit = root.dataset.edit === '1';
    const code = root.dataset.code;
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const centerKey = `sitac.center.${code}`;
    const fallback = JSON.parse(root.dataset.default);
    const hint = root.querySelector('[data-hint]');
    const defaultHint = hint.textContent;

    const map = L.map('sitacMap');
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; OpenStreetMap',
    }).addTo(map);
    const layer = L.layerGroup().addTo(map);
    let board = null;
    let tool = null; // {type, id?, label}
    let dragging = false;

    const post = async (body) => {
        const r = await fetch(root.dataset.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });
        if (!r.ok) { window.obDialog.alert(t.error); throw new Error('sitac'); }
        return r.json();
    };

    const icon = (html, cls = '') => L.divIcon({ className: 'ob-sitac-icon ' + cls, html, iconSize: null });
    const label = (text, color) => {
        const span = document.createElement('span');
        span.style.cssText = `background:var(--ob-surface-solid);border:2px solid ${color};border-radius:var(--ob-radius-sm);padding:1px 4px;font-size:var(--font-size-xs);white-space:nowrap;`;
        span.textContent = text;
        return span.outerHTML;
    };
    const dot = (color) => `<span style="display:block;width:12px;height:12px;border-radius:50%;background:${color};border:2px solid var(--ob-surface-solid)"></span>`;

    const draggable = (marker, type, id, after) => {
        if (!edit) return marker;
        marker.dragging?.enable();
        marker.on('dragstart', () => { dragging = true; });
        marker.on('dragend', async () => {
            dragging = false;
            const p = marker.getLatLng();
            await post({ action: 'move', type, id, lat: p.lat, lng: p.lng });
            after?.(p);
        });
        return marker;
    };

    const popup = (title, actions) => {
        const box = document.createElement('div');
        const strong = document.createElement('strong');
        strong.textContent = title;
        box.append(strong);
        actions.forEach(([text, fn]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-link btn-sm d-block p-0';
            b.textContent = text;
            b.addEventListener('click', fn);
            box.append(b);
        });
        return box;
    };

    const remove = async (type, id) => {
        if (!(await window.obDialog.confirm(t.confirm_remove, { danger: true }))) return;
        await post({ action: 'remove', type, id });
        await load();
    };

    const render = () => {
        layer.clearLayers();
        board.flags.forEach((f) => {
            const m = L.marker(f.at, { icon: icon('<i class="fas fa-flag fa-lg" style="color:red"></i>'), draggable: edit }).addTo(layer);
            m.bindTooltip(f.text || t.flag, { permanent: !!f.text, direction: 'right' });
            if (edit) {
                m.bindPopup(popup(f.text || t.flag, [
                    [t.rename, async () => {
                        const text = await window.obDialog.prompt(t.flag_text, f.text);
                        if (text !== null) { await post({ action: 'rename', type: 'F', id: f.id, text }); await load(); }
                    }],
                    [t.remove, () => remove('F', f.id)],
                ]));
            }
            draggable(m, 'F', f.id);
        });
        board.traces.forEach((tr) => {
            const line = L.polyline(tr.points.map((p) => p.at), { color: tr.color, weight: 3 }).addTo(layer);
            tr.points.forEach((p, i) => {
                const m = L.marker(p.at, { icon: icon(dot(tr.color)), draggable: edit }).addTo(layer);
                if (edit) m.bindPopup(popup(t.traces[tr.type], [[t.remove, () => remove(String(tr.type), p.id)]]));
                draggable(m, String(tr.type), p.id, (pos) => {
                    const pts = line.getLatLngs();
                    pts[i] = pos;
                    line.setLatLngs(pts);
                });
            });
        });
        board.teams.filter((x) => x.at).forEach((x) => {
            const m = L.marker(x.at, { icon: icon(label(x.name + (x.status_label ? ' · ' + x.status_label : ''), x.color)), draggable: edit }).addTo(layer);
            if (edit) m.bindPopup(popup(x.name, [[t.remove, () => remove('Q', x.id)]]));
            draggable(m, 'Q', x.id);
        });
        board.interventions.filter((x) => x.at).forEach((x) => {
            const m = L.marker(x.at, { icon: icon('<i class="fas fa-ambulance fa-lg" style="color:' + (x.closed ? 'gray' : 'red') + '"></i>'), draggable: edit }).addTo(layer);
            m.bindTooltip(x.title);
            if (edit) m.bindPopup(popup(x.title, [[t.remove, () => remove('I', x.id)]]));
            draggable(m, 'I', x.id);
        });
        board.cavs.filter((x) => x.at).forEach((x) => {
            const m = L.marker(x.at, { icon: icon('<i class="fas fa-hospital fa-lg" style="color:' + (x.open ? 'green' : 'gray') + '"></i>'), draggable: edit }).addTo(layer);
            m.bindTooltip(x.name);
            if (edit) m.bindPopup(popup(x.name, [[t.remove, () => remove('C', x.id)]]));
            draggable(m, 'C', x.id);
        });
        renderLists();
    };

    const placeButton = (type, id, name) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-link btn-sm p-0 ms-1';
        b.textContent = t.place;
        b.addEventListener('click', () => setTool({ type, id, label: name }));
        return b;
    };

    const renderLists = () => {
        const fill = (key, items, empty, row) => {
            const ul = root.querySelector(`[data-list="${key}"]`);
            ul.replaceChildren();
            if (!items.length) {
                const li = document.createElement('li');
                li.className = 'text-muted';
                li.textContent = empty;
                ul.append(li);
            }
            items.forEach((x) => ul.append(row(x)));
        };
        fill('teams', board.teams, t.empty_teams, (x) => {
            const li = document.createElement('li');
            li.className = 'mb-2';
            const name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = x.name + (x.reinforcement ? ` (${t.reinforcement})` : '');
            name.append(' ');
            const state = document.createElement('small');
            state.className = 'text-muted';
            state.textContent = x.at ? t.placed : t.not_placed;
            name.append(state);
            if (edit) name.append(placeButton('Q', x.id, x.name));
            li.append(name);
            if (edit) {
                const sel = document.createElement('select');
                sel.className = 'form-select form-select-sm mt-1';
                sel.setAttribute('aria-label', `${t.status} ${x.name}`);
                board.statuses.forEach((s) => {
                    const o = new Option(s.IS_DESCRIPTION, s.IS_ID, false, Number(s.IS_ID) === x.status);
                    sel.append(o);
                });
                sel.addEventListener('change', async () => { await post({ action: 'status', id: x.id, status: Number(sel.value) }); await load(); });
                li.append(sel);
            } else if (x.status_label) {
                const s = document.createElement('div');
                s.textContent = x.status_label;
                li.append(s);
            }
            return li;
        });
        fill('interventions', board.interventions, t.empty_interventions, (x) => {
            const li = document.createElement('li');
            li.textContent = x.title + (x.closed ? ` (${t.closed})` : '');
            if (edit) li.append(placeButton('I', x.id, x.title));
            return li;
        });
        fill('cavs', board.cavs, '—', (x) => {
            const li = document.createElement('li');
            li.textContent = x.name;
            if (edit) li.append(placeButton('C', x.id, x.name));
            return li;
        });
    };

    const setTool = (next) => {
        tool = next;
        root.querySelector('[data-tool-cancel]')?.toggleAttribute('hidden', !tool);
        hint.textContent = tool ? t.pick.replace(':what', tool.label) : defaultHint;
        map.getContainer().style.cursor = tool ? 'crosshair' : '';
    };

    const fit = () => {
        const pts = [
            ...board.flags.map((f) => f.at), ...board.traces.flatMap((x) => x.points.map((p) => p.at)),
            ...[...board.teams, ...board.interventions, ...board.cavs].filter((x) => x.at).map((x) => x.at),
        ];
        if (board.view.center) map.setView(board.view.center, board.view.zoom);
        else if (pts.length) map.fitBounds(pts, { maxZoom: 16, padding: [30, 30] });
        else map.setView(fallback.center, fallback.zoom);
    };

    const load = async () => {
        const r = await fetch(root.dataset.board, { headers: { Accept: 'application/json' } });
        if (!r.ok) return;
        board = await r.json();
        render();
    };

    map.on('click', async (e) => {
        if (!tool) return;
        const current = tool;
        setTool(null);
        if (current.type === 'F') {
            const text = await window.obDialog.prompt(t.flag_text, '');
            if (text === null) return;
            await post({ action: 'add', type: 'F', lat: e.latlng.lat, lng: e.latlng.lng, text });
        } else if (['1', '2', '3', '4'].includes(current.type)) {
            await post({ action: 'add', type: current.type, lat: e.latlng.lat, lng: e.latlng.lng });
            setTool(current); // keep tracing
        } else {
            await post({ action: 'move', type: current.type, id: current.id, lat: e.latlng.lat, lng: e.latlng.lng });
        }
        await load();
    });

    root.querySelectorAll('[data-tool]').forEach((b) => b.addEventListener('click', () => {
        const type = b.dataset.tool;
        setTool({ type, label: b.textContent.trim() });
    }));
    root.querySelector('[data-tool-cancel]')?.addEventListener('click', () => setTool(null));
    root.querySelector('[data-center]')?.addEventListener('click', () => { localStorage.removeItem(centerKey); fit(); });

    map.on('moveend', () => {
        const c = map.getCenter();
        localStorage.setItem(centerKey, JSON.stringify([c.lat, c.lng, map.getZoom()]));
    });
    let zoomTimer;
    map.on('zoomend', () => {
        if (!edit || !board?.view.center) return;
        clearTimeout(zoomTimer);
        zoomTimer = setTimeout(() => post({ action: 'zoom', zoom: map.getZoom() }).catch(() => {}), 800);
    });

    load().then(() => {
        const saved = JSON.parse(localStorage.getItem(centerKey) || 'null');
        if (saved) map.setView([saved[0], saved[1]], saved[2]); else fit();
    });
    setInterval(() => { if (!dragging && !tool && !document.hidden) load(); }, 30000);
}
