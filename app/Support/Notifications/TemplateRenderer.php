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

/**
 * GLPI-style template tags:
 *
 *   ##activite.libelle##                                   value
 *   ##FOREACH participants## … ##ENDFOREACH participants## one copy per row
 *   ##IF activite.motif## … ##ELSE activite.motif## … ##ENDIF activite.motif##
 *
 * In HTML mode values are escaped and line breaks become <br>. Unknown tags
 * are left as typed so a mistake shows in the preview.
 */
final class TemplateRenderer
{
    /**
     * @param  array<string, scalar|null>  $tags
     * @param  array<string, list<array<string, scalar|null>>>  $lists
     */
    public static function render(string $template, array $tags, array $lists, bool $html): string
    {
        $out = preg_replace_callback(
            '/##FOREACH\s*([\w.]+)##(.*?)##ENDFOREACH\s*\1##/s',
            function (array $m) use ($tags, $lists, $html): string {
                $rows = $lists[$m[1]] ?? [];
                $chunk = '';
                foreach ($rows as $row) {
                    $chunk .= self::render($m[2], array_merge($tags, $row), [], $html);
                }

                return $chunk;
            },
            $template,
        ) ?? $template;

        $out = preg_replace_callback(
            '/##IF\s*([\w.]+)##(.*?)(?:##ELSE\s*\1##(.*?))?##ENDIF\s*\1##/s',
            function (array $m) use ($tags, $lists, $html): string {
                $key = $m[1];
                $truthy = isset($lists[$key]) ? $lists[$key] !== [] : trim((string) ($tags[$key] ?? '')) !== '';

                return self::render($truthy ? $m[2] : ($m[3] ?? ''), $tags, $lists, $html);
            },
            $out,
        ) ?? $out;

        $out = preg_replace_callback(
            '/##([\w.]+)##/',
            function (array $m) use ($tags, $html): string {
                if (! array_key_exists($m[1], $tags)) {
                    return $m[0];
                }
                $value = (string) $tags[$m[1]];

                return $html ? nl2br(htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), false) : $value;
            },
            $out,
        ) ?? $out;

        // Markers alone on a line leave empty paragraphs behind.
        return $html ? (string) preg_replace('#<p>\s*</p>#', '', $out) : $out;
    }

    /** Plain-text version of an HTML body, for the text part of the mail. */
    public static function toText(string $html): string
    {
        $text = preg_replace('#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html) ?? $html;
        $text = preg_replace('#<li[^>]*>#i', '- ', $text) ?? $text;
        $text = preg_replace('#</(p|div|h[1-6]|blockquote|ul|ol|table)>#i', "\n\n", $text) ?? $text;
        $text = preg_replace('#<br\s*/?>|</(li|tr)>#i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]*\n[ \t]*/", "\n", $text) ?? $text;

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
