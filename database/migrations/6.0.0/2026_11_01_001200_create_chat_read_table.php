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

use App\Support\Notifications\DefaultNotifications;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #121 native chat: last message read by each member (navbar counter), and
 * the factory notification "chat.message".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_chat_read')) {
            Schema::create('ob_chat_read', function (Blueprint $t): void {
                $t->integer('person_id')->primary();
                $t->integer('last_id')->default(0);
                $t->timestamp('updated_at')->nullable();
            });
        }
        if (Schema::hasTable('ob_notification')) {
            DefaultNotifications::install();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_chat_read');
    }
};
