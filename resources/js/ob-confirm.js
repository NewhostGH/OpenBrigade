/*
 * Confirm-before-action, the single handler behind every `data-confirm`.
 *
 *   <form data-confirm="Supprimer ?">            asks before any submit
 *   <button type="submit" data-confirm="…">     asks for that submitter only
 *   <a href="…" data-confirm="…">               asks before following the link
 *
 * Delegated in the capture phase, so it also covers forms injected later
 * (AJAX modals) and runs before page-level submit handlers. The question is
 * the app's own dialog (ob-dialog.js): the action is held, then replayed once
 * confirmed. A DELETE form or a `.btn-danger` submitter gets the red button.
 */
import obDialog from './ob-dialog.js';

const confirmed = new WeakSet();

document.addEventListener('submit', (e) => {
    const form = e.target;
    const submitter = e.submitter;
    const message = submitter?.dataset.confirm ?? form.dataset?.confirm;
    if (!message) { return; }
    if (confirmed.has(form)) {
        confirmed.delete(form);
        return;
    }
    e.preventDefault();
    e.stopImmediatePropagation();
    const danger = form.querySelector('input[name="_method"]')?.value === 'DELETE'
        || !!submitter?.matches('.btn-danger, .text-danger, [data-danger]');
    obDialog.confirm(message, { danger }).then((yes) => {
        if (!yes) { return; }
        confirmed.add(form);
        // requestSubmit replays the submit event (busy state, page handlers) with the same button.
        form.requestSubmit(submitter?.isConnected ? submitter : undefined);
    });
}, true);

document.addEventListener('click', (e) => {
    const link = e.target.closest?.('a[data-confirm]');
    if (!link) { return; }
    if (confirmed.has(link)) {
        confirmed.delete(link);
        return;
    }
    e.preventDefault();
    e.stopImmediatePropagation();
    obDialog.confirm(link.dataset.confirm, { danger: link.matches('.btn-danger, .text-danger, [data-danger]') }).then((yes) => {
        if (!yes) { return; }
        confirmed.add(link);
        link.click();
    });
}, true);
