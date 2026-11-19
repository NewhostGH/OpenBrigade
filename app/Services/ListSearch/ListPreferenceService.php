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

use Illuminate\Support\Facades\DB;

/**
 * Stored list choices: visible columns and their order per member and
 * list, with an admin default per list, and saved searches shared with
 * nobody, one section or everyone. One default saved search per member and list.
 */
class ListPreferenceService
{
    public const SHARE_NONE = 'none';

    public const SHARE_SECTION = 'section';

    public const SHARE_ALL = 'all';

    /**
     * Visible field keys in order: the member's choice, else the admin
     * default, else the list's own default. Unknown keys are dropped.
     *
     * @return list<string>
     */
    public function columns(ListDefinition $list, ?int $pid): array
    {
        foreach ($pid === null ? [null] : [$pid, null] as $owner) {
            $stored = $this->storedColumns($list->key(), $owner);
            if ($stored !== null) {
                $valid = $this->validKeys($list, $stored);
                if ($valid !== []) {
                    return $valid;
                }
            }
        }

        return $this->validKeys($list, $list->defaultColumns());
    }

    /**
     * Save the visible columns of a list for a member, or the admin default when $pid is null.
     *
     * @param  list<string>  $keys
     * @return list<string> the keys kept
     */
    public function saveColumns(ListDefinition $list, ?int $pid, array $keys): array
    {
        $valid = $this->validKeys($list, $keys);
        $now = now();
        $where = ['list_key' => $list->key(), 'P_ID' => $pid];
        $exists = DB::table('ob_list_columns')->where('list_key', $list->key())
            ->when($pid === null, fn ($q) => $q->whereNull('P_ID'), fn ($q) => $q->where('P_ID', $pid));
        if ($exists->exists()) {
            $exists->update(['columns' => json_encode($valid), 'updated_at' => $now]);
        } else {
            DB::table('ob_list_columns')->insert($where + ['columns' => json_encode($valid), 'created_at' => $now, 'updated_at' => $now]);
        }

        return $valid;
    }

    /** Forget a member's column choice (back to the default). */
    public function resetColumns(ListDefinition $list, int $pid): void
    {
        DB::table('ob_list_columns')->where('list_key', $list->key())->where('P_ID', $pid)->delete();
    }

    /**
     * Saved searches a member can use on a list: own, shared with everyone,
     * or shared with one of $sectionIds (null = any section, super-admin).
     * Own default first, then by name.
     *
     * @param  list<int>|null  $sectionIds
     * @return list<\stdClass>
     */
    public function savedSearches(ListDefinition $list, int $pid, ?array $sectionIds): array
    {
        $rows = DB::table('ob_saved_search')->where('list_key', $list->key())
            ->where(function ($q) use ($pid, $sectionIds): void {
                $q->where('P_ID', $pid)
                    ->orWhere('share', self::SHARE_ALL)
                    ->orWhere(fn ($s) => $s->where('share', self::SHARE_SECTION)
                        ->when($sectionIds !== null, fn ($w) => $w->whereIn('S_ID', $sectionIds ?: [0])));
            })
            ->orderBy('name')->get()->all();

        foreach ($rows as $row) {
            $row->criteria = json_decode((string) $row->criteria, true) ?: [];
            $row->columns = $row->columns === null ? null : (json_decode((string) $row->columns, true) ?: null);
            $row->mine = (int) $row->P_ID === $pid;
            $row->is_default = $row->mine && (bool) $row->is_default;
        }
        usort($rows, fn ($a, $b) => [$b->is_default, $a->name] <=> [$a->is_default, $b->name]);

        return $rows;
    }

    /** The member's default saved search for a list, if any. */
    public function defaultSearch(ListDefinition $list, int $pid): ?\stdClass
    {
        $row = DB::table('ob_saved_search')->where('list_key', $list->key())
            ->where('P_ID', $pid)->where('is_default', true)->first();
        if ($row !== null) {
            $row->criteria = json_decode((string) $row->criteria, true) ?: [];
            $row->columns = $row->columns === null ? null : (json_decode((string) $row->columns, true) ?: null);
        }

        return $row;
    }

