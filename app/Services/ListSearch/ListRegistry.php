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

namespace App\Services\ListSearch;

/**
 * Finds a list definition by key (config/list_search.php).
 */
class ListRegistry
{
    public function find(string $key): ?ListDefinition
    {
        $class = config("list_search.lists.{$key}");
        if (! is_string($class) || ! class_exists($class)) {
            return null;
        }
        $list = app($class);

        return $list instanceof ListDefinition ? $list : null;
    }
}
