// Organigramme: fold / unfold every card at once. One card folds through ob-objects.js.
function setAll(open) {
    document.querySelectorAll('.ob-org li > ul').forEach((ul) => ul.classList.toggle('ob-folded', !open));
    document.querySelectorAll('.ob-org [data-ob-fold]').forEach((btn) => {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.querySelector('i').className = `fas fa-chevron-${open ? 'up' : 'down'}`;
    });
}

document.getElementById('obOrgExpandAll')?.addEventListener('click', () => setAll(true));
document.getElementById('obOrgCollapseAll')?.addEventListener('click', () => setAll(false));

// Cards the server sent folded show a closed button.
document.querySelectorAll('.ob-org ul.ob-folded').forEach((ul) => {
    const btn = ul.closest('li')?.querySelector(':scope > .ob-index [data-ob-fold]');
    if (!btn) return;
    btn.setAttribute('aria-expanded', 'false');
    btn.querySelector('i').className = 'fas fa-chevron-down';
});
