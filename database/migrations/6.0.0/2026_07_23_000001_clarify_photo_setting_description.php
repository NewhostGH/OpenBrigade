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
use Illuminate\Support\Facades\Schema;

/**
 * The mandatory-photo rule only blocks SELF-registration: a manager
 * registering someone else is never blocked. Say so in the setting's
 * description (shown as the row tooltip on the settings page).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('configuration')) {
            return;
        }

        DB::table('configuration')->where('ID', 68)->update([
            'DESCRIPTION' => 'Le personnel doit obligatoirement mettre une photo, sinon il ne pourra plus s\'inscrire lui-même aux activités. L\'inscription par un responsable reste possible.',
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('configuration')) {
            return;
        }

        DB::table('configuration')->where('ID', 68)->update([
            'DESCRIPTION' => 'Le personnel doit obligatoirement mettre une photo, sinon il ne pourra plus s\'inscrire aux activités',
        ]);
    }
};
