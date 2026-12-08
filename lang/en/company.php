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
    | Clients / Companies
    |--------------------------------------------------------------------------
    */

    'title' => 'Clients',
    'page_title' => 'Clients / Companies',
    'breadcrumb' => 'Clients / Companies',

    // Actions
    'new_client' => 'New client',

    // Filters
    'search_placeholder' => 'Name, contact, email…',
    'all_types' => 'All types',

    // Row actions
    'action_edit' => 'Edit',

    // Counter (singular, for client-side pluralization)
    'client_label' => 'client',

    // Add / edit (#120)
    'new' => 'New client',
    'edit_title' => 'Client: :name',
    'saved' => 'Client saved.',
    'deleted' => 'Client deleted.',
    'delete' => 'Delete',
    'delete_confirm' => 'Delete this client? Its members become private individuals and its activities no longer have a client.',
    'read_only' => 'You can view this client but not edit it.',
    'private_person' => '“Private individual” record: it groups people without a client and cannot be deleted.',
    'name_required' => 'The client name is required.',
    'section_identity' => 'Identification',
    'section_contact' => 'Contact details',
    'field_type' => 'Type',
    'field_name' => 'Name',
    'field_section' => 'Parent section',
    'field_section_all' => 'Whole organization',
    'field_parent' => 'Branch of',
    'field_none' => '— None —',
    'field_description' => 'Description',
    'field_siret' => 'SIRET no.',
    'field_address' => 'Address',
    'field_zip' => 'Postal code',
    'field_city' => 'City',
    'field_contact' => 'Contact name',
    'field_phone' => 'Phone',
    'field_fax' => 'Fax',
    'field_email' => 'Email',
    'roles' => 'Managers for this client',
    'roles_hint' => 'Organization members in charge of this client.',
    'roles_save' => 'Save managers',
    'roles_saved' => 'Managers saved.',

    // List columns (D2.4i)
    'col_name' => 'Name',
    'col_type' => 'Type',
    'col_contact' => 'Contact',
    'col_city' => 'City',
    'col_zip' => 'Postal code',
    'col_phone' => 'Phone',
    'col_email' => 'Email',
];
