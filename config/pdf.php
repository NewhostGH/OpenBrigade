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
    // Directory of the fonts generated for tc-lib-pdf (`composer pdf-fonts`, built into the Docker image).
    'fonts_path' => env('PDF_FONTS_PATH', base_path('vendor/tecnickcom/tc-lib-pdf-font/target/fonts')),

    'font' => 'dejavusans',
    'font_size' => 9,
    'margin' => 12, // mm
];
