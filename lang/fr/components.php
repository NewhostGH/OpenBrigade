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
    | Chaînes des composants Blade réutilisables
    |--------------------------------------------------------------------------
    |
    | ob-breadcrumb, ob-commandbar, ob-table, ob-toolbar, ob-section-select.
    |
    */

    // ob-breadcrumb
    'breadcrumb_nav_label' => 'Fil d\'Ariane',
    'breadcrumb_home_title' => 'Tableau de bord',
    'section_label' => 'Section',
    'editor_label' => 'Texte du message',
    'select_row' => 'Sélectionner la ligne',
    'dialog_ok' => 'OK',
    'tacmap_base' => 'Fond de carte',
    'tacmap_plan' => 'Plan',
    'tacmap_satellite' => 'Satellite',
    'tacmap_relief' => 'Relief',
    'tacmap_fallback' => 'Fond indisponible, source suivante affichée.',
    'tacmap_show' => 'Affichage',
    'tacmap_labels' => 'Noms',
    'tacmap_icons' => 'Pictos',
    'tacmap_source' => 'Source : :name',
    'tacmap_unnamed' => 'Lieu sans nom',
    'tacmap_copy' => 'Copier',
    'tacmap_copied' => 'Copié',
    'tacmap_altitude' => 'Altitude',
    'tacmap_also_here' => 'Aussi ici',
    'tacmap_all_data' => 'Toutes les données',
    'tacmap_kinds' => [
        'building' => 'Bâtiment',
        'road' => 'Voie',
        'place' => 'Lieu',
        'poi' => 'Point d’intérêt',
        'water' => 'Eau',
        'land' => 'Terrain',
        'boundary' => 'Limite',
        'rail' => 'Voie ferrée',
        'other' => 'Élément',
    ],
    'tacmap_fields' => [
        'use' => 'Nature',
        'height' => 'Hauteur',
        'levels' => 'Étages',
        'ground' => 'Altitude au sol',
        'ref' => 'Numéro',
        'lanes' => 'Voies',
        'population' => 'Population',
        'operator' => 'Gestionnaire',
        'phone' => 'Téléphone',
        'website' => 'Site web',
        'opening' => 'Horaires',
        'wheelchair' => 'Accès fauteuil',
    ],
    'tacmap_lookup' => 'Chercher l’objet OpenStreetMap',
    'tacmap_lookup_error' => 'Recherche OpenStreetMap indisponible.',
    'tacmap_open_osm' => 'Ouvrir sur openstreetmap.org',
    'wallmap_open' => 'Ouvrir',
    'wallmap_activity' => 'Activité',
    'wallmap_home' => 'Domicile',
    'wallmap_section' => 'Section',
    'wallmap_shared' => 'Position partagée',
    'fold_children' => 'Replier ou déplier les sous-éléments',

    // ob-theme-slider
    'theme_slider_label' => 'Apparence',
    'theme_slider_transition' => 'Jour',
    'theme_slider_auto' => 'Système',
    'theme_slider_nuit' => 'Nuit',

    // ob-commandbar
    'selected_count' => 'sélectionné(s)',

    // ob-table
    'select_all_title' => 'Tout sélectionner',
    'empty_text' => 'Aucun résultat',

    // ob-toolbar
    'columns_title' => 'Colonnes visibles',
    'columns_label' => 'Colonnes',
    'toggle_all_cols' => 'Tout basculer',
    'card_view_title' => 'Vue carte / tableau',
    'card_view_label' => 'Vue carte',
    'export_xls_title' => 'Exporter Excel (.xlsx) – colonnes visibles',
    'export_csv_title' => 'Exporter CSV – colonnes visibles',

    // « Moi / Mon équipe » switch (Mon planning)
    'team_switch_label' => 'Afficher',
    'team_switch_me' => 'Moi',
    'team_switch_team' => 'Mon équipe',

    // Table footer (D2.9)
    'mass_actions' => 'Actions',
    'per_page' => 'Lignes par page',
    'per_page_option' => ':n par page',
    'per_page_apply' => 'Afficher',
    // Mass actions (D2.10)
    'bulk_edit' => 'Modifier la sélection',
    'bulk_edit_field' => 'Champ à modifier',
    'bulk_edit_value' => 'Nouvelle valeur',
    'bulk_edit_apply' => 'Appliquer à la sélection',
    'bulk_delete' => 'Supprimer la sélection',
    'bulk_delete_confirm' => 'Supprimer les lignes cochées ? Cette action est définitive.',
    'bulk_none' => 'Cochez au moins une ligne.',
    'bulk_field_invalid' => 'Choisissez un champ à modifier.',
    'bulk_value_invalid' => 'Cette valeur ne convient pas à ce champ.',
    'bulk_updated' => '{0} Aucune ligne modifiée (droits ou valeurs).|{1} 1 ligne modifiée.|[2,*] :count lignes modifiées.',
    'bulk_deleted' => '{0} Aucune ligne supprimée (droits ou lignes utilisées ailleurs).|{1} 1 ligne supprimée.|[2,*] :count lignes supprimées.',
    'timepicker_label' => 'Choisir la période',
    'timepicker_absolute' => 'Période',
    'timepicker_from' => 'Du',
    'timepicker_to' => 'Au',
    'timepicker_apply' => 'Appliquer',
    'timepicker_year' => 'Année',
    'timepicker_quick' => 'Périodes courantes',
    'timepicker_today' => 'Aujourd’hui',
    'timepicker_tomorrow' => 'Demain',
    'timepicker_this_week' => 'Cette semaine',
    'timepicker_next_7' => '7 prochains jours',
    'timepicker_this_month' => 'Ce mois-ci',
    'timepicker_last_month' => 'Le mois dernier',
    'timepicker_this_quarter' => 'Ce trimestre',
    'timepicker_last_30' => '30 derniers jours',
    'timepicker_last_12m' => '12 derniers mois',
    'timepicker_this_year' => 'Cette année',
    'timepicker_last_year' => 'L’année dernière',
];
