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

return [
    'title' => 'Victimes',
    'open' => 'Victimes',
    'list_title' => 'Victimes : :event',
    'count' => '{0} Aucune victime|{1} 1 victime|[2,*] :count victimes',
    'to_regulate_alert' => '{1} Dont 1 victime à réguler par le médecin ou le PC.|[2,*] Dont :count victimes à réguler par le médecin ou le PC.',
    'scope' => 'Afficher',
    'scope_all' => 'Toutes les victimes',
    'scope_intervention' => 'Sur intervention',
    'scope_cav' => 'Tous les centres d’accueil',
    'closed_suffix' => ' (fermé)',
    'in_progress' => 'En cours seulement',
    'to_regulate' => 'À réguler seulement',
    'add' => 'Ajouter une victime',
    'scan' => 'Scanner un code',
    'col_number' => 'N°',
    'col_place' => 'Localisation',
    'col_in' => 'Entrée',
    'col_out' => 'Sortie',
    'col_identity' => 'Identité',
    'col_age' => 'Âge',
    'col_sex' => 'Sexe',
    'col_country' => 'Nat.',
    'col_regulated' => 'Régul.',
    'on_intervention' => 'Sur intervention',
    'empty' => 'Aucune victime.',
    'cnil' => 'Ne saisissez que les informations nécessaires. Sauf réglage contraire de l’organisation, seules les initiales du nom et du prénom sont conservées.',

    // Flags
    'flags' => [
        'VI_DETRESSE_VITALE' => 'Détresse vitale', 'VI_DECEDE' => 'Décédée', 'VI_MALAISE' => 'Malaise', 'VI_TRAUMATISME' => 'Traumatisme',
        'VI_SOINS' => 'Soins réalisés', 'VI_MEDICALISE' => 'Médicalisée', 'VI_TRANSPORT' => 'Transportée', 'VI_REPOS' => 'Mise au repos',
        'VI_INFORMATION' => 'Personne assistée', 'VI_IMPLIQUE' => 'Impliquée indemne', 'VI_REFUS' => 'Refus de prise en charge',
        'VI_REPARTI' => 'Repartie par ses propres moyens', 'VI_VETEMENT' => 'Vêtements ou couverture', 'VI_ALIMENTATION' => 'Boisson ou alimentation',
    ],
    'flags_short' => [
        'VI_DETRESSE_VITALE' => 'Détr.', 'VI_DECEDE' => 'DCD', 'VI_MALAISE' => 'Mal.', 'VI_TRAUMATISME' => 'Trau.', 'VI_SOINS' => 'Soins',
        'VI_MEDICALISE' => 'Médic.', 'VI_TRANSPORT' => 'Transp.', 'VI_REPOS' => 'Repos', 'VI_INFORMATION' => 'Assist.', 'VI_IMPLIQUE' => 'Impl.',
    ],

    // Sheet
    'sheet' => 'Fiche',
    'new' => 'Nouvelle victime',
    'title_victim' => 'Victime V:num',
    'tab_pse' => 'Bilan secouriste (PSE)',
    'tab_pssp' => 'Bilan PSSP',
    'tab_documents' => 'Documents',
    'identity' => 'Identité',
    'last_name' => 'Nom',
    'first_name' => 'Prénom',
    'address' => 'Adresse',
    'birthdate' => 'Date de naissance',
    'age' => 'Âge',
    'sex' => 'Sexe',
    'sex_m' => 'Homme',
    'sex_f' => 'Femme',
    'country' => 'Nationalité',
    'number' => 'Numéro',
    'identification' => 'Identification (code)',
    'location' => 'Prise en charge',
    'location_intervention' => 'Intervention',
    'location_cav' => 'Centre d’accueil',
    'none' => 'Aucun',
    'in' => 'Entrée',
    'out' => 'Sortie',
    'regulated' => 'Régulée par le médecin ou le PC',
    'reason' => 'Motif d’entrée',
    'state' => 'État et soins',
    'transport' => 'Transport',
    'carrier' => 'Évacuation par',
    'destination' => 'Destination',
    'hospital_time' => 'Heure d’arrivée',
    'comment' => 'Commentaire',
    'saved' => 'Victime enregistrée.',
    'deleted' => 'Victime supprimée.',
    'delete_confirm' => 'Supprimer la victime V:num et son bilan ?',
    'assessment_saved' => 'Bilan enregistré.',
    'assessment_hint' => 'Le transport, l’évacuation, la destination et l’heure d’arrivée sont repris sur la fiche.',
    'choose' => '--- Choisissez ---',
    'yes' => 'Oui',
    'no' => 'Non',
    'save_first' => 'Enregistrez d’abord la fiche pour saisir le bilan.',
    'identification_taken' => 'Une victime est déjà enregistrée avec ce numéro d’identification.',

    // Centres
    'cavs' => 'Centres d’accueil des victimes',
    'cav_new' => 'Nouveau centre d’accueil',
    'cav_edit' => 'Centre d’accueil',
    'cav_col_name' => 'Centre',
    'cav_col_victims' => 'Victimes',
    'intervention_col_title' => 'Intervention',
    'intervention_col_start' => 'Début',
    'cav_default' => 'Centre n°:num',
    'cav_name' => 'Nom',
    'cav_address' => 'Adresse',
    'cav_comment' => 'Commentaire',
    'cav_responsable' => 'Responsable',
    'cav_open' => 'Ouvert',
    'cav_saved' => 'Centre d’accueil enregistré.',
    'cav_deleted' => 'Centre d’accueil supprimé.',
    'cav_delete_confirm' => 'Supprimer le centre « :name » et ses victimes ?',
    'cav_victims' => '{0} aucune victime|{1} 1 victime|[2,*] :count victimes',
    'cav_closed' => 'fermé',

    // Interventions
    'interventions' => 'Interventions',
    'intervention' => 'Intervention',
    'intervention_new' => 'Nouvelle intervention',
    'intervention_title' => 'Titre',
    'intervention_start' => 'Début',
    'intervention_on_site' => 'Sur les lieux à',
    'intervention_end' => 'Fin',
    'intervention_address' => 'Adresse',
    'intervention_origin' => 'Origine de l’appel',
    'intervention_recipient' => 'Destinataire',
    'intervention_comment' => 'Compte rendu',
    'intervention_responsable' => 'Responsable',
    'intervention_important' => 'Important',
    'intervention_print' => 'Imprimer sur le rapport',
    'intervention_teams' => 'Équipes engagées',
    'intervention_saved' => 'Intervention enregistrée.',
    'intervention_deleted' => 'Intervention supprimée.',
    'intervention_delete_confirm' => 'Supprimer l’intervention et ses victimes ?',
    'intervention_victims' => 'Victimes de l’intervention',
    'no_teams' => 'Aucune équipe sur cette activité.',

    // Scan
    'scan_title' => 'Scanner le code d’une victime',
    'scan_help' => 'Présentez le code (bracelet, fiche) à la caméra, ou saisissez-le.',
    'scan_unsupported' => 'Ce navigateur ne lit pas les codes : saisissez-le.',
    'scan_go' => 'Continuer',
];
