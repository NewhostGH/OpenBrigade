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
 * Re-sentinel the "global / all sections" marker in the habilitation tables
 * from 0 to -1, so that section_id = 0 can become the real organizational root
 * section (S_ID = 0, whose own S_PARENT is the -1 virtual node).
 *
 * Only ob_user_assignment and ob_user_permission used 0 to mean "global".
 * ob_section_permission rows always referenced real sections, so a 0 there now
 * legitimately means a ceiling on the root section and is left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ob_user_assignment')->where('section_id', 0)->update(['section_id' => -1]);
        DB::table('ob_user_permission')->where('section_id', 0)->update(['section_id' => -1]);
    }

    public function down(): void
    {
        DB::table('ob_user_assignment')->where('section_id', -1)->update(['section_id' => 0]);
        DB::table('ob_user_permission')->where('section_id', -1)->update(['section_id' => 0]);
    }
};
