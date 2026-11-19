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
    'title' => 'Dimensionnement DPS',
    'help' => 'Grille d’évaluation des risques du référentiel national des dispositifs prévisionnels de secours (RNMSC-DPS).',
    'actors' => 'Dispositif pour les acteurs',
    'actors_comment' => 'Descriptif de la demande pour les acteurs',
    'actors_count' => 'Équivalent en intervenants secouristes pour les acteurs',
    'actors_hint' => 'Au minimum 4 si un dispositif est demandé pour les acteurs.',
    'public' => 'Dispositif pour le public',
    'p1' => 'Effectif déclaré du public (P1)',
    'p2' => 'Activité du rassemblement (P2)',
    'p2_options' => [
        '0.25' => 'Public assis : spectacle, cérémonie cultuelle, réunion publique, restauration, rendez-vous sportif…',
        '0.30' => 'Public debout : cérémonie cultuelle, réunion publique, restauration, exposition, foire, salon, comice agricole…',
        '0.35' => 'Public debout : spectacle avec public statique, fête foraine, rendez-vous sportif avec protection du public…',
        '0.40' => 'Public debout : spectacle avec public dynamique, danse, feria, fête votive, carnaval, spectacle de rue, grande parade, rendez-vous sportif sans protection du public ; ou événement sur plusieurs jours avec présence permanente du public.',
    ],
    'e1' => 'Environnement et accessibilité du site (E1)',
    'e1_options' => [
        '0.25' => 'Structures permanentes (bâtiment, salle en dur), voies publiques avec accès dégagés, accès aisés.',
        '0.30' => 'Structures non permanentes (gradins, tribunes, chapiteaux), espaces naturels jusqu’à 2 ha, brancardage 150 m.',
        '0.35' => 'Espaces naturels de 2 à 5 ha, brancardage 300 m.',
        '0.40' => 'Espaces naturels de plus de 5 ha, brancardage de plus de 600 m, pente, talus, escaliers, accès non carrossables, progression gênée par le public.',
    ],
    'e2' => 'Délai d’intervention des secours publics (E2)',
    'e2_options' => [
        '0.25' => '10 minutes ou moins',
        '0.30' => 'Plus de 10 et jusqu’à 20 minutes',
        '0.35' => 'Plus de 20 et jusqu’à 30 minutes',
        '0.40' => 'Plus de 30 minutes',
    ],
    'result' => 'Résultat',
    'ris' => 'Ratio d’intervenants secouristes (RIS)',
    'type' => 'Dispositif',
    'first_aiders' => 'Intervenants secouristes pour le public',
    'staff' => 'Effectif global',
    'split' => 'Exemple de répartition pour le public',
    'sectors' => '{1} :count secteur|[2,*] :count secteurs',
    'posts' => '{1} :count poste|[2,*] :count postes',
    'teams' => '{1} :count équipe|[2,*] :count équipes',
    'pairs' => '{1} :count binôme|[2,*] :count binômes',
    'saved' => 'Dimensionnement enregistré : :count personnes au total.',
    'minimum' => 'Effectif minimum (dimensionnement) : :count',
    'not_saved' => 'Pas encore de dimensionnement enregistré.',
    'type_authority' => 'Voir l’autorité compétente',
    'comment_authority' => 'Pas de dispositif minimal prévu : voir l’autorité compétente.',
    'comment_me' => 'Composé de 2 à 3 postes de secours au maximum. Ajouter aux intervenants : 1 chef de secteur et 2 logisticiens (LAT) au minimum.',
    'comment_pe_min' => 'RIS entre 1,125 et 4 : 4 intervenants secouristes (minimum pour une équipe).',
    'comment_paps' => 'Si les acteurs présentent un risque différent du public et qu’aucun dispositif n’est prévu pour eux, le PAPS ne suffit pas.',
    'comment_paps_far' => 'Secours publics à plus de 30 minutes : DPS-PE.',
    'comment_sectors' => 'Ajouter aux intervenants : 1 chef de dispositif, :count chef(s) de secteur et 2 logisticiens (LAT) au minimum.',
    'type_flag' => 'Dimensionnement DPS',
];
