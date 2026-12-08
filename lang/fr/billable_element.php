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
    | Éléments facturables
    |--------------------------------------------------------------------------
    */

    'title' => 'Éléments facturables',
    'breadcrumb_parent' => 'Clients',

    // Formulaire d'ajout
    'new_title' => 'Nouvel élément facturable',
    'edit_title' => 'Modifier l\'élément facturable',
    'btn_new' => 'Nouvel élément',
    'item_label' => 'élément',
    'col_type' => 'Type',
    'col_name' => 'Libellé',
    'col_price' => 'Prix unitaire',
    'col_section' => 'Section',
    'ph_name' => 'Ex. : Poste de secours, forfait',
    'price_hint' => 'Prix en :currency. La virgule est acceptée comme séparateur décimal.',

    // Liste
    'list_title' => 'Éléments facturables (:count)',
    'all_types' => 'Tous les types',
    'all_sections' => 'Toutes les sections',
    'empty' => 'Aucun élément facturable pour ces critères.',

    // Actions
    'action_save' => 'Enregistrer',
    'action_delete' => 'Supprimer',
    'delete_confirm' => 'Voulez-vous vraiment supprimer « :name » ? Les factures existantes ne sont pas modifiées.',

    // Messages
    'created' => 'Élément facturable ajouté.',
    'updated' => 'Élément facturable enregistré.',
    'deleted' => 'Élément facturable supprimé.',
];
