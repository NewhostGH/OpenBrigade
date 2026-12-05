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
 * Every literal translation key used in the app and the views exists in lang/fr: a missing one
 * shows its raw key on screen. Keys built at run time (`__('x.'.$y)`) and plugin keys (`x::y`)
 * are out of reach of this rule.
 */

test('every literal translation key exists in lang/fr', function () {
    $files = [];
    foreach ([app_path(), resource_path('views')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }
    $langFiles = array_map(fn ($f) => basename($f, '.php'), glob(lang_path('fr/*.php')));

    $missing = [];
    foreach ($files as $path) {
        preg_match_all("/(?:__|trans|@lang|trans_choice)\\(\\s*'([a-z_]+)\\.([A-Za-z0-9_.]+)'\\s*[,)]/", (string) file_get_contents($path), $m, PREG_SET_ORDER);
        foreach ($m as [, $file, $rest]) {
            $key = $file.'.'.$rest;
            if (in_array($file, $langFiles, true) && ! str_ends_with($rest, '.') && ! trans()->has($key, 'fr', false)) {
                $missing[] = str_replace(base_path().'/', '', $path).': '.$key;
            }
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});

test('no sentence is written in a translation call: the text lives in lang/fr', function () {
    $found = [];
    foreach ([app_path(), resource_path('views')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            // A key has no space; a quoted string with one is a sentence.
            $source = (string) file_get_contents($file->getPathname());
            preg_match_all('/(?:__|trans|@lang)\(\s*\'((?:[^\'\\\\]|\\\\.)* (?:[^\'\\\\]|\\\\.)*)\'/', $source, $single);
            preg_match_all('/(?:__|trans|@lang)\(\s*"([^"]* [^"]*)"/', $source, $double);
            foreach ([...$single[1], ...$double[1]] as $text) {
                if (! str_contains($text, '::')) {
                    $found[] = str_replace(base_path().'/', '', $file->getPathname()).': '.$text;
                }
            }
        }
    }
    expect($found)->toBe([]);
});

test('no French text is written in the PHP code of app/: it lives in lang/fr', function () {
    // Text written into the database as editable defaults, and values the code matches.
    $dataFiles = ['Support/Notifications/DefaultNotifications.php', 'Support/Notifications/NotificationCatalogue.php',
        'Support/Documents/DefaultDocumentTemplates.php', 'Support/Documents/DocumentTypes.php'];
    $values = ['activités', 'Observabilité', 'Renforcement de la sécurité', 'Rédacteur'];

    $found = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS)) as $file) {
        $relative = str_replace(app_path().'/', '', $file->getPathname());
        if ($file->getExtension() !== 'php' || in_array($relative, $dataFiles, true)) {
            continue;
        }
        $tokens = token_get_all((string) file_get_contents($file->getPathname()));
        foreach ($tokens as $i => $token) {
            if (! is_array($token) || ! in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
                continue;
            }
            $text = trim($token[1], '\'"');
            if (! preg_match('/[éèêàçùûôîÉÈÀÇ]/u', $text) || in_array($text, $values, true)) {
                continue;
            }
            // The key or fallback of a translation call is fine: look back past « ( ».
            $j = $i - 1;
            while ($j > 0 && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                $j--;
            }
            $k = $j - 1;
            if ($tokens[$j] === '(' && is_array($tokens[$k]) && in_array($tokens[$k][1], ['__', 'trans', 'trans_choice'], true)) {
                continue;
            }
            $found[] = 'app/'.$relative.':'.$token[2].': '.mb_substr($text, 0, 60);
        }
    }

    expect($found)->toBe([]);
});
