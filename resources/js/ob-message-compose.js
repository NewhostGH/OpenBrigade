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

// Communication ▸ Écrire un message: recipient picker (chips), e-mail / SMS
// switch, SMS counter and send confirmation (#25).

const form = document.getElementById('composeForm');

if (form) {
    const box = form.querySelector('[data-recipient-box]');
    const search = form.querySelector('#recipientSearch');
    const results = form.querySelector('[data-recipient-results]');
    const counter = form.querySelector('[data-recipient-count]');
    const sms = form.querySelector('#smsText');
    const smsCount = form.querySelector('[data-sms-count]');
    const d = form.dataset;
    let timer = null;

    const chips = () => [...box.querySelectorAll('[data-recipient]')];
    const mode = () => form.querySelector('input[name="mode"]:checked')?.value || 'mail';

    function updateCount() {
        const n = chips().length;
        counter.textContent = n === 0 ? d.count0 : n === 1 ? d.count1 : d.countN.replace('__N__', n);
    }

    function addChip(member) {
        if (box.querySelector(`[data-recipient="${member.P_ID}"]`)) return;
        const chip = document.createElement('span');
        chip.className = 'ob-badge ob-badge-int d-inline-flex align-items-center gap-1';
        chip.dataset.recipient = member.P_ID;
        chip.dataset.hasEmail = member.has_email ? '1' : '0';
        chip.dataset.hasPhone = member.has_phone ? '1' : '0';

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'recipients[]';
        input.value = member.P_ID;
        chip.append(input, document.createTextNode(member.label + ' '));

        if (!member.has_email) {
            const warn = document.createElement('i');
            warn.className = 'fas fa-exclamation-circle text-warning';
            warn.title = d.noEmail;
            chip.append(warn);
        }
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn-close';
        remove.style.fontSize = '.55rem';
        remove.setAttribute('aria-label', d.remove);
        remove.dataset.recipientRemove = '';
        chip.append(remove);

        box.insertBefore(chip, search);
        updateCount();
    }

    function showResults(members) {
        results.replaceChildren();
        if (members.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'dropdown-item-text text-muted';
            empty.textContent = d.noResult;
            results.append(empty);
        }
        members.forEach((m) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = m.label;
            const missing = [!m.has_email && d.noEmail, !m.has_phone && d.noPhone].filter(Boolean);
            if (missing.length) {
                const hint = document.createElement('small');
                hint.className = 'text-muted ms-2';
                hint.textContent = '(' + missing.join(', ') + ')';
                item.append(hint);
            }
            item.addEventListener('click', () => {
                addChip(m);
                search.value = '';
                results.classList.remove('show');
                search.focus();
            });
            results.append(item);
        });
        results.classList.add('show');
    }

    search.addEventListener('input', () => {
        clearTimeout(timer);
        const q = search.value.trim();
        if (q.length < 2) {
            results.classList.remove('show');
            return;
        }
        timer = setTimeout(async () => {
            const response = await fetch(`${d.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            if (response.ok) showResults(await response.json());
        }, 250);
    });

    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            results.querySelector('.dropdown-item')?.click();
        }
        if (event.key === 'Backspace' && search.value === '') {
            chips().pop()?.remove();
            updateCount();
        }
    });

    document.addEventListener('click', (event) => {
        if (!box.contains(event.target)) results.classList.remove('show');
    });

    box.addEventListener('click', (event) => {
        if (event.target.closest('[data-recipient-remove]')) {
            event.target.closest('[data-recipient]').remove();
            updateCount();
        } else if (event.target === box) {
            search.focus();
        }
    });

    form.querySelector('[data-recipient-clear]').addEventListener('click', () => {
        chips().forEach((c) => c.remove());
        updateCount();
    });

    // ── Mode ──────────────────────────────────────────────────────────────────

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

    // ── Submit ────────────────────────────────────────────────────────────────

    let confirmed = false;
    form.addEventListener('submit', (event) => {
        const n = chips().length;
        const isSms = mode() === 'sms';
        const max = Number(isSms ? d.maxSms : d.maxMail);
        let stop = false;

        if (n === 0) {
            window.obDialog.alert(d.empty);
            stop = true;
        } else if (n > max) {
            window.obDialog.alert(d.tooMany.replace(':max', max));
            stop = true;
        } else if (confirmed) {
            confirmed = false;
            return;
        } else if (isSms || n > Number(d.confirmAbove)) {
            event.preventDefault();
            window.obDialog.confirm((isSms ? d.confirmSms : d.confirmMail).replace(':count', n)).then((yes) => {
                if (!yes) return;
                confirmed = true;
                form.requestSubmit(event.submitter ?? undefined);
            });
            return;
        }
        if (stop) event.preventDefault();
    });

    applyMode();
    updateCount();
}
