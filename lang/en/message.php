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
    | Bulletin board (Messages)
    |--------------------------------------------------------------------------
    */

    'title' => 'Messages',
    'page_title' => 'Bulletin board',
    'breadcrumb' => 'Bulletin board',

    // Category tabs
    'tab_consigne' => 'Instructions',
    'tab_amicale' => 'News',
    'tab_all' => 'All',

    // Actions
    'new_message' => 'New message',

    // Empty states / fallback
    'empty' => 'No messages.',
    'no_subject' => '(no subject)',

    // ── Writing (legacy message.php) ────────────────────────────────────────
    'board_new_consigne' => 'New instruction',
    'board_new_amicale' => 'New news item',
    'board_edit' => 'Edit message',
    'board_kind' => 'Category',
    'board_kind_consigne' => 'Instruction',
    'board_kind_amicale' => 'News',
    'board_section' => 'Section (and subsections)',
    'board_title' => 'Title',
    'board_text' => 'Text',
    'board_duration' => 'Display for',
    'board_duration_days' => 'days (0 = no limit)',
    'board_type' => 'Type',
    'board_file' => 'Attachment',
    'board_file_current' => 'Current attachment: :name',
    'board_file_remove' => 'Remove the attachment',
    'board_notify' => 'Notify the members concerned by email',
    'board_notify_hint' => 'Sent to members with the “Message notifications” permission in the section and its subsections.',
    'board_saved' => 'Message saved.',
    'board_deleted' => 'Message deleted.',
    'board_delete_confirm' => 'Delete the message “:title”?',
    'board_expired' => 'Expired',
    'board_urgent' => 'Urgent',
    'board_show_expired' => 'Expired messages',
    'board_until' => 'until :date',
    'board_attachment' => 'Attachment',
    'board_no_section' => 'You cannot write this type of message in any section.',

    // ── Write a message (legacy mail_create.php) ───────────────────────────
    'compose_chapter_to' => 'Recipients and channel',
    'compose_chapter_content' => 'Writing',
    'compose_tags' => 'Tags',
    'alert_kicker' => 'Emergency broadcast',
    'compose_title' => 'Write a message',
    'compose_recipients' => 'Recipients',
    'compose_search' => 'Type the first letters of a name…',
    'compose_no_result' => 'No member found.',
    'compose_no_email' => 'no email',
    'compose_no_phone' => 'no mobile',
    'compose_count' => '{0} No recipients|{1} 1 recipient|[2,*] :count recipients',
    'compose_clear' => 'Remove all',
    'compose_mode' => 'Send by',
    'compose_mode_mail' => 'Email',
    'compose_mode_sms' => 'SMS',
    'compose_subject' => 'Subject',
    'compose_body' => 'Message',
    'compose_sms_text' => 'SMS text',
    'compose_sms_chars' => 'characters',
    'compose_sms_cost' => 'Sending SMS has a cost.',
    'compose_send' => 'Send',
    'compose_signature' => 'Sent by :name.',
    'compose_mail_disabled' => 'Sending emails is disabled in Administration ▸ Notifications.',
    'compose_limits' => 'At most :mail recipients by email and :sms by SMS.',
    'compose_confirm_mail' => 'You are about to send an email to :count people. Continue?',
    'compose_confirm_sms' => 'You are about to send an SMS to :count people. Sending SMS has a cost. Continue?',
    'compose_too_many' => 'Too many recipients: :max at most.',
    'compose_empty' => 'Add at least one recipient.',
    'compose_mail_sent' => '{0} No email sent.|{1} Email sent to 1 person.|[2,*] Email sent to :count people.',
    'compose_sms_sent' => '{0} No SMS sent.|{1} SMS sent to 1 person.|[2,*] SMS sent to :count people.',
    'compose_skipped' => '{1} 1 recipient without contact details was skipped.|[2,*] :count recipients without contact details were skipped.',
    'compose_write_participants' => 'Write to participants',
    'compose_write_member' => 'Send a message',

    // ── Alert (legacy alerte_create.php) ───────────────────────────────────
    'alert_title' => 'Alert',
    'alert_hint' => 'Sends a message to all members of a section and its subsections, with no limit on the number.',
    'alert_section' => 'Section (and subsections)',
    'alert_competence' => 'Skill',
    'alert_competence_all' => 'All',
    'alert_competence_hint' => 'Only skills that have not expired are taken into account.',
    'alert_date' => 'Available on',
    'alert_date_all' => 'Available or not',
    'alert_count' => '{0} No recipients|{1} 1 recipient|[2,*] :count recipients',
    'alert_nobody' => 'No member matches these criteria.',
];
