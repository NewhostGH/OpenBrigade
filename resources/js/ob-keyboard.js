// Key board (<x-ob-keyboard>): a key that may move is dragged onto another rail, or moved with
// its own button. One POST per move ({out: bool} to data-move-url with the key's id); the board
// is then redrawn from the server, so a refused move simply shows the board as it is.
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function say(text) {
    if (text && window.obDialog) window.obDialog.alert(text);
}

async function redraw(board) {
    const index = [...document.querySelectorAll('[data-ob-keyboard]')].indexOf(board);
    try {
        const html = await (await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).text();
        const fresh = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('[data-ob-keyboard]')[index];
        if (fresh) board.replaceChildren(...fresh.children);
    } catch { /* the next page load shows it */ }
}

async function move(board, key, to) {
    if (!board.dataset.moveUrl || key.dataset.moveTo !== to) return;
    const rail = board.querySelector(`[data-rail="${CSS.escape(to)}"] .ob-keyrail-hooks`);
    const from = key.getBoundingClientRect();
    // The key goes to its new hook at once; the server has the last word.
    const hook = key.closest('.ob-keyhook');
    rail?.querySelectorAll('.is-empty').forEach((e) => e.remove());
    if (rail && hook) {
        rail.append(hook);
        if (!reduced()) {
            const now = key.getBoundingClientRect();
            key.animate([{ transform: `translate(${from.left - now.left}px, ${from.top - now.top}px)` }, { transform: 'none' }], { duration: 280, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' });
        }
    }
    let message = null;
    try {
        const res = await fetch(board.dataset.moveUrl.replace('{id}', encodeURIComponent(key.dataset.key)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ out: to === 'out' }),
        });
        if (!res.ok) message = (await res.json().catch(() => null))?.message ?? board.dataset.failed;
    } catch {
        message = board.dataset.failed;
    }
    await redraw(board);
    say(message);
}

document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-key-move]');
    const board = btn?.closest('[data-ob-keyboard]');
    if (board) move(board, btn.closest('.ob-key'), btn.dataset.keyMove);
});

let dragged = null;
document.addEventListener('dragstart', (e) => {
    const key = e.target.closest?.('.ob-key[draggable="true"]');
    if (!key || !key.closest('[data-ob-keyboard]')) return;
    dragged = key;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', key.dataset.key);
    key.classList.add('is-dragged');
});
document.addEventListener('dragend', () => {
    dragged?.classList.remove('is-dragged');
    dragged = null;
    document.querySelectorAll('.ob-keyrail.is-drop').forEach((r) => r.classList.remove('is-drop'));
});
document.addEventListener('dragover', (e) => {
    const rail = dragged && e.target.closest?.('[data-key-drop]');
    if (!rail || rail.dataset.keyDrop !== dragged.dataset.moveTo || rail.closest('[data-ob-keyboard]') !== dragged.closest('[data-ob-keyboard]')) return;
    e.preventDefault();
    rail.classList.add('is-drop');
});
document.addEventListener('dragleave', (e) => {
    const rail = e.target.closest?.('[data-key-drop]');
    if (rail && !rail.contains(e.relatedTarget)) rail.classList.remove('is-drop');
});
document.addEventListener('drop', (e) => {
    const rail = dragged && e.target.closest?.('[data-key-drop]');
    if (!rail || rail.dataset.keyDrop !== dragged.dataset.moveTo) return;
    e.preventDefault();
    const key = dragged;
    move(rail.closest('[data-ob-keyboard]'), key, rail.dataset.keyDrop);
});
