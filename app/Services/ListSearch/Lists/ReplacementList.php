<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;

/**
 * Remplacements list (UI plan D2.4g). Field keys match the column keys of
 * ReplacementController::remplacementColumns().
 */
class ReplacementList implements ListDefinition
{
    public function key(): string
    {
        return 'replacement';
    }

    public function fields(): array
    {
        return [
            new ListField('activite', 'e.E_LIBELLE', 'replacement.col_activity'),
            new ListField('date', 'eh.EH_DATE_DEBUT', 'replacement.col_date', ListField::DATE),
            new ListField('remplace', 'p1.P_NOM', 'replacement.col_replaced'),
            new ListField('remplacant', 'p2.P_NOM', 'replacement.col_substitute'),
            new ListField('demande', 'r.REQUEST_DATE', 'replacement.col_requested', ListField::DATE),
            new ListField('statut', 'r.APPROVED', 'replacement.col_status', sortable: false, searchable: false),
        ];
    }

    public function defaultColumns(): array
    {
        return ['activite', 'date', 'remplace', 'remplacant', 'statut'];
    }
}
