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

/** x-ob-timepicker: close the open panel on outside click or Escape; open it on the side that fits. */
(function () {
    'use strict';

    function closeAll(except) {
        document.querySelectorAll('[data-ob-timepicker][open]').forEach(function (d) {
            if (d !== except) d.removeAttribute('open');
        });
    }

    // The panel hangs from the button's right edge; when the button is near the left edge of the
    // content (the sidebar sits beside it) that would hide it, so it hangs from the left edge instead.
    document.addEventListener('toggle', function (e) {
        var d = e.target;
        if (!d.matches || !d.matches('[data-ob-timepicker]') || !d.open) return;
        var panel = d.querySelector('.ob-timepicker-panel');
        if (!panel) return;
        var content = d.closest('.ob-content');
        var min = (content ? content.getBoundingClientRect().left : 0) + 8;
        d.classList.remove('is-left');
        if (panel.getBoundingClientRect().left < min) d.classList.add('is-left');
    }, true);

    document.addEventListener('click', function (e) {
        closeAll(e.target.closest ? e.target.closest('[data-ob-timepicker]') : null);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var open = document.querySelector('[data-ob-timepicker][open]');
        if (open) {
            open.removeAttribute('open');
            var s = open.querySelector('summary');
            if (s) s.focus();
        }
    });
})();
