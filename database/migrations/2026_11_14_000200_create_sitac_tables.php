<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SITAC drawing of an activity (H11): what the chiefs draw on the tactical map (points, lines,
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
