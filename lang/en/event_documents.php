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
    'menu' => 'Documents',
    'reference' => 'Activity no. :code, printed on :date',
    'info_dates' => 'Dates:',
    'info_place' => 'Location:',
    'info_chief' => 'Lead:',
    'info_trainers' => 'Trainers:',
    'col_name' => 'Name',
    'col_born' => 'Born on',

    'attendance' => [
        'label' => 'Attendance sheet (PDF)',
        'file' => 'fiche-presence',
        'title' => 'ATTENDANCE SHEET',
        'signature' => 'Signature',
    ],
    'callup' => [
        'label' => 'Individual summons (PDF)',
        'label_own' => 'My summons (PDF)',
        'file' => 'convocation',
        'title' => 'SUMMONS',
        'body' => 'You are summoned to the activity “:activity”, taking place :dates, at the following address: :place.',
        'contact' => 'Activity lead: :name :phone',
        'closing' => 'If you cannot attend, notify the activity lead as soon as possible.',
    ],
    'trainees' => [
        'label' => 'Trainee list (PDF)',
        'file' => 'liste-stagiaires',
        'title' => 'TRAINEE LIST',
        'birthplace' => 'Place of birth',
        'section' => 'Section',
    ],
    'callup-group' => [
        'label' => 'Group summons (PDF)',
        'file' => 'convocation-collective',
        'title' => 'GROUP SUMMONS',
        'body' => 'The following people are summoned to the activity above.',
        'phone' => 'Phone',
        'function' => 'Role',
    ],
    'mission-order' => [
        'label' => 'Mission orders (PDF)',
        'label_own' => 'My mission order (PDF)',
        'file' => 'ordre-mission',
        'title' => 'MISSION ORDER',
        'intro' => 'I, the undersigned, :signatory, order the following mission for:',
        'body' => 'to take part in the activity “:activity”, :dates, :place.',
    ],
    'minutes' => [
        'label' => 'Training minutes (PDF)',
        'file' => 'proces-verbal',
        'title' => 'TRAINING MINUTES',
        'result' => 'Result',
        'diploma' => 'Diploma no.',
        'admitted' => 'Passed',
        'failed' => 'Failed',
        'counts' => ':trainees trainees, :admitted passed, :failed failed.',
    ],
    'evaluation' => [
        'label' => 'Training evaluation form (PDF)',
        'file' => 'fiche-evaluation',
        'title' => 'TRAINING EVALUATION FORM',
        'criterion' => 'Criterion',
        'levels' => ['Very satisfied', 'Satisfied', 'Slightly satisfied', 'Not satisfied'],
        'criteria' => [
            'Relevance of the teaching methods',
            'Conditions of use and quality of the teaching tools',
            'Level of knowledge acquired',
            'Level of logistics',
            'Interest of the content',
            'Quality of the trainers',
            'Clarity of the objectives',
            'Quality of the organization',
        ],
        'strengths' => 'Strengths:',
        'improvements' => 'Areas for improvement:',
    ],
    'consumables' => [
        'label' => 'Consumables used (PDF)',
        'file' => 'consommables-utilises',
        'title' => 'CONSUMABLES USED',
        'body' => 'Below is the list of consumables used during the activity above.',
        'date' => 'Date',
        'item' => 'Consumable',
        'quantity' => 'Quantity',
        'total' => 'Total',
    ],
    'request' => [
        'label' => 'Resource request (PDF)',
        'file' => 'demande-moyens',
        'title' => 'STAFF AND RESOURCE REQUEST',
        'body' => 'For the activity above, we request the staff and equipment detailed below.',
        'means' => 'Resource',
        'number' => 'Number',
        'people' => 'People',
        'vehicle' => 'Vehicles :type',
    ],
];
