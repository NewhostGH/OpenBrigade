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

// Communication ▸ Alerte: live recipient count for the filters, e-mail / SMS
// switch, SMS counter and send confirmation (#26).

const form = document.getElementById('alertForm');

if (form) {
    const d = form.dataset;
    const badge = form.querySelector('[data-alert-count]');
    const sms = form.querySelector('#smsText');
    const smsCount = form.querySelector('[data-sms-count]');
    const mode = () => form.querySelector('input[name="mode"]:checked')?.value || 'mail';

    function showCount(n) {
        badge.dataset.value = n;
        const text = n === 0 ? d.count0 : n === 1 ? d.count1 : d.countN.replace('__N__', n);
        badge.replaceChildren(Object.assign(document.createElement('i'), { className: 'fas fa-users me-1' }), document.createTextNode(text));
    }

    async function refreshCount() {
        const params = new URLSearchParams();
        form.querySelectorAll('[data-alert-filter]').forEach((f) => params.set(f.name, f.value));
        const response = await fetch(d.countUrl, {
            method: 'POST',
            body: params,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
        });
        if (response.ok) showCount((await response.json()).count);
    }

    form.querySelectorAll('[data-alert-filter]').forEach((f) => f.addEventListener('change', refreshCount));

    function applyMode() {
        form.querySelectorAll('[data-mode-panel]').forEach((panel) => {
            panel.classList.toggle('d-none', panel.dataset.modePanel !== mode());
        });
    }
    form.querySelectorAll('input[name="mode"]').forEach((r) => r.addEventListener('change', applyMode));

    if (sms) {
        const count = () => { smsCount.textContent = sms.value.length; };
        sms.addEventListener('input', count);
        count();
    }

    let confirmed = false;
    form.addEventListener('submit', (event) => {
        const n = Number(badge.dataset.value);
        if (n === 0) {
            window.obDialog.alert(d.empty);
            event.preventDefault();
            return;
        }
        const message = (mode() === 'sms' ? d.confirmSms : d.confirmMail).replace(':count', n);
        if (confirmed) { confirmed = false; return; }
        event.preventDefault();
        window.obDialog.confirm(message).then((yes) => {
            if (!yes) return;
            confirmed = true;
            form.requestSubmit(event.submitter ?? undefined);
        });
    });

    applyMode();
}
