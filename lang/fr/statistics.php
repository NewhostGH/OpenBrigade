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
    | Statistiques & bilan annuel
    |--------------------------------------------------------------------------
    */

    // ── index ──────────────────────────────────────────────────────────────
    'title' => 'Statistiques',
    'year_label' => 'Année :',
    'btn_annual_report' => 'Bilan annuel',

    // KPI cards: index
    'kpi_events_label' => 'Activités',
    'kpi_events_sub' => 'en :year',
    'kpi_participants_label' => 'Participations',
    'kpi_participants_sub' => 'cumulées sur l\'année',
    'kpi_hours_label' => 'Heures',
    'kpi_hours_sub' => 'total bénévoles',
    'kpi_members_label' => 'Membres actifs',
    'kpi_members_sub' => ':new nouveau(x) en :year',

    // chart titles: index
    'chart_events_month' => 'Activités par mois',
    'chart_participants_month' => 'Participants par mois',
    'chart_events_type' => 'Répartition par type',
    'chart_new_members' => 'Nouveaux membres (5 ans)',

    // top participants: index
    'top_participants_title' => 'Top 10 participants – :year',
    'th_rank' => '#',
    'th_member' => 'Membre',
    'th_events' => 'Activités',
    'no_data' => 'Aucune donnée.',

    // ── annual report shared (_tabs) ──────────────────────────────────────
    'annual_report_title' => 'Bilan annuel',
    'sheet_kicker' => 'Feuille de calcul',
    'sheet_section' => 'Section',
    'sheet_year' => 'Année',
    'sheet_drawn' => 'Établi le',
    'sheet_tabs' => 'Feuilles du bilan',
    'sheet_fig' => 'Fig. :n',
    'sheet_no_data' => 'Aucune donnée sur la période.',
    'btn_dashboard' => 'Tableau de bord',
    'btn_download_pdf' => 'Télécharger PDF',
    'tab_overview' => 'Généralités',
    'tab_activities' => 'Activités opérationnelles',
    'tab_training' => 'Formations',

    // ── annual-report/overview ─────────────────────────────────────────────
    'overview_page_title' => 'Bilan – Généralités',
    'breadcrumb_generalites' => 'Généralités',
    'overview_intro' => 'Retrouvez le bilan annuel complet du personnel et des moyens : véhicules, matériel et consommables.',

    // overview: personnel
    'personnel_heading' => 'Personnel',
    'kpi_active_members' => 'Membres actifs',
    'kpi_active_members_sub' => 'au :date',
    'kpi_new_members_label' => 'Nouveaux :year',
    'kpi_new_members_sub' => 'engagements',
    'chart_members_group' => 'Répartition par groupe',
    'chart_new_members_5y' => 'Évolution des engagements (5 ans)',

    // overview: véhicules
    'vehicles_heading' => 'Véhicules',
    'kpi_total_vehicles' => 'Total véhicules',
    'kpi_total_vehicles_sub' => 'en parc',
    'chart_vehicles_type' => 'Véhicules par type',
    'vehicles_detail_title' => 'Détail',
    'th_type' => 'Type',
    'th_qty' => 'Quantité',
    'no_vehicles' => 'Aucun véhicule enregistré.',

    // overview: matériel
    'materiel_heading' => 'Matériel',
    'kpi_total_materiel' => 'Total matériel',
    'kpi_total_materiel_sub' => 'articles inventoriés',
    'materiel_by_cat_title' => 'Matériel par catégorie',
    'th_category' => 'Catégorie',
    'no_materiel' => 'Aucun matériel enregistré.',

    // overview: consommables
    'consommables_heading' => 'Consommables',
    'kpi_total_consommables' => 'Total consommables',
    'kpi_total_consommables_sub' => 'articles inventoriés',
    'consommables_by_cat_title' => 'Consommables par catégorie',
    'no_consommables' => 'Aucun consommable enregistré.',

    // ── annual-report/activities ───────────────────────────────────────────
    'activities_page_title' => 'Bilan – Activités',
    'breadcrumb_activites' => 'Activités opérationnelles',
    'activities_intro' => 'Bilan annuel de l\'ensemble des activités opérationnelles de votre structure pour :year.',

    // activities KPI
    'kpi_events_label_bilan' => 'Activités',
    'kpi_events_sub_bilan' => 'en :year',
    'kpi_participants_label_bilan' => 'Participations',
    'kpi_participants_sub_bilan' => 'cumulées',
    'kpi_hours_label_bilan' => 'Heures',
    'kpi_hours_sub_bilan' => 'total bénévoles',

    // activities charts
    'section_monthly' => 'Répartition mensuelle',
    'chart_events_month_bilan' => 'Activités par mois',
    'chart_participants_month_bilan' => 'Participants par mois',
    'section_by_type' => 'Répartition par type',
    'section_figures' => 'Statistiques des activités',
    'activity_types_title' => 'Types d\'activités',
    'activity_types_detail' => 'Détail par type',
    'no_activities' => 'Aucune activité.',
    'th_type_bilan' => 'Type',
    'th_activities_bilan' => 'Activités',

    // activities top participants
    'section_top10' => 'Top 10 participants',

    // ── annual-report/training ─────────────────────────────────────────────
    'training_page_title' => 'Bilan – Formations',
    'breadcrumb_formations' => 'Formations',
    'training_intro' => 'Liste de toutes les formations prodiguées durant l\'année :year.',

    // training KPI
    'kpi_formations_label' => 'Formations',
    'kpi_formations_sub' => 'sessions en :year',
    'kpi_trainees_label' => 'Stagiaires',
    'kpi_trainees_sub' => 'participations cumulées',
    'kpi_hours_training_sub' => 'de formation dispensées',

    // training charts / sections
    'section_repartition' => 'Répartition',
    'chart_form_month' => 'Formations par mois',
    'chart_form_type' => 'Répartition par type',
    'section_detail' => 'Détail des sessions',
    'th_date' => 'Date',
    'th_intitule' => 'Intitulé',
    'th_lieu' => 'Lieu',
    'th_duree' => 'Durée (h)',
    'th_stagiaires' => 'Stagiaires',
    'training_empty' => 'Aucune formation enregistrée pour :year.',
    'tfoot_total' => 'Total',

    // ── financial report: "Cotisations par section" (report_cotisations.php) ──
    'financial_title' => 'Bilan financier',
    'financial_breadcrumb' => 'Bilan financier',
    'tab_ledger' => 'Bilan financier',
    'tab_billing' => 'Facturation',
    'tab_expenses' => 'Notes de frais',
    'financial_all_sections' => 'Toutes sections',
    'financial_col_section' => 'Section',
    'financial_col_effectif' => 'Effectif',
    'financial_col_profession' => 'Profession',
    'financial_col_rejets' => 'Rejets',
    'financial_col_total' => 'Total',
    'financial_subtotal' => 'Sous-total',
    'financial_grand_total' => 'TOTAL',
    'financial_hide_line' => 'Masquer cette ligne',
    'financial_show_line' => 'Réafficher cette ligne',
    'financial_col_date' => 'Date',
    'financial_col_label' => 'Écriture',
    'financial_col_credit' => 'Crédit',
    'financial_col_debit' => 'Débit',
    'financial_col_balance' => 'Solde',
    'financial_type_dues' => 'Cotisations',
    'financial_type_billing' => 'Facturation',
    'financial_type_expenses' => 'Notes de frais',
    'financial_type_refunds' => 'Remboursements',
    'financial_no_data' => 'Aucune écriture sur la période sélectionnée.',

    // Dashboard napkin
    'napkin_open' => 'Voir toute la serviette',
    'napkin_health' => 'La santé de la brigade',
    'napkin_participation' => 'de l’équipe a participé',
    'napkin_fill' => 'des places trouvées',
    'napkin_hours_each' => 'heures par bénévole',
    'napkin_seniority' => 'd’ancienneté moyenne',
    'napkin_vehicles_ready' => 'véhicules prêts',
    'napkin_dues' => 'cotisations à jour',
    'napkin_years' => 'ans',
    'napkin_chart_ages' => 'Les âges de l’équipe',
    'napkin_chart_weekdays' => 'Les jours d’activité',
    'napkin_chart_skills' => 'Compétences datées',
    'napkin_chart_vehicles' => 'Les véhicules',
    'napkin_chart_top' => 'Les plus présents en :year',
    'napkin_skill_valid' => 'valides',
    'napkin_skill_soon' => 'à renouveler (90 j)',
    'napkin_skill_expired' => 'périmées',
    'napkin_vehicle_ready' => 'prêts',
    'napkin_vehicle_limited' => 'usage limité',
    'napkin_vehicle_down' => 'indisponibles',
    'napkin_watch' => 'À surveiller',
    'napkin_watch_none' => 'Rien à signaler, tout roule.',
    'napkin_watch_absences' => 'absences en attente',
    'napkin_watch_expenses' => 'notes de frais à valider',
    'napkin_watch_replacements' => 'remplacements à décider',
    'napkin_watch_low' => 'consommables sous le minimum',
    'napkin_watch_expiring' => 'consommables qui périment bientôt',
    'napkin_watch_due' => 'véhicules à contrôler ou assurer',
    'napkin_watch_skills' => 'compétences à renouveler ou périmées',
    'napkin_facts' => 'Le saviez-vous ?',
    'napkin_fact_doyen' => ':name est la doyenne ou le doyen : :years ans de maison.',
    'napkin_fact_weekday' => 'Le jour préféré des activités : le :day.',
    'napkin_fact_month' => 'Le mois le plus chargé : :month.',
    'napkin_fact_birthdays' => ':count anniversaire(s) ce mois-ci, pensez aux gâteaux.',
    'napkin_fact_cancelled' => ':count activité(s) annulée(s) cette année.',
    'napkin_weekdays' => ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'],
    'napkin_weekdays_short' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
    'napkin_months' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
];
