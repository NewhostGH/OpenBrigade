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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chat rooms: the legacy `chat` table gets a room (`all`, `s<section>`, `d<low>-<high>` for two
 * people), and the read marker becomes one row per member and room.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chat') && ! Schema::hasColumn('chat', 'C_ROOM')) {
            Schema::table('chat', function (Blueprint $t): void {
                $t->string('C_ROOM', 32)->default('all')->index();
            });
        }
        if (! Schema::hasTable('ob_chat_room_read')) {
            Schema::create('ob_chat_room_read', function (Blueprint $t): void {
                $t->integer('person_id');
                $t->string('room', 32);
                $t->integer('last_id')->default(0);
                $t->timestamp('updated_at')->nullable();
                $t->primary(['person_id', 'room']);
            });
        }
        if (Schema::hasTable('ob_chat_read')) {
            foreach (DB::table('ob_chat_read')->get() as $row) {
                DB::table('ob_chat_room_read')->insertOrIgnore([
                    'person_id' => $row->person_id, 'room' => 'all', 'last_id' => $row->last_id, 'updated_at' => $row->updated_at,
                ]);
            }
            Schema::drop('ob_chat_read');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_chat_room_read');
        if (Schema::hasColumn('chat', 'C_ROOM')) {
            Schema::table('chat', fn (Blueprint $t) => $t->dropColumn('C_ROOM'));
        }
    }
};
