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
    | Absences / Indisponibilités
    |--------------------------------------------------------------------------
    */

    'title' => 'Indisponibilités',
    'page_title' => 'Absences / Indisponibilités',
    'breadcrumb' => 'Absences / Indisponibilités',
    'col_person' => 'Personnel',
    'col_start' => 'Début',
    'col_type' => 'Type',
    'col_end' => 'Fin',
    'col_status' => 'Statut',
    'col_comment' => 'Commentaire',
    'item_label' => 'indisponibilité',
    'state_pending' => 'En attente',
    'state_accepted' => 'Acceptée',
    'state_rejected' => 'Refusée',
    'state_cancelled' => 'Annulée',

    // Onglets de vue
    'tab_section' => 'Ma section',
    'tab_mine' => 'Mes absences',
    'field_concerns' => 'Concerne',
    'field_decision' => 'Décision',
    'bulk_cancel' => 'Annuler la sélection',
    'bulk_cancel_confirm' => 'Annuler les absences cochées ? Elles restent dans l’historique, « Annulée ».',
    'bulk_cancel_done' => '{0} Aucune absence annulée (droits).|{1} 1 absence annulée.|[2,*] :count absences annulées.',

    // Onglets de statut
    'status_pending' => 'En attente',
    'status_accepted' => 'Acceptées',
    'status_all' => 'Toutes',

    // Actions
    'declare_absence' => 'Déclarer une absence',
    'accept' => 'Accepter',
    'reject' => 'Refuser',
    'cancel_absence' => 'Annuler',
    'confirm_cancel' => 'Annuler cette absence ?',

    // Formulaire de déclaration
    'field_person' => 'Personne',
    'field_person_self' => 'Moi-même',
    'field_type' => "Type d'absence",
    'type_needs_validation' => 'validation requise',
    'field_scope' => 'Durée',
    'scope_full' => 'Journée(s) complète(s)',
    'scope_morning' => 'Matin',
    'scope_afternoon' => 'Après-midi',
    'scope_hours' => 'Heures',
    'field_start' => 'Date de début',
    'field_end' => 'Date de fin',
    'field_hour_start' => 'Heure de début',
    'field_hour_end' => 'Heure de fin',
    'field_comment' => 'Commentaire',
    'error_circuit_volunteer' => 'Les absences avec circuit de validation ne sont pas disponibles pour ce statut de personnel.',

    // Statuts
    'status_rejected' => 'Refusées',

    // Messages
    'saved' => 'Absence enregistrée.',
    'accepted' => 'Absence acceptée.',
    'rejected' => 'Absence refusée.',
    'cancelled' => 'Absence annulée.',

];
