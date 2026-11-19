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

use App\Models\Document;
use App\Models\ObDocumentAcl;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Bibliothèque list (UI plan D2.4j, redone in D3). Field keys match the column
 * keys of DocumentController::columns(); the icon and actions always show.
 */
class DocumentList implements HasBulkActions, ListDefinition
{
    public function key(): string
    {
        return 'document';
    }

    public function fields(): array
    {
        $types = DB::table('type_document')->where('TD_SYNDICATE', 0)->orderBy('TD_LIBELLE')
            ->pluck('TD_LIBELLE', 'TD_CODE')->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return [
            new ListField('name', 'd.D_NAME', 'document.col_name'),
            new ListField('type', 'd.TD_CODE', 'document.col_type', ListField::ENUM, $types),
            new ListField('created_by', 'p.P_NOM', 'document.col_added_by'),
            new ListField('date', 'd.D_CREATED_DATE', 'document.col_date', ListField::DATE),
        ];
    }

    public function defaultColumns(): array
    {
        return ['name', 'type', 'created_by', 'date'];
    }

    public function bulkPermission(): int
    {
        return 44;
    }

    public function bulkFields(): array
    {
        return array_values(array_filter($this->fields(), fn (ListField $f) => $f->key === 'type'));
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        if ($field !== 'type' || $value === '') {
            return 0;
        }
        $service = app(DocumentService::class);
        $count = 0;
        foreach ($this->documents($ids, $user, ObDocumentAcl::RIGHT_WRITE) as $doc) {
            $service->updateDocument($doc, (string) $doc->D_NAME, $value, (int) $doc->DF_ID);
            $count++;
        }

        return $count;
    }

    public function bulkDelete(array $ids, User $user): int
    {
        $service = app(DocumentService::class);
        $count = 0;
        foreach ($this->documents($ids, $user, ObDocumentAcl::RIGHT_DELETE) as $doc) {
            $service->deleteDocument($doc);
            $count++;
        }

        return $count;
    }

    /**
     * Library documents (attached to nothing) the user holds a right on, as the
     * single edit / delete (visible section, then ACL or permission 47).
     *
     * @param  list<int|string>  $ids
     * @return list<Document>
     */
    private function documents(array $ids, User $user, int $right): array
    {
        $service = app(DocumentService::class);
        $scope = app(SectionScopeService::class);

        return Document::query()->whereIn('D_ID', array_map('intval', $ids))
            ->where('E_CODE', 0)->where('P_ID', 0)->where('V_ID', 0)->where('M_ID', 0)
            ->where('NF_ID', 0)->where('VI_ID', 0)->where('EL_ID', 0)
            ->get()
            ->filter(fn (Document $d) => $scope->allows((int) $d->S_ID)
                && $service->authorize($user, ObDocumentAcl::TYPE_DOCUMENT, (int) $d->D_ID, $right, (int) $d->S_ID))
            ->values()->all();
    }
}
