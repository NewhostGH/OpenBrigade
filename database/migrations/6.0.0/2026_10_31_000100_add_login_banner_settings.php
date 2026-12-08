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
 * Login banner (Administration ▸ Sécurité ▸ Bandeau de connexion), replacing the
 * legacy specific_info.php notice. Rows are hidden from the generic settings
 * grid: the banner tab edits them. Row 69 (info_connexion) is reused as the
 * "acknowledgement required" switch. Idempotent; down() removes the new rows.
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const ROWS = [
        ['ID' => 155, 'NAME' => 'login_banner_active', 'VALUE' => '0', 'YESNO' => 1, 'ORDERING' => 240,
            'DISPLAY_NAME' => 'Bandeau de connexion : actif', 'DESCRIPTION' => 'Affiche le bandeau sur la page de connexion et le tableau de bord.'],
        ['ID' => 156, 'NAME' => 'login_banner_text', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 241,
            'DISPLAY_NAME' => 'Bandeau de connexion : texte', 'DESCRIPTION' => 'Message affiché aux membres.'],
        ['ID' => 157, 'NAME' => 'login_banner_level', 'VALUE' => 'info', 'YESNO' => 0, 'ORDERING' => 242,
            'DISPLAY_NAME' => 'Bandeau de connexion : niveau', 'DESCRIPTION' => 'info ou warning.'],
        ['ID' => 158, 'NAME' => 'login_banner_start', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 243,
            'DISPLAY_NAME' => 'Bandeau de connexion : début', 'DESCRIPTION' => 'Date de début d\'affichage (AAAA-MM-JJ), vide pour immédiatement.'],
        ['ID' => 159, 'NAME' => 'login_banner_end', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 244,
            'DISPLAY_NAME' => 'Bandeau de connexion : fin', 'DESCRIPTION' => 'Dernier jour d\'affichage (AAAA-MM-JJ), vide pour sans fin.'],
        ['ID' => 160, 'NAME' => 'login_banner_updated_at', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 245,
            'DISPLAY_NAME' => 'Bandeau de connexion : version', 'DESCRIPTION' => 'Date de la dernière version du texte, à relire par les membres si la lecture est obligatoire.'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $row) {
            DB::table('configuration')->updateOrInsert(
                ['ID' => $row['ID']],
                $row + ['TAB' => 0, 'HIDDEN' => 1, 'IS_FILE' => 0, 'CARD_NAME' => ''],
            );
        }

        DB::table('configuration')->where('ID', 69)->update([
            'DISPLAY_NAME' => 'Bandeau de connexion : lecture obligatoire',
            'DESCRIPTION' => 'Les membres doivent confirmer avoir lu le bandeau, une fois par version du texte.',
        ]);
    }

    public function down(): void
    {
        DB::table('configuration')->whereIn('ID', array_column(self::ROWS, 'ID'))->delete();
    }
};
