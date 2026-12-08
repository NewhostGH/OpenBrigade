<?php

namespace Tests\Support;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;

/** Sample list for the list-search tests and the views that need a list: not part of the app. */
class SampleList implements ListDefinition
{
    public function key(): string
    {
        return 'sample';
    }

    public function fields(): array
    {
        return [
            new ListField('name', 'name', 'Nom'),
            new ListField('city', 'city', 'Ville'),
            new ListField('state', 'state', 'Tampons', ListField::ENUM, [
                'closed' => 'Clôturé', 'valid' => 'Validé', 'draft' => 'Brouillon',
            ]),
            new ListField('since', 'since', 'Membre depuis', ListField::DATE),
            new ListField('count', 'count', 'Effectif', ListField::NUMBER),
        ];
    }

    public function defaultColumns(): array
    {
        return ['name', 'city', 'state'];
    }
}
