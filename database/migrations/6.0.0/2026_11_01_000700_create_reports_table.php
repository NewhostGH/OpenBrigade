<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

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
        'Effectif par section' => ['version' => 2, 'subject' => 'membres', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => '']], 'filters' => [], 'group' => [['col' => 'section', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => ['membres' => 'actifs']],
        'Pyramide des âges' => ['version' => 2, 'subject' => 'membres', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => '']], 'filters' => [], 'group' => [['col' => 'age', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => ['membres' => 'actifs']],
        'Heures de participation par personne' => ['version' => 2, 'subject' => 'participations', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => ''], ['col' => 'heures', 'agg' => 'sum', 'label' => '']], 'filters' => [], 'group' => [['col' => 'personne', 'by' => '']], 'sort' => [['key' => 'f0', 'dir' => 'desc']], 'limit' => 5000, 'panel' => 'table', 'options' => ['absents' => 'non']],
        'Heures par type d\'activité' => ['version' => 2, 'subject' => 'participations', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => ''], ['col' => 'heures', 'agg' => 'sum', 'label' => '']], 'filters' => [], 'group' => [['col' => 'type', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => ['absents' => 'non']],
        'Kilomètres par personne' => ['version' => 2, 'subject' => 'participations', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => ''], ['col' => 'km', 'agg' => 'sum', 'label' => '']], 'filters' => [], 'group' => [['col' => 'personne', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => ['absents' => 'non']],
        'Activités par mois et par type' => ['version' => 2, 'subject' => 'activites', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => ''], ['col' => 'participants', 'agg' => 'sum', 'label' => ''], ['col' => 'heures', 'agg' => 'sum', 'label' => '']], 'filters' => [], 'group' => [['col' => 'mois', 'by' => ''], ['col' => 'type', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => ['etat' => 'actives']],
        'Compétences expirées' => ['version' => 2, 'subject' => 'competences', 'fields' => [['col' => 'personne', 'agg' => 'value', 'label' => ''], ['col' => 'section', 'agg' => 'value', 'label' => ''], ['col' => 'competence', 'agg' => 'value', 'label' => ''], ['col' => 'expiration', 'agg' => 'value', 'label' => '']], 'filters' => [], 'group' => [], 'sort' => [['key' => 'f3', 'dir' => 'asc']], 'limit' => 5000, 'panel' => 'table', 'options' => ['membres' => 'actifs', 'validite' => 'expirees']],
        'Compétences expirant dans les 90 jours' => ['version' => 2, 'subject' => 'competences', 'fields' => [['col' => 'personne', 'agg' => 'value', 'label' => ''], ['col' => 'section', 'agg' => 'value', 'label' => ''], ['col' => 'competence', 'agg' => 'value', 'label' => ''], ['col' => 'expiration', 'agg' => 'value', 'label' => '']], 'filters' => [], 'group' => [], 'sort' => [['key' => 'f3', 'dir' => 'asc']], 'limit' => 5000, 'panel' => 'table', 'options' => ['membres' => 'actifs', 'validite' => 'bientot']],
        'Formations par compétence et par année' => ['version' => 2, 'subject' => 'formations', 'fields' => [['col' => '*', 'agg' => 'count', 'label' => '']], 'filters' => [], 'group' => [['col' => 'competence', 'by' => ''], ['col' => 'annee', 'by' => '']], 'sort' => [], 'limit' => 5000, 'panel' => 'table', 'options' => []],
        'Véhicules : échéances' => ['version' => 2, 'subject' => 'vehicules', 'fields' => [['col' => 'indicatif', 'agg' => 'value', 'label' => ''], ['col' => 'immatriculation', 'agg' => 'value', 'label' => ''], ['col' => 'type', 'agg' => 'value', 'label' => ''], ['col' => 'section', 'agg' => 'value', 'label' => ''], ['col' => 'ct', 'agg' => 'value', 'label' => ''], ['col' => 'assurance', 'agg' => 'value', 'label' => ''], ['col' => 'revision', 'agg' => 'value', 'label' => '']], 'filters' => [], 'group' => [], 'sort' => [['key' => 'f4', 'dir' => 'asc']], 'limit' => 5000, 'panel' => 'table', 'options' => []],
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
                    'name' => $name, 'subject' => $def['subject'], 'definition' => json_encode($def, JSON_UNESCAPED_UNICODE),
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
