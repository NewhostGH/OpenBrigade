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

    /*
    |--------------------------------------------------------------------------
    | Horaires de travail (feuille de temps salariés)
    |--------------------------------------------------------------------------
    */

    'title' => 'Horaires de travail',
    'breadcrumb' => 'Horaires',

    'person' => 'Salarié',
    'team_title' => 'Équipe',
    'team_person' => 'Salarié',
    'team_week' => 'Semaine',
    'team_status' => 'Statut',
    'team_open' => 'Ouvrir',
    'team_pending' => ':n à valider',
    'back_to_team' => 'Équipe',
    'choose_person' => 'Choisir un salarié',
    'this_week' => 'Cette semaine',
    'all_sections' => 'Toutes mes sections',
    'no_staff' => 'Aucun salarié à afficher.',
    'export_pdf_title' => 'Version imprimable / PDF',
    'print_heading' => 'Feuille de temps',

    // Colonnes du tableau
    'col_day' => 'Jour',
    'pdf_morning' => 'M.',
    'pdf_afternoon' => 'AM',
    'pdf_overtime' => 'H. sup.',
    'pdf_legend' => 'M. matin · AM après-midi',
    'col_morning' => 'Matin',
    'col_afternoon' => 'Après-midi',
    'col_start' => 'Début',
    'col_end' => 'Fin',
    'col_overtime' => 'Heures sup.',
    'col_total' => 'Durée totale',
    'col_comment' => 'Détail',
    'col_absence' => 'Absence',
    'comment_placeholder' => 'Détail du travail de la journée',

    // Totaux
    'week_total' => 'Total semaine',
    'month_total' => 'Total mois',
    'year_total' => 'Total année',

    // Absence (lecture seule)
    'absence' => 'Absence',

    // Actions
    'save' => 'Enregistrer',
    'submit_for_validation' => 'Soumettre à validation',
    'validate' => 'Valider',
    'reject' => 'Rejeter',
    'editable_hint' => 'Saisissez vos horaires puis soumettez la semaine à validation.',
    'locked_hint' => 'Cette semaine est verrouillée et ne peut plus être modifiée.',

    // Statuts (horaires_statut)
    'status' => 'Statut',
    'status_open' => 'Saisie en cours',
    'status_pending' => 'À valider',
    'status_validated' => 'Validés',
    'status_rejected' => 'Rejetés',

    // Messages flash
    'saved' => 'Horaires enregistrés.',
    'submitted' => 'Semaine soumise à validation.',
    'validated' => 'Semaine validée.',
    'rejected' => 'Semaine rejetée.',

];
