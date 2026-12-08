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
    | Vehicles
    |--------------------------------------------------------------------------
    */

    // Titles / breadcrumb
    'title' => 'Vehicles',
    'new_vehicle' => 'New vehicle',
    'edit_title' => 'Edit – :name',
    'breadcrumb_edit' => 'Edit',
    'breadcrumb_new' => 'New vehicle',

    // Index filters
    'item_label' => 'vehicle',
    'col_type' => 'Type',
    'col_indicatif' => 'Call sign',
    'col_immat' => 'License plate',
    'col_section' => 'Section',
    'col_modele' => 'Model',
    'col_annee' => 'Year',
    'col_statut' => 'Status',
    'col_assurance' => 'Insurance',
    'col_ct' => 'Technical inspection',
    'col_revision' => 'Service',
    'col_titre' => 'Access pass',
    'col_neige' => 'Snow',
    'col_clim' => 'A/C',
    'col_pa' => 'PA',
    'col_att' => 'Hitch',
    'expires_soon' => 'Expires soon',
    'flag_snow' => 'Snow equipment',
    'flag_ac' => 'Air conditioning',
    'flag_pa' => 'Public address',
    'flag_hitch' => 'Hitch',

    // Form section labels
    'section_identification' => 'Identification',
    'section_characteristics' => 'Characteristics',
    'section_expiry_dates' => 'Expiry dates',
    'section_equipment' => 'Equipment',
    'section_comment' => 'Comment',

    // Form field labels
    'label_immatriculation' => 'License plate',
    'label_indicatif' => 'Call sign',
    'label_inventaire' => 'Inventory no.',
    'label_type' => 'Type',
    'label_modele' => 'Model',
    'label_annee' => 'Year',
    'label_section' => 'Section',
    'label_position' => 'Status / Position',
    'label_km' => 'Current mileage',
    'label_km_revision' => 'Mileage at next service',
    'choose' => '- Choose -',

    // Expiry date field labels (used in form $dateFields array and show.blade)
    'logbook_kicker' => 'Logbook',
    'card_kicker' => 'Vehicle card',
    'flags_label' => 'Equipment',
    'stamp_expired' => 'Expired',
    'stamp_renew' => 'To renew',
    'logbook_open' => 'Open',
    'exp_insurance' => 'Insurance',
    'exp_ct' => 'Tech. inspection',
    'exp_revision' => 'Service',
    'exp_titre' => 'Access pass',

    // Expiry hints
    'hint_expired' => 'Expired :days d ago.',
    'hint_in' => 'In :days d.',

    // Equipment flags
    'flag_snow' => 'Snow',
    'flag_clim' => 'Air conditioning',
    'flag_pa' => 'Public address',
    'flag_attelage' => 'Hitch',
    'flag_externe' => 'External vehicle',
    'comment_placeholder' => 'Free notes…',

    // Form action buttons
    'btn_save_edit' => 'Save changes',
    'btn_create' => 'Create vehicle',
    'btn_view_sheet' => 'View record',

    // Danger zone
    'danger_zone_title' => 'Danger zone',
    'danger_zone_desc' => 'Permanently deletes this vehicle and all its assignments to activities.',
    'confirm_delete' => 'Permanently delete this vehicle?',

    // Show page: side-nav sections
    'nav_info' => 'Information',
    'nav_activities' => 'Activities',
    'nav_equipment' => 'Equipment',
    'nav_documents' => 'Documents',

    // Show page: identity labels
    'dt_type' => 'Type',
    'dt_model' => 'Model',
    'dt_indicatif' => 'Call sign',
    'dt_section' => 'Section',
    'dt_status' => 'Status',
    'key_board' => 'Key board',
    'key_out' => 'Out',
    'key_in' => 'On the board',
    'key_take' => 'Take out',
    'key_return' => 'Return',
    'key_take_of' => 'Take out the key: :name',
    'key_return_of' => 'Return the key: :name',
    'key_by' => ':who, since :time',
    'key_rail_show' => 'Show keys: :rail',
    'key_rail_hide' => 'Hide keys: :rail',
    'key_failed' => 'The key movement could not be saved.',
    'key_refused_activity' => 'This vehicle is assigned to an ongoing activity: its key returns when the activity ends.',
    'key_refused_off' => 'This vehicle is out of service.',
    'key_refused_taken' => 'This vehicle’s key is already out.',
    'status_operational' => 'Operational',
    'status_limited' => 'Limited',
    'status_unavailable' => 'Unavailable',
    'dt_km' => 'Mileage',
    'dt_km_revision' => 'service at :km km',
    'dt_inventaire' => 'Inventory no.',

    // Show page: activities
    'section_activities' => 'Activities',
    'col_activity' => 'Activity',
    'col_function' => 'Role',
    'col_date' => 'Date',
    'col_km' => 'Km',
    'stat_total_engagements' => 'Total assignments:',
    'stat_km_total' => 'Total km:',
    'empty_activities' => 'No activities in :year.',

    // Show page: equipment
    'section_equipment_title' => 'Onboard equipment',
    'load_equipment_placeholder' => '- Load equipment -',
    'col_eq_type' => 'Type',
    'col_eq_model' => 'Model',
    'col_eq_serial' => 'Serial no.',
    'col_eq_inventory' => 'Inventory',
    'col_eq_qty' => 'Qty',
    'confirm_unload' => 'Unload this equipment?',
    'btn_unload' => 'Unload',
    'empty_equipment' => 'No equipment assigned to this vehicle.',

    // Show page: documents
    'section_documents_title' => 'Documents',
    'col_doc_name' => 'Name',
    'col_doc_category' => 'Category',
    'col_doc_date' => 'Date',
    'empty_documents' => 'No documents attached to this vehicle.',

    // Index page
    'index_title' => 'Vehicles – :app',

    // Form page
    'form_edit_title' => 'Edit – :app',
    'form_new_title' => 'New vehicle – :app',
    'placeholder_inventaire' => 'Inventory no.',
    'unit_km' => 'km',
    'option_other' => 'Other',
    'flag_externe_short' => 'External',
    'attach_btn_title' => 'Load',

    // Show page
    'show_title' => ':vehicle – :app',
    'nav_label_info' => 'Information',
    'btn_unload_title' => 'Unload',

];
