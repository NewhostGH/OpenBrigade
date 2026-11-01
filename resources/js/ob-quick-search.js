// Navbar quick member search (#126, replaces eBrigade's livesearch.php).
const box = document.querySelector('[data-quick-search]');
if (box) {
    const input = box.querySelector('input');
    const list = box.querySelector('.list-group');
    let timer = null;
    const close = () => { list.hidden = true; list.replaceChildren(); };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { close(); return; }
        timer = setTimeout(async () => {
            try {
                const resp = await fetch(`${box.dataset.url}?${new URLSearchParams({ q })}`, { headers: { Accept: 'application/json' } });
                const rows = resp.ok ? await resp.json() : [];
                list.replaceChildren(...rows.map((r) => {
                    const a = document.createElement('a');
                    a.href = r.url;
                    a.className = 'list-group-item list-group-item-action py-1' + (r.former ? ' text-muted' : '');
                    a.style.fontSize = 'var(--font-size-sm)';
                    a.textContent = r.name;
                    const small = document.createElement('small');
                    small.className = 'text-muted ms-2';
                    small.textContent = r.section;
                    a.appendChild(small);
                    return a;
                }));
                list.hidden = rows.length === 0;
            } catch { close(); }
        }, 250);
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
        if (e.key === 'Enter' && list.firstElementChild) { e.preventDefault(); window.location = list.firstElementChild.href; }
    });
    input.addEventListener('blur', () => setTimeout(close, 150));
}
