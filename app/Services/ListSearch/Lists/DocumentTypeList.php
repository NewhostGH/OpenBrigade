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

namespace App\Services\ListSearch\Lists;

use App\Models\User;
use App\Services\DocumentService;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Types de documents list (UI plan D2.4k, redone in D3). Field keys match the
 * column keys of DocumentTypeController::columns(); the actions always show.
 */
class DocumentTypeList implements HasBulkActions, ListDefinition
{
    public function key(): string
    {
        return 'document_type';
    }

    public function fields(): array
    {
        $features = ['0' => 'document.type_security_public']
            + DB::table('fonctionnalite')->orderBy('F_LIBELLE')->pluck('F_LIBELLE', 'F_ID')->map(fn ($l) => (string) $l)->all();

        return [
            new ListField('code', 'type_document.TD_CODE', 'document.types_col_code'),
            new ListField('libelle', 'type_document.TD_LIBELLE', 'document.types_col_label'),
            new ListField('security', 'type_document.TD_SECURITY', 'document.types_col_security', ListField::ENUM, $features),
            new ListField('syndicate', 'type_document.TD_SYNDICATE', 'document.types_col_syndicate', ListField::BOOL),
        ];
    }

    public function defaultColumns(): array
    {
        return ['code', 'libelle', 'security', 'syndicate'];
    }

    public function bulkPermission(): int
    {
        return 47;
    }

    public function bulkFields(): array
    {
        return array_values(array_filter($this->fields(), fn (ListField $f) => in_array($f->key, ['security', 'syndicate'], true)));
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        $column = ['security' => 'TD_SECURITY', 'syndicate' => 'TD_SYNDICATE'][$field] ?? null;

        return $column === null ? 0 : DB::table('type_document')->whereIn('TD_CODE', array_map('strval', $ids))
            ->update([$column => (int) $value]);
    }

    /** As the single delete: a type still used by a document or folder stays. */
    public function bulkDelete(array $ids, User $user): int
    {
        $service = app(DocumentService::class);
        $count = 0;
        foreach (array_map('strval', $ids) as $code) {
            if (! $service->typeInUse($code)) {
                $count += DB::table('type_document')->where('TD_CODE', $code)->delete();
            }
        }

        return $count;
    }
}
