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
 * The disponibilités module is now natively implemented (shared calendar +
 * availability grid with self-declaration), so drop its WIP marker and give it
 * a clearer description.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ob_feature')->where('key', 'disponibilites')->update([
            'name' => 'Disponibilités',
            'status' => 'native',
            'description' => 'Calendrier partagé et déclaration des créneaux de disponibilité du personnel.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ob_feature')->where('key', 'disponibilites')->update([
            'name' => 'Disponibilité',
            'status' => 'wip',
            'description' => 'activer gestion des disponibilités',
            'updated_at' => now(),
        ]);
    }
};
