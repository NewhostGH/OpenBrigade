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
 * The texts eBrigade wrote about itself: the permission descriptions of Administration ▸
 * Habilitations and the setting labels name OpenBrigade, and eBrigade's placeholder for the
 * administrator's address is emptied so the setup wizard asks for a real one. An address an
 * organisation entered itself is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('fonctionnalite')->where('F_DESCRIPTION', 'like', '%eBrigade%')
            ->update(['F_DESCRIPTION' => DB::raw("REPLACE(F_DESCRIPTION, 'eBrigade', 'OpenBrigade')")]);
        DB::table('configuration')->where('DESCRIPTION', 'like', '%eBrigade%')
            ->update(['DESCRIPTION' => DB::raw("REPLACE(DESCRIPTION, 'eBrigade', 'OpenBrigade')")]);
        DB::table('configuration')->where('DISPLAY_NAME', 'like', '%eBrigade%')
            ->update(['DISPLAY_NAME' => DB::raw("REPLACE(DISPLAY_NAME, 'eBrigade', 'OpenBrigade')")]);
        DB::table('configuration')->where('NAME', 'admin_email')->where('VALUE', 'admin@ebrigade.org')
            ->update(['VALUE' => '']);
    }

    public function down(): void {}
};
