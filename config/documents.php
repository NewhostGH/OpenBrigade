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
    | Document library file storage
    |--------------------------------------------------------------------------
    |
    | Canonical location: storage/app/private/{storage_subpath}/{S_ID}/{DF_ID}/
    | {D_NAME}: organised per section (section 0 = root / no section), with a
    | sub-folder segment only for documents inside a folder.
    |
    */

    'storage_subpath' => 'documents',

    /*
    |--------------------------------------------------------------------------
    | Upload constraints (mirror of the legacy config.php whitelist)
    |--------------------------------------------------------------------------
    */

    'supported_extensions' => [
        'doc', 'docx', 'zip', 'pps', 'ppt', 'pptx', 'xls', 'xlsx',
        'pdf', 'jpg', 'jpeg', 'png', 'odt', 'mp3',
    ],

    'max_size_mb' => 20,

    /*
    |--------------------------------------------------------------------------
    | Feature ids (F_ID) gating the library
    |--------------------------------------------------------------------------
    */

    'feature_view' => 44,    // browse the library
    'feature_manage' => 47,  // upload / edit / delete / manage folders

];
