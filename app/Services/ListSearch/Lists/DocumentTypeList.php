<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Types de documents list (UI plan D2.4k, redone in D3). Field keys match the
 * column keys of DocumentTypeController::columns(); the actions always show.
 */
class DocumentTypeList implements ListDefinition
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
}
