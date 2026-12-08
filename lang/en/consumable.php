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
    | Consumables
    |--------------------------------------------------------------------------
    */

    'title' => 'Consumables',
    'breadcrumb' => 'Consumables',

    // Actions
    'new_consumable' => 'New consumable',

    // Filters
    'col_type' => 'Type',
    'col_description' => 'Description',
    'col_section' => 'Section',
    'col_quantity' => 'Quantity',
    'col_quantity_min' => 'Qty / Min',
    'col_minimum' => 'Minimum',
    'col_place' => 'Place',
    'col_expiry' => 'Expiry',
    'col_status' => 'Status',
    'status_expired' => 'Expired',
    'status_expiring' => 'Expiring soon',
    'status_low' => 'Low stock',
    'status_ok' => 'OK',
    'field_alert' => 'On alert (expiring within 90 days or low stock)',

    // Counter (singular, for client-side pluralization)
    'item_label' => 'consumable',

    // Add / edit (#120)
    'new' => 'New consumable',
    'edit_title' => 'Consumable: :name',
    'saved' => 'Consumable saved.',
    'deleted' => 'Consumable deleted.',
    'delete' => 'Delete',
    'delete_confirm' => 'Delete this stock? Movements already entered on activities are kept.',
    'read_only' => 'You can view this stock but not edit it.',
    'field_type' => 'Type',
    'field_quantity' => 'Quantity',
    'field_minimum' => 'Minimum stock',
    'field_minimum_hint' => 'Below this level, the stock is flagged.',
    'field_description' => 'Description',
    'field_section' => 'Section',
    'field_purchase' => 'Purchase date',
    'field_expiry' => 'Expiry date',
    'field_storage' => 'Storage place',
    'field_lot' => 'In an equipment set',
    'field_none' => '— None —',
    'below_minimum' => 'Stock is below the minimum.',
    'movements' => '{0} No movements on activities.|{1} 1 movement on activities.|[2,*] :count movements on activities.',
];
