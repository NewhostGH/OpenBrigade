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

// All CSS must live in resources/css/<module>.css and be bundled via Vite.
// Rule: Convention §4: "No <style> blocks in Blade views."
test('no inline style blocks in blade views', function () {
    $views = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'))
    );

    $violations = [];
    foreach ($views as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $rel = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getRealPath());
        $lines = file($file->getRealPath());
        foreach ($lines as $n => $line) {
            // Allow @vite directives and HTML comments, flag actual <style> tags
            if (preg_match('/<style[\s>]/i', $line) && ! str_contains($line, '{{--')) {
                $violations[] = "$rel:".($n + 1).' - '.trim($line);
            }
        }
    }

    expect($violations)
        ->toBeEmpty(
            "Inline <style> blocks found in Blade views (Convention §4).\n"
            ."Move CSS to resources/css/<module>.css and bundle via Vite.\n\n"
            .implode("\n", $violations)
        );
});
