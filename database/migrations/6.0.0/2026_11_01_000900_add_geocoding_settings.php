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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Geocoding with OpenStreetMap Nominatim (#60, Administration ▸ Configuration ▸
 * Localisation). Off by default: once on, the address text of activities,
 * sections and members is sent to Nominatim to place them on the maps.
 * Idempotent (keyed by ID); down() removes them.
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const ROWS = [
        ['ID' => 171, 'NAME' => 'geocoding_enabled', 'VALUE' => '0', 'YESNO' => 1, 'ORDERING' => 300,
            'DISPLAY_NAME' => 'Géocodage des adresses (OpenStreetMap Nominatim)',
            'DESCRIPTION' => 'Place les activités, les sections et les membres sur les cartes à partir de leur adresse. Seul le texte de l\'adresse est envoyé à Nominatim (OpenStreetMap).'],
        ['ID' => 172, 'NAME' => 'geocoding_email', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 301,
            'DISPLAY_NAME' => 'Géocodage : adresse de contact',
            'DESCRIPTION' => 'Courriel transmis à Nominatim pour identifier l\'installation, comme l\'exige sa politique d\'utilisation.'],
        ['ID' => 173, 'NAME' => 'geocoding_countries', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 302,
            'DISPLAY_NAME' => 'Géocodage : pays',
            'DESCRIPTION' => 'Codes pays à deux lettres séparés par des virgules (ex. fr,be) pour limiter la recherche ; vide : tous les pays.'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $row) {
            DB::table('configuration')->updateOrInsert(['ID' => $row['ID']], $row + ['TAB' => 6, 'HIDDEN' => 0, 'IS_FILE' => 0, 'CARD_NAME' => '']);
        }
    }

    public function down(): void
    {
        DB::table('configuration')->whereIn('ID', array_column(self::ROWS, 'ID'))->delete();
    }
};
