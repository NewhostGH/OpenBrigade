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
    | Absences
    |--------------------------------------------------------------------------
    */

    'title' => 'Absences',
    'page_title' => 'Absences',
    'breadcrumb' => 'Absences',
    'col_person' => 'Staff',
    'col_start' => 'Start',
    'col_type' => 'Type',
    'col_end' => 'End',
    'col_status' => 'Status',
    'col_comment' => 'Comment',
    'item_label' => 'absence',
    'state_pending' => 'Pending',
    'state_accepted' => 'Accepted',
    'state_rejected' => 'Rejected',
    'state_cancelled' => 'Cancelled',

    // View tabs
    'tab_section' => 'My section',
    'tab_mine' => 'My absences',
    'field_concerns' => 'Concerns',
    'field_decision' => 'Decision',
    'bulk_cancel' => 'Cancel selection',
    'bulk_cancel_confirm' => 'Cancel the checked absences? They stay in the history as “Cancelled”.',
    'bulk_cancel_done' => '{0} No absences cancelled (permissions).|{1} 1 absence cancelled.|[2,*] :count absences cancelled.',

    // Status tabs
    'status_pending' => 'Pending',
    'status_accepted' => 'Accepted',
    'status_all' => 'All',

    // Actions
    'declare_absence' => 'Declare an absence',
    'accept' => 'Accept',
    'reject' => 'Reject',
    'cancel_absence' => 'Cancel',
    'confirm_cancel' => 'Cancel this absence?',

    // Declaration form
    'field_person' => 'Person',
    'field_person_self' => 'Myself',
    'field_type' => 'Absence type',
    'type_needs_validation' => 'approval required',
    'field_scope' => 'Duration',
    'scope_full' => 'Full day(s)',
    'scope_morning' => 'Morning',
    'scope_afternoon' => 'Afternoon',
    'scope_hours' => 'Hours',
    'field_start' => 'Start date',
    'field_end' => 'End date',
    'field_hour_start' => 'Start time',
    'field_hour_end' => 'End time',
    'field_comment' => 'Comment',
    'error_circuit_volunteer' => 'Absences with an approval workflow are not available for this staff status.',

    // Statuses
    'status_rejected' => 'Rejected',

    // Messages
    'saved' => 'Absence saved.',
    'accepted' => 'Absence accepted.',
    'rejected' => 'Absence rejected.',
    'cancelled' => 'Absence cancelled.',

];
