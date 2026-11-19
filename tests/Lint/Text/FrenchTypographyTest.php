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

/*
 * French UI text (lang/fr) follows French typography (docs/dev/brand-identity.md §4). Each rule runs
 * on the visible text: HTML tags and entities are removed first, so `&nbsp;` counts as a space.
 */

/** @return array<string, string> "file:key" => visible text of every French string */
function frenchStrings(): array
{
    $out = [];
    $add = function (string $where, mixed $value) use (&$out, &$add): void {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $add($where.'.'.$k, $v);
            }
        } elseif (is_string($value)) {
            $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $out[$where] = (string) preg_replace('#https?://\S+#', '', $text);
        }
    };
    foreach (glob(lang_path('fr/*.php')) as $file) {
        $add(basename($file, '.php'), require $file);
    }
    foreach ((array) json_decode((string) file_get_contents(lang_path('fr.json')), true) as $k => $v) {
        $add('fr.json:'.$k, $v);
    }

    return $out;
}

/** @return list<string> the strings matching a pattern, as "key: text" */
function frenchViolations(string $pattern): array
{
    $hits = [];
    foreach (frenchStrings() as $key => $text) {
        if (preg_match($pattern, $text) === 1) {
            $hits[] = $key.': '.mb_substr($text, 0, 120);
        }
    }

    return $hits;
}

test('a space comes before : ; ? and !', function (string $pattern) {
    expect(frenchViolations($pattern))->toBe([]);
})->with([
    'before ; ? !' => '/[\p{L}\d)»][;?!](?=\s|$)/u',
    'before :' => '/[\p{L})»]:(?=\s|$)/u',
]);

test('quotes are guillemets with a space inside, never straight double quotes', function () {
    expect(frenchViolations('/"|«(?=\S)|(?<=\S)»/u'))->toBe([]);
});

test('an ellipsis is one character', function () {
    expect(frenchViolations('/\.\.\./u'))->toBe([]);
});

test('a dash between words is a spaced en dash, never a spaced hyphen', function () {
    expect(frenchViolations('/(?<=[\p{L})»]) - (?=[\p{L}(«])/u'))->toBe([]);
});

test('a range of numbers takes an en dash, not a hyphen', function () {
    // Reference numbers (« loi n° 88-1149 ») keep their hyphen.
    expect(frenchViolations('/(?<!n° )(?<![\d\-\/.])\d{1,4} ?- ?\d{1,4}(?![\d\-\/.])/u'))->toBe([]);
});
