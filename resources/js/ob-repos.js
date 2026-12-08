// Repos: a ticked half-day is saved at once for that person (no save button).
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-repos-autosave]');
    if (!form) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    form.addEventListener('change', (e) => {
        const box = e.target.closest('input[type="checkbox"]');
        const match = box?.name.match(/^(?:jour|nuit)\[(\d+)\]/);
        if (!match) return;
        const pid = match[1];
        const data = new FormData();
        data.append('month', form.querySelector('input[name="month"]').value);
        data.append('persons[]', pid);
        form.querySelectorAll(`input[name^="jour[${pid}]"]:checked, input[name^="nuit[${pid}]"]:checked`)
            .forEach((c) => data.append(c.name, c.value));
        const cell = box.closest('.ob-repos-toggle');
        cell?.classList.add('is-saving');
        fetch(form.action, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: data })
            .then((r) => (r.ok ? r : Promise.reject(r)))
            .catch(() => {
                box.checked = !box.checked;
                window.obDialog?.alert(form.dataset.error);
            })
            .finally(() => cell?.classList.remove('is-saving'));
    });
});
