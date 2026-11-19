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
 * Key board of the vehicles (Véhicules): who took the key of a vehicle and
 * when, until it is hung back. One open row (returned_at null) per vehicle.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_vehicle_checkout')) {
            Schema::create('ob_vehicle_checkout', function (Blueprint $t): void {
                $t->id();
                $t->unsignedInteger('vehicle_id');
                $t->unsignedInteger('taken_by');
                $t->dateTime('taken_at');
                $t->unsignedInteger('returned_by')->nullable();
                $t->dateTime('returned_at')->nullable();
                $t->index(['vehicle_id', 'returned_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_vehicle_checkout');
    }
};
