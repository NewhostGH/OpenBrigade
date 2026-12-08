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
 * docs/fr/ is the French twin of docs/: every page in both languages, with the same outline
 * (heading levels), the same code blocks and the same links (to the twin in its language).
 * A change to one language without the other shows up here.
 */

/** @return array{headings: list<int>, code: int, links: list<string>, urls: list<string>} */
function obDocOutline(string $path): array
{
    $text = (string) file_get_contents($path);
    $headings = [];
    $code = 0;
    $fence = false;
    foreach (explode("\n", $text) as $line) {
        if (str_starts_with($line, '```')) {
            $fence = ! $fence;
            $code += $fence ? 1 : 0;

            continue;
        }
        if (! $fence && preg_match('/^(#{1,6}) /', $line, $m) === 1) {
            $headings[] = strlen($m[1]);
        }
    }

    $docs = base_path('docs');
    $links = [];
    $urls = [];
    preg_match_all('/\]\(([^)\s]+)\)/', $text, $m);
    foreach ($m[1] as $target) {
        if (str_starts_with($target, '#')) {
            continue;
        }
        if (preg_match('#^[a-z]+:#', $target) === 1) {
            // The wiki links differ by page name; other URLs must be the same.
            if (! str_contains($target, '/wiki')) {
                $urls[] = explode('#', $target)[0];
            }

            continue;
        }
        $resolved = obNormalizePath(dirname($path).'/'.explode('#', $target)[0]);
        $links[] = str_replace($docs.'/fr/', $docs.'/', $resolved);
    }
    $links = array_values(array_unique($links));
    $urls = array_values(array_unique($urls));
    sort($links);
    sort($urls);

    return ['headings' => $headings, 'code' => $code, 'links' => $links, 'urls' => $urls];
}

function obNormalizePath(string $path): string
{
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '..') {
            array_pop($parts);
        } elseif ($part !== '.' && $part !== '') {
            $parts[] = $part;
        }
    }

    return '/'.implode('/', $parts);
}

/** @return list<string> paths under $root, relative, of every .md file (docs/fr left out of docs/) */
function obDocPages(string $root, bool $skipFrench): array
{
    $pages = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $relative = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname());
        if ($file->getExtension() === 'md' && ! ($skipFrench && str_starts_with($relative, 'fr'.DIRECTORY_SEPARATOR))) {
            $pages[] = $relative;
        }
    }
    sort($pages);

    return $pages;
}

test('every doc page has its French twin with the same outline, code blocks and links', function () {
    $english = obDocPages(base_path('docs'), true);
    $french = obDocPages(base_path('docs/fr'), false);

    $problems = [];
    foreach (array_diff($english, $french) as $page) {
        $problems[] = "docs/fr/$page is missing";
    }
    foreach (array_diff($french, $english) as $page) {
        $problems[] = "docs/fr/$page has no English page";
    }
    foreach (array_intersect($english, $french) as $page) {
        $en = obDocOutline(base_path("docs/$page"));
        $fr = obDocOutline(base_path("docs/fr/$page"));
        foreach (['headings' => 'headings', 'code' => 'code blocks', 'links' => 'links', 'urls' => 'external links'] as $key => $label) {
            if ($en[$key] !== $fr[$key]) {
                $problems[] = "docs/$page and docs/fr/$page: other $label";
            }
        }
    }

    expect($problems)->toBe([]);
});
