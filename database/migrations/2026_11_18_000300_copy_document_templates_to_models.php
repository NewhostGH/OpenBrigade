<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The convention and new-member letter templates become the organisation's models of the unified
 * editor (#118); ob_document_template stays for rollback and is dropped in a later release.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_document_template')) {
            return;
        }
        $page = json_encode(['format' => 'A4', 'orientation' => 'P', 'margins' => ['top' => 40, 'right' => 15, 'bottom' => 25, 'left' => 15]]);
        foreach (DB::table('ob_document_template')->get() as $t) {
            if (DB::table('ob_document_model')->where('type', $t->key)->where('section_id', 0)->exists()) {
                continue;
            }
            DB::table('ob_document_model')->insert([
                'type' => $t->key, 'section_id' => 0, 'name' => $t->name, 'page' => $page,
                'body_html' => $t->body_html, 'items' => '[]', 'letterhead' => true,
                'updated_by' => $t->updated_by ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('ob_document_model')->whereIn('type', ['convention_dps', 'convention_formation', 'courrier_nouvel_adherent'])->where('section_id', 0)->delete();
    }
};
