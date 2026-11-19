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

namespace App\Services\ListSearch\Concerns;

use App\Models\User;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Mass actions for a list stored in one table (UI plan D2.10): « Modifier »
 * sets a plain column of the editable fields, « Supprimer » deletes row by
 * row through deleteOne(). Rows outside the member's visible sections are
 * left alone. The list implements HasBulkActions and says which table, key,
 * section column, editable fields and delete permission.
 */
trait BulkByColumns
{
    abstract protected function bulkTable(): string;

    abstract protected function bulkKey(): string;

    /** Section column for the visible-sections check, or null when the list has none. */
    abstract protected function bulkSectionColumn(): ?string;

    /** @return list<string> field keys « Modifier » may set */
    abstract protected function bulkEditable(): array;

    /** Permission needed to delete (default: the panel's own). */
    protected function bulkDeletePermission(): int
    {
        return $this->bulkPermission();
    }

    /**
     * The rows « Modifier » may change, among the allowed ones (default: all;
     * a list with per-row edit rights filters here).
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    protected function editableIds(array $ids, User $user): array
    {
        return $ids;
    }

    /** Delete one row; false when it must stay (in use, no right…). */
    protected function deleteOne(int $id, User $user): bool
    {
        return DB::table($this->bulkTable())->where($this->bulkKey(), $id)->delete() > 0;
    }

    public function bulkFields(): array
    {
        $editable = $this->bulkEditable();

        return array_values(array_filter($this->fields(), fn (ListField $f) => $f->where === null && in_array($f->key, $editable, true)));
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        $def = collect($this->bulkFields())->firstWhere('key', $field);
        if (! $def instanceof ListField) {
            return 0;
        }
        $column = str_contains($def->column, '.') ? substr($def->column, strrpos($def->column, '.') + 1) : $def->column;

        return DB::table($this->bulkTable())->whereIn($this->bulkKey(), $this->editableIds($this->bulkAllowed($ids), $user))
            ->update([$column => $value === '' ? null : $value]);
    }

    public function bulkDelete(array $ids, User $user): int
    {
        if (! $user->hasPermission($this->bulkDeletePermission())) {
            return 0;
        }
        $count = 0;
        foreach ($this->bulkAllowed($ids) as $id) {
            $count += DB::transaction(fn () => $this->deleteOne($id, $user)) ? 1 : 0;
        }

        return $count;
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<int> the selected rows within the member's visible sections
     */
    protected function bulkAllowed(array $ids): array
    {
        $query = DB::table($this->bulkTable())->whereIn($this->bulkKey(), array_map('intval', $ids));
        if ($this->bulkSectionColumn() !== null) {
            app(SectionScopeService::class)->apply($query, $this->bulkSectionColumn(), null, true);
        }

        return $query->pluck($this->bulkKey())->map(fn ($id) => (int) $id)->all();
    }
}
