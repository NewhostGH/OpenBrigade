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

(function () {
    'use strict';

    window.personnelAction = function (action) {
        const ids = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.value);

        if (!ids.length) { window.obDialog.alert(document.getElementById('personnelTable_form').dataset.selectOne); return; }

        document.getElementById('SelectionMail').value = ids.join(',');

        const form = document.getElementById('personnelTable_form');
        const actions = {
            mail:     form.dataset.composeUrl,
            emails:   form.dataset.exportEmailsUrl,
            contacts: form.dataset.exportContactsUrl,
        };
        form.action = actions[action] || form.dataset.composeUrl;
        form.method = (action === 'emails' || action === 'contacts') ? 'POST' : form.dataset.origMethod || 'POST';
        form.submit();
    };

    // Badges (#10): a server PDF of the selected members' cards (#118), sent by a plain form.
    window.personnelBadges = function (layout) {
        const ids = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.value);

        const list = document.getElementById('personnelTable_form');
        if (!ids.length) { window.obDialog.alert(list.dataset.selectOne); return; }
        const form = Object.assign(document.createElement('form'), { method: 'POST', action: list.dataset.badgesUrl });
        const field = (name, value) => form.append(Object.assign(document.createElement('input'), { type: 'hidden', name, value }));
        field('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
        field('layout', layout);
        ids.forEach((id) => field('ids[]', id));
        document.body.append(form);
        form.submit();
        form.remove();
    };

    window.personnelMailto = function () {
        const emails = Array.from(
            document.querySelectorAll('.personnelTable-row-check:checked')
        ).map(cb => cb.dataset.email).filter(Boolean);

        if (!emails.length) { window.obDialog.alert(document.getElementById('personnelTable_form').dataset.selectOneEmail); return; }
        window.location.href = 'mailto:' + emails.join(',');
    };

}());
