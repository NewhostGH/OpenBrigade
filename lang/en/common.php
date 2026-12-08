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
    | Shared interface strings
    |--------------------------------------------------------------------------
    |
    | Generic labels reused across the application (action buttons, states,
    | confirmations). Strings specific to a business domain go in their own
    | file (nav.php, etc.).
    |
    */

    // Actions
    'save' => 'Save',
    'cancel' => 'Cancel',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'add' => 'Add',
    'create' => 'Create',
    'update' => 'Update',
    'confirm' => 'Confirm',
    'close' => 'Close',
    'form' => 'Form',
    'back' => 'Back',
    'search' => 'Search',
    'search_placeholder' => 'Search…',
    'reset' => 'Reset',
    'export' => 'Export',
    'import' => 'Import',
    'download' => 'Download',
    'view' => 'View',
    'year' => 'Year',
    'type' => 'Type',
    'status' => 'Status',
    'previous' => 'Previous',
    'next' => 'Next',
    'upload' => 'Upload a file',
    'unlink' => 'Detach',
    'open' => 'Open',
    'refresh' => 'Refresh',
    'remove' => 'Remove',
    'test_connection' => 'Test',
    'change_image' => 'Change image',
    'details' => 'Details',
    'actions' => 'Actions',

    // States / answers
    'yes' => 'Yes',
    'no' => 'No',
    'all' => 'All',
    'none' => 'None',
    'empty_value' => '-', // placeholder for an empty cell / field value
    // Typography of joined values (App\Support\Typography): each UI language sets its own.
    'typography' => [
        'dash' => ' – ',   // between two labels: « D26 – Drôme »
        'range' => '–',    // between the ends of a range: « 08:00–12:00 »
        'range_spaced' => ' – ', // when an end holds a space: « 3 nov. – 9 nov. 2026 »
    ],
    'loading' => 'Loading…',
    'no_results' => 'No results.',

    // Messages
    'are_you_sure' => 'Are you sure?',
    'saved' => 'Saved.',
    'deleted' => 'Deleted.',
    'updated' => 'Updated.',

    // Desk documents (x-ob-desk)
    'desk_fold' => 'Collapse',
    'desk_unfold' => 'Expand',
    'desk_back' => 'Put back on the desk',
    'desk_fullscreen' => 'Full screen',
    'desk_fullscreen_exit' => 'Exit full screen',

    // Messages of the scripts inside pages
    'network_error' => 'Network error.',
    'save_error' => 'The change could not be saved.',
    'load_error' => 'Loading failed.',
    'cleared' => 'Cleared.',
    'select' => 'Select',
    'datetime_at' => 'd/m/Y \\a\\t H:i',

];
