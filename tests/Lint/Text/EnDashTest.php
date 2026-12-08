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
 * In English prose (Markdown, code comments), the en dash (U+2013) only joins a range of numbers, dates or times
 * (`1–5`, `2025–2026`, `08:00–12:00`); between words, English uses an em dash, a comma or a hyphen
 * (docs/dev/brand-identity.md §4). Quoted French examples, lang/fr and docs/fr follow the French rules.
 */

test('in English prose an en dash only joins a range of numbers', function () {
    $roots = ['app', 'config', 'database', 'resources', 'routes', 'tests', 'docs', '.github', 'plugins', 'docker', '.husky'];
    $rootFiles = ['README.md', 'CHANGELOG.md', 'AGENTS.md'];
    $extensions = ['php', 'js', 'mjs', 'css', 'md', 'yml', 'yaml', 'json', 'txt', 'sh', 'ps1', 'conf', 'ini'];

    $files = array_map(fn ($f) => base_path($f), $rootFiles);
    foreach ($roots as $root) {
        if (! is_dir(base_path($root))) {
            continue;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($root), FilesystemIterator::SKIP_DOTS)) as $file) {
            if (in_array($file->getExtension(), $extensions, true)) {
                $files[] = $file->getPathname();
            }
        }
    }

    $violations = [];
    foreach ($files as $path) {
        // docs/fr is French prose: French rules (spaced en dash between words).
        $french = str_contains($path, DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'fr'.DIRECTORY_SEPARATOR);
        if (! is_file($path) || $french || str_contains($path, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) {
            continue;
        }
        $markdown = str_ends_with($path, '.md');
        foreach (file($path) as $n => $line) {
            // English prose: Markdown, and comments in code (strings in code are UI text, French rules).
            if (! $markdown && preg_match('#^\s*(//|\*|/\*|\#|\{\{--)#', $line) !== 1) {
                continue;
            }
            // Drop quoted examples (`code`, « French ») and the allowed ranges: any en dash left is out of place.
            $rest = (string) preg_replace(['/`[^`]*`/u', '/«[^»]*»/u', '/[\d:]\x{2013}\d/u'], '', $line);
            if (str_contains($rest, "\u{2013}")) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path).':'.($n + 1).': '.trim($line);
            }
        }
    }

    expect($violations)->toBe([]);
});
