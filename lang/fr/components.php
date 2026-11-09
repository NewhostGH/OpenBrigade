<?php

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
    'export_xls_title' => 'Exporter Excel (.xlsx) - colonnes visibles',
    'export_csv_title' => 'Exporter CSV - colonnes visibles',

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
];
