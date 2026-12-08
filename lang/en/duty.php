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
    | Duty / On-call
    |--------------------------------------------------------------------------
    */

    // Titles / breadcrumb
    'breadcrumb_duty' => 'Duty',
    'title_schedule' => 'Duty this week',
    'title_today' => 'Duty today',
    'title_on_call' => 'Duty this month',
    'tab_day' => 'Day',
    'tab_week' => 'Week',
    'tab_month' => 'Month',
    'tab_roster' => 'Month roster',
    'staffing_title' => 'Build the duty',
    'staffing_help' => 'Check each member’s slots, then save. Members already registered, then available ones, appear first.',
    'staffing_available' => 'Available',
    'staffing_absent' => 'Absent',
    'staffing_member' => 'Member',
    'staffing_section' => 'Section',
    'staffing_empty' => 'No active members or no slots for this duty.',
    'staffing_saved' => 'Duty saved: :added registration(s) added, :removed removed.',
    'type_label' => 'duty type',
    'title_types' => 'Duty types',

    // Magnetic boards (Duty today, Day, Week, Month)
    'title_board' => 'Duty board',
    'board_hint_drag' => 'Drag a magnet onto a spot, or tap it and then tap the spot.',
    'board_hint_week' => 'Drag a member onto a slot; drag them back to the list to remove them.',
    'board_hint_month' => 'Drag a member onto a day for on-call, or onto “Day duty” / “Night duty” for duty; drag them back to the list to remove them.',
    'board_vehicle_pick' => 'Vehicle shown',
    'board_post' => 'Post',
    'board_pool' => 'Available',
    'board_armed' => 'Crewed',
    'board_incomplete' => 'Incomplete',
    'board_on_call' => 'On-call',
    'guard_short' => ':shift duty',
    'board_on_call_add' => 'New on-call',
    'board_on_call_role' => 'Role of the new on-call',
    'board_no_vehicle' => 'No vehicle assigned to this slot: add one from the duty record.',
    'board_empty_day' => 'No duty that day.',
    'board_absent' => 'Unavailable',
    'board_open_dossier' => 'Open record',
    'board_shift' => 'Slot',
    'board_date' => 'Date',
    'board_staffed' => 'Registered / required',
    'board_tray' => 'Members',
    'board_tray_search' => 'Filter members',
    'board_drop_here' => 'Drop here',
    'board_eraser' => 'Sponge: drop here whatever needs erasing',
    'board_hidden' => 'unpublished',
    'board_conflict' => 'The board changed in the meantime: it has just been reloaded.',
    'board_forbidden' => 'You cannot edit this spot.',
    'board_refused' => 'This move is not possible.',
    'board_failed' => 'The move could not be saved.',
    'board_prev_day' => 'Previous day',
    'board_next_day' => 'Next day',
    'board_prev_month' => 'Previous month',
    'board_next_month' => 'Next month',
    'board_open_day' => 'View the day of :date',

    // Duty today
    'today_heading' => 'Duty today',

    // Actions
    'new_on_call' => 'New on-call',
    'export_pdf' => 'PDF',
    'new_type' => 'New type',
    'export_xls_title' => 'Export the month to XLS',
    'export_csv_title' => 'Export the month to CSV',
    'export_pdf_title' => 'Printable / PDF version of the month',

    // On-call printable roster
    'print_heading' => 'On-call',
    'print_col_debut' => 'Start',
    'print_col_fin' => 'End',
    'print_col_personnel' => 'Staff',
    'print_col_role' => 'Role',
    'print_empty' => 'No on-call this month.',
    'print_count' => ':count on-call(s)',

    // Week navigation
    'prev_week' => 'Previous week',
    'next_week' => 'Next week',
    'current_week' => 'Current week',
    'week_label' => 'Week of :from to :to',

    // Day card
    'today_badge' => 'Today',
    'no_on_call_day' => 'No on-call',
    'no_on_call_week' => 'No on-call this week.',

    // Types table headers
    'col_order' => '#',
    'col_name' => 'Name',
    'col_day' => 'Day',
    'col_night' => 'Night',
    'col_persons_jn' => 'People D/N',
    'col_vehicles' => 'Vehicles',
    'col_default' => 'Default',

    // Types icons/titles
    'active_day' => 'Active during the day',
    'active_night' => 'Active at night',
    'default_type' => 'Default type',
    'empty_types' => 'No duty type configured for your section.',

    // Types modal titles
    'modal_create_title' => 'New duty type',
    'modal_edit_title' => 'Edit – :name',
    'confirm_delete_type' => 'Delete the type “:name”?',

    // Type form labels
    'form_name' => 'Name',
    'form_order' => 'Display order',
    'form_location' => 'Location',
    'form_location_ph' => 'e.g. Main station',
    'form_address' => 'Address',
    'form_active_day' => 'Active during the day',
    'form_start_day' => 'Start (day)',
    'form_end_day' => 'End (day)',
    'form_persons_day' => 'People required (day)',
    'form_active_night' => 'Active at night',
    'form_start_night' => 'Start (night)',
    'form_end_night' => 'End (night)',
    'form_persons_night' => 'People required (night)',
    'form_vehicles_default' => 'Vehicles shown by default',
    'form_is_default' => 'Default duty type',

    // Type form: competences, rotation, salaried staff
    'form_competences' => 'Required skills',
    'form_competences_hint' => 'Spots reserved for a skill on each slot; the rest of the crew is open.',
    'form_competence' => 'Skill',
    'form_competence_none' => 'None',
    'form_competence_nb' => 'Number',
    'form_rotation' => 'Duty section rotation',
    'form_rotation_hint' => 'For an N-team work schedule: the station’s N subsections take turns each day from the reference date. Leave 0 for no rotation.',
    'form_rotation_teams' => 'Number of teams',
    'form_rotation_day' => 'Station, day duty',
    'form_rotation_night' => 'Station, night duty',
    'form_rotation_none' => 'None',
    'form_rotation_date' => 'Reference date',
    'form_salaried' => 'Register the duty section’s salaried staff by default',

    // ── Duty roster (legacy tableau_garde.php) ─────────────────────────────
    'roster_title' => 'Duty roster',
    'roster_type' => 'Duty type',
    'roster_month' => 'Month',
    'roster_prev_month' => 'Previous month',
    'roster_next_month' => 'Next month',
    'roster_no_type' => 'No duty type is defined for your sections.',
    'roster_types_link' => 'Manage duty types',
    'roster_status_hidden' => 'Hidden',
    'roster_status_hidden_hint' => 'Only duty managers can see this roster.',
    'roster_status_published' => 'Published',
    'roster_not_created' => 'This month’s roster has not been created yet.',
    'roster_not_published' => 'This month’s roster has not been published yet.',
    'roster_create' => 'Create roster',
    'roster_create_title' => 'Create the duty roster',
    'roster_all_days' => 'Every day of the month',
    'roster_days' => 'Duty days',
    'roster_vehicles' => 'Assign the operational vehicles of the duty type',
    'roster_salaried' => 'Register the duty section’s salaried staff (12 h / 24 h schedule)',
    'roster_create_hint' => 'Each day becomes a duty activity with its day and night slots, the number of people and the skills required by the duty type.',
    'roster_publish' => 'Publish',
    'roster_publish_mail' => 'Email each person about their duties',
    'roster_hide' => 'Hide',
    'roster_delete' => 'Delete roster',
    'roster_delete_confirm' => 'Delete this month’s duty roster, with all its duties and registrations?',
    'roster_day' => 'Day',
    'roster_night' => 'Night',
    'roster_col_date' => 'Date',
    'roster_section_on_duty' => 'Duty section',
    'roster_staffing' => ':filled / :required',
    'roster_understaffed' => 'Understaffed',
    'roster_salaried_badge' => 'salaried',
    'roster_open' => 'Open duty',
    'roster_open_full' => 'Full roster',
    'roster_empty_shift' => 'Nobody',
    'roster_no_day' => 'Choose at least one day.',
    'roster_exists' => 'This month’s roster already exists.',
    'roster_created' => '{1} Roster created: 1 duty day.|[2,*] Roster created: :count duty days.',
    'roster_published' => 'Roster published: all staff can see it.',
    'roster_mailed' => '{0} No emails sent.|{1} 1 email sent.|[2,*] :count emails sent.',
    'roster_hidden_done' => 'Roster hidden.',
    'roster_deleted' => '{0} No duties deleted.|{1} Roster deleted (1 duty).|[2,*] Roster deleted (:count duties).',
    'roster_mail_shift' => ':date, :shift (:start–:end)',
    'roster_fill' => 'Fill',
    'roster_fill_hint' => 'Fill open spots with available members, starting today.',
    'roster_fill_confirm' => 'Automatically fill this month’s open spots with available members? Existing registrations are kept.',
    'roster_filled' => '{0} No one registered.|{1} 1 person registered.|[2,*] :count people registered.',
    'roster_fill_missing' => '{1} 1 spot stays empty for lack of available members.|[2,*] :count spots stay empty for lack of available members.',

    // On-call add / edit (#120)
    'on_call_edit' => 'Edit on-call',
    'on_call_saved' => 'On-call saved.',
    'on_call_deleted' => 'On-call deleted.',
    'on_call_delete' => 'Delete',
    'on_call_delete_confirm' => 'Delete this on-call?',
    'on_call_role' => 'On-call for',
    'on_call_section' => 'At the level of',
    'on_call_person' => 'Person',
    'on_call_start' => 'Start',
    'on_call_end' => 'End',
    'on_call_no_role' => 'No section role: create one in Organization ▸ Org chart.',
    'on_call_role_required' => 'The on-call type is required.',
    'on_call_person_required' => 'The on-call person is required.',
    'on_call_end_after' => 'The end must be after the start.',

    // On-call list (D2.4m)
    'on_call_item_label' => 'on-call',
    'on_call_col_start' => 'Start',
    'on_call_col_end' => 'End',
    'on_call_col_member' => 'Staff',
    'on_call_col_role' => 'Role',
];
