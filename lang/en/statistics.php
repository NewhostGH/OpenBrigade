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
    | Statistics & annual assessment
    |--------------------------------------------------------------------------
    */

    // ── index ──────────────────────────────────────────────────────────────
    'title' => 'Statistics',
    'year_label' => 'Year:',
    'btn_annual_report' => 'Annual assessment',

    // KPI cards: index
    'kpi_events_label' => 'Activities',
    'kpi_events_sub' => 'in :year',
    'kpi_participants_label' => 'Participations',
    'kpi_participants_sub' => 'total for the year',
    'kpi_hours_label' => 'Hours',
    'kpi_hours_sub' => 'total volunteers',
    'kpi_members_label' => 'Active members',
    'kpi_members_sub' => ':new new in :year',

    // chart titles: index
    'chart_events_month' => 'Activities per month',
    'chart_participants_month' => 'Participants per month',
    'chart_events_type' => 'Breakdown by type',
    'chart_new_members' => 'New members (5 years)',

    // top participants: index
    'top_participants_title' => 'Top 10 participants – :year',
    'th_rank' => '#',
    'th_member' => 'Member',
    'th_events' => 'Activities',
    'no_data' => 'No data.',

    // ── annual report shared (_tabs) ──────────────────────────────────────
    'annual_report_title' => 'Annual assessment',
    'sheet_kicker' => 'Worksheet',
    'sheet_section' => 'Section',
    'sheet_year' => 'Year',
    'sheet_drawn' => 'Drawn up on',
    'sheet_tabs' => 'Assessment sheets',
    'sheet_fig' => 'Fig. :n',
    'sheet_no_data' => 'No data for this period.',
    'btn_dashboard' => 'Dashboard',
    'btn_download_pdf' => 'Download PDF',
    'tab_overview' => 'Overview',
    'tab_activities' => 'Operational activities',
    'tab_training' => 'Training',

    // ── annual-report/overview ─────────────────────────────────────────────
    'overview_page_title' => 'Assessment – Overview',
    'breadcrumb_generalites' => 'Overview',
    'overview_intro' => 'View the full annual assessment of staff and resources: vehicles, equipment and consumables.',

    // overview: personnel
    'personnel_heading' => 'Staff',
    'kpi_active_members' => 'Active members',
    'kpi_active_members_sub' => 'as of :date',
    'kpi_new_members_label' => 'New :year',
    'kpi_new_members_sub' => 'enlistments',
    'chart_members_group' => 'Breakdown by group',
    'chart_new_members_5y' => 'Enlistment trend (5 years)',

    // overview: vehicles
    'vehicles_heading' => 'Vehicles',
    'kpi_total_vehicles' => 'Total vehicles',
    'kpi_total_vehicles_sub' => 'in the fleet',
    'chart_vehicles_type' => 'Vehicles by type',
    'vehicles_detail_title' => 'Details',
    'th_type' => 'Type',
    'th_qty' => 'Quantity',
    'no_vehicles' => 'No vehicles recorded.',

    // overview: equipment
    'materiel_heading' => 'Equipment',
    'kpi_total_materiel' => 'Total equipment',
    'kpi_total_materiel_sub' => 'items in inventory',
    'materiel_by_cat_title' => 'Equipment by category',
    'th_category' => 'Category',
    'no_materiel' => 'No equipment recorded.',

    // overview: consumables
    'consommables_heading' => 'Consumables',
    'kpi_total_consommables' => 'Total consumables',
    'kpi_total_consommables_sub' => 'items in inventory',
    'consommables_by_cat_title' => 'Consumables by category',
    'no_consommables' => 'No consumables recorded.',

    // ── annual-report/activities ───────────────────────────────────────────
    'activities_page_title' => 'Assessment – Activities',
    'breadcrumb_activites' => 'Operational activities',
    'activities_intro' => 'Annual assessment of all your organization’s operational activities for :year.',

    // activities KPI
    'kpi_events_label_bilan' => 'Activities',
    'kpi_events_sub_bilan' => 'in :year',
    'kpi_participants_label_bilan' => 'Participations',
    'kpi_participants_sub_bilan' => 'total',
    'kpi_hours_label_bilan' => 'Hours',
    'kpi_hours_sub_bilan' => 'total volunteers',

    // activities charts
    'section_monthly' => 'Monthly breakdown',
    'chart_events_month_bilan' => 'Activities per month',
    'chart_participants_month_bilan' => 'Participants per month',
    'section_by_type' => 'Breakdown by type',
    'section_figures' => 'Activity statistics',
    'activity_types_title' => 'Activity types',
    'activity_types_detail' => 'Details by type',
    'no_activities' => 'No activities.',
    'th_type_bilan' => 'Type',
    'th_activities_bilan' => 'Activities',

    // activities top participants
    'section_top10' => 'Top 10 participants',

    // ── annual-report/training ─────────────────────────────────────────────
    'training_page_title' => 'Assessment – Training',
    'breadcrumb_formations' => 'Training',
    'training_intro' => 'List of all training delivered during :year.',

    // training KPI
    'kpi_formations_label' => 'Training',
    'kpi_formations_sub' => 'sessions in :year',
    'kpi_trainees_label' => 'Trainees',
    'kpi_trainees_sub' => 'total participations',
    'kpi_hours_training_sub' => 'of training delivered',

    // training charts / sections
    'section_repartition' => 'Breakdown',
    'chart_form_month' => 'Training per month',
    'chart_form_type' => 'Breakdown by type',
    'section_detail' => 'Session details',
    'th_date' => 'Date',
    'th_intitule' => 'Title',
    'th_lieu' => 'Location',
    'th_duree' => 'Duration (h)',
    'th_stagiaires' => 'Trainees',
    'training_empty' => 'No training recorded for :year.',
    'tfoot_total' => 'Total',

    // ── financial report: "Dues by section" (report_cotisations.php) ──
    'financial_title' => 'Financial assessment',
    'financial_breadcrumb' => 'Financial assessment',
    'tab_ledger' => 'Financial assessment',
    'tab_billing' => 'Billing',
    'tab_expenses' => 'Expense reports',
    'financial_all_sections' => 'All sections',
    'financial_col_section' => 'Section',
    'financial_col_effectif' => 'Headcount',
    'financial_col_profession' => 'Occupation',
    'financial_col_rejets' => 'Rejections',
    'financial_col_total' => 'Total',
    'financial_subtotal' => 'Subtotal',
    'financial_grand_total' => 'TOTAL',
    'financial_hide_line' => 'Hide this line',
    'financial_show_line' => 'Show this line again',
    'financial_col_date' => 'Date',
    'financial_col_label' => 'Entry',
    'financial_col_credit' => 'Credit',
    'financial_col_debit' => 'Debit',
    'financial_col_balance' => 'Balance',
    'financial_type_dues' => 'Dues',
    'financial_type_billing' => 'Billing',
    'financial_type_expenses' => 'Expense reports',
    'financial_type_refunds' => 'Refunds',
    'financial_no_data' => 'No entries for the selected period.',

    // Dashboard napkin
    'napkin_open' => 'See the whole napkin',
    'napkin_health' => 'The brigade’s health',
    'napkin_participation' => 'of the team took part',
    'napkin_fill' => 'of spots filled',
    'napkin_hours_each' => 'hours per volunteer',
    'napkin_seniority' => 'average seniority',
    'napkin_vehicles_ready' => 'vehicles ready',
    'napkin_dues' => 'dues up to date',
    'napkin_years' => 'years',
    'napkin_chart_ages' => 'The team’s ages',
    'napkin_chart_weekdays' => 'Activity days',
    'napkin_chart_skills' => 'Dated skills',
    'napkin_chart_vehicles' => 'The vehicles',
    'napkin_chart_top' => 'Most present in :year',
    'napkin_skill_valid' => 'valid',
    'napkin_skill_soon' => 'to renew (90 d)',
    'napkin_skill_expired' => 'expired',
    'napkin_vehicle_ready' => 'ready',
    'napkin_vehicle_limited' => 'limited use',
    'napkin_vehicle_down' => 'unavailable',
    'napkin_watch' => 'To watch',
    'napkin_watch_none' => 'Nothing to report, all is running smoothly.',
    'napkin_watch_absences' => 'absences pending',
    'napkin_watch_expenses' => 'expense reports to approve',
    'napkin_watch_replacements' => 'replacements to decide',
    'napkin_watch_low' => 'consumables below the minimum',
    'napkin_watch_expiring' => 'consumables expiring soon',
    'napkin_watch_due' => 'vehicles to inspect or insure',
    'napkin_watch_skills' => 'skills to renew or expired',
    'napkin_facts' => 'Did you know?',
    'napkin_fact_doyen' => ':name is the longest-serving member: :years years on the team.',
    'napkin_fact_weekday' => 'Favorite activity day: :day.',
    'napkin_fact_month' => 'Busiest month: :month.',
    'napkin_fact_birthdays' => ':count birthday(s) this month, think of the cakes.',
    'napkin_fact_cancelled' => ':count activity(ies) canceled this year.',
    'napkin_weekdays' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
    'napkin_weekdays_short' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    'napkin_months' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
];
