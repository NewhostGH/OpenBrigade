<?php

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

namespace App\Support\Notifications;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allow-list for admin-authored notification HTML (templates, layout):
 * formatting, links, images, tables and inline styles; no scripts, frames,
 * forms or event handlers. Relative links are allowed so tags such as
 * href="##activite.lien##" survive until rendering.
 */
final class EmailHtmlSanitizer
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowElement('span', ['style'])
                ->allowElement('div', ['style'])
                ->allowElement('p', ['style'])
                ->allowElement('h1', ['style'])
                ->allowElement('h2', ['style'])
                ->allowElement('h3', ['style'])
                ->allowElement('h4', ['style'])
                ->allowElement('td', ['style', 'colspan', 'rowspan', 'align'])
                ->allowElement('th', ['style', 'colspan', 'rowspan', 'align'])
                ->allowElement('table', ['style', 'width', 'cellpadding', 'cellspacing', 'border'])
                ->allowElement('img', ['src', 'alt', 'width', 'height', 'style'])
                ->allowElement('a', ['href', 'title', 'target', 'style'])
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowMediaSchemes(['http', 'https', 'data'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->withMaxInputLength(200_000)
        );

        return self::$sanitizer->sanitize((string) $html);
    }
}
