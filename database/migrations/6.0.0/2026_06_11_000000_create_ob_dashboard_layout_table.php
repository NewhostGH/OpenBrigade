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

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ob_dashboard_layout', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('P_ID');
            $table->string('widget_key', 50);
            $table->tinyInteger('col')->default(1);
            $table->smallInteger('position')->default(0);
            $table->tinyInteger('visible')->default(1);
            $table->unique(['P_ID', 'widget_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_dashboard_layout');
    }
};
