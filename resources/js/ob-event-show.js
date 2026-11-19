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

// window.EVT_SHOW_CONFIG = { participantsUrl, equipesUrl }: set by the Blade template

(function () {
    window.openEditParticipant = function (data) {
        var cfg  = window.EVT_SHOW_CONFIG || {};
        var form = document.getElementById('editParticipantForm');
        if (!form) return;
        form.action = (cfg.participantsUrl || '') + '/' + data.p_id;

        var tp = document.getElementById('editTpId');
        if (tp) tp.value = data.tp_id == null ? '' : data.tp_id;
        var ee = document.getElementById('editEeId');
        if (ee) ee.value = data.ee_id == null ? '' : data.ee_id;
        var comment = document.getElementById('editComment');
        if (comment) comment.value = data.ep_comment || '';
        var absent = document.getElementById('editAbsent');
        if (absent) absent.checked = String(data.ep_absent) === '1';
        var reminder = document.getElementById('editReminder');
        if (reminder) reminder.checked = String(data.ep_reminder) === '1';
        var tarif = document.getElementById('editTarif');
        if (tarif) {
            tarif.value = data.ep_tarif == null ? '' : data.ep_tarif;
            document.getElementById('editPaid').checked = String(data.ep_paid) === '1';
            document.getElementById('editMode').value = String(data.mode || 0);
            document.getElementById('editCheque').value = data.cheque || '';
            document.getElementById('editPayeur').value = data.payeur || '';
            document.getElementById('editChequeRow').classList.toggle('d-none', String(data.mode) !== '4');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('editParticipantModal')).show();
    };

    window.openEditEquipe = function (data) {
        var cfg  = window.EVT_SHOW_CONFIG || {};
        var form = document.getElementById('editEquipeForm');
        if (!form) return;
        form.action = (cfg.equipesUrl || '') + '/' + data.ee_id;

        document.getElementById('editEeName').value  = data.ee_name  || '';
        document.getElementById('editEeOrder').value = data.ee_order || 1;
        document.getElementById('editEeRadio').value = data.ee_radio || '';
        document.getElementById('editEeDesc').value  = data.ee_desc  || '';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('editEquipeModal')).show();
    };
})();
