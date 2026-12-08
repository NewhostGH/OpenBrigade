<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #28: setting 80 (`ameliorations`) still described the legacy eBrigade
 * telemetry, which shared names, e-mails and IPs. Describe the anonymous one.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('configuration')->where('ID', 80)->update([
            'DESCRIPTION' => 'Envoyer chaque semaine aux développeurs d\'OpenBrigade des informations anonymes : version, type d\'organisation, nombre de membres arrondi.',
        ]);
    }

    public function down(): void
    {
        DB::table('configuration')->where('ID', 80)->update([
            'DESCRIPTION' => 'Partager certaines informations de mon installation avec les dévelopeurs de eBrigade en vue d\'améliorer l\'application',
        ]);
    }
};
