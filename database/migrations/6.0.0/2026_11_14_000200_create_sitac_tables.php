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
 * SITAC drawing of an activity: what the chiefs draw on the tactical map (points, lines,
 * areas, texts) and the situations frozen in time. The legacy flags and traces (geolocalisation
 * F, 1-4) are not carried over.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_sitac_feature')) {
            Schema::create('ob_sitac_feature', function (Blueprint $t): void {
                $t->id();
                $t->unsignedInteger('e_code');
                $t->string('kind', 8); // point, line, area, text
                $t->json('geometry'); // GeoJSON geometry, [lng, lat]
                $t->string('symbol', 40)->nullable();
                $t->string('label', 120)->nullable();
                $t->json('style')->nullable(); // color, width, rotation, size
                $t->unsignedInteger('created_by')->nullable();
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->index(['e_code', 'deleted_at']);
            });
        }
        if (! Schema::hasTable('ob_sitac_snapshot')) {
            Schema::create('ob_sitac_snapshot', function (Blueprint $t): void {
                $t->id();
                $t->unsignedInteger('e_code');
                $t->dateTime('taken_at');
                $t->unsignedInteger('taken_by')->nullable();
                $t->string('reason', 16); // manual, log
                $t->string('label', 120)->nullable();
                $t->longText('geojson');
                $t->index(['e_code', 'taken_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_sitac_snapshot');
        Schema::dropIfExists('ob_sitac_feature');
    }
};
