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

// Expense reports (#34, legacy note_frais_edit.php / note_frais_save.php).

return [
    'title' => 'Expense reports',
    'note' => 'Expense report',
    'new' => 'New expense report',
    'for' => 'for :name',
    'item_label' => 'expense report',
    'empty' => 'No expense reports.',
    'all_statuses' => 'All statuses',
    'col_number' => 'Number',
    'col_date' => 'Created on',
    'col_person' => 'Payee',
    'col_section' => 'Section',
    'col_status' => 'Status',
    'col_amount' => 'Amount',
    'donation' => 'donation',

    'status' => [
        'CRE' => 'In progress',
        'ATTV' => 'Awaiting approval',
        'VAL' => 'Approved once',
        'VAL1' => 'Approved once',
        'VAL2' => 'Approved',
        'REMB' => 'Reimbursed',
        'REJ' => 'Rejected',
        'ANN' => 'Canceled',
    ],

    'field_motif' => 'Reason',
    'field_event' => 'Related activity',
    'field_event_none' => 'None',
    'field_comment' => 'Comment',
    'field_don' => 'I waive reimbursement (donation to the association)',
    'field_don_hint' => 'Waived expenses may qualify for a tax reduction; the report goes straight to “Reimbursed” once approved.',
    'field_frais_dep' => 'Travel expenses',
    'field_justif' => 'Receipts received',
    'field_verified' => 'Receipts verified',

    'lines' => 'Expenses',
    'col_line_date' => 'Date',
    'col_line_type' => 'Type',
    'col_line_qty' => 'Quantity',
    'col_line_amount' => 'Amount (€)',
    'col_line_place' => 'Location',
    'col_line_description' => 'Description',
    'add_line' => 'Add an expense',
    'remove_line' => 'Remove expense',
    'total' => 'Total',

    'save' => 'Save',
    'save_submit' => 'Save and submit',
    'saved' => 'Expense report saved.',
    'deleted' => 'Expense report deleted.',
    'delete' => 'Delete',
    'delete_confirm' => 'Delete this expense report and its receipts?',
    'status_now' => 'The expense report is now: :status.',

    'action' => [
        'submit' => 'Submit for approval',
        'validate' => 'Approve',
        'validate1' => 'Approve',
        'validate_second' => 'Second approval',
        'reimburse' => 'Mark as reimbursed',
        'reject' => 'Reject',
        'cancel' => 'Cancel report',
    ],
    'action_confirm' => [
        'submit' => 'Submit this expense report? It can no longer be edited.',
        'validate' => 'Approve this expense report?',
        'validate1' => 'Approve this expense report?',
        'validate_second' => 'Give the second approval to this expense report?',
        'reimburse' => 'Confirm reimbursement of this expense report?',
        'cancel' => 'Cancel this expense report?',
    ],
    'reject_reason' => 'Rejection reason',
    'reject_prefix' => 'Rejected: :reason',
    'history' => 'History',
    'history_created' => 'Created on :date',
    'history_validated' => 'Approved on :date',
    'history_validated2' => 'Second approval on :date',
    'history_reimbursed' => 'Reimbursed on :date',

    'receipts' => 'Receipts',
    'receipts_empty' => 'No receipts.',
    'receipt_add' => 'Add a receipt',
    'receipt_hint' => 'PDF or photo, 10 MB maximum.',
    'receipt_added' => 'Receipt added.',
    'receipt_deleted' => 'Receipt deleted.',
    'receipt_delete_confirm' => 'Delete this receipt?',

    // Administration ▸ Settings ▸ Expense types
    'types' => [
        'title' => 'Expense types',
        'tile_desc' => 'Meals, tolls, mileage allowances…',
        'new_title' => 'New expense type',
        'list_title' => 'Expense types (:count)',
        'hint' => 'With a unit price (for example €0.32 per km), the line amount is calculated from the quantity entered. Without a unit price, the member enters the amount.',
        'col_code' => 'Code',
        'col_description' => 'Label',
        'col_category' => 'Category',
        'col_price' => 'Unit price (€)',
        'col_unit' => 'Unit',
        'col_usage' => 'Lines',
        'ph_unit' => 'km',
        'empty' => 'No expense types.',
        'created' => 'Expense type created.',
        'updated' => 'Expense type updated.',
        'deleted' => 'Expense type deleted.',
        'in_use' => 'This type is used by :count expense report line(s) and cannot be deleted.',
        'delete_confirm' => 'Delete the expense type “:name”?',
    ],

    // Reports (legacy 1note_* / 1notN_*) and PDF
    'yes' => 'yes',
    'filter_from' => 'Created from',
    'filter_to' => 'to',
    'filter_section' => 'Section',
    'filter_all_sections' => 'All sections',
    'filter_national' => 'National reports only',
    'filter_show' => 'Show',
    'reports_link' => 'Reports',
    'count' => '{0} No reports|{1} 1 report|[2,*] :count reports',
    'export' => [
        'number' => 'Number',
        'person' => 'Payee',
        'section' => 'Section',
        'amount' => 'Amount (€)',
        'status' => 'Status',
        'created' => 'Created on',
        'changed' => 'Edited on',
        'validated' => 'Approved on',
        'validated2' => 'Second approval on',
        'reimbursed' => 'Reimbursed on',
        'by' => 'By',
        'level' => 'Report type',
        'national' => 'National',
        'departmental' => 'Departmental',
        'donation' => 'Donation',
        'donated' => 'Donation to the association',
        'frais_dep' => 'Paid by the section',
        'receipts' => 'Receipts received',
        'motif' => 'Reason',
    ],
    'pdf' => [
        'download' => 'PDF',
        'event' => 'Activity',
        'beneficiary' => 'Payee',
        'paid_by_section' => ':section (expenses for :name)',
        'address' => 'Address',
        'phone' => 'Phone',
        'comment' => 'Comment',
        'created' => 'Creation',
        'validated' => 'Approval',
        'validated2' => 'Second approval',
        'validated_treasurer' => 'Treasurer approval',
        'validated_president' => 'President approval',
        'reimbursed' => 'Reimbursement',
        'step_by' => 'On :date by :name',
        'signature' => 'Signature',
    ],
];
