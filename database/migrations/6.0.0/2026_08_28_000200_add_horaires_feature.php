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
 * Registers the salaried-staff timesheet ("Horaires de travail") as a native,
 * gateable feature so the nav item and routes can be toggled from
 * Admin → Fonctionnalités. Enabled by default. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ob_feature')->updateOrInsert(
            ['key' => 'horaires'],
            [
                'name' => 'Horaires de travail',
                'description' => 'Feuille de temps hebdomadaire du personnel salarié : '
                    .'saisie des pointages, heures supplémentaires et circuit de validation.',
                'group' => 'planning',
                'status' => 'native',
                'icon' => 'clock',
                'enabled' => 1,
                'ordering' => 120,
            ],
        );
    }

    public function down(): void
    {
        DB::table('ob_feature')->where('key', 'horaires')->delete();
    }
};
