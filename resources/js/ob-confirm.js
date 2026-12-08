/*
 * Confirm-before-action, the single handler behind every `data-confirm`.
 *
 *   <form data-confirm="Supprimer ?">            asks before any submit
 *   <button type="submit" data-confirm="…">     asks for that submitter only
 *   <a href="…" data-confirm="…">               asks before following the link
 *
 * Delegated in the capture phase, so it also covers forms injected later
 * (AJAX modals) and runs before page-level submit handlers.
 */
document.addEventListener('submit', (e) => {
    const message = e.submitter?.dataset.confirm ?? e.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);

document.addEventListener('click', (e) => {
    const link = e.target.closest?.('a[data-confirm]');
    if (link && !window.confirm(link.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);
