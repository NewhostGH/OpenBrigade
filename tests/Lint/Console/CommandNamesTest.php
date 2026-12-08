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

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('names every command ob:<area>:<verb>, its class after it, and lists it in the admin docs', function (): void {
    $docs = File::get(base_path('docs/admin/maintenance.md'));
    $problems = [];

    foreach (File::files(app_path('Console/Commands')) as $file) {
        preg_match("/signature = '([a-z0-9:-]+)/", $file->getContents(), $m);
        $name = $m[1] ?? '';
        if (preg_match('/^ob:([a-z-]+):([a-z-]+)$/', $name, $parts) !== 1) {
            $problems[] = $file->getFilename().": « $name » is not ob:<area>:<verb>";

            continue;
        }
        $class = Str::studly($parts[1]).Str::studly($parts[2]).'.php';
        if ($file->getFilename() !== $class) {
            $problems[] = $file->getFilename().": should be $class";
        }
        if (! str_contains($docs, '`'.$name.'`')) {
            $problems[] = "$name: missing from docs/admin/maintenance.md";
        }
    }

    expect($problems)->toBe([]);
});
