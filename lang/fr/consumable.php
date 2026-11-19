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
    | Consommables
    |--------------------------------------------------------------------------
    */

    'title' => 'Consommables',
    'breadcrumb' => 'Consommables',

    // Actions
    'new_consumable' => 'Nouveau consommable',

    // Filtres
    'col_type' => 'Type',
    'col_description' => 'Description',
    'col_section' => 'Section',
    'col_quantity' => 'Quantité',
    'col_quantity_min' => 'Qté / Min',
    'col_minimum' => 'Minimum',
    'col_place' => 'Lieu',
    'col_expiry' => 'Péremption',
    'col_status' => 'Statut',
    'status_expired' => 'Périmé',
    'status_expiring' => 'Expire bientôt',
    'status_low' => 'Stock bas',
    'status_ok' => 'OK',
    'field_alert' => 'En alerte (péremption sous 90 jours ou stock bas)',

    // Compteur (singulier, pour pluralisation cliente)
    'item_label' => 'consommable',

    // Add / edit (#120)
    'new' => 'Nouveau consommable',
    'edit_title' => 'Consommable : :name',
    'saved' => 'Consommable enregistré.',
    'deleted' => 'Consommable supprimé.',
    'delete' => 'Supprimer',
    'delete_confirm' => 'Supprimer ce stock ? Les mouvements déjà saisis sur les activités sont conservés.',
    'read_only' => 'Vous pouvez consulter ce stock mais pas le modifier.',
    'field_type' => 'Type',
    'field_quantity' => 'Quantité',
    'field_minimum' => 'Stock minimum',
    'field_minimum_hint' => 'En dessous, le stock est signalé en alerte.',
    'field_description' => 'Description',
    'field_section' => 'Section',
    'field_purchase' => 'Date d\'achat',
    'field_expiry' => 'Date de péremption',
    'field_storage' => 'Lieu de stockage',
    'field_lot' => 'Dans un lot de matériel',
    'field_none' => '— Aucun —',
    'below_minimum' => 'Stock en dessous du minimum.',
    'movements' => '{0} Aucun mouvement sur les activités.|{1} 1 mouvement sur les activités.|[2,*] :count mouvements sur les activités.',
];
