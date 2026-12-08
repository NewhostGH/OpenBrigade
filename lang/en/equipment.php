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
    | Equipment
    |--------------------------------------------------------------------------
    */

    'title' => 'Equipment',
    'breadcrumb' => 'Equipment',

    // Actions
    'new_equipment' => 'New equipment',

    // List columns (D2.4b)
    'item_label' => 'equipment',
    'col_type' => 'Type',
    'col_model' => 'Model',
    'col_serial' => 'Serial no.',
    'col_place' => 'Place',
    'col_revision' => 'Service',
    'col_revision_soon' => 'Service due soon',
    'col_quantity' => 'Qty',

    // Add / edit (#120)
    'new' => 'New equipment',
    'edit_title' => 'Equipment: :name',
    'saved' => 'Equipment saved.',
    'deleted' => 'Equipment deleted.',
    'delete' => 'Delete',
    'delete_confirm' => 'Delete this equipment? It is removed from activities and its documents are deleted.',
    'read_only' => 'You can view this equipment but not edit it.',
    'external_read_only' => 'Equipment on loan: only permission 24 allows editing it.',
    'section_identity' => 'Identification',
    'section_place' => 'Location and condition',
    'section_follow' => 'Tracking',
    'field_type' => 'Type',
    'field_model' => 'Brand / model',
    'field_section' => 'Section',
    'field_quantity' => 'Number of pieces',
    'field_position' => 'Position',
    'field_serial' => 'Serial number',
    'field_year' => 'Year',
    'field_year_unknown' => 'Unknown',
    'field_comment' => 'Comment',
    'field_inventory' => 'Inventory no.',
    'field_storage' => 'Storage place',
    'field_revision' => 'Next service or expiry',
    'field_size' => 'Size',
    'field_size_hint' => 'For clothing.',
    'field_assigned' => 'Assigned to',
    'field_container' => 'In a vehicle or set',
    'field_none' => '— None —',
    'field_external' => 'Made available (usable, not editable by sections)',
    'lot_suffix' => '(set)',
    'lot_hint' => 'A set can only be placed in a vehicle.',
    'non_operational_hint' => 'The “decommissioned”, “sold”, “destroyed”… positions record who removed the equipment and when.',
    'contents' => 'Set contents',
    'contents_empty' => 'This set is empty. To store equipment or a consumable in it, choose this set on its record.',
    'contents_remove' => 'Remove from set',
    'removed_from_lot' => 'Removed from the set.',
    'col_consumable' => 'Consumable',
];
