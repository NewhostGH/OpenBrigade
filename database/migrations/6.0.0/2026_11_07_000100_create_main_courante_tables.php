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
 * Main courante as the log of the day (UI plan item 3): an entry may point to
 * the activity it concerns (ob_log_link), and `ob:main-courante:group` records
 * each entry it moves into a day log (ob_mc_regroup) so it can be undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_log_link')) {
            Schema::create('ob_log_link', function (Blueprint $t): void {
                $t->integer('log_id')->primary();
                $t->integer('event_code')->index();
            });
        }
        if (! Schema::hasTable('ob_mc_regroup')) {
            Schema::create('ob_mc_regroup', function (Blueprint $t): void {
                $t->integer('log_id')->primary();
                $t->integer('from_code');
                $t->integer('to_code')->index();
                $t->boolean('created')->default(false);
                $t->timestamp('moved_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_log_link');
        Schema::dropIfExists('ob_mc_regroup');
    }
};
