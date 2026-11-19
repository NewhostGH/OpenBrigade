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
 * What a list exposes to the list search: its storage key and its fields.
 * One implementation per list.
 */
interface ListDefinition
{
    /** Stable key used to store columns and saved searches, e.g. `vehicle`. */
    public function key(): string;

    /** @return list<ListField> */
    public function fields(): array;

    /** @return list<string> field keys shown when nobody chose columns */
    public function defaultColumns(): array;
}
