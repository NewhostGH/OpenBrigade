<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Bibliothèque list (UI plan D2.4j, redone in D3). Field keys match the column
 * keys of DocumentController::columns(); the icon and actions always show.
 */
class DocumentList implements ListDefinition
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
}
