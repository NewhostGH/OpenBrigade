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
    | Dues
    |--------------------------------------------------------------------------
    */

    // Tabs
    'tab_dues' => 'Dues',

    // Titles / breadcrumb
    'title_dues' => 'Dues',

    // Filters
    'all_modes' => 'All methods',
    'show_all' => 'Show all',
    'not_paid' => 'Not paid yet',
    'paid_recorded' => 'Payment recorded',
    'all_sections' => 'All sections',
    'filter' => 'Filter',
    'period_label' => 'Period',
    'year_label' => 'Year',
    'mode_label' => 'Payment method',
    'active_only' => 'Active members',
    'with_archived' => 'Include archived',

    // Toggles
    'archived' => 'Archived',
    'subsections' => 'Subsections',

    // Stats / badges
    'paid_count' => ':count paid',
    'pending_count' => ':count pending',
    'total_collected' => 'Total collected:',

    // Table headers: dues index
    'col_name' => 'Last name First name',
    'col_status' => 'Status',
    'col_section' => 'Section',
    'col_entry' => 'Joined',
    'col_exit' => 'Left',
    'col_paid' => 'Paid',
    'col_amount' => 'Amount',
    'col_date_paid' => 'Date paid',
    'col_comment' => 'Comment',
    'comment_placeholder' => 'Comment…',

    // Footer actions
    'mark_paid' => 'Mark as paid',
    'debit_record' => 'Record direct debits',
    'debit_save' => 'Save',
    'debit_date' => 'Debit date',
    'debit_none' => 'No direct debit dues to record for this period.',
    'debit_done' => '{1} 1 direct debit recorded (:total, including :regul for adjustment).|[2,*] :count direct debits recorded (:total, including :regul for adjustment).',
    'debit_comment' => ':months months €:amount',
    'debit_comment_regul' => ' and adjustment of €:amount',
    'saving' => 'Saving…',
    'saved' => 'Saved',
    'save_failed' => 'Save failed',
    'bulk_clear' => 'Clear payment for the period',
    'bulk_clear_confirm' => 'Clear the payment for this period for the selected members?',
    'bulk_clear_done' => '{0} No payments cleared.|{1} 1 payment cleared.|[2,*] :count payments cleared.',

    // Empty state
    'empty_dues' => 'No members found for these criteria.',

    // Total labels
    'total_label_member' => 'member',

    // Export
    'export_excel' => 'Export to Excel',

    // SEPA file (direct debits and transfers)
    'sepa_button' => 'SEPA file',
    'sepa_title' => 'SEPA bank files',
    'sepa_intro' => 'Generate the file to upload to your bank’s portal: direct debits for dues recorded with the “direct debit” method, and transfers for refunds recorded with the “transfer” method, for the chosen period.',
    'sepa_period' => 'Period',
    'sepa_year' => 'Year',
    'sepa_debit_title' => 'Direct debits (SEPA pain.008)',
    'sepa_transfer_title' => 'Refunds by transfer (SEPA pain.001)',
    'sepa_debit_help' => 'Dues of the period whose payment method is “direct debit”. Each member’s account is the one on their record, “Bank details” card.',
    'sepa_transfer_help' => 'Refunds of the period whose payment method is “transfer”.',
    'sepa_count' => ':count operation(s)',
    'sepa_excluded' => ':count operation(s) not included:',
    'sepa_reason_no_iban' => 'no IBAN on the record',
    'sepa_reason_invalid_iban' => 'invalid IBAN',
    'sepa_reason_no_amount' => 'zero amount',
    'sepa_empty' => 'No operations for this period.',
    'sepa_col_iban' => 'IBAN',
    'sepa_col_amount' => 'Amount',
    'sepa_account_credit' => 'Account to credit',
    'sepa_account_debit' => 'Account to debit',
    'sepa_date_debit' => 'Debit date',
    'sepa_date_transfer' => 'Execution date',
    'sepa_download' => 'Download',
    'sepa_missing_settings' => 'Enter the creditor name and the SEPA creditor identifier (ICS) in the settings, Organization tab.',
    'sepa_open_settings' => 'Open settings',
    'sepa_bank_feature_off' => 'The “Bank account” feature is disabled: member IBANs cannot be entered on their record.',
    'sepa_no_account' => 'No section has a bank account. Enter the section IBAN in Organization, section record, Dues tab.',
    'sepa_not_ready' => 'The file cannot be generated: SEPA settings or bank account missing.',
    'sepa_nothing' => 'No operations to include for this period.',
    'sepa_refund_label' => 'Dues refund',
];
