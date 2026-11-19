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
 * List search (UI plan D2): chosen columns per member and list (P_ID null =
 * the admin default for the list), and saved searches.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_list_columns')) {
            Schema::create('ob_list_columns', function (Blueprint $t): void {
                $t->id();
                $t->string('list_key', 64);
                $t->integer('P_ID')->nullable();
                $t->json('columns');
                $t->timestamps();
                $t->unique(['list_key', 'P_ID']);
            });
        }
        if (! Schema::hasTable('ob_saved_search')) {
            Schema::create('ob_saved_search', function (Blueprint $t): void {
                $t->id();
                $t->string('list_key', 64);
                $t->integer('P_ID');
                $t->string('name', 100);
                $t->json('criteria');
                $t->json('columns')->nullable();
                $t->string('sort', 64)->nullable();
                $t->string('dir', 4)->nullable();
                $t->string('share', 8)->default('none');
                $t->integer('S_ID')->nullable();
                $t->boolean('is_default')->default(false);
                $t->timestamps();
                $t->index(['list_key', 'P_ID']);
                $t->index(['list_key', 'share']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_list_columns');
        Schema::dropIfExists('ob_saved_search');
    }
};
