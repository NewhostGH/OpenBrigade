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
 * Theme before first paint (UI migration plan §4). <html data-theme-pref>
 * holds the user's choice: "transition", "nuit" or "auto" (follow the device,
 * the default). This sets <html data-theme> to the variant to show and
 * follows the device while the choice is "auto". Plain script, loaded
 * synchronously in <head>: a module would run after paint and flash.
 */
(function () {
    var root = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    function apply() {
        var pref = root.getAttribute('data-theme-pref') || 'auto';
        root.setAttribute('data-theme', pref === 'auto' ? (media && media.matches ? 'nuit' : 'transition') : pref);
    }
    apply();
    if (media && media.addEventListener) {
        media.addEventListener('change', apply);
    }
    window.obApplyTheme = apply;
}());
