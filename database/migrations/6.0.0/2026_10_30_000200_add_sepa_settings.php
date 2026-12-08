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
 * SEPA bank file settings (Admin ▸ Paramètres, Organisation tab), used by the
 * Cotisations ▸ Fichier SEPA exports. They replace the constants that legacy
 * config_prelevements.php hardcoded in its source (issuer number and name).
 * Idempotent (keyed by ID); down() removes them.
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const ROWS = [
        ['ID' => 151, 'NAME' => 'sepa_creditor_name', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 230,
            'DISPLAY_NAME' => 'SEPA : nom du créancier',
            'DESCRIPTION' => 'Nom de l\'association tel qu\'il apparaît sur les relevés des membres (70 caractères max).'],
        ['ID' => 152, 'NAME' => 'sepa_creditor_id', 'VALUE' => '', 'YESNO' => 0, 'ORDERING' => 231,
            'DISPLAY_NAME' => 'SEPA : identifiant créancier (ICS)',
            'DESCRIPTION' => 'Identifiant créancier SEPA attribué par votre banque, ex. FR12ZZZ123456. Requis pour les prélèvements.'],
        ['ID' => 153, 'NAME' => 'sepa_debit_label', 'VALUE' => 'Cotisation', 'YESNO' => 0, 'ORDERING' => 232,
            'DISPLAY_NAME' => 'SEPA : libellé des prélèvements',
            'DESCRIPTION' => 'Texte du prélèvement sur le relevé du membre, suivi de l\'année et de la période.'],
        ['ID' => 154, 'NAME' => 'sepa_mandate_prefix', 'VALUE' => 'OB-', 'YESNO' => 0, 'ORDERING' => 233,
            'DISPLAY_NAME' => 'SEPA : préfixe des références de mandat',
            'DESCRIPTION' => 'La référence de mandat d\'un membre est ce préfixe suivi de son numéro. Ne le changez pas une fois les prélèvements commencés.'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $row) {
            DB::table('configuration')->updateOrInsert(
                ['ID' => $row['ID']],
                $row + ['TAB' => 4, 'HIDDEN' => 0, 'IS_FILE' => 0, 'CARD_NAME' => ''],
            );
        }
    }

    public function down(): void
    {
        DB::table('configuration')->whereIn('ID', array_column(self::ROWS, 'ID'))->delete();
    }
};
