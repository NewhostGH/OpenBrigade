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

// Conventional Commits config for OpenBrigade.
// Docs: https://commitlint.js.org
export default {
    extends: ['@commitlint/config-conventional'],

    rules: {
        // Allowed commit types
        'type-enum': [
            2,
            'always',
            [
                'feat',     // new feature
                'fix',      // bug fix
                'docs',     // documentation only
                'style',    // formatting, no logic change
                'refactor', // code change that neither fixes a bug nor adds a feature
                'perf',     // performance improvement
                'test',     // adding or fixing tests
                'build',    // build system / external dependencies
                'ci',       // CI/CD configuration
                'chore',    // other changes that don't modify src or test files
                'revert',   // reverts a previous commit
            ],
        ],

        // Subject line rules
        'subject-case': [0],           // no case enforcement: allows French text
        'subject-max-length': [2, 'always', 100],
        'subject-empty': [2, 'never'],

        // Body rules
        'body-max-line-length': [1, 'always', 100], // warn only
        'body-leading-blank':   [2, 'always'],       // blank line before body

        // Footer rules
        'footer-leading-blank': [2, 'always'],       // blank line before footer
    },
};
