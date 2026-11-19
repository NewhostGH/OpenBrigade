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
 * Preference 16: show the dashboard statistics bar (legacy widget_user W_ID 29,
 * moved to personnel_preferences because the native widget layout is rewritten
 * on every save). Idempotent; down() removes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('preferences')->updateOrInsert(
            ['PP_ID' => 16],
            ['PP_TYPE' => 'widget_stats', 'PP_DESCRIPTION' => 'Affichage de la barre de statistiques du tableau de bord'],
        );
    }

    public function down(): void
    {
        DB::table('preferences')->where('PP_ID', 16)->delete();
        DB::table('personnel_preferences')->where('PP_ID', 16)->delete();
    }
};
