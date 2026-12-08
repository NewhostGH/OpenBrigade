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
    | My schedule
    |--------------------------------------------------------------------------
    */

    'title' => 'Schedule',
    'breadcrumb' => 'Schedule',
    'me' => 'Me',

    // Monthly navigation
    'this_month' => 'This month',

    // Personnel filter (managers: permission 56)
    'people_title' => 'Staff',
    'select_all' => 'Select all',
    'select_none' => 'Select none',
    'all_sections' => 'All my sections',
    'legend_note' => 'Color = person · pattern = type:',

    // Days (abbreviations)
    'day_mon' => 'Mon',
    'day_tue' => 'Tue',
    'day_wed' => 'Wed',
    'day_thu' => 'Thu',
    'day_fri' => 'Fri',
    'day_sat' => 'Sat',
    'day_sun' => 'Sun',

    // Legend
    'legend_event' => 'Activity',
    'legend_abs_ok' => 'Absence accepted',
    'legend_abs_pending' => 'Absence pending',

    // Fallback / tooltips
    'absence_default' => 'Absence',
    'pending' => 'Pending',

    // Printable export / PDF
    'export_xls_title' => 'Export the month’s schedule (Excel)',
    'export_csv_title' => 'Export the month’s schedule (CSV)',
    'export_col_lastname' => 'Last name',
    'export_col_firstname' => 'First name',
    'export_col_section' => 'Section',
    'export_pdf_title' => 'Printable / PDF version of the month',
    'print_heading' => 'My schedule',
    'print_for' => 'Schedule of :name – :month',
    'print_section_events' => 'Activities',
    'print_section_absences' => 'Absences',
    'print_events_empty' => 'No activities this month.',
    'print_absences_empty' => 'No absences this month.',
    'print_col_date' => 'Date',
    'print_col_time' => 'Time',
    'print_col_activity' => 'Activity',
    'print_col_type' => 'Type',
    'print_col_status' => 'Status',
    'print_col_period' => 'Period',
    'print_col_comment' => 'Comment',
    'status_closed' => 'Closed',
    'status_open' => 'Open',
    'status_accepted' => 'Accepted',

];
