<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Garde / Astreintes
    |--------------------------------------------------------------------------
    */

    // Titres / breadcrumb
    'breadcrumb_duty' => 'Garde',
    'title_schedule' => 'Garde de la semaine',
    'title_today' => 'Garde du jour',
    'title_on_call' => 'Garde du mois',
    'tab_week' => 'Semaine',
    'tab_month' => 'Mois',
    'tab_calendar' => 'Calendrier',
    'tab_roster' => 'Tableau du mois',
    'staffing_title' => 'Composer la garde',
    'staffing_help' => 'Cochez les créneaux de chaque membre puis enregistrez. Les membres déjà inscrits puis les disponibles apparaissent en premier.',
    'staffing_available' => 'Disponible',
    'staffing_absent' => 'Absent',
    'staffing_member' => 'Membre',
    'staffing_section' => 'Section',
    'staffing_empty' => 'Aucun membre actif ou aucun créneau pour cette garde.',
    'staffing_saved' => 'Garde enregistrée : :added inscription(s) ajoutée(s), :removed retirée(s).',
    'title_types' => 'Types de garde',

    // Period switcher (day / week / month: all read the same astreinte data)
    'period_day' => 'Jour',
    'period_week' => 'Semaine',
    'period_month' => 'Mois',
    'period_calendar' => 'Calendrier',

    // Calendrier des gardes
    'title_calendar' => 'Calendrier des gardes',
    'calendar_all_sections' => 'Toutes mes sections',
    'calendar_empty' => 'Aucune astreinte sur cette période.',

    // Garde du jour
    'today_heading' => 'Garde du jour',
    'today_for_date' => 'Personnel de garde le :date',
    'today_empty' => 'Personne de garde aujourd\'hui.',
    'today_no_role' => 'Sans rôle',
    'today_from' => 'de',
    'today_to' => 'à',
    'today_count' => ':count personne(s) de garde',

    // Actions
    'new_on_call' => 'Nouvelle astreinte',
    'guard_types_btn' => 'Types de garde',
    'new_type' => 'Nouveau type',
    'export_xls_title' => 'Exporter le mois en XLS',
    'export_csv_title' => 'Exporter le mois en CSV',
    'export_pdf_title' => 'Version imprimable / PDF du mois',

    // On-call printable roster
    'print_heading' => 'Astreintes',
    'print_btn' => 'Imprimer / PDF',
    'print_col_debut' => 'Début',
    'print_col_fin' => 'Fin',
    'print_col_personnel' => 'Personnel',
    'print_col_role' => 'Rôle',
    'print_empty' => 'Aucune astreinte sur ce mois.',
    'print_count' => ':count astreinte(s)',

    // Week navigation
    'prev_week' => 'Semaine précédente',
    'next_week' => 'Semaine suivante',
    'current_week' => 'Semaine courante',
    'week_label' => 'Semaine du :from au :to',

    // Day card
    'today_badge' => 'Aujourd\'hui',
    'no_on_call_day' => 'Aucune astreinte',
    'no_on_call_week' => 'Aucune astreinte pour cette semaine.',

    // Types table headers
    'col_order' => '#',
    'col_name' => 'Nom',
    'col_day' => 'Jour',
    'col_night' => 'Nuit',
    'col_persons_jn' => 'Personnes J/N',
    'col_vehicles' => 'Véhicules',
    'col_default' => 'Défaut',

    // Types icons/titles
    'active_day' => 'Actif le jour',
    'active_night' => 'Actif la nuit',
    'default_type' => 'Type par défaut',
    'empty_types' => 'Aucun type de garde configuré pour votre section.',

    // Types modal titles
    'modal_create_title' => 'Nouveau type de garde',
    'modal_edit_title' => 'Modifier - :name',
    'confirm_delete_type' => 'Supprimer le type « :name » ?',

    // Type form labels
    'form_name' => 'Nom',
    'form_order' => 'Ordre d\'affichage',
    'form_location' => 'Lieu',
    'form_location_ph' => 'ex. Caserne centrale',
    'form_address' => 'Adresse',
    'form_active_day' => 'Actif le jour',
    'form_start_day' => 'Début (jour)',
    'form_end_day' => 'Fin (jour)',
    'form_persons_day' => 'Personnes requis (jour)',
    'form_active_night' => 'Actif la nuit',
    'form_start_night' => 'Début (nuit)',
    'form_end_night' => 'Fin (nuit)',
    'form_persons_night' => 'Personnes requis (nuit)',
    'form_vehicles_default' => 'Véhicules affichés par défaut',
    'form_is_default' => 'Type de garde par défaut',

    // Type form: competences, rotation, salaried staff
    'form_competences' => 'Compétences requises',
    'form_competences_hint' => 'Places réservées à une compétence sur chaque créneau ; le reste de l\'effectif est libre.',
    'form_competence' => 'Compétence',
    'form_competence_none' => 'Aucune',
    'form_competence_nb' => 'Nombre',
    'form_rotation' => 'Rotation des sections de garde',
    'form_rotation_hint' => 'Pour un régime de travail à N équipes : les N sous-sections du centre se relaient chaque jour à partir de la date de référence. Laissez 0 sans rotation.',
    'form_rotation_teams' => 'Nombre d\'équipes',
    'form_rotation_day' => 'Centre, garde de jour',
    'form_rotation_night' => 'Centre, garde de nuit',
    'form_rotation_none' => 'Aucun',
    'form_rotation_date' => 'Date de référence',
    'form_salaried' => 'Inscrire par défaut le personnel salarié de la section de garde',

    // ── Tableau de garde (legacy tableau_garde.php) ────────────────────────
    'roster_title' => 'Tableau de garde',
    'roster_type' => 'Type de garde',
    'roster_month' => 'Mois',
    'roster_prev_month' => 'Mois précédent',
    'roster_next_month' => 'Mois suivant',
    'roster_no_type' => 'Aucun type de garde n\'est défini pour vos sections.',
    'roster_types_link' => 'Gérer les types de garde',
    'roster_status_hidden' => 'Masqué',
    'roster_status_hidden_hint' => 'Seuls les responsables des gardes voient ce tableau.',
    'roster_status_published' => 'Publié',
    'roster_not_created' => 'Le tableau de ce mois n\'est pas encore créé.',
    'roster_not_published' => 'Le tableau de ce mois n\'est pas encore publié.',
    'roster_create' => 'Créer le tableau',
    'roster_create_title' => 'Créer le tableau de garde',
    'roster_all_days' => 'Tous les jours du mois',
    'roster_days' => 'Jours de garde',
    'roster_vehicles' => 'Engager les véhicules opérationnels du type de garde',
    'roster_salaried' => 'Inscrire le personnel salarié de la section de garde (régime 12 h / 24 h)',
    'roster_create_hint' => 'Chaque jour devient une activité de garde avec ses créneaux de jour et de nuit, le nombre de personnes et les compétences requises du type de garde.',
    'roster_publish' => 'Publier',
    'roster_publish_mail' => 'Prévenir par e-mail chaque personne de ses gardes',
    'roster_hide' => 'Masquer',
    'roster_delete' => 'Supprimer le tableau',
    'roster_delete_confirm' => 'Supprimer le tableau de garde de ce mois, avec toutes ses gardes et inscriptions ?',
    'roster_day' => 'Jour',
    'roster_night' => 'Nuit',
    'roster_col_date' => 'Date',
    'roster_section_on_duty' => 'Section de garde',
    'roster_staffing' => ':filled / :required',
    'roster_understaffed' => 'Effectif incomplet',
    'roster_salaried_badge' => 'salarié',
    'roster_open' => 'Ouvrir la garde',
    'roster_open_full' => 'Tableau complet',
    'roster_empty_shift' => 'Personne',
    'roster_no_day' => 'Choisissez au moins un jour.',
    'roster_exists' => 'Le tableau de ce mois existe déjà.',
    'roster_created' => '{1} Tableau créé : 1 jour de garde.|[2,*] Tableau créé : :count jours de garde.',
    'roster_published' => 'Tableau publié : il est visible par tout le personnel.',
    'roster_mailed' => '{0} Aucun e-mail envoyé.|{1} 1 e-mail envoyé.|[2,*] :count e-mails envoyés.',
    'roster_hidden_done' => 'Tableau masqué.',
    'roster_deleted' => '{0} Aucune garde supprimée.|{1} Tableau supprimé (1 garde).|[2,*] Tableau supprimé (:count gardes).',
    'roster_mail_shift' => ':date, :shift (:start - :end)',
    'roster_fill' => 'Remplir',
    'roster_fill_hint' => 'Compléter les places libres avec les membres disponibles, à partir d\'aujourd\'hui.',
    'roster_fill_confirm' => 'Compléter automatiquement les places libres de ce mois avec les membres disponibles ? Les inscriptions existantes sont conservées.',
    'roster_filled' => '{0} Aucune personne inscrite.|{1} 1 personne inscrite.|[2,*] :count personnes inscrites.',
    'roster_fill_missing' => '{1} 1 place reste vide faute de disponibles.|[2,*] :count places restent vides faute de disponibles.',

    // On-call add / edit (#120)
    'on_call_edit' => 'Modifier l\'astreinte',
    'on_call_saved' => 'Astreinte enregistrée.',
    'on_call_deleted' => 'Astreinte supprimée.',
    'on_call_delete' => 'Supprimer',
    'on_call_delete_confirm' => 'Supprimer cette astreinte ?',
    'on_call_role' => 'Astreinte pour',
    'on_call_section' => 'Au niveau de',
    'on_call_person' => 'Personne',
    'on_call_start' => 'Début',
    'on_call_end' => 'Fin',
    'on_call_no_role' => 'Aucun rôle de section : créez-en dans Organisation ▸ Organigramme.',
    'on_call_role_required' => 'Le type d\'astreinte doit être renseigné.',
    'on_call_person_required' => 'La personne d\'astreinte doit être renseignée.',
    'on_call_end_after' => 'La fin doit être après le début.',
];
