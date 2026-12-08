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
    | Reusable Blade component strings
    |--------------------------------------------------------------------------
    |
    | ob-breadcrumb, ob-commandbar, ob-table, ob-toolbar, ob-section-select.
    |
    */

    // ob-breadcrumb
    'breadcrumb_nav_label' => 'Breadcrumb',
    'breadcrumb_home_title' => 'Dashboard',
    'section_label' => 'Section',
    'editor_label' => 'Message text',
    'select_row' => 'Select row',
    'dialog_ok' => 'OK',
    'tacmap_base' => 'Base map',
    'tacmap_plan' => 'Map',
    'tacmap_satellite' => 'Satellite',
    'tacmap_relief' => 'Terrain',
    'tacmap_fallback' => 'Base map unavailable, showing the next source.',
    'tacmap_show' => 'Display',
    'tacmap_labels' => 'Names',
    'tacmap_icons' => 'Icons',
    'tacmap_source' => 'Source: :name',
    'tacmap_unnamed' => 'Unnamed place',
    'tacmap_copy' => 'Copy',
    'tacmap_copied' => 'Copied',
    'tacmap_altitude' => 'Altitude',
    'tacmap_also_here' => 'Also here',
    'tacmap_all_data' => 'All data',
    'tacmap_kinds' => [
        'building' => 'Building',
        'road' => 'Road',
        'place' => 'Place',
        'poi' => 'Point of interest',
        'water' => 'Water',
        'land' => 'Land',
        'boundary' => 'Boundary',
        'rail' => 'Railway',
        'other' => 'Feature',
    ],
    'tacmap_fields' => [
        'use' => 'Use',
        'height' => 'Height',
        'levels' => 'Floors',
        'ground' => 'Ground elevation',
        'ref' => 'Number',
        'lanes' => 'Lanes',
        'population' => 'Population',
        'operator' => 'Operator',
        'phone' => 'Phone',
        'website' => 'Website',
        'opening' => 'Opening hours',
        'wheelchair' => 'Wheelchair access',
    ],
    'tacmap_lookup' => 'Look up the OpenStreetMap object',
    'tacmap_lookup_error' => 'OpenStreetMap lookup unavailable.',
    'tacmap_open_osm' => 'Open on openstreetmap.org',
    'wallmap_open' => 'Open',
    'wallmap_activity' => 'Activity',
    'wallmap_home' => 'Home',
    'wallmap_section' => 'Section',
    'wallmap_shared' => 'Shared position',
    'fold_children' => 'Collapse or expand sub-items',

    // ob-theme-slider
    'theme_slider_label' => 'Appearance',
    'theme_slider_transition' => 'Day',
    'theme_slider_auto' => 'System',
    'theme_slider_nuit' => 'Night',

    // ob-commandbar
    'selected_count' => 'selected',

    // ob-table
    'select_all_title' => 'Select all',
    'empty_text' => 'No results',

    // ob-toolbar
    'columns_title' => 'Visible columns',
    'columns_label' => 'Columns',
    'toggle_all_cols' => 'Toggle all',
    'card_view_title' => 'Card / table view',
    'card_view_label' => 'Card view',
    'export_xls_title' => 'Export Excel (.xlsx) – visible columns',
    'export_csv_title' => 'Export CSV – visible columns',

    // “Me / My team” switch (My schedule)
    'team_switch_label' => 'Show',
    'team_switch_me' => 'Me',
    'team_switch_team' => 'My team',

    // Table footer (D2.9)
    'mass_actions' => 'Actions',
    'per_page' => 'Rows per page',
    'per_page_option' => ':n per page',
    'per_page_apply' => 'Show',
    // Mass actions (D2.10)
    'bulk_edit' => 'Edit selection',
    'bulk_edit_field' => 'Field to edit',
    'bulk_edit_value' => 'New value',
    'bulk_edit_apply' => 'Apply to selection',
    'bulk_delete' => 'Delete selection',
    'bulk_delete_confirm' => 'Delete the checked rows? This cannot be undone.',
    'bulk_none' => 'Check at least one row.',
    'bulk_field_invalid' => 'Choose a field to edit.',
    'bulk_value_invalid' => 'This value does not fit this field.',
    'bulk_updated' => '{0} No rows edited (permissions or values).|{1} 1 row edited.|[2,*] :count rows edited.',
    'bulk_deleted' => '{0} No rows deleted (permissions or rows used elsewhere).|{1} 1 row deleted.|[2,*] :count rows deleted.',
    'timepicker_label' => 'Choose the period',
    'timepicker_absolute' => 'Period',
    'timepicker_from' => 'From',
    'timepicker_to' => 'To',
    'timepicker_apply' => 'Apply',
    'timepicker_year' => 'Year',
    'timepicker_quick' => 'Common periods',
    'timepicker_today' => 'Today',
    'timepicker_tomorrow' => 'Tomorrow',
    'timepicker_this_week' => 'This week',
    'timepicker_next_7' => 'Next 7 days',
    'timepicker_this_month' => 'This month',
    'timepicker_last_month' => 'Last month',
    'timepicker_this_quarter' => 'This quarter',
    'timepicker_last_30' => 'Last 30 days',
    'timepicker_last_12m' => 'Last 12 months',
    'timepicker_this_year' => 'This year',
    'timepicker_last_year' => 'Last year',
];
