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
 * Custom fields can target any object type, not only members: CF_ENTITY names
 * it (see CustomFieldService::ENTITIES). Existing rows are member fields.
 *
 * The legacy profile (upd_personnel.php) still lists every custom_field row,
 * so only add other entity types once the member screens no longer go through
 * the legacy bridge.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('custom_field', 'CF_ENTITY')) {
            Schema::table('custom_field', function (Blueprint $table) {
                $table->string('CF_ENTITY', 30)->default('personnel')->after('CF_ID');
                $table->index('CF_ENTITY');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('custom_field', 'CF_ENTITY')) {
            Schema::table('custom_field', function (Blueprint $table) {
                $table->dropIndex(['CF_ENTITY']);
                $table->dropColumn('CF_ENTITY');
            });
        }
    }
};
