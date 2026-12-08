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
    | Dashboard strings
    |--------------------------------------------------------------------------
    |
    | All visible strings of the dashboard and its widgets.
    | Organized by widget (snake_case). Generic words already present
    | in common.php are not duplicated here.
    |
    */

    'open_page' => 'Open page',

    // ── Index page ─────────────────────────────────────────────────────────

    'index' => [
        'title' => 'Dashboard',
        'password_expired' => 'Your password has',
        'password_expired_tag' => 'expired',
        'password_expiry_soon' => 'Your password expires in',
        'password_days' => ':count days',
        'password_on' => '(on :date)',
        'password_change_now' => 'Change now',
        'photo_required' => 'A profile photo is required to register for activities.',
        'photo_add_now' => 'Add my photo',
        'competence_expiry' => 'Your skills expire soon:',
        'competence_days' => 'expires in :count days',
        'competence_see' => 'View details',
        'drop_hint' => 'Drag a widget here',
        'hidden_tray_title' => 'Hidden widgets',
        'tray_all_visible' => 'All widgets are visible.',
        'btn_show_widget' => 'Show',
        'btn_customize' => 'Customize',
        'btn_done' => 'Done',
        'show_stats' => 'Show the statistics bar',
        'activities_count' => 'Number of items in widgets and statistics',
        'count_levels' => ['5' => 'Very few', '10' => 'Few', '20' => 'Normal', '40' => 'Many', '80' => 'A great many', 'all' => 'All'],
    ],

    // ── Widget: Agenda ──────────────────────────────────────────────────────

    'agenda' => [
        'title' => 'Agenda',
        'open_calendar' => 'Open calendar',
        'empty' => 'No upcoming activities.',
    ],

    'about' => [
        'title' => 'About',
        'doc_online' => 'Online documentation',
        'community' => 'OpenBrigade community',
        'support' => 'Support – :email',
        'version' => 'version',
    ],

    // ── Widget: Birthdays / My section ─────────────────────────────────────

    'birthdays' => [
        'title' => 'My section',
        'section_title' => 'Birthdays to wish',
        'none' => 'No birthdays in the next 3 days.',
    ],

    // ── Widget: Consumables ─────────────────────────────────────────────────

    'consumables' => [
        'title' => 'Consumables',
    ],

    // ── Widget: Leave to approve (CP) ──────────────────────────────────────

    'cp' => [
        'title' => 'Leave to approve',
        'to_valdiate' => 'To approve',
        'date_range' => '- :debut to :fin',
    ],

    // ── Widget: Duty / On-call ─────────────────────────────────────────────

    'duty' => [
        'title' => 'Duty / On-call',
        'empty' => 'No staff on duty.',
    ],

    // ── Widget: Upcoming activities ────────────────────────────────────────

    'events' => [
        'title' => 'Upcoming activities',
        'closed_title' => 'Registration closed',
        'open_title' => 'Registration open',
        'session_prefix' => '- session no.',
        'empty' => 'No activities planned.',
    ],

    // ── Widget: Expense reports ─────────────────────────────────────────────

    'expenses' => [
        'title' => 'Expense reports',
        'empty' => 'No expense reports to process.',
        'note_ref' => 'Report #:id',
        // Statuses
        'status_waiting' => 'Pending',
        'status_approved' => 'Approved',
        'status_approved1' => 'Approved L1',
        'status_approved2' => 'Approved L2',
    ],

    // ── Widget: Timesheets to approve ───────────────────────────────────────

    'horaires' => [
        'title' => 'Timesheets to approve',
        'week_label' => 'Week :week – :year',
        'to_validate' => 'To approve',
    ],

    // ── Widget: Instructions / News / Information ───────────────────────────

    'infos' => [
        'consignes_title' => 'Operational instructions',
        'actualites_title' => 'News',
        'fallback_title' => 'Information',
        'empty' => 'No current information.',
    ],

    // ── Widget: Incident logs ───────────────────────────────────────────────

    'mc' => [
        'title' => 'Incident logs',
        'empty' => 'No open incident logs.',
    ],

    // ── Widget: My activities ───────────────────────────────────────────────

    'my_activities' => [
        'title' => 'My activities',
        'astreinte_title' => 'On-call',
        'closed_title' => 'Registration closed',
        'registered_title' => 'Registered',
        'session_prefix' => '- session no.',
        'empty' => 'No participation planned.',
    ],

    // ── Widget: Replacements ────────────────────────────────────────────────

    'remplacements' => [
        'title' => 'Replacements',
        'guard_label' => 'Duty replacements',
    ],

    // ── Widget: Replacement requests ────────────────────────────────────────

    'replacement_requests' => [
        'title' => 'Replacement requests',
        'search_label' => 'Replacement search',
        'in_progress' => 'In progress',
        'date_range' => '- from :debut to :fin',
    ],

    // ── Widget: Missing statistics ──────────────────────────────────────────

    'stats_missing' => [
        'title' => 'Missing statistics',
    ],

    // ── Widget: Stats KPI bar ───────────────────────────────────────────────

    'stats' => [
        'label' => 'My status',
        'participations_title' => 'My participations',
        'done' => 'Completed',
        'upcoming' => 'Upcoming',
        'activities_title' => 'Activities',
        'this_month' => 'This month',
        'quarter' => 'Quarter',
        'new_members_title' => 'New members',
        'hours_title' => 'My hours',
        'this_year' => 'Year',
    ],

    // ── Widget: Training ────────────────────────────────────────────────────

    'training' => [
        'title' => 'Training :year',
        'trainee_since' => 'Attended since January 1, :year',
        'trainer_since' => 'Data since January 1, :year',
        'total' => 'TOTAL',
        'total_trainer' => 'TOTAL trainer',
        'other_code' => 'Other',
    ],

    // ── Widget: Unpaid activities ───────────────────────────────────────────

    'unpaid' => [
        'title' => 'Unpaid activities',
        'badge_relance' => 'Reminded',
        'badge_facture' => 'Invoiced',
        'badge_to_bill' => 'To invoice',
    ],

    // ── Widget: Vehicles ────────────────────────────────────────────────────

    'vehicles' => [
        'title' => 'Vehicles',
        'borrowed' => 'Loans (key out)',
    ],

    'napkin' => [
        'title' => 'The brigade in numbers',
    ],

    // ── Widget: My profile (welcome) ────────────────────────────────────────

    'welcome' => [
        'title' => 'My profile',
        'number_prefix' => 'No. :id',
        'week_prefix' => 'Week :week',
        'incomplete_title' => 'Incomplete record',
        'complete_link' => 'Complete my record &rarr;',
    ],

    // Widget names (DashboardService::WIDGETS)
    'widgets' => [
        'welcome' => 'My profile',
        'duty' => 'On-call',
        'birthdays' => 'Birthdays',
        'horaires' => 'Timesheets to approve',
        'unpaid' => 'Uninvoiced activities',
        'stats-missing' => 'Missing assessments',
        'my-activities' => 'My activities',
        'agenda' => 'Agenda',
        'cp' => 'Leave to approve',
        'vehicles' => 'Vehicles',
        'consumables' => 'Consumables',
        'remplacements' => 'Replacements',
        'replacement-requests' => 'Replacement requests',
        'infos' => 'Instructions & news',
        'mc' => 'Incident log',
        'expenses' => 'Expense reports',
        'events' => 'Section activities',
        'training' => 'Training',
        'napkin' => 'The brigade in numbers',
        'about' => 'About',
    ],

];
