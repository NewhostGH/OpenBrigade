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

// Rapports: the open folder's query editor. Rows of fields, filters, groupings and sort keys
// are cards on the sheet; the server turns the definition (JSON in the form's `q`) into a query
// from its catalogue only. All words come from the blueprint (lang/fr/reports.php), none live here.
import { bars, ring, palette, onResize, token } from './ob-sketch.js';

const blueprint = document.getElementById('obReportBlueprint');
const root = document.getElementById('obReportBuilder');
const form = document.getElementById('reportForm');

if (blueprint && root && form) {
    const bp = JSON.parse(blueprint.textContent);
    const T = bp.t;
    const state = bp.def;
    const byKey = Object.fromEntries(bp.columns.map((c) => [c.key, c]));
    const typeOf = (col) => (col === bp.rows.key ? 'int' : (byKey[col]?.type ?? 'text'));
    const resultType = (agg, type) => (['count', 'distinct'].includes(agg) ? 'int' : ['sum', 'avg'].includes(agg) ? 'number' : type);

    // ── Small DOM helpers ────────────────────────────────────────────────────
    const el = (tag, attrs = {}, ...kids) => {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (k === 'class') node.className = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else if (v !== false && v !== null && v !== undefined) node.setAttribute(k, v === true ? '' : v);
        }
        node.append(...kids.flat().filter((x) => x !== null && x !== undefined && x !== false));
        return node;
    };

    const select = (label, options, value, onChange, extra = {}) => el('select', { class: 'form-select form-select-sm', 'aria-label': label, title: label, onchange: (e) => onChange(e.target.value), ...extra },
        options.map((o) => el('option', { value: o.v, selected: String(o.v) === String(value) }, o.l)));

    const input = (label, type, value, onInput, extra = {}) => el('input', { class: 'form-control form-control-sm', type, value: value ?? '', 'aria-label': label, title: label, placeholder: extra.placeholder ?? '', oninput: (e) => onInput(e.target.value), ...extra });

    const iconButton = (icon, label, onClick, disabled = false) => el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary ob-rbtn', title: label, 'aria-label': label, disabled, onclick: onClick }, el('i', { class: `fas ${icon}`, 'aria-hidden': 'true' }));

    const move = (list, i, d) => {
        const j = i + d;
        if (j < 0 || j >= list.length) return;
        [list[i], list[j]] = [list[j], list[i]];
        render();
    };

    const tools = (list, i) => el('span', { class: 'ob-rrow-tools' },
        iconButton('fa-arrow-up', T.up, () => move(list, i, -1), i === 0),
        iconButton('fa-arrow-down', T.down, () => move(list, i, 1), i === list.length - 1),
        iconButton('fa-xmark', T.remove, () => { list.splice(i, 1); render(); }));

    const panel = (id, title, rows, add) => el('section', { class: 'ob-rpanel', 'aria-labelledby': id },
        el('h3', { class: 'ob-rpanel-title', id }, title), ...rows,
        add ? el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary ob-radd', onclick: add.run }, el('i', { class: 'fas fa-plus me-1', 'aria-hidden': 'true' }), add.label) : null);

    const columnOptions = (withRows) => [...(withRows ? [{ v: bp.rows.key, l: bp.rows.label }] : []), ...bp.columns.map((c) => ({ v: c.key, l: c.label }))];

    // ── Champs ───────────────────────────────────────────────────────────────
    const fieldRow = (f, i) => {
        const type = typeOf(f.col);
        return el('div', { class: 'ob-rrow' },
            select(T.column, columnOptions(true), f.col, (v) => {
                f.col = v;
                if (v === bp.rows.key) f.agg = 'count';
                else if (!bp.aggs[typeOf(v)].some((a) => a.v === f.agg)) f.agg = 'value';
                render();
            }),
            f.col === bp.rows.key ? null : select(T.calc, bp.aggs[type], f.agg, (v) => { f.agg = v; render(); }),
            input(T.label, 'text', f.label, (v) => { f.label = v; }, { maxlength: 60, placeholder: T.label }),
            tools(state.fields, i));
    };

    // ── Filtres ──────────────────────────────────────────────────────────────
    const filterRow = (f, i) => {
        const type = typeOf(f.col);
        const rtype = resultType(f.agg, type);
        const ops = bp.ops[rtype];
        if (!ops.some((o) => o.v === f.op)) f.op = ops[0].v;
        const valueless = bp.valueless.includes(f.op);
        const kind = rtype === 'date' && f.op !== 'last_days' ? 'date' : ['int', 'number'].includes(rtype) || f.op === 'last_days' ? 'number' : 'text';
        return el('div', { class: 'ob-rrow' },
            i === 0 ? null : el('label', { class: 'ob-rrow-or', title: T.or_hint }, el('input', { type: 'checkbox', class: 'form-check-input', checked: f.or, onchange: (e) => { f.or = e.target.checked; render(); } }), ' ', f.or ? T.or : T.and),
            select(T.column, columnOptions(true), f.col, (v) => { f.col = v; f.agg = v === bp.rows.key ? 'count' : 'value'; render(); }),
            f.col !== bp.rows.key && bp.aggs[type].length > 1 && ['int', 'number', 'date'].includes(type) ? select(T.calc, bp.aggs[type], f.agg, (v) => { f.agg = v; render(); }) : null,
            select(T.operator, ops, f.op, (v) => { f.op = v; render(); }),
            valueless ? null : input(f.op === 'in' ? T.list_hint : T.value, kind, f.value, (v) => { f.value = v; }, { placeholder: f.op === 'in' ? T.list_hint : '' }),
            f.op === 'between' ? [el('span', { class: 'ob-rrow-and' }, T.value_to), input(T.value_to, kind, f.value2, (v) => { f.value2 = v; })] : null,
            f.op === 'last_days' ? el('span', { class: 'ob-rrow-and' }, T.days) : null,
            tools(state.filters, i));
    };

    // ── Regrouper par ────────────────────────────────────────────────────────
    const groupRow = (g, i) => el('div', { class: 'ob-rrow' },
        select(T.column, columnOptions(false), g.col, (v) => { g.col = v; if (typeOf(v) !== 'date') g.by = ''; render(); }),
        typeOf(g.col) === 'date' ? select(T.by, [{ v: '', l: T.by_none }, ...bp.by], g.by, (v) => { g.by = v; render(); }) : null,
        tools(state.group, i));

    // ── Trier ────────────────────────────────────────────────────────────────
    const resultKeys = () => {
        const colLabel = (c) => (c === bp.rows.key ? bp.rows.label : byKey[c].label);
        return [
            ...state.group.map((g, i) => ({ v: `g${i}`, l: colLabel(g.col) + (g.by ? ` (${bp.by.find((b) => b.v === g.by).l})` : '') })),
            ...state.fields.map((f, i) => ({ v: `f${i}`, l: f.label || colLabel(f.col) + (f.agg !== 'value' && f.col !== bp.rows.key ? ` (${bp.aggShort[f.agg]})` : '') })),
        ];
    };
    const sortRow = (s, i) => {
        const keys = resultKeys();
        return el('div', { class: 'ob-rrow' },
            select(T.sort_by, keys, s.key, (v) => { s.key = v; }),
            select(T.sort, [{ v: 'asc', l: T.asc }, { v: 'desc', l: T.desc }], s.dir, (v) => { s.dir = v; }),
            tools(state.sort, i));
    };

    // ── Limite and presentation ─────────────────────────────────────────────
    const output = () => el('section', { class: 'ob-rpanel', 'aria-labelledby': 'rpOut' },
        el('h3', { class: 'ob-rpanel-title', id: 'rpOut' }, T.panel),
        el('div', { class: 'ob-rcard' },
            el('div', { class: 'btn-group btn-group-sm', role: 'group', 'aria-label': T.panel },
                Object.entries(T.panels).map(([v, l]) => el('button', { type: 'button', class: `btn btn-outline-secondary${state.panel === v ? ' active' : ''}`, 'aria-pressed': String(state.panel === v), onclick: () => { state.panel = v; render(); showPanel(); } }, l))),
            el('label', { class: 'form-label-sm mb-0', for: 'rLimit' }, T.limit),
            el('input', { class: 'form-control form-control-sm ob-rlimit', id: 'rLimit', type: 'number', min: 1, max: 5000, value: state.limit, oninput: (e) => { state.limit = Math.max(1, Math.min(5000, Number(e.target.value) || 100)); } })));

    function render() {
        if (state.group.length) {
            state.fields = state.fields.filter((f) => f.agg !== 'value'); // the groups are the rows
            if (!state.fields.length) state.fields.push({ col: bp.rows.key, agg: 'count', label: '' });
        }
        root.replaceChildren(
            panel('rpFields', T.fields, state.fields.map(fieldRow), { label: T.add_field, run: () => { state.fields.push({ col: bp.columns[0].key, agg: 'value', label: '' }); render(); } }),
            panel('rpFilters', T.filters, state.filters.map(filterRow), { label: T.add_filter, run: () => { state.filters.push({ col: bp.columns[0].key, agg: 'value', op: bp.ops[bp.columns[0].type][0].v, value: '', value2: '', or: false }); render(); } }),
            panel('rpGroup', T.group, state.group.map(groupRow), { label: T.add_group, run: () => { state.group.push({ col: bp.columns[0].key, by: '' }); render(); } }),
            panel('rpSort', T.sort, state.sort.map(sortRow), { label: T.add_sort, run: () => { state.sort.push({ key: resultKeys()[0].v, dir: 'asc' }); render(); } }),
            output());
    }

    // ── What the form sends: the definition, with the controls of the Source panel ──
    function collect() {
        const d = { ...state, options: {} };
        const section = document.getElementById('fSection');
        if (section) {
            d.section = section.value;
            d.sub = document.getElementById('fSub')?.checked ? '1' : '0';
        }
        const scope = document.getElementById('fScope');
        if (scope) d.scope = scope.value;
        form.querySelectorAll('[data-option]').forEach((s) => { d.options[s.dataset.option] = s.value; });

        return d;
    }
    form.addEventListener('submit', () => { form.elements.q.value = JSON.stringify(collect()); });
    document.getElementById('saveReport')?.addEventListener('show.bs.modal', (e) => {
        const hidden = e.target.querySelector('input[name="definition"]');
        if (hidden) hidden.value = JSON.stringify(collect());
    });
    document.getElementById('rSubject')?.addEventListener('change', (e) => {
        window.location.href = form.dataset.subjectUrl.replace('__subject__', encodeURIComponent(e.target.value));
    });

    // ── Result panels: table, bars, line, pie, number ───────────────────────
    const out = document.getElementById('obReportOut');
    const chart = out?.dataset.chart ? JSON.parse(out.dataset.chart) : null;

    function line(host, labels, values) {
        const NS = 'http://www.w3.org/2000/svg';
        const w = Math.max(host.clientWidth || 480, 260);
        const h = 230;
        const pad = 28;
        const max = Math.max(1, ...values);
        const x = (i) => pad + ((w - pad * 2) * i) / Math.max(1, values.length - 1);
        const y = (v) => h - pad - ((h - pad * 2) * v) / max;
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
        svg.setAttribute('width', '100%');
        svg.classList.add('ob-sketch');
        const ink = token('--ob-ink');
        const path = document.createElementNS(NS, 'polyline');
        path.setAttribute('points', values.map((v, i) => `${x(i)},${y(v)}`).join(' '));
        path.setAttribute('fill', 'none');
        path.setAttribute('stroke', ink);
        path.setAttribute('stroke-width', '2');
        svg.append(path);
        values.forEach((v, i) => {
            const c = document.createElementNS(NS, 'circle');
            c.setAttribute('cx', x(i));
            c.setAttribute('cy', y(v));
            c.setAttribute('r', 3.5);
            c.setAttribute('fill', ink);
            const t = document.createElementNS(NS, 'title');
            t.textContent = `${labels[i]} : ${v}`;
            c.append(t);
            svg.append(c);
        });
        host.replaceChildren(svg);
    }

    function draw() {
        const host = out?.querySelector('.ob-rchart-host');
        if (!host || !chart || !['bars', 'line', 'pie'].includes(state.panel)) return;
        host.setAttribute('aria-label', `${chart.label} : ${chart.labels.map((l, i) => `${l} ${chart.values[i]}`).join(', ')}`);
        if (state.panel === 'bars') bars(host, chart.labels, chart.values, token('--ob-ink'), { rotate: chart.labels.length > 6 });
        else if (state.panel === 'line') line(host, chart.labels, chart.values);
        else ring(host, Object.fromEntries(chart.labels.map((l, i) => [l, chart.values[i]])), palette());
    }

    function showPanel() {
        if (!out) return;
        const table = state.panel === 'table';
        out.querySelector('[data-view="table"]').hidden = !table;
        out.querySelector('[data-view="chart"]').hidden = table || state.panel === 'stat';
        out.querySelector('[data-view="stat"]').hidden = state.panel !== 'stat';
        draw();
    }

    render();
    if (out) {
        showPanel();
        onResize(out.querySelector('.ob-rchart-host'), draw);
    }

    document.getElementById('obReportSqlCopy')?.addEventListener('click', async (e) => {
        const btn = e.currentTarget;
        await navigator.clipboard?.writeText(document.getElementById('obReportSql').textContent);
        const label = btn.querySelector('span');
        const before = label.textContent;
        label.textContent = btn.dataset.done;
        setTimeout(() => { label.textContent = before; }, 1500);
    });
}
