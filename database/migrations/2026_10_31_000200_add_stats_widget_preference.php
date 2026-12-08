<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Preference 16: show the dashboard statistics bar (legacy widget_user W_ID 29,
 * moved to personnel_preferences because the native widget layout is rewritten
 * on every save). Idempotent; down() removes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('preferences')->updateOrInsert(
            ['PP_ID' => 16],
            ['PP_TYPE' => 'widget_stats', 'PP_DESCRIPTION' => 'Affichage de la barre de statistiques du tableau de bord'],
        );
    }

    public function down(): void
    {
        DB::table('preferences')->where('PP_ID', 16)->delete();
        DB::table('personnel_preferences')->where('PP_ID', 16)->delete();
    }
};
