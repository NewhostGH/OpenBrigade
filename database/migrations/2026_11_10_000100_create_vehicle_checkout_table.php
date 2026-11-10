<?php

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
