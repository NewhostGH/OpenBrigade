// A link that changes something (switch the section, apply a saved search) is a POST, never a
// GET URL (docs/dev/conventions.md §11 URLs): <a href="…" data-ob-post> is sent as a form with
// the CSRF token; its query string becomes the form fields.
document.addEventListener('click', (e) => {
    const a = e.target.closest?.('a[data-ob-post]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    const url = new URL(a.href, location.href);
    const form = Object.assign(document.createElement('form'), { method: 'POST', action: url.origin + url.pathname });
    const field = (name, value) => form.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name, value }));
    field('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '');
    url.searchParams.forEach((value, name) => field(name, value));
    document.body.appendChild(form);
    form.submit();
});
