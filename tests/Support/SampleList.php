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
