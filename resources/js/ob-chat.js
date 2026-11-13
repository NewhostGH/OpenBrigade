// Communication ▸ Chat: poll for new messages every 5 s, post with fetch.
// Messages are built with DOM nodes (textContent), never innerHTML.
const root = document.querySelector('[data-chat]');
if (root) {
    const log = root.querySelector('[data-chat-log]');
    const online = root.querySelector('[data-chat-online]');
    const form = root.querySelector('[data-chat-form]');
    const input = form.querySelector('input');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    let last = 0;
    let busy = false;

    const render = (m) => {
        root.querySelector('[data-chat-empty]')?.remove();
        const row = document.createElement('div');
        row.className = 'mb-2 d-flex gap-2' + (m.mine ? ' flex-row-reverse text-end' : '');
        row.dataset.id = m.id;
        const bubble = document.createElement('div');
        bubble.className = 'px-2 py-1 rounded';
        bubble.style.background = m.mine ? 'var(--ob-info-soft-bg)' : 'var(--ob-header-solid)';
        bubble.style.maxWidth = '80%';
        const head = document.createElement('div');
        head.style.fontSize = 'var(--font-size-xs)';
        const who = document.createElement('strong');
        who.textContent = m.author;
        who.style.color = m.color;
        head.append(who, ' · ' + m.at);
        if (root.dataset.delete) {
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'btn btn-link btn-sm p-0 ms-2 text-danger';
            del.setAttribute('aria-label', root.dataset.confirm);
            del.innerHTML = '<i class="fas fa-trash"></i>';
            del.addEventListener('click', async () => {
                if (!(await window.obDialog.confirm(root.dataset.confirm, { danger: true }))) return;
                const r = await fetch(root.dataset.delete.replace(/\/0$/, '/' + m.id), {
                    method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                });
                if (r.ok) row.remove();
            });
            head.append(del);
        }
        const text = document.createElement('div');
        text.textContent = m.text;
        text.style.whiteSpace = 'pre-wrap';
        bubble.append(head, text);
        row.append(bubble);
        log.append(row);
    };

    const poll = async () => {
        if (busy) return;
        busy = true;
        try {
            const r = await fetch(root.dataset.url + '?after=' + last, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const data = await r.json();
            const atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 40;
            data.messages.forEach((m) => { render(m); last = Math.max(last, m.id); });
            if (data.messages.length && (atBottom || last === data.messages.at(-1).id)) log.scrollTop = log.scrollHeight;
            online.replaceChildren(...data.online.map((n) => {
                const li = document.createElement('li');
                li.innerHTML = '<i class="fas fa-circle text-success me-1" style="font-size:.5rem"></i>';
                li.append(n);
                return li;
            }));
        } finally {
            busy = false;
        }
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.disabled = true;
        try {
            const r = await fetch(root.dataset.post, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ text }),
            });
            if (!r.ok) throw new Error();
            input.value = '';
            await poll();
        } catch {
            window.obDialog.alert(root.dataset.error);
        } finally {
            input.disabled = false;
            input.focus();
        }
    });

    poll();
    setInterval(poll, 5000);
}