    /**
     * Create or update (when $id is one of the member's own) a saved search.
     *
     * @param  array{name: string, criteria: array<mixed>, columns?: list<string>|null, sort?: string|null, dir?: string|null, share?: string, S_ID?: int|null, is_default?: bool}  $data
     */
    public function saveSearch(ListDefinition $list, int $pid, array $data, ?int $id = null): int
    {
        $search = app(ListSearchService::class);
        $fields = $search->fieldMap($list);
        $share = in_array($data['share'] ?? '', [self::SHARE_SECTION, self::SHARE_ALL], true) ? $data['share'] : self::SHARE_NONE;
        $sort = isset($data['sort'], $fields[$data['sort']]) ? $data['sort'] : null;
        $row = [
            'name' => mb_substr(trim($data['name']), 0, 100),
            'criteria' => json_encode($search->clean($list, $data['criteria'])),
            'columns' => isset($data['columns']) ? json_encode($this->validKeys($list, $data['columns'])) : null,
            'sort' => $sort,
            'dir' => $sort === null ? null : (($data['dir'] ?? '') === 'desc' ? 'desc' : 'asc'),
            'share' => $share,
            'S_ID' => $share === self::SHARE_SECTION ? ($data['S_ID'] ?? null) : null,
            'is_default' => (bool) ($data['is_default'] ?? false),
            'updated_at' => now(),
        ];

        return DB::transaction(function () use ($list, $pid, $row, $id): int {
            if ($row['is_default']) {
                DB::table('ob_saved_search')->where('list_key', $list->key())->where('P_ID', $pid)
                    ->update(['is_default' => false]);
            }
            if ($id !== null && $this->owned($list, $pid, $id)) {
                DB::table('ob_saved_search')->where('id', $id)->update($row);

                return $id;
            }

            return (int) DB::table('ob_saved_search')->insertGetId($row + [
                'list_key' => $list->key(), 'P_ID' => $pid, 'created_at' => now(),
            ]);
        });
    }

    /**
     * One saved search the member may use, or null.
     *
     * @param  list<int>|null  $sectionIds
     */
    public function find(ListDefinition $list, int $pid, ?array $sectionIds, int $id): ?\stdClass
    {
        foreach ($this->savedSearches($list, $pid, $sectionIds) as $row) {
            if ((int) $row->id === $id) {
                return $row;
            }
        }

        return null;
    }

    /** Star / unstar one of the member's own searches as the list's default. */
    public function toggleDefault(ListDefinition $list, int $pid, int $id): bool
    {
        if (! $this->owned($list, $pid, $id)) {
            return false;
        }
        DB::transaction(function () use ($list, $pid, $id): void {
            $was = (bool) DB::table('ob_saved_search')->where('id', $id)->value('is_default');
            DB::table('ob_saved_search')->where('list_key', $list->key())->where('P_ID', $pid)->update(['is_default' => false]);
            if (! $was) {
                DB::table('ob_saved_search')->where('id', $id)->update(['is_default' => true]);
            }
        });

        return true;
    }

    /** Delete one of the member's own saved searches. */
    public function deleteSearch(ListDefinition $list, int $pid, int $id): bool
    {
        return DB::table('ob_saved_search')->where('id', $id)->where('list_key', $list->key())
            ->where('P_ID', $pid)->delete() > 0;
    }

    private function owned(ListDefinition $list, int $pid, int $id): bool
    {
        return DB::table('ob_saved_search')->where('id', $id)->where('list_key', $list->key())
            ->where('P_ID', $pid)->exists();
    }

    /** @return list<string>|null */
    private function storedColumns(string $key, ?int $pid): ?array
    {
        $json = DB::table('ob_list_columns')->where('list_key', $key)
            ->when($pid === null, fn ($q) => $q->whereNull('P_ID'), fn ($q) => $q->where('P_ID', $pid))
            ->value('columns');
        $cols = is_string($json) ? json_decode($json, true) : null;

        return is_array($cols) ? array_values(array_map('strval', $cols)) : null;
    }

    /**
     * @param  array<mixed>  $keys
     * @return list<string>
     */
    private function validKeys(ListDefinition $list, array $keys): array
    {
        $known = array_keys(array_filter(app(ListSearchService::class)->fieldMap($list), fn (ListField $f) => $f->showable));

        return array_values(array_unique(array_filter(
            array_map(fn ($k) => is_scalar($k) ? (string) $k : '', $keys),
            fn ($k) => in_array($k, $known, true),
        )));
    }
}
