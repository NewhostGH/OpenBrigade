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
    | Duty replacements
    |--------------------------------------------------------------------------
    */

    'title' => 'Duty replacements',
    'title_singular' => 'replacement',
    'breadcrumb' => 'Duty replacements',

    // Tabs
    'tab_mine' => 'My replacements',
    'tab_section' => 'My section',
    'field_concerns' => 'Concerns',
    'field_decision' => 'Decision',

    // Actions
    'request' => 'Request a replacement',

    // Request, follow, decide (#120)
    'new' => 'Request a replacement',
    'detail' => 'Replacement request',
    'col_status' => 'Status',
    'col_activity' => 'Activity',
    'col_date' => 'Date',
    'col_replaced' => 'Replaced',
    'col_substitute' => 'Replacement',
    'col_requested' => 'Requested on',
    'item_label' => 'replacement',
    'status_approved' => 'Approved',
    'status_rejected' => 'Rejected',
    'status_accepted' => 'Accepted',
    'status_pending' => 'Pending',
    'button' => 'Replacement',
    'activity' => 'Activity',
    'choose_activity' => 'Choose the activity',
    'choose_activity_hint' => 'Your upcoming activities, and those you manage.',
    'no_activity' => 'No upcoming activities.',
    'replaced' => 'Person to replace',
    'substitute' => 'Proposed replacement',
    'substitute_none' => 'No replacement yet',
    'substitute_hint' => 'Members of the organizing section who are not already taking part in this period.',
    'period' => 'Period',
    'period_whole' => 'Whole activity',
    'approve_now' => 'Approve right away (you manage this activity)',
    'submit' => 'Send request',
    'slip_kicker' => 'Replacement form',
    'slip_date' => 'Date',
    'no_candidate' => 'Nobody is available for now: send the request without a replacement.',
    'requested_ok' => 'Replacement request sent.',
    'approved_ok' => 'Replacement approved: the replacement is registered instead.',
    'deleted' => 'Replacement request deleted.',
    'not_participant' => 'This person is not taking part in the activity.',
    'substitute_required' => 'Choose a replacement to approve.',
    'requested_by' => 'Requested on :date by :name',
    'accepted_by' => 'Accepted on :date by :name',
    'approved_by' => 'Approved on :date by :name',
    'rejected_by' => 'Rejected on :date by :name',
    'comment_replaced' => 'Replaced by :name',
    'comment_substitute' => 'Replaces :name',
    'status' => [
        'requested' => 'requested',
        'pending' => 'Pending',
        'accepted' => 'Accepted by the replacement',
        'refused' => 'declined by the replacement',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],
    'action' => [
        'update' => 'Save',
        'accept' => 'I agree to replace',
        'refuse' => 'I can’t',
        'approve' => 'Approve',
        'reject' => 'Reject the request',
        'delete' => 'Delete',
    ],
    'confirm' => [
        'approve' => 'Approve this replacement? The replacement is registered instead of the person replaced.',
        'reject' => 'Reject this replacement request?',
        'refuse' => 'Decline this replacement?',
        'delete' => 'Delete this request?',
    ],
    'done' => [
        'update' => 'Request updated.',
        'accept' => 'You accepted this replacement.',
        'refuse' => 'You declined this replacement.',
        'approve' => 'Replacement approved: the replacement is registered instead.',
        'reject' => 'Request rejected.',
    ],
];
