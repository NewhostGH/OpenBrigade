<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Map sources (Administration ▸ Configuration ▸ Localisation): per type (plan, satellite,
 * terrain, buildings) an ordered list, main first then fallbacks. Seeded from config/maps.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ob_map_source')) {
            return;
        }
        Schema::create('ob_map_source', function (Blueprint $t): void {
            $t->id();
            $t->string('type', 16);
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('name', 80);
            $t->string('format', 16);
            $t->string('url', 500);
            $t->string('attribution', 500)->default('');
            $t->unsignedTinyInteger('max_zoom')->nullable();
            $t->text('coverage')->nullable();
            $t->string('encoding', 16)->nullable();
            $t->string('layer', 64)->nullable();
            $t->string('height_field', 64)->nullable();
            $t->boolean('cache')->default(true);
            $t->boolean('prefetch')->default(true);
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->index(['type', 'position']);
        });

        $positions = [];
        foreach ((array) config('maps.defaults') as $row) {
            $positions[$row['type']] = ($positions[$row['type']] ?? 0) + 1;
            DB::table('ob_map_source')->insert($row + ['position' => $positions[$row['type']], 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_map_source');
    }
};
