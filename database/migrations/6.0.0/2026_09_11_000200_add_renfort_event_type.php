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
 * Dedicated "Renfort" activity type. An activity of this type is a
 * reinforcement sent to another section's event: while it isn't attached yet,
 * the activity form lets its author pick the main event to attach it to.
 * Idempotent; down() removes it only when no activity uses it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('type_evenement')->where('TE_CODE', 'REN')->exists()) {
            return;
        }

        DB::table('type_evenement')->insert([
            'TE_CODE' => 'REN',
            'TE_LIBELLE' => 'Renfort',
            'CEV_CODE' => 'C_OPE',
            'TE_ICON' => 'REN.png',
        ]);
    }

    public function down(): void
    {
        if (DB::table('evenement')->where('TE_CODE', 'REN')->exists()) {
            return;
        }

        DB::table('type_evenement')->where('TE_CODE', 'REN')->delete();
    }
};
