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
 * One searchable / showable field of a list (D2 list search).
 *
 * `column` is the qualified SQL column the criteria and sort act on (code only,
 * never user input: it goes into raw `like` clauses); `label`
 * is a translation key. Enum fields carry their options as value => label key.
 * `sortColumn` sorts on another column or alias than the one searched (e.g.
 * an aggregate such as `first_date` on a grouped list).
 */
final class ListField
{
    public const TEXT = 'text';

    public const NUMBER = 'number';

    public const DATE = 'date';

    public const ENUM = 'enum';

    public const BOOL = 'bool';

    /** An enum whose values form a tree (sections…): adds the family conditions. */
    public const HIERARCHY = 'hierarchy';

    /** Operators allowed per type, in the order the UI offers them. */
    public const OPERATORS = [
        self::TEXT => ['contains', 'not_contains', 'is', 'is_not', 'empty', 'not_empty'],
        self::NUMBER => ['is', 'is_not', 'lt', 'gt', 'empty', 'not_empty'],
        self::DATE => ['is', 'before', 'after', 'empty', 'not_empty'],
        self::ENUM => ['is', 'is_not', 'empty', 'not_empty'],
        self::BOOL => ['is'],
        self::HIERARCHY => ['is', 'is_not', 'under', 'child_of', 'parent_of', 'empty', 'not_empty'],
    ];

    /**
     * @param  array<string|int, string>  $options  enum value => label key
     * @param  array<string|int, string|int>  $parents  hierarchy: value => parent value
     */
    public function __construct(
        public readonly string $key,
        public readonly string $column,
        public readonly string $label,
        public readonly string $type = self::TEXT,
        public readonly array $options = [],
        public readonly bool $sortable = true,
        public readonly bool $searchable = true,
        public readonly ?string $sortColumn = null,
        public readonly array $parents = [],
        public readonly ?\Closure $where = null,
        /** @var list<string>|null */
        public readonly ?array $ops = null,
        /** False for a criterion with no table column (offered in criteria only). */
        public readonly bool $showable = true,
    ) {}

    /**
     * A field whose condition is not a plain column test (a former page toggle
     * such as « Alertes seulement »): $where(query, operator, value) adds it.
     *
     * @param  array<string|int, string>  $options
     */
    public static function custom(string $key, string $label, string $type, array $options, \Closure $where, bool $showable = false): self
    {
        $ops = $type === self::BOOL ? ['is'] : ['is', 'is_not'];

        return new self($key, $key, $label, $type, $options, sortable: false, where: $where, ops: $ops, showable: $showable);
    }

    /**
     * A section field: the visible sections (SectionScopeService::options(), tree
     * order) as a hierarchy, labels indented by depth.
     *
     * @param  array<int, array<string, mixed>>  $sections  rows with S_ID, S_PARENT, S_CODE, depth
     */
    public static function sections(string $key, string $column, string $label, array $sections, ?string $sortColumn = null): self
    {
        $options = $parents = [];
        foreach ($sections as $s) {
            $options[(int) $s['S_ID']] = str_repeat("\u{00A0}\u{00A0}", (int) ($s['depth'] ?? 0)).(string) $s['S_CODE'];
            $parents[(int) $s['S_ID']] = (int) $s['S_PARENT'];
        }

        return new self($key, $column, $label, self::HIERARCHY, $options, sortColumn: $sortColumn, parents: $parents);
    }

    /**
     * Values matched by a family condition, from the parent map.
     *
     * @return list<string>
     */
    public function family(string $op, string $value): array
    {
        $children = [];
        foreach ($this->parents as $id => $parent) {
            $children[(string) $parent][] = (string) $id;
        }

        return match ($op) {
            'child_of' => $children[$value] ?? [],
            'parent_of' => isset($this->parents[$value]) ? [(string) $this->parents[$value]] : [],
            'under' => (function () use ($children, $value): array {
                $out = [];
                $todo = [$value];
                while ($todo !== []) {
                    $id = array_pop($todo);
                    if (isset($out[$id])) {
                        continue; // cycle guard (legacy data)
                    }
                    $out[$id] = true;
                    array_push($todo, ...($children[$id] ?? []));
                }

                return array_map('strval', array_keys($out));
            })(),
            default => [$value],
        };
    }

    /** @return list<string> */
    public function operators(): array
    {
        return $this->ops ?? self::OPERATORS[$this->type] ?? self::OPERATORS[self::TEXT];
    }
}
