<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #15: optional VAT rate per quote / invoice line (percentage, 0 = none).
 * Legacy eBrigade had no VAT; existing lines stay at 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('evenement_facturation_detail') && ! Schema::hasColumn('evenement_facturation_detail', 'ef_tva')) {
            Schema::table('evenement_facturation_detail', function (Blueprint $t): void {
                $t->float('ef_tva')->default(0)->after('ef_rem');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('evenement_facturation_detail', 'ef_tva')) {
            Schema::table('evenement_facturation_detail', fn (Blueprint $t) => $t->dropColumn('ef_tva'));
        }
    }
};
