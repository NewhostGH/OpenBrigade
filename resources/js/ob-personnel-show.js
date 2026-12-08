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

import '@fontsource-variable/caveat';
import { scribbles } from './ob-sketch.js';
import { initCasefile } from './ob-casefile.js';
import { t } from './ob-lang.js';

initCasefile(document.querySelector('[data-ob-casefile]'));

// window.PERS_SHOW_CONFIG = { cotisUrl, qualUrl }: set by the Blade template

window.openCotisModal = function (cotis) {
    var cfg      = window.PERS_SHOW_CONFIG || {};
    var form     = document.getElementById('cotisForm');
    var methodEl = document.getElementById('cotisMethodField');
    var baseRoute = cfg.cotisUrl || '';
    if (cotis) {
        form.action        = baseRoute + '/' + cotis.pc_id;
        methodEl.innerHTML = '<input type="hidden" name="_method" value="PATCH">';
        document.getElementById('cotisAnnee').value   = cotis.annee;
        document.getElementById('cotisPeriode').value = cotis.periode;
        document.getElementById('cotisDate').value    = cotis.date;
        document.getElementById('cotisMontant').value = cotis.montant;
        document.getElementById('cotisMode').value    = cotis.tp_id || '';
        document.getElementById('cotisRemb').checked  = cotis.remb;
        document.getElementById('cotisComment').value = cotis.comment;
        document.getElementById('cotisModalLabel').textContent = t('personnel.edit_dues');
    } else {
        form.action        = baseRoute;
        methodEl.innerHTML = '';
        document.getElementById('cotisAnnee').value   = new Date().getFullYear();
        document.getElementById('cotisPeriode').value = 'A';
        document.getElementById('cotisDate').value    = '';
        document.getElementById('cotisMontant').value = '';
        document.getElementById('cotisMode').value    = '';
        document.getElementById('cotisRemb').checked  = false;
        document.getElementById('cotisComment').value = '';
        document.getElementById('cotisModalLabel').textContent = t('personnel.add_dues');
    }
};

window.openQualModal = function (qual) {
    var cfg       = window.PERS_SHOW_CONFIG || {};
    var form      = document.getElementById('qualForm');
    var methodEl  = document.getElementById('qualMethodField');
    var posteWrap = document.getElementById('qualPosteWrap');
    var posteLbl  = document.getElementById('qualPosteLabel');
    var posteLblTx = document.getElementById('qualPosteLabelText');
    var baseUrl   = cfg.qualUrl || '';
    if (qual) {
        form.action             = baseUrl + '/' + qual.ps_id;
        methodEl.innerHTML      = '<input type="hidden" name="_method" value="PATCH">';
        posteWrap.style.display = 'none';
        // Hidden + required + empty would silently block the submit; an edit never sends PS_ID.
        document.getElementById('qualPosteSelect').disabled = true;
        posteLbl.style.display  = '';
        posteLblTx.textContent  = qual.label;
        document.getElementById('qualVal').value = qual.q_val || '';
        document.getElementById('qualExp').value = qual.q_exp || '';
        document.getElementById('qualModalLabel').textContent = t('personnel.edit_skill');
    } else {
        form.action             = baseUrl;
        methodEl.innerHTML      = '';
        posteWrap.style.display = '';
        posteLbl.style.display  = 'none';
        document.getElementById('qualPosteSelect').disabled = false;
        document.getElementById('qualPosteSelect').value = '';
        document.getElementById('qualVal').value = '';
        document.getElementById('qualExp').value = '';
        document.getElementById('qualModalLabel').textContent = t('personnel.add_skill');
    }
};

// Figures circled in pen on the inside cover (left leaf).
document.querySelectorAll('.ob-casefile-figures').forEach((leaf) => scribbles(leaf));
