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
 * A list that opens already narrowed (UI plan D2.7: the former page toggles,
 * e.g. Personnel « Actif »). The defaults apply while the request carries no
 * `c` and no `cs=1` (« criteria set »: sent by the search form and « Effacer »).
 */
interface HasDefaultCriteria
{
    /** @return list<array{f: string, o: string, v: string}> */
    public function defaultCriteria(): array;
}
