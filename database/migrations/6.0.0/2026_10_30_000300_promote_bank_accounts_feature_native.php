<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Member bank details are native now (profile card "Coordonnées bancaires",
 * used by the SEPA exports of Cotisations), so the feature leaves WIP.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ob_feature')->where('key', 'bank_accounts')->update(['status' => 'native']);
    }

    public function down(): void
    {
        DB::table('ob_feature')->where('key', 'bank_accounts')->update(['status' => 'wip']);
    }
};
