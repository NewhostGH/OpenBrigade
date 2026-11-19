<?php

// project: OpenBrigade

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
