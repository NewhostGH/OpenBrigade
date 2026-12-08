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
 * Preferences 17 (theme: auto, transition, nuit) and 18 (sidebar folded to a
 * rail), saved from the navbar user menu and the sidebar (UI migration plan
 * §4). Idempotent; down() removes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('preferences')->updateOrInsert(['PP_ID' => 17], ['PP_TYPE' => 'theme', 'PP_DESCRIPTION' => 'Apparence (Transition, Nuit ou selon l\'appareil)']);
        DB::table('preferences')->updateOrInsert(['PP_ID' => 18], ['PP_TYPE' => 'sidebar_rail', 'PP_DESCRIPTION' => 'Menu latéral réduit']);
    }

    public function down(): void
    {
        DB::table('preferences')->whereIn('PP_ID', [17, 18])->delete();
        DB::table('personnel_preferences')->whereIn('PP_ID', [17, 18])->delete();
    }
};
