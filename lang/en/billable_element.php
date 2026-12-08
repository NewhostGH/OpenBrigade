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

return [

    /*
    |--------------------------------------------------------------------------
    | Billable items
    |--------------------------------------------------------------------------
    */

    'title' => 'Billable items',
    'breadcrumb_parent' => 'Clients',

    // Add form
    'new_title' => 'New billable item',
    'edit_title' => 'Edit billable item',
    'btn_new' => 'New item',
    'item_label' => 'item',
    'col_type' => 'Type',
    'col_name' => 'Label',
    'col_price' => 'Unit price',
    'col_section' => 'Section',
    'ph_name' => 'E.g., First aid post, flat rate',
    'price_hint' => 'Price in :currency. A comma is accepted as the decimal separator.',

    // List
    'list_title' => 'Billable items (:count)',
    'all_types' => 'All types',
    'all_sections' => 'All sections',
    'empty' => 'No billable items for these criteria.',

    // Actions
    'action_save' => 'Save',
    'action_delete' => 'Delete',
    'delete_confirm' => 'Delete “:name”? Existing invoices are not changed.',

    // Messages
    'created' => 'Billable item added.',
    'updated' => 'Billable item saved.',
    'deleted' => 'Billable item deleted.',
];
