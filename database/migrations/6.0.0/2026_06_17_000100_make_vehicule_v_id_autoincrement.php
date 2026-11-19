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
 * The legacy `vehicule` table imported `V_ID` as a plain INT primary key with a
 * default of 0 (no AUTO_INCREMENT), but the Vehicle model treats it as an
 * incrementing key. As a result `Vehicle::create()` omitted V_ID and the DB
 * inserted 0 every time: colliding with the existing placeholder row on the
 * second insert ("Duplicate entry '0' for key 'PRIMARY'"). Bringing the column
 * in line with the model (and with pompier.P_ID, which is already
 * AUTO_INCREMENT) fixes vehicle creation.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `vehicule` MODIFY `V_ID` INT(11) NOT NULL AUTO_INCREMENT');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `vehicule` MODIFY `V_ID` INT(11) NOT NULL DEFAULT 0');
    }
};
