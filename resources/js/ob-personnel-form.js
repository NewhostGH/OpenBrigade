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

// window.PERS_FORM_GRADE_URL: set by the Blade template before this module loads

function updateGradePreview(val) {
    var img = document.getElementById('gradePreview');
    if (val) {
        img.src = (window.PERS_FORM_GRADE_URL || '').replace('PLACEHOLDER', val);
        img.style.display = 'block';
    } else {
        img.style.display = 'none';
    }
}

function previewPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('photoPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

window.updateGradePreview = updateGradePreview;
window.previewPhoto       = previewPhoto;

(function () {
    var wrap    = document.querySelector('[onclick*="photo_upload"]');
    var overlay = document.getElementById('photoOverlay');
    if (wrap && overlay) {
        wrap.addEventListener('mouseenter', function () { overlay.style.opacity = '1'; });
        wrap.addEventListener('mouseleave', function () { overlay.style.opacity = '0'; });
    }

    // Sheets of the folder: several can lie open; a field in error opens its sheet.
    var casefile = initCasefile(document.querySelector('[data-ob-casefile]'));
    document.querySelectorAll('.is-invalid').forEach(function (el) {
        var pane = el.closest('[data-folder-pane]');
        if (pane && casefile) {
            casefile.open(pane.dataset.folderPane);
            casefile.tabOf(pane.dataset.folderPane)?.classList.add('is-invalid-tab');
        }
    });

    // Multi-select pill toggles: listen to `change` on the hidden checkbox so
    // the browser's native label→checkbox toggle doesn't double-fire.
    document.querySelectorAll('[data-ob-multiselect] .ob-multiselect-cb').forEach(function (cb) {
        cb.addEventListener('change', function () {
            cb.closest('.ob-multiselect-item').classList.toggle('ob-selected', cb.checked);
        });
    });

    // Urgence person picker: prefill fields on selection; lock fields when linked.
    var urgenceSelect = document.getElementById('P_URGENCE_PERSON_ID');
    if (urgenceSelect) {
        function syncUrgenceFields() {
            var opt = urgenceSelect.options[urgenceSelect.selectedIndex];
            var linked = !!opt.value;
            ['P_RELATION_PRENOM', 'P_RELATION_NOM', 'P_RELATION_PHONE', 'P_RELATION_MAIL'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) el.readOnly = linked;
            });
            if (linked) {
                document.getElementById('P_RELATION_PRENOM').value = opt.dataset.prenom || '';
                document.getElementById('P_RELATION_NOM').value    = opt.dataset.nom   || '';
                document.getElementById('P_RELATION_PHONE').value  = opt.dataset.phone || '';
                document.getElementById('P_RELATION_MAIL').value   = opt.dataset.email || '';
            }
        }
        urgenceSelect.addEventListener('change', syncUrgenceFields);
        syncUrgenceFields();
    }

    // Search filter for groups (and any future searchable multi-selects)
    document.querySelectorAll('.ob-multiselect-search').forEach(function (input) {
        var targetId = input.dataset.obTarget;
        var wrap = targetId ? document.getElementById(targetId) : input.nextElementSibling;
        if (!wrap) return;
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            wrap.querySelectorAll('.ob-multiselect-item').forEach(function (item) {
                var text = (item.querySelector('.ob-multiselect-label') || item).textContent.toLowerCase();
                item.style.display = (!q || text.includes(q)) ? '' : 'none';
            });
        });
    });

    // Role-per-section assignment widget
    var roleWrap   = document.getElementById('ob-role-assignments-wrap');
    var roleAddBtn = document.getElementById('ob-add-role-btn');
    var roleTpl    = document.getElementById('ob-role-row-tpl');

    if (roleWrap && roleAddBtn && roleTpl) {
        var obRoleIdx = roleWrap.querySelectorAll('.ob-role-assignment-row').length;

        roleWrap.addEventListener('click', function (e) {
            var removeBtn = e.target.closest('.ob-role-remove');
            if (removeBtn) {
                removeBtn.closest('.ob-role-assignment-row').remove();
            }
        });

        roleAddBtn.addEventListener('click', function () {
            var clone = roleTpl.content.cloneNode(true);
            clone.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace('__OB_IDX__', obRoleIdx);
            });
            obRoleIdx++;
            roleWrap.appendChild(clone);
        });
    }
}());

// Figures circled in pen on the inside cover (left leaf).
document.querySelectorAll('.ob-casefile-figures').forEach((leaf) => scribbles(leaf));
