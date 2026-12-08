<?php

// project: OpenBrigade

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Configuration row for expense notes (Administration ▸ Configuration ▸ Options):
 * whether a note needs a second validation before reimbursement. On by default,
 * as in eBrigade. Idempotent (keyed by ID); down() removes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('configuration')->updateOrInsert(['ID' => 170], [
            'NAME' => 'notes_double_validation', 'VALUE' => '1', 'YESNO' => 1, 'ORDERING' => 129,
            'DISPLAY_NAME' => 'Notes de frais : deuxième validation',
            'DESCRIPTION' => 'Une note de frais doit être validée par deux personnes différentes avant le remboursement. Désactivé, la première validation suffit.',
            'TAB' => 1, 'HIDDEN' => 0, 'IS_FILE' => 0, 'CARD_NAME' => '',
        ]);
    }

    public function down(): void
    {
        DB::table('configuration')->where('ID', 170)->delete();
    }
};
