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
    | Clients / Sociétés
    |--------------------------------------------------------------------------
    */

    'title' => 'Clients',
    'page_title' => 'Clients / Sociétés',
    'breadcrumb' => 'Clients / Sociétés',

    // Actions
    'new_client' => 'Nouveau client',

    // Filtres
    'search_placeholder' => 'Nom, contact, email…',
    'all_types' => 'Tous les types',

    // Actions sur ligne
    'action_edit' => 'Modifier',

    // Compteur (singulier, pour pluralisation cliente)
    'client_label' => 'client',

    // Add / edit (#120)
    'new' => 'Nouveau client',
    'edit_title' => 'Client : :name',
    'saved' => 'Client enregistré.',
    'deleted' => 'Client supprimé.',
    'delete' => 'Supprimer',
    'delete_confirm' => 'Supprimer ce client ? Ses membres deviennent des particuliers et ses activités n\'ont plus de client.',
    'read_only' => 'Vous pouvez consulter ce client mais pas le modifier.',
    'private_person' => 'Fiche « Particulier » : elle regroupe les personnes sans client et ne peut pas être supprimée.',
    'name_required' => 'Le nom du client doit être renseigné.',
    'section_identity' => 'Identification',
    'section_contact' => 'Coordonnées',
    'field_type' => 'Type',
    'field_name' => 'Nom',
    'field_section' => 'Section de rattachement',
    'field_section_all' => 'Toute l\'organisation',
    'field_parent' => 'Établissement secondaire de',
    'field_none' => '— Aucun —',
    'field_description' => 'Description',
    'field_siret' => 'N° SIRET',
    'field_address' => 'Adresse',
    'field_zip' => 'Code postal',
    'field_city' => 'Ville',
    'field_contact' => 'Nom du contact',
    'field_phone' => 'Téléphone',
    'field_fax' => 'Fax',
    'field_email' => 'Courriel',
    'roles' => 'Responsables pour ce client',
    'roles_hint' => 'Membres de l\'organisation référents pour ce client.',
    'roles_save' => 'Enregistrer les responsables',
    'roles_saved' => 'Responsables enregistrés.',

    // List columns (D2.4i)
    'col_name' => 'Nom',
    'col_type' => 'Type',
    'col_contact' => 'Contact',
    'col_city' => 'Ville',
    'col_zip' => 'Code postal',
    'col_phone' => 'Téléphone',
    'col_email' => 'E-mail',
];
