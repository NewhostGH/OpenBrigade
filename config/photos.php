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
    | Photo album module
    |--------------------------------------------------------------------------
    |
    | feature_view   : F_ID required to browse albums (same as document view)
    | feature_manage : F_ID required to create / upload / delete (same as doc manage)
    |
    */

    'feature_view' => 44,

    'feature_manage' => 47,

    'supported_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],

    'max_size_mb' => 20,

];
