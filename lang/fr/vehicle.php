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
    | Véhicules
    |--------------------------------------------------------------------------
    */

    // Titres / breadcrumb
    'title' => 'Véhicules',
    'new_vehicle' => 'Nouveau véhicule',
    'edit_title' => 'Modifier – :name',
    'breadcrumb_edit' => 'Modifier',
    'breadcrumb_new' => 'Nouveau véhicule',

    // Index filters
    'item_label' => 'véhicule',
    'col_type' => 'Type',
    'col_indicatif' => 'Indicatif',
    'col_immat' => 'Immatriculation',
    'col_section' => 'Section',
    'col_modele' => 'Modèle',
    'col_annee' => 'Année',
    'col_statut' => 'Statut',
    'col_assurance' => 'Assurance',
    'col_ct' => 'Contrôle technique',
    'col_revision' => 'Révision',
    'col_titre' => 'Titre d\'accès',
    'col_neige' => 'Neige',
    'col_clim' => 'Clim',
    'col_pa' => 'PA',
    'col_att' => 'Att.',
    'expires_soon' => 'Expire bientôt',
    'flag_snow' => 'Équipement neige',
    'flag_ac' => 'Climatisation',
    'flag_pa' => 'Public Address',
    'flag_hitch' => 'Attelage',

    // Form section labels
    'section_identification' => 'Identification',
    'section_characteristics' => 'Caractéristiques',
    'section_expiry_dates' => 'Dates d\'expiration',
    'section_equipment' => 'Équipement',
    'section_comment' => 'Commentaire',

    // Form field labels
    'label_immatriculation' => 'Immatriculation',
    'label_indicatif' => 'Indicatif',
    'label_inventaire' => 'N° inventaire',
    'label_type' => 'Type',
    'label_modele' => 'Modèle',
    'label_annee' => 'Année',
    'label_section' => 'Section',
    'label_position' => 'Statut / Position',
    'label_km' => 'Kilométrage actuel',
    'label_km_revision' => 'Km prochaine révision',
    'choose' => '- Choisir -',

    // Expiry date field labels (used in form $dateFields array and show.blade)
    'logbook_kicker' => 'Carnet de bord',
    'card_kicker' => 'Carte du véhicule',
    'flags_label' => 'Équipements',
    'stamp_expired' => 'Expiré',
    'stamp_renew' => 'À renouveler',
    'logbook_open' => 'Ouvrir',
    'exp_insurance' => 'Assurance',
    'exp_ct' => 'Contrôle tech.',
    'exp_revision' => 'Révision',
    'exp_titre' => 'Titre d\'accès',

    // Expiry hints
    'hint_expired' => 'Expiré il y a :days j.',
    'hint_in' => 'Dans :days j.',

    // Equipment flags
    'flag_snow' => 'Neige',
    'flag_clim' => 'Climatisation',
    'flag_pa' => 'Public Address',
    'flag_attelage' => 'Attelage',
    'flag_externe' => 'Véhicule externe',
    'comment_placeholder' => 'Notes libres…',

    // Form action buttons
    'btn_save_edit' => 'Enregistrer les modifications',
    'btn_create' => 'Créer le véhicule',
    'btn_view_sheet' => 'Voir la fiche',

    // Danger zone
    'danger_zone_title' => 'Zone dangereuse',
    'danger_zone_desc' => 'Supprime définitivement ce véhicule et toutes ses affectations à des activités.',
    'confirm_delete' => 'Supprimer définitivement ce véhicule ?',

    // Show page: side-nav sections
    'nav_info' => 'Informations',
    'nav_activities' => 'Activités',
    'nav_equipment' => 'Matériel',
    'nav_documents' => 'Documents',

    // Show page: identity labels
    'dt_type' => 'Type',
    'dt_model' => 'Modèle',
    'dt_indicatif' => 'Indicatif',
    'dt_section' => 'Section',
    'dt_status' => 'Statut',
    'key_board' => 'Tableau des clés',
    'key_out' => 'Sortis',
    'key_in' => 'Au tableau',
    'key_take' => 'Sortir',
    'key_return' => 'Rentrer',
    'key_take_of' => 'Sortir la clé : :name',
    'key_return_of' => 'Rentrer la clé : :name',
    'key_by' => ':who, depuis :time',
    'key_rail_show' => 'Afficher les clés : :rail',
    'key_rail_hide' => 'Masquer les clés : :rail',
    'key_failed' => 'Le déplacement de la clé n\'a pas pu être enregistré.',
    'key_refused_activity' => 'Ce véhicule est engagé sur une activité en cours : sa clé revient à la fin de l\'activité.',
    'key_refused_off' => 'Ce véhicule est hors service.',
    'key_refused_taken' => 'La clé de ce véhicule est déjà sortie.',
    'status_operational' => 'Opérationnel',
    'status_limited' => 'Limité',
    'status_unavailable' => 'Indisponible',
    'dt_km' => 'Kilométrage',
    'dt_km_revision' => 'révision à :km km',
    'dt_inventaire' => 'N° inventaire',

    // Show page: activities
    'section_activities' => 'Activités',
    'col_activity' => 'Activité',
    'col_function' => 'Fonction',
    'col_date' => 'Date',
    'col_km' => 'Km',
    'stat_total_engagements' => 'Total engagements :',
    'stat_km_total' => 'Km cumulés :',
    'empty_activities' => 'Aucune activité en :year.',

    // Show page: equipment
    'section_equipment_title' => 'Matériel embarqué',
    'load_equipment_placeholder' => '- Embarquer du matériel -',
    'col_eq_type' => 'Type',
    'col_eq_model' => 'Modèle',
    'col_eq_serial' => 'N° série',
    'col_eq_inventory' => 'Inventaire',
    'col_eq_qty' => 'Qté',
    'confirm_unload' => 'Débarquer ce matériel ?',
    'btn_unload' => 'Débarquer',
    'empty_equipment' => 'Aucun matériel assigné à ce véhicule.',

    // Show page: documents
    'section_documents_title' => 'Documents',
    'col_doc_name' => 'Nom',
    'col_doc_category' => 'Catégorie',
    'col_doc_date' => 'Date',
    'empty_documents' => 'Aucun document associé à ce véhicule.',

    // Index page
    'index_title' => 'Véhicules – :app',

    // Form page
    'form_edit_title' => 'Modifier – :app',
    'form_new_title' => 'Nouveau véhicule – :app',
    'placeholder_inventaire' => 'N° inventaire',
    'unit_km' => 'km',
    'option_other' => 'Autre',
    'flag_externe_short' => 'Externe',
    'attach_btn_title' => 'Embarquer',

    // Show page
    'show_title' => ':vehicle – :app',
    'nav_label_info' => 'Informations',
    'btn_unload_title' => 'Débarquer',

];
