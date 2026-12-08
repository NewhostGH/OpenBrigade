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
use Illuminate\Support\Facades\DB;

/**
 * Plain French descriptions for the Administration ▸ Fonctionnalités screen (the legacy ones
 * were marketing copy, lower case or truncated). Only the text changes.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const DESCRIPTIONS = [
        'repos' => 'Gestion des repos du personnel.',
        'whatsapp' => 'Envoi de messages WhatsApp aux membres.',
        'notification' => 'Notifications par e-mail et dans le navigateur.',
        'cotisations' => 'Suivi du paiement des cotisations des adhérents.',
        'bank_accounts' => 'Enregistrement des comptes bancaires (RIB) des adhérents.',
        'notes' => 'Notes de frais et leur circuit de validation.',
        'bilan' => 'Bilan annuel en PDF : chiffres clés du personnel et des activités.',
        'geolocalize_enabled' => 'Géolocalisation du personnel et des activités sur une carte.',
        'carte' => 'Cartographie des sections et des activités. Nécessite la géolocalisation.',
        'vehicules' => 'Gestion du parc de véhicules.',
        'materiel' => 'Gestion du matériel et des tenues. Nécessite les véhicules.',
        'consommables' => 'Gestion du stock de produits consommables.',
        'main_courante' => 'Mains courantes des activités.',
        'client' => 'Gestion des clients, devis et factures.',
        'victime' => 'Gestion des victimes et d\'un centre d\'accueil des victimes (SINUS inclus).',
        'renfort' => 'Demandes de renfort auprès des équipes disponibles.',
        'grades' => 'Grades et compétences associées.',
        'competences' => 'Gestion des compétences du personnel.',
        'externes' => 'Personnel externe et entreprises (par exemple les stagiaires des formations).',
        'licences' => 'Gestion des licences de votre association.',
        'staff_assignment' => 'Affectations du personnel selon ses compétences.',
        'matricule' => 'Numéro de matricule généré ou saisi.',
        'gardes' => 'Tableau de garde sur plusieurs jours.',
        'activités' => 'Gestion des activités et calendrier.',
        'disponibilites' => 'Calendrier partagé et déclaration des disponibilités du personnel.',
        'remplacements' => 'Demandes de remplacement sur les activités.',
        'horaires' => 'Feuille de temps hebdomadaire du personnel salarié : pointages, heures supplémentaires et validation.',
        'chat' => 'Messagerie instantanée entre les membres.',
        'multi_site' => 'Gestion de toutes les antennes locales dans un seul outil.',
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $key => $description) {
            DB::table('ob_feature')->where('key', $key)->update(['description' => $description]);
        }
    }

    public function down(): void {}
};
