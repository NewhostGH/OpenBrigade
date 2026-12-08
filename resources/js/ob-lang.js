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


// Texts of the scripts, from lang/<locale>/js.php: the layout prints them in #ob-lang.
// t('dashboard.hide_widget') returns the text, or the key itself when it is missing.
let texts = null;

export function t(key) {
    if (texts === null) {
        const el = document.getElementById('ob-lang');
        texts = el ? JSON.parse(el.textContent || '{}') : {};
    }
    const value = key.split('.').reduce((node, part) => (node && typeof node === 'object' ? node[part] : undefined), texts);

    return value ?? key;
}

// BCP 47 tag of the interface language for Intl formatting (dates, numbers): fr-FR or en-GB,
// both with day/month/year order and 24-hour times.
export function intlLocale() {
    return document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR';
}
