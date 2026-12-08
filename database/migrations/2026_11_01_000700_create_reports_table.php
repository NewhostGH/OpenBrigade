<?php

// project: OpenBrigade

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Statistiques ▸ Reporting (#38): saved reports of the report builder, and a
 * few shared ready-made ones replacing eBrigade's most used fixed reports.
 */
return new class extends Migration
{
    /** name => definition (see ReportBuilderService). */
    private const PREDEFINED = [
        'Effectif par section' => ['subject' => 'membres', 'columns' => [], 'group' => ['section'], 'sums' => [], 'filters' => ['membres' => 'actifs']],
        'Pyramide des âges' => ['subject' => 'membres', 'columns' => [], 'group' => ['age'], 'sums' => [], 'filters' => ['membres' => 'actifs']],
        'Heures de participation par personne' => ['subject' => 'participations', 'columns' => [], 'group' => ['personne'], 'sums' => ['heures'], 'filters' => ['absents' => 'non'], 'sort' => '_count', 'dir' => 'desc'],
        'Heures par type d\'activité' => ['subject' => 'participations', 'columns' => [], 'group' => ['type'], 'sums' => ['heures'], 'filters' => ['absents' => 'non']],
        'Kilomètres par personne' => ['subject' => 'participations', 'columns' => [], 'group' => ['personne'], 'sums' => ['km'], 'filters' => ['absents' => 'non']],
        'Activités par mois et par type' => ['subject' => 'activites', 'columns' => [], 'group' => ['mois', 'type'], 'sums' => ['participants', 'heures'], 'filters' => ['etat' => 'actives']],
        'Compétences expirées' => ['subject' => 'competences', 'columns' => ['personne', 'section', 'competence', 'expiration'], 'group' => [], 'sums' => [], 'filters' => ['membres' => 'actifs', 'validite' => 'expirees'], 'sort' => 'expiration'],
        'Compétences expirant dans les 90 jours' => ['subject' => 'competences', 'columns' => ['personne', 'section', 'competence', 'expiration'], 'group' => [], 'sums' => [], 'filters' => ['membres' => 'actifs', 'validite' => 'bientot'], 'sort' => 'expiration'],
        'Formations par compétence et par année' => ['subject' => 'formations', 'columns' => [], 'group' => ['competence', 'annee'], 'sums' => [], 'filters' => []],
        'Véhicules : échéances' => ['subject' => 'vehicules', 'columns' => ['indicatif', 'immatriculation', 'type', 'section', 'ct', 'assurance', 'revision'], 'group' => [], 'sums' => [], 'filters' => [], 'sort' => 'ct'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ob_report')) {
            Schema::create('ob_report', function (Blueprint $t): void {
                $t->id();
                $t->string('name', 100);
                $t->string('subject', 40);
                $t->text('definition');
                $t->unsignedInteger('owner_id')->nullable(); // null: ready-made report
                $t->boolean('shared')->default(false);
                $t->timestamps();
            });
        }
        foreach (self::PREDEFINED as $name => $def) {
            if (DB::table('ob_report')->where('name', $name)->whereNull('owner_id')->doesntExist()) {
                DB::table('ob_report')->insert([
                    'name' => $name, 'subject' => $def['subject'], 'definition' => json_encode($def + ['sort' => null, 'dir' => 'asc'], JSON_UNESCAPED_UNICODE),
                    'owner_id' => null, 'shared' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_report');
    }
};
