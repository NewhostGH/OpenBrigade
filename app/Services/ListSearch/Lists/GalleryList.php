<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;

/** Sample list of the component gallery (dev only). */
class GalleryList implements ListDefinition
{
    public function key(): string
    {
        return 'gallery';
    }

    public function fields(): array
    {
        return [
            new ListField('name', 'name', 'gallery.field_name'),
            new ListField('city', 'city', 'gallery.field_city'),
            new ListField('state', 'state', 'gallery.stamps', ListField::ENUM, [
                'closed' => 'gallery.stamp_closed', 'valid' => 'gallery.stamp_valid', 'draft' => 'gallery.stamp_draft',
            ]),
            new ListField('since', 'since', 'gallery.field_since', ListField::DATE),
            new ListField('count', 'count', 'gallery.field_count', ListField::NUMBER),
        ];
    }

    public function defaultColumns(): array
    {
        return ['name', 'city', 'state'];
    }
}
