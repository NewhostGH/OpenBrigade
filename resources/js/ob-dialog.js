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

/*
 * obDialog: the app's own message box, instead of the browser's alert / confirm / prompt.
 * A slip of paper in a native <dialog> (focus kept inside, Escape = cancel), built from
 * the <template id="obDialogTemplate"> of the layout (labels from lang/fr).
 *
 *   await window.obDialog.alert('Aucun destinataire.');
 *   if (await window.obDialog.confirm('Supprimer ?', { danger: true })) { … }
 *   const name = await window.obDialog.prompt('Nom du repère', 'PC');   // null when cancelled
 *
 * Every call returns a Promise. A page without the template (popups, error pages) falls back
 * to the browser's dialogs. `data-confirm` goes through here (ob-confirm.js).
 */
const template = () => document.getElementById('obDialogTemplate');

function open(kind, message, { value = '', danger = false } = {}) {
    const tpl = template();
    if (!tpl || typeof HTMLDialogElement === 'undefined') {
        if (kind === 'alert') { window.alert(message); return Promise.resolve(true); }
        if (kind === 'confirm') { return Promise.resolve(window.confirm(message)); }
        return Promise.resolve(window.prompt(message, value));
    }
    return new Promise((resolve) => {
        const dialog = tpl.content.firstElementChild.cloneNode(true);
        const form = dialog.querySelector('form');
        const input = dialog.querySelector('[data-dialog-input]');
        const ok = dialog.querySelector('[data-dialog-ok]');
        dialog.dataset.kind = kind;
        dialog.querySelector('[data-dialog-message]').textContent = message;
        dialog.querySelector('[data-dialog-cancel]').hidden = kind === 'alert';
        dialog.querySelector('[data-dialog-field]').hidden = kind !== 'prompt';
        input.disabled = kind !== 'prompt';
        input.value = value ?? '';
        ok.classList.toggle('btn-danger', danger);
        ok.classList.toggle('btn-primary', !danger);
        // Closed by its buttons, Escape or the backdrop: returnValue 'ok' only from the OK button.
        dialog.addEventListener('close', () => {
            const accepted = dialog.returnValue === 'ok';
            dialog.remove();
            resolve(kind === 'prompt' ? (accepted ? input.value : null) : (kind === 'alert' ? true : accepted));
        }, { once: true });
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog && kind !== 'alert') { dialog.close('cancel'); }
        });
        // Enter in the field and the OK button submit the form; « Annuler » is a plain button.
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            e.stopPropagation();
            dialog.close('ok');
        });
        dialog.querySelector('[data-dialog-cancel]').addEventListener('click', () => dialog.close('cancel'));
        document.body.appendChild(dialog);
        dialog.showModal();
        (kind === 'prompt' ? input : ok).focus();
        if (kind === 'prompt') { input.select(); }
    });
}

window.obDialog = {
    alert: (message) => open('alert', message),
    confirm: (message, options) => open('confirm', message, options),
    prompt: (message, value = '') => open('prompt', message, { value }),
};

export default window.obDialog;
