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
 * GDPR retention periods (#7, Administration ▸ Configuration ▸ Technique).
 * 0 keeps the data; `ob:gdpr:purge` runs monthly. Idempotent; down() removes them.
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const ROWS = [
        ['ID' => 174, 'NAME' => 'gdpr_member_retention_years', 'VALUE' => '0', 'YESNO' => 0, 'ORDERING' => 400,
            'DISPLAY_NAME' => 'RGPD : anonymiser les anciens membres après (années)',
            'DESCRIPTION' => 'Nombre d\'années après la date de fin d\'un ancien membre au bout duquel son identité et ses coordonnées sont effacées. Ses participations restent comptées. 0 : jamais.'],
        ['ID' => 175, 'NAME' => 'gdpr_victim_retention_years', 'VALUE' => '0', 'YESNO' => 0, 'ORDERING' => 401,
            'DISPLAY_NAME' => 'RGPD : effacer l\'identité des victimes après (années)',
            'DESCRIPTION' => 'Nombre d\'années après une activité au bout duquel le nom, l\'adresse, la date de naissance et l\'identifiant de ses victimes sont effacés. Les statistiques restent. 0 : jamais.'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $row) {
            DB::table('configuration')->updateOrInsert(['ID' => $row['ID']], $row + ['TAB' => 3, 'HIDDEN' => 0, 'IS_FILE' => 0, 'CARD_NAME' => '']);
        }
    }

    public function down(): void
    {
        DB::table('configuration')->whereIn('ID', array_column(self::ROWS, 'ID'))->delete();
    }
};
