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
    | Work hours (employee timesheet)
    |--------------------------------------------------------------------------
    */

    'title' => 'Work hours',
    'breadcrumb' => 'Hours',

    'person' => 'Employee',
    'team_title' => 'Team',
    'team_person' => 'Employee',
    'team_week' => 'Week',
    'team_status' => 'Status',
    'team_open' => 'Open',
    'team_pending' => ':n to approve',
    'back_to_team' => 'Team',
    'choose_person' => 'Choose an employee',
    'this_week' => 'This week',
    'all_sections' => 'All my sections',
    'no_staff' => 'No employees to display.',
    'export_pdf_title' => 'Printable / PDF version',
    'print_heading' => 'Timesheet',

    // Table columns
    'col_day' => 'Day',
    'pdf_morning' => 'AM',
    'pdf_afternoon' => 'PM',
    'pdf_overtime' => 'Overtime',
    'pdf_legend' => 'AM morning · PM afternoon',
    'col_morning' => 'Morning',
    'col_afternoon' => 'Afternoon',
    'col_start' => 'Start',
    'col_end' => 'End',
    'col_overtime' => 'Overtime',
    'col_total' => 'Total duration',
    'col_comment' => 'Details',
    'col_absence' => 'Absence',
    'comment_placeholder' => 'Details of the day’s work',

    // Totals
    'week_total' => 'Week total',
    'month_total' => 'Month total',
    'year_total' => 'Year total',

    // Absence (read only)
    'absence' => 'Absence',

    // Actions
    'save' => 'Save',
    'submit_for_validation' => 'Submit for approval',
    'validate' => 'Approve',
    'reject' => 'Reject',
    'editable_hint' => 'Enter your hours, then submit the week for approval.',
    'locked_hint' => 'This week is locked and can no longer be edited.',

    // Statuses (horaires_statut)
    'status' => 'Status',
    'status_open' => 'In progress',
    'status_pending' => 'To approve',
    'status_validated' => 'Approved',
    'status_rejected' => 'Rejected',

    // Flash messages
    'saved' => 'Hours saved.',
    'submitted' => 'Week submitted for approval.',
    'validated' => 'Week approved.',
    'rejected' => 'Week rejected.',

];
