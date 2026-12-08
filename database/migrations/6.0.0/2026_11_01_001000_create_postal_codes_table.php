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
 * Postal codes for the postcode → city autocomplete (#60). Any country
 * (eBrigade's zipcode table held French codes as integers). Filled on request
 * by php artisan ob:postal-codes:import (GeoNames, CC-BY 4.0) or at setup.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_postal_code')) {
            Schema::create('ob_postal_code', function (Blueprint $t): void {
                $t->id();
                $t->char('country', 2);
                $t->string('code', 20);
                $t->string('place', 180);
                $t->string('region', 100)->nullable();
                $t->index(['country', 'code']);
                $t->index(['place']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_postal_code');
    }
};
