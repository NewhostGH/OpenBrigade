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
    var container = document.getElementById('horairesContainer');
    var addBtn    = document.getElementById('addHoraire');

    if (!container || !addBtn) return;

    var removeLabel = container.dataset.removeLabel || '';

    // Keep each label tied to its field (unique ids per part).
    function relabel(fs, i) {
        fs.querySelectorAll('input[id]').forEach(function (inp) {
            var id = inp.id.replace(/^h\d+_/, 'h' + i + '_');
            var label = fs.querySelector('label[for="' + inp.id + '"]');
            inp.id = id;
            if (label) label.htmlFor = id;
        });
    }

    function removeButton() {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-xs btn-light py-0 px-1 text-danger ob-remove-horaire';
        btn.title = removeLabel;
        btn.setAttribute('aria-label', removeLabel);
        btn.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
        return btn;
    }

    function renumber() {
        container.querySelectorAll('.ob-horaire-fieldset').forEach(function (fs, i) {
            fs.querySelector('.ob-partie-num').textContent = i + 1;
            fs.querySelectorAll('input').forEach(function (inp) {
                inp.name = inp.name.replace(/horaires\[\d+\]/, 'horaires[' + i + ']');
            });
            relabel(fs, i);
            var removeBtn = fs.querySelector('.ob-remove-horaire');
            if (i === 0) {
                if (removeBtn) removeBtn.remove();
            } else if (!removeBtn) {
                var btn = removeButton();
                fs.querySelector('.d-flex').appendChild(btn);
                btn.addEventListener('click', function () { fs.remove(); renumber(); });
            }
        });
    }

    addBtn.addEventListener('click', function () {
        var idx = container.querySelectorAll('.ob-horaire-fieldset').length;
        var tpl = container.querySelector('.ob-horaire-fieldset').cloneNode(true);

        tpl.querySelectorAll('input').forEach(function (inp) {
            inp.name = inp.name.replace(/horaires\[\d+\]/, 'horaires[' + idx + ']');
            inp.value = '';
            inp.required = (inp.name.indexOf('EH_DATE_DEBUT') !== -1);
        });
        tpl.querySelector('.ob-partie-num').textContent = idx + 1;
        relabel(tpl, idx);

        var removeBtn = removeButton();
        removeBtn.addEventListener('click', function () { tpl.remove(); renumber(); });
        tpl.querySelector('.d-flex').appendChild(removeBtn);

        container.appendChild(tpl);
    });

    container.addEventListener('click', function (e) {
        var btn = e.target.closest('.ob-remove-horaire');
        if (btn) { btn.closest('.ob-horaire-fieldset').remove(); renumber(); }
    });
})();

// Renfort activity type: show the "main event" picker only while the selected
// type is the renfort type (the block is rendered server-side, hidden otherwise).
(function () {
    var block = document.querySelector('[data-renfort-parent]');
    var type = document.getElementById('TE_CODE');
    if (!block || !type) { return; }

    function sync() {
        block.hidden = type.value !== block.dataset.renfortType;
    }
    type.addEventListener('change', sync);
    sync();
})();

// Client and convention blocks: shown while the selected activity type is flagged
// « Client » or « Convention » (data-client / data-convention on its option, #14).
(function () {
    var type = document.getElementById('TE_CODE');
    var blocks = document.querySelectorAll('[data-type-block]');
    if (!type || blocks.length === 0) { return; }

    function sync() {
        var option = type.options[type.selectedIndex];
        var convention = option && option.dataset.convention === '1';
        var client = convention || (option && option.dataset.client === '1');
        blocks.forEach(function (block) {
            block.hidden = block.dataset.typeBlock === 'convention' ? !convention : !client;
        });
    }
    type.addEventListener('change', sync);
    sync();
})();
