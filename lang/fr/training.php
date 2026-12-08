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

// Training results (#119, legacy evenement_display.php tab 5 / evenement_diplome.php).

return [
    'title' => 'Résultats de formation',
    'button' => 'Résultats',
    'intro' => ':type :competence. Cochez les stagiaires qui ont réussi la formation.',
    'not_closed' => 'Les résultats se saisissent une fois l\'activité clôturée.',
    'read_only' => 'Seuls les responsables de l\'activité ou les personnes ayant la permission 4 dans sa section saisissent les résultats.',
    'col_trainee' => 'Stagiaire',
    'col_passed' => 'Réussi',
    'col_number' => 'N° de diplôme',
    'col_expiry' => 'Valide jusqu\'au',
    'col_competence' => 'Compétence actuelle',
    'empty' => 'Aucun stagiaire : les stagiaires sont les participants inscrits sans fonction.',
    'external' => 'externe',
    'minor' => 'moins de 18 ans',
    'partial' => 'N\'a pas assisté à toutes les parties de la formation.',
    'competence_none' => 'En formation',
    'competence_valid' => 'Valide',
    'competence_until' => 'Valide jusqu\'au :date',
    'competence_expired' => 'Expirée depuis le :date',
    'competence_secondary' => 'secondaire',
    'comment' => 'Commentaire',
    'prolong' => 'Prolonger aussi les compétences inférieures de la hiérarchie jusqu\'à la même date',
    'prolong_mandatory' => 'Les compétences inférieures de la hiérarchie sont prolongées jusqu\'à la même date.',
    'grants_hint' => 'Les stagiaires qui réussissent une formation initiale reçoivent la compétence.',
    'save' => 'Enregistrer les résultats',
    'saved' => '{0} Résultats enregistrés : aucun stagiaire admis.|{1} Résultats enregistrés : 1 stagiaire admis.|[2,*] Résultats enregistrés : :count stagiaires admis.',
    'notify_number' => 'diplôme n° :number',
    'notify_expiry' => 'valide jusqu\'au :date',
];
