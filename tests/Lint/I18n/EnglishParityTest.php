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
 * lang/en mirrors lang/fr: same files, same keys, same placeholders and markup, so an English
 * page never falls back to French nor loses a :name.
 */

function obLangFlat(array $a, string $prefix = ''): array
{
    $out = [];
    foreach ($a as $k => $v) {
        $key = $prefix === '' ? (string) $k : $prefix.'.'.$k;
        if (is_array($v)) {
            $out += obLangFlat($v, $key);
        } else {
            $out[$key] = (string) $v;
        }
    }

    return $out;
}

/** @return list<string> placeholders (:name) and markup tokens of a text, sorted */
function obLangTokens(string $text): array
{
    preg_match_all('/(?<![\w:]):[a-zA-Z_]\w*|##[A-Z]+##|<\/?[a-z][a-z0-9]*|%[sd]/', $text, $m);
    $tokens = array_map('strtolower', $m[0]);
    sort($tokens);

    return $tokens;
}

test('every French text has its English one with the same placeholders', function () {
    $problems = [];
    $files = array_merge(glob(lang_path('fr/*.php')), glob(lang_path('fr/vocabulary/*.php')));
    foreach ($files as $fr) {
        $en = str_replace(DIRECTORY_SEPARATOR.'fr'.DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR.'en'.DIRECTORY_SEPARATOR, $fr);
        $name = str_replace(lang_path().DIRECTORY_SEPARATOR, '', $en);
        if (! is_file($en)) {
            $problems[] = "$name is missing";

            continue;
        }
        $a = obLangFlat(require $fr);
        $b = obLangFlat(require $en);
        foreach (array_keys(array_diff_key($a, $b)) as $key) {
            $problems[] = "$name: no $key";
        }
        foreach (array_keys(array_diff_key($b, $a)) as $key) {
            $problems[] = "$name: $key is not in French";
        }
        foreach (array_intersect_key($a, $b) as $key => $text) {
            if (obLangTokens($text) !== obLangTokens($b[$key])) {
                $problems[] = "$name: $key has other placeholders or markup";
            }
        }
    }

    $fr = array_keys((array) json_decode((string) file_get_contents(lang_path('fr.json')), true));
    $en = array_keys((array) json_decode((string) file_get_contents(lang_path('en.json')), true));
    if ($fr !== $en) {
        $problems[] = 'en.json has other keys than fr.json';
    }

    expect($problems)->toBe([]);
});
