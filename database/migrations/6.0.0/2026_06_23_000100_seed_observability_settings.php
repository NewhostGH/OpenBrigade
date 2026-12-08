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

use App\Services\LoggingSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seed the observability settings (NAME/VALUE rows in `configuration`) so the
 * Journal d'activité ▸ Paramètres tab has an ID to PATCH for each toggle.
 * Idempotent and self-healing: the admin screen also calls ensureSeeded().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('configuration')) {
            return;
        }

        (new LoggingSettingService)->ensureSeeded();
    }

    public function down(): void
    {
        if (! Schema::hasTable('configuration')) {
            return;
        }

        DB::table('configuration')
            ->whereIn('NAME', LoggingSettingService::keys())
            ->delete();
    }
};
