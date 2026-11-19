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

// Every source file starts with the same GNU GPL v2 notice.
//   php scripts/license-header.php          lists the files without it (exit 1 if any)
//   php scripts/license-header.php --fix    adds it, replacing an older « project » line

const NOTICE = [
    'OpenBrigade',
    'Copyright (C) 2026 Maximilian NEU',
    '',
    'This program is free software; you can redistribute it and/or modify',
    'it under the terms of the GNU General Public License as published by',
    'the Free Software Foundation; either version 2 of the License, or',
    '(at your option) any later version.',
    '',
    'This program is distributed in the hope that it will be useful,',
    'but WITHOUT ANY WARRANTY; without even the implied warranty of',
    'MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the',
    'GNU General Public License for more details.',
    '',
    'You should have received a copy of the GNU General Public License',
    'along with this program; if not, see <https://www.gnu.org/licenses/>.',
];

/** The notice as a comment in the file's language. */
function notice(string $path): string
{
    if (str_ends_with($path, '.blade.php')) {
        return "{{--\n".implode("\n", array_map(fn ($l) => rtrim('    '.$l), NOTICE))."\n--}}\n";
    }
    if (str_ends_with($path, '.sh')) {
        return implode("\n", array_map(fn ($l) => rtrim('# '.$l), NOTICE))."\n";
    }

    return "/*\n".implode("\n", array_map(fn ($l) => rtrim(' * '.$l), NOTICE))."\n */\n";
}

/** @return list<string> */
function sources(string $root): array
{
    exec('git -C '.escapeshellarg($root).' ls-files --cached --others --exclude-standard 2>/dev/null', $files, $code);
    if ($code !== 0) {
        // No git (a deployed copy): walk the source folders.
        $files = [];
        foreach (['app', 'bootstrap', 'config', 'database', 'docker', 'lang', 'public', 'resources', 'routes', 'scripts', 'tests', '.husky'] as $dir) {
            if (! is_dir("$root/$dir")) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $file) {
                $files[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
        foreach (glob("$root/*.{js,mjs,ts}", GLOB_BRACE) ?: [] as $file) {
            $files[] = basename($file);
        }
    }

    return array_values(array_filter($files, fn ($f) => preg_match('/\.(php|js|mjs|ts|css|sh)$/', $f) === 1
        && preg_match('#^(vendor|node_modules|public/build|bootstrap/cache|tests/e2e/reference)/#', $f) !== 1));
}

function fixed(string $path, string $content): string
{
    $notice = notice($path);
    $content = preg_replace('#^// project: OpenBrigade\R#m', '', $content, 1) ?? $content;

    if (str_ends_with($path, '.blade.php')) {
        return $notice.$content;
    }
    if (str_ends_with($path, '.php')) {
        $body = preg_replace('/^<\?php\s*/', '', $content, 1) ?? $content;

        return "<?php\n\n".$notice."\n".$body;
    }
    if (str_starts_with($content, '#!')) {
        [$shebang, $rest] = explode("\n", $content, 2) + [1 => ''];

        return $shebang."\n".$notice."\n".$rest;
    }

    return $notice."\n".$content;
}

$root = dirname(__DIR__);
$fix = in_array('--fix', $argv, true);
$missing = [];
foreach (sources($root) as $file) {
    $content = (string) file_get_contents("$root/$file");
    if (str_contains($content, notice($file))) {
        continue;
    }
    if ($fix) {
        file_put_contents("$root/$file", fixed($file, $content));
    } else {
        $missing[] = $file;
    }
}

if ($missing !== []) {
    fwrite(STDERR, count($missing)." files lack the GPL notice (php scripts/license-header.php --fix):\n  ".implode("\n  ", array_slice($missing, 0, 30))."\n");
    exit(1);
}
echo $fix ? "GPL notice in place.\n" : "Every source file carries the GPL notice.\n";
