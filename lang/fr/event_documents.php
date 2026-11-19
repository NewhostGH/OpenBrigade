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
    'menu' => 'Documents',
    'reference' => 'Activité n° :code, imprimé le :date',
    'info_dates' => 'Dates :',
    'info_place' => 'Lieu :',
    'info_chief' => 'Responsable :',
    'info_trainers' => 'Formateurs :',
    'col_name' => 'Nom Prénom',
    'col_born' => 'Né(e) le',

    'attendance' => [
        'label' => 'Fiche de présence (PDF)',
        'file' => 'fiche-presence',
        'title' => 'FICHE DE PRÉSENCE',
        'signature' => 'Signature',
    ],
    'callup' => [
        'label' => 'Convocations individuelles (PDF)',
        'label_own' => 'Ma convocation (PDF)',
        'file' => 'convocation',
        'title' => 'CONVOCATION',
        'body' => 'Vous êtes convoqué(e) à l\'activité « :activity », qui aura lieu :dates, à l\'adresse suivante : :place.',
        'contact' => 'Responsable de l\'activité : :name :phone',
        'closing' => 'En cas d\'empêchement, merci de prévenir le responsable de l\'activité au plus tôt.',
    ],
    'trainees' => [
        'label' => 'Liste des stagiaires (PDF)',
        'file' => 'liste-stagiaires',
        'title' => 'LISTE DES STAGIAIRES',
        'birthplace' => 'Lieu de naissance',
        'section' => 'Section',
    ],
    'callup-group' => [
        'label' => 'Convocation collective (PDF)',
        'file' => 'convocation-collective',
        'title' => 'CONVOCATION COLLECTIVE',
        'body' => 'Les personnes suivantes sont convoquées à l\'activité ci-dessus.',
        'phone' => 'Téléphone',
        'function' => 'Fonction',
    ],
    'mission-order' => [
        'label' => 'Ordres de mission (PDF)',
        'label_own' => 'Mon ordre de mission (PDF)',
        'file' => 'ordre-mission',
        'title' => 'ORDRE DE MISSION',
        'intro' => 'Je soussigné(e), :signatory, donne ordre de mission à :',
        'body' => 'pour participer à l\'activité « :activity », :dates, :place.',
    ],
    'minutes' => [
        'label' => 'Procès-verbal de formation (PDF)',
        'file' => 'proces-verbal',
        'title' => 'PROCÈS-VERBAL DE FORMATION',
        'result' => 'Résultat',
        'diploma' => 'N° de diplôme',
        'admitted' => 'Admis',
        'failed' => 'Ajourné',
        'counts' => ':trainees stagiaires, :admitted admis, :failed ajournés.',
    ],
    'evaluation' => [
        'label' => 'Fiche d\'évaluation de la formation (PDF)',
        'file' => 'fiche-evaluation',
        'title' => 'FICHE D\'ÉVALUATION DE LA FORMATION',
        'criterion' => 'Critère',
        'levels' => ['Très satisfait', 'Satisfait', 'Peu satisfait', 'Pas satisfait'],
        'criteria' => [
            'Pertinence des méthodes pédagogiques',
            'Conditions d\'emploi et qualité des outils pédagogiques',
            'Niveau d\'acquisition des savoirs',
            'Niveau de la logistique',
            'Intérêt des contenus',
            'Qualité des formateurs',
            'Clarté des objectifs',
            'Qualité de l\'organisation',
        ],
        'strengths' => 'Points forts :',
        'improvements' => 'Points à améliorer :',
    ],
    'consumables' => [
        'label' => 'Consommables utilisés (PDF)',
        'file' => 'consommables-utilises',
        'title' => 'CONSOMMABLES UTILISÉS',
        'body' => 'Voici la liste des produits consommables utilisés au cours de l\'activité ci-dessus.',
        'date' => 'Date',
        'item' => 'Consommable',
        'quantity' => 'Quantité',
        'total' => 'Total',
    ],
    'request' => [
        'label' => 'Demande de moyens (PDF)',
        'file' => 'demande-moyens',
        'title' => 'DEMANDE DE PERSONNELS ET DE MOYENS',
        'body' => 'Dans le cadre de l\'activité ci-dessus, nous sollicitons les moyens humains et matériels détaillés ci-dessous.',
        'means' => 'Moyen',
        'number' => 'Nombre',
        'people' => 'Personnes',
        'vehicle' => 'Véhicules :type',
    ],
];
