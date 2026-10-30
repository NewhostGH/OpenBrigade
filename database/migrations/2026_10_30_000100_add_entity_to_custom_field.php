<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom fields can target any object type, not only members: CF_ENTITY names
 * it (see CustomFieldService::ENTITIES). Existing rows are member fields.
 *
 * The legacy profile (upd_personnel.php) still lists every custom_field row,
 * so only add other entity types once the member screens no longer go through
 * the legacy bridge.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('custom_field', 'CF_ENTITY')) {
            Schema::table('custom_field', function (Blueprint $table) {
                $table->string('CF_ENTITY', 30)->default('personnel')->after('CF_ID');
                $table->index('CF_ENTITY');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('custom_field', 'CF_ENTITY')) {
            Schema::table('custom_field', function (Blueprint $table) {
                $table->dropIndex(['CF_ENTITY']);
                $table->dropColumn('CF_ENTITY');
            });
        }
    }
};
