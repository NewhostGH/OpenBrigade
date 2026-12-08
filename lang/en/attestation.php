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

// Certificates (#32, legacy pdf_attestation_formation.php / pdf_attestation_fiscale.php).

return [
    'button_event' => 'Certificates (PDF)',
    'button_event_hint' => 'One page per attending participant (trainers excluded).',
    'button_one' => 'Certificate (PDF)',
    'button_fiscal' => 'Tax certificate :year',
    'button_fiscal_hint' => 'Certificate of dues paid in :year, for the tax deduction.',

    'undersigned' => 'I, the undersigned, :signatory, certify that:',
    'born' => 'born on :date:place',
    'born_place' => ' in :place',
    'on' => 'on :date',
    'from_to' => 'from :from to :to',
    'done_at' => 'Done at :city, on :date',

    'title_training' => 'TRAINING CERTIFICATE',
    'title_initiation' => 'CERTIFICATE OF PARTICIPATION',
    'title_continuing' => 'CONTINUING TRAINING CERTIFICATE :year',
    'training_passed' => 'completed the training “:training” :period at :place',
    'training_followed' => 'attended the training “:training” :period at :place',
    'diploma' => 'and obtained diploma no. :number',
    'initiation' => 'took part in the introductory session “:training” :period at :place.',
    'continuing' => 'took part in the continuing training “:training” :period at :place, and thus meets the obligation to maintain skills.',

    'title_fiscal' => 'CERTIFICATE',
    'fiscal_subtitle' => 'for the :year income tax deduction (article 8 of law no. 88-1149 of 23 December 1988)',
    'fiscal_intro' => ':organisation certifies that:',
    'fiscal_amount' => 'paid dues for the year :year, for an amount of €:amount.',
    'fiscal_blocked' => 'The :year certificate is not available: some dues remain to be settled. Contact the treasury.',

    'button_membership' => 'Membership receipt',
    'button_membership_hint' => 'Receipt certifying membership, on the section letterhead.',
    'button_invoice' => 'Dues invoice (PDF)',
    'title_membership' => 'MEMBERSHIP RECEIPT',
    'membership_since' => 'has been a member of our association since :date.',
    'membership_current' => 'is a member of our association.',
    'membership_former' => 'was a member of our association from :from to :to.',
    'membership_former_undated' => 'was a member of our association.',
    'title_invoice' => 'DUES INVOICE',
    'invoice_intro' => ':section, dues invoice issued for:',
    'invoice_line' => 'Dues :period :year',
    'invoice_words' => 'Closed at the sum of :words.',
    'invoice_payment' => 'Payment method: :payment',
    'words_euros' => ':n euro|:n euros',
    'words_cents' => 'and :n cent|and :n cents',

    'reference' => 'Ref. :year / :code – :n',
    'reference_record' => 'Training ref. :id',
    'reference_fiscal' => 'Tax ref. :year / :id',
    'reference_membership' => 'Membership ref. :id',
    'reference_invoice' => 'Dues invoice :year / :id',
];
