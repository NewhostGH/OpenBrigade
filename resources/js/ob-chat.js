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

// Communication ▸ Chat: a diary. The summary lists the general room, the member's sections and the
// direct rooms; a room shows my words on the left page and the answers on the right page.
// Polls every 5 s; everything is built with DOM nodes (textContent), never innerHTML with data.
const root = document.querySelector('[data-chat]');
if (root) {
    const $ = (sel) => root.querySelector(sel);
    const summary = $('[data-view="summary"]');
    const roomView = $('[data-view="room"]');
    const log = $('[data-chat-log]');
    const form = $('[data-chat-form]');
    const input = form.querySelector('textarea');
    const count = $('[data-chat-count]');
    const updateCount = () => { count.textContent = input.value.length + '/' + count.dataset.max; };
    input.addEventListener('input', updateCount);
    // Enter sends, Shift+Enter starts a new line.
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            form.requestSubmit();
        }
    });
    const bar = $('.ob-tome-bar');
    const back = $('[data-chat-back]');
    const online = $('[data-chat-online]');
    const toc = $('[data-chat-toc]');
    const results = $('[data-chat-results]');
    const search = $('[data-chat-search]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const jsonHeaders = { Accept: 'application/json' };

    let rooms = JSON.parse(root.dataset.rooms);
    let room = null;
    let last = 0;
    let busy = false;
    const labels = {};

    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };
    const icon = (name) => {
        const i = el('i', 'fas fa-' + name);
        i.setAttribute('aria-hidden', 'true');
        return i;
    };

    // One line of the contents (or of the search results): label, dotted leader, unread count.
    const row = (key, label, count, iconName) => {
        labels[key] = label;
        const b = el('button', 'ob-toc-row');
        b.type = 'button';
        b.dataset.room = key;
        if (iconName) b.append(icon(iconName));
        b.append(el('span', 'ob-toc-label', label), el('span', 'ob-toc-dots'));
        if (count) b.append(el('span', 'ob-toc-n', String(count)));
        b.addEventListener('click', () => openRoom(key));
        return b;
    };

    const renderToc = () => {
        const part = (title, items, emptyText) => {
            const box = el('div', 'ob-toc-part');
            box.append(el('h3', 'ob-toc-title', title));
            if (items.length) items.forEach((r) => box.append(row(r.key, r.label, r.unread)));
            else box.append(el('p', 'ob-toc-empty', emptyText));
            return box;
        };
        const general = el('div', 'ob-toc-part');
        general.append(row('all', root.dataset.general, rooms.all.unread, 'globe-europe'));
        const parts = [general];
        if (rooms.sections.length) parts.push(part(root.dataset.sections, rooms.sections, ''));
        parts.push(part(root.dataset.directTitle, rooms.direct, root.dataset.noDirect));
        toc.replaceChildren(...parts);
    };

    const show = (view) => {
        summary.hidden = view !== 'summary';
        roomView.hidden = view !== 'room';
        bar.hidden = view !== 'room';
        back.hidden = view !== 'room';
        online.hidden = view !== 'room';
    };

    const refreshRooms = async () => {
        const r = await fetch(root.dataset.roomsUrl, { headers: jsonHeaders });
        if (r.ok) {
            rooms = await r.json();
            renderToc();
        }
    };

    const showSummary = async () => {
        room = null;
        show('summary');
        await refreshRooms();
    };

    const openRoom = (key) => {
        room = key;
        last = 0;
        $('[data-chat-peer]').textContent = key === 'all' ? root.dataset.general : (labels[key] ?? '');
        log.replaceChildren(el('p', 'ob-diary-empty', root.dataset.empty));
        log.firstChild.dataset.chatEmpty = '';
        show('room');
        poll();
        input.focus();
    };

    const render = (m) => {
        log.querySelector('[data-chat-empty]')?.remove();
        const entry = el('div', 'ob-diary-entry' + (m.mine ? ' is-mine' : ''));
        entry.dataset.id = m.id;
        const head = el('div', 'ob-diary-head');
        const who = el('strong', null, m.author);
        head.append(who, ' · ' + m.at);
        if (root.dataset.delete) {
            const del = el('button', 'ob-diary-del');
            del.type = 'button';
            del.title = root.dataset.confirm;
            del.setAttribute('aria-label', root.dataset.confirm);
            del.append(icon('trash'));
            del.addEventListener('click', async () => {
                if (!(await window.obDialog.confirm(root.dataset.confirm, { danger: true }))) return;
                const r = await fetch(root.dataset.delete.replace(/\/0$/, '/' + m.id), {
                    method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, ...jsonHeaders },
                });
                if (r.ok) entry.remove();
            });
            head.append(del);
        }
        entry.append(head, el('div', 'ob-diary-text', m.text));
        log.append(entry);
    };

    const poll = async () => {
        if (busy) return;
        if (room === null) {
            busy = true;
            try { await refreshRooms(); } finally { busy = false; }
            return;
        }
        busy = true;
        const asked = room;
        try {
            const r = await fetch(root.dataset.url + '?room=' + encodeURIComponent(asked) + '&after=' + last, { headers: jsonHeaders });
            if (!r.ok) {
                if (r.status === 403) await showSummary();
                return;
            }
            const data = await r.json();
            if (asked !== room) return;
            const atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 40;
            data.messages.forEach((m) => { render(m); last = Math.max(last, m.id); });
            if (data.messages.length && (atBottom || last === data.messages.at(-1).id)) log.scrollTop = log.scrollHeight;
            online.textContent = root.dataset.onlineCount.replace(':count', data.online.length);
            online.title = data.online.join(', ');
        } finally {
            busy = false;
        }
    };

    let typing = null;
    search.addEventListener('input', () => {
        clearTimeout(typing);
        typing = setTimeout(async () => {
            const q = search.value.trim();
            if (q.length < 2) return results.replaceChildren();
            const r = await fetch(root.dataset.searchUrl + '?q=' + encodeURIComponent(q), { headers: jsonHeaders });
            if (!r.ok || search.value.trim() !== q) return;
            const { results: found } = await r.json();
            results.replaceChildren(...(found.length
                ? found.map((f) => row(f.key, f.label, 0, f.kind === 'section' ? 'users' : 'user'))
                : [el('p', 'ob-toc-empty', root.dataset.noResult)]));
        }, 250);
    });

    back.addEventListener('click', showSummary);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text || room === null) return;
        input.disabled = true;
        try {
            const r = await fetch(root.dataset.post, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, ...jsonHeaders, 'Content-Type': 'application/json' },
                body: JSON.stringify({ text, room }),
            });
            if (!r.ok) throw new Error();
            input.value = '';
            updateCount();
            await poll();
        } catch {
            window.obDialog.alert(root.dataset.error);
        } finally {
            input.disabled = false;
            input.focus();
        }
    });

    renderToc();
    show('summary');
    if (root.dataset.room) {
        const wanted = root.dataset.room;
        // Direct and section rooms are named by the summary; unknown ones fall back to it on a 403.
        [...rooms.sections, ...rooms.direct].forEach((r) => { labels[r.key] = r.label });
        openRoom(wanted);
    }
    setInterval(poll, 5000);
}
