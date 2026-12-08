<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Preferences 17 (theme: auto, transition, nuit) and 18 (sidebar folded to a
 * rail), saved from the navbar user menu and the sidebar (UI migration plan
 * §4). Idempotent; down() removes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('preferences')->updateOrInsert(['PP_ID' => 17], ['PP_TYPE' => 'theme', 'PP_DESCRIPTION' => 'Apparence (Transition, Nuit ou selon l\'appareil)']);
        DB::table('preferences')->updateOrInsert(['PP_ID' => 18], ['PP_TYPE' => 'sidebar_rail', 'PP_DESCRIPTION' => 'Menu latéral réduit']);
    }

    public function down(): void
    {
        DB::table('preferences')->whereIn('PP_ID', [17, 18])->delete();
        DB::table('personnel_preferences')->whereIn('PP_ID', [17, 18])->delete();
    }
};
