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

// CSS lint (UI migration plan §3). Rules apply to the Transition design files.
// Every file is linted: the old look is gone (UI migration plan phase 6).

export default {
    extends: ['stylelint-config-standard'],
    rules: {
        // Colours only as tokens: hex values live in variables.css.
        'color-no-hex': true,
        'color-named': 'never',
        'selector-max-specificity': '0,3,0',
        'declaration-no-important': true,
        'selector-class-pattern': null,
        'custom-property-pattern': null,
        'no-descending-specificity': null,
        'import-notation': 'string',
        'custom-property-empty-line-before': null,
    },
    overrides: [
        { files: ['resources/css/variables.css'], rules: { 'color-no-hex': null, 'color-named': null } },
        { files: ['resources/css/ob-utilities.css'], rules: { 'declaration-no-important': null } },
    ],
};
