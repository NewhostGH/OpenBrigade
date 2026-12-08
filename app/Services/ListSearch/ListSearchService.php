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

use Illuminate\Contracts\Database\Query\Builder as BuilderContract;
use Illuminate\Http\Request;

/**
 * Turns list-search criteria rows into query clauses.
 *
 * Request shape: `c[i][f]` field key, `c[i][o]` operator, `c[i][v]` value,
 * `c[i][l]` link to the previous row (`and` | `or`); `sort` field key and
 * `dir` (`asc` | `desc`). AND binds tighter than OR, as when read aloud:
 * « A ET B OU C » = (A and B) or C. Unknown fields, operators and empty values
 * are dropped, so a hand-edited URL never reaches SQL.
 */
class ListSearchService
{
    /**
     * Valid criteria rows from the request.
     *
     * @return list<array{f: string, o: string, v: string, l: string}>
     */
    public function criteria(ListDefinition $list, Request $request): array
    {
        $raw = $request->has('c') || $request->has('cs') || ! $list instanceof HasDefaultCriteria
            ? $request->input('c', [])
            : $list->defaultCriteria();

        return $this->clean($list, is_array($raw) ? $raw : []);
    }

    /**
     * @param  array<mixed>  $raw
     * @return list<array{f: string, o: string, v: string, l: string}>
     */
    public function clean(ListDefinition $list, array $raw): array
    {
        $fields = $this->fieldMap($list);
        $rows = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $field = $fields[(string) ($row['f'] ?? '')] ?? null;
            $op = (string) ($row['o'] ?? '');
            $value = is_scalar($row['v'] ?? null) ? trim((string) $row['v']) : '';
            if ($field === null || ! $field->searchable || ! in_array($op, $field->operators(), true)) {
                continue;
            }
            if ($value === '' && ! in_array($op, ['empty', 'not_empty'], true)) {
                continue;
            }
            if (in_array($field->type, [ListField::ENUM, ListField::HIERARCHY], true) && $value !== '' && ! array_key_exists($value, $field->options)) {
                continue;
            }
            $rows[] = [
                'f' => $field->key,
                'o' => $op,
                'v' => $value,
                'l' => ($row['l'] ?? 'and') === 'or' ? 'or' : 'and',
            ];
        }

        return $rows;
    }

    /**
     * Apply the request's criteria and sort to the query.
     */
    public function apply(BuilderContract $query, ListDefinition $list, Request $request): BuilderContract
    {
        $this->applyQuick($query, $list, $this->quick($request));
        $this->applyCriteria($query, $list, $this->criteria($list, $request));
        $this->applySort($query, $list, $request->input('sort'), $request->input('dir'));

        return $query;
    }

    /** The search bar text (`q`), trimmed; empty when none. */
    public function quick(Request $request): string
    {
        $q = $request->input('q');

        return is_string($q) ? trim($q) : '';
    }

    /**
     * Search bar: the text must be contained in any of the list's plain text fields.
     */
    public function applyQuick(BuilderContract $query, ListDefinition $list, string $text): BuilderContract
    {
        if ($text === '') {
            return $query;
        }
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%';
        $columns = collect($this->fieldMap($list))
            ->filter(fn (ListField $f) => $f->searchable && $f->type === ListField::TEXT && $f->where === null)
            ->map(fn (ListField $f) => $f->column)
            ->values()->all();
        if ($columns === []) {
            return $query;
        }
        $query->where(function ($w) use ($columns, $like): void {
            foreach ($columns as $col) {
                $w->orWhereRaw("{$col} like ? escape '!'", [$like]);
            }
        });

        return $query;
    }

    /**
     * @param  list<array{f: string, o: string, v: string, l: string}>  $rows  cleaned rows
     */
    public function applyCriteria(BuilderContract $query, ListDefinition $list, array $rows): BuilderContract
    {
        if ($rows === []) {
            return $query;
        }
        $fields = $this->fieldMap($list);

        // Split into OR groups of AND chains.
        $groups = [[]];
        foreach ($rows as $i => $row) {
            if ($i > 0 && $row['l'] === 'or') {
                $groups[] = [];
            }
            $groups[count($groups) - 1][] = $row;
        }

        $query->where(function ($outer) use ($groups, $fields): void {
            foreach ($groups as $group) {
                $outer->orWhere(function ($chain) use ($group, $fields): void {
                    foreach ($group as $row) {
                        $this->clause($chain, $fields[$row['f']], $row['o'], $row['v']);
                    }
                });
            }
        });

        return $query;
    }

    /** Sort by a sortable field; unknown keys leave the caller's order. */
    public function applySort(BuilderContract $query, ListDefinition $list, mixed $sort, mixed $dir): BuilderContract
    {
        $field = $this->fieldMap($list)[is_string($sort) ? $sort : ''] ?? null;
        if ($field !== null && $field->sortable && $field->where === null) {
            $query->orderBy($field->sortColumn ?? $field->column, $dir === 'desc' ? 'desc' : 'asc');
        }

        return $query;
    }

    private function clause(BuilderContract $q, ListField $field, string $op, string $value): void
    {
        if ($field->where !== null) {
            ($field->where)($q, $op, $value);

            return;
        }
        $col = $field->column;
        if ($field->type === ListField::BOOL) {
            $value = in_array($value, ['1', 'true', 'oui'], true) ? '1' : '0';
        }
        // `!` escapes LIKE wildcards the same way in MariaDB and SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';

        if (in_array($op, ['under', 'child_of', 'parent_of'], true)) {
            $ids = $field->family($op, $value);
            $ids === [] ? $q->whereRaw('1 = 0') : $q->whereIn($col, $ids);

            return;
        }

        match ($op) {
            'contains' => $q->whereRaw("{$col} like ? escape '!'", [$like]),
            'not_contains' => $q->where(fn ($w) => $w->whereNull($col)->orWhereRaw("{$col} not like ? escape '!'", [$like])),
            'is' => $field->type === ListField::DATE ? $q->whereDate($col, $value) : $q->where($col, $value),
            'is_not' => $q->where(fn ($w) => $w->whereNull($col)->orWhere($col, '<>', $value)),
            'lt' => $q->where($col, '<', $value),
            'gt' => $q->where($col, '>', $value),
            'before' => $q->whereDate($col, '<', $value),
            'after' => $q->whereDate($col, '>', $value),
            'empty' => $field->type === ListField::TEXT
                ? $q->where(fn ($w) => $w->whereNull($col)->orWhere($col, ''))
                : $q->whereNull($col),
            'not_empty' => $field->type === ListField::TEXT
                ? $q->whereNotNull($col)->where($col, '<>', '')
                : $q->whereNotNull($col),
            default => null,
        };
    }

    /**
     * Full name of a field for criteria and « Colonnes »: the entry of
     * `lang/fr/list_fields.php`, else its (short) header label.
     */
    public function fieldName(ListDefinition $list, ListField $field): string
    {
        $key = "list_fields.{$list->key()}.{$field->key}";
        $name = __($key);
        if (is_string($name) && $name !== $key) {
            return $name;
        }
        $label = __($field->label);

        return is_string($label) ? $label : $field->label;
    }

    /** @return array<string, ListField> */
    public function fieldMap(ListDefinition $list): array
    {
        $map = [];
        foreach ($list->fields() as $field) {
            $map[$field->key] = $field;
        }

        return $map;
    }
}
