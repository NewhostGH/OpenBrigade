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

// The activity desk: each document's body is its own partial, laid inside
// a lifted pane. A stray closing tag there closes the desk's layer early and
// pushes the next documents out of it.

it('keeps every desk document partial balanced', function (string $file) {
    $html = file_get_contents(dirname(__DIR__, 3).'/resources/views/event/desk/'.$file);
    foreach (['div', 'section', 'form', 'table'] as $tag) {
        expect(preg_match_all('/<'.$tag.'\b/', $html))->toBe(preg_match_all('/<\/'.$tag.'>/', $html), "$file: <$tag> not balanced");
    }
})->with(array_map('basename', glob(dirname(__DIR__, 3).'/resources/views/event/desk/*.blade.php')));
