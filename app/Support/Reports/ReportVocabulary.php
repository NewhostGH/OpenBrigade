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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Support\Reports;

/**
 * What the report builder lets a user say: the calculations of a field and the
 * operators of a filter, by column type. Codes only; the French words are the keys
 * `reports.agg.*` and `reports.op.*`. Nothing here ever reaches SQL as text: the service
 * maps each code to a fixed expression.
 */
final class ReportVocabulary
{
    public const VERSION = 2;

    public const PANELS = ['table', 'bars', 'line', 'pie', 'stat'];

    /** Date columns can be grouped by these. */
    public const BY = ['day', 'month', 'year'];

    /** Pseudo column: every row (COUNT(*)). */
    public const ROWS = '*';

    /** @return list<string> the calculations a column of this type offers */
    public static function aggs(string $type): array
    {
        return match ($type) {
            'int', 'number' => ['value', 'count', 'sum', 'avg', 'min', 'max', 'distinct'],
            'date' => ['value', 'count', 'min', 'max', 'distinct'],
            'bool' => ['value', 'count'],
            default => ['value', 'count', 'distinct'],
        };
    }

    /** @return list<string> the operators a filter on a column of this type offers */
    public static function ops(string $type): array
    {
        return match ($type) {
            'int', 'number' => ['eq', 'ne', 'gt', 'gte', 'lt', 'lte', 'between'],
            'date' => ['eq', 'ne', 'gt', 'gte', 'lt', 'lte', 'between', 'last_days', 'this_month', 'this_year', 'empty', 'filled'],
            'bool' => ['yes', 'no'],
            default => ['is', 'not', 'contains', 'starts', 'empty', 'filled', 'in'],
        };
    }

    /** Operators that need no value box. @return list<string> */
    public static function valueless(): array
    {
        return ['empty', 'filled', 'yes', 'no', 'this_month', 'this_year'];
    }

    /** Type of the result of a calculation on a column of type $type. */
    public static function resultType(string $agg, string $type): string
    {
        return match ($agg) {
            'count', 'distinct' => 'int',
            'sum', 'avg' => 'number',
            default => $type,
        };
    }
}
