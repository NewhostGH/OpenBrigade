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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an admin hide a whole grade category (e.g. "Armée de Terre") from the
 * personnel form without deleting its grades: a hospital shouldn't see
 * military ranks in the assignment dropdown, but the data stays intact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorie_grade', function (Blueprint $table) {
            $table->tinyInteger('CG_ACTIVE')->default(1)->after('CG_DESCRIPTION');
        });
    }

    public function down(): void
    {
        Schema::table('categorie_grade', function (Blueprint $table) {
            $table->dropColumn('CG_ACTIVE');
        });
    }
};
