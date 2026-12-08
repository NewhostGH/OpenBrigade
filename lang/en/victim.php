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
    'title' => 'Casualties',
    'open' => 'Casualties',
    'list_title' => 'Casualties: :event',
    'count' => '{0} No casualties|{1} 1 casualty|[2,*] :count casualties',
    'to_regulate_alert' => '{1} Including 1 casualty to be regulated by the doctor or the PC.|[2,*] Including :count casualties to be regulated by the doctor or the PC.',
    'scope' => 'Show',
    'scope_all' => 'All casualties',
    'scope_intervention' => 'On intervention',
    'scope_cav' => 'All reception centers',
    'closed_suffix' => ' (closed)',
    'in_progress' => 'In progress only',
    'to_regulate' => 'To regulate only',
    'add' => 'Add a casualty',
    'scan' => 'Scan a code',
    'col_number' => 'No.',
    'col_place' => 'Location',
    'col_in' => 'In',
    'col_out' => 'Out',
    'col_identity' => 'Identity',
    'col_age' => 'Age',
    'col_sex' => 'Sex',
    'col_country' => 'Nat.',
    'col_regulated' => 'Reg.',
    'on_intervention' => 'On intervention',
    'empty' => 'No casualties.',
    'cnil' => 'Enter only the necessary information. Unless the organization sets otherwise, only the initials of the last and first name are kept.',

    // Flags
    'flags' => [
        'VI_DETRESSE_VITALE' => 'Life-threatening distress', 'VI_DECEDE' => 'Deceased', 'VI_MALAISE' => 'Faint or unwell', 'VI_TRAUMATISME' => 'Trauma',
        'VI_SOINS' => 'Care provided', 'VI_MEDICALISE' => 'Medically assisted', 'VI_TRANSPORT' => 'Transported', 'VI_REPOS' => 'Put at rest',
        'VI_INFORMATION' => 'Person assisted', 'VI_IMPLIQUE' => 'Involved, unhurt', 'VI_REFUS' => 'Refused care',
        'VI_REPARTI' => 'Left by their own means', 'VI_VETEMENT' => 'Clothing or blanket', 'VI_ALIMENTATION' => 'Drink or food',
    ],
    'flags_short' => [
        'VI_DETRESSE_VITALE' => 'Distr.', 'VI_DECEDE' => 'DCD', 'VI_MALAISE' => 'Unwell', 'VI_TRAUMATISME' => 'Trau.', 'VI_SOINS' => 'Care',
        'VI_MEDICALISE' => 'Med.', 'VI_TRANSPORT' => 'Transp.', 'VI_REPOS' => 'Rest', 'VI_INFORMATION' => 'Assist.', 'VI_IMPLIQUE' => 'Invol.',
    ],

    // Sheet
    'sheet' => 'Record',
    'new' => 'New casualty',
    'title_victim' => 'Casualty V:num',
    'tab_pse' => 'First-aid assessment (PSE)',
    'tab_pssp' => 'PSSP assessment',
    'tab_documents' => 'Documents',
    'identity' => 'Identity',
    'last_name' => 'Last name',
    'first_name' => 'First name',
    'address' => 'Address',
    'birthdate' => 'Date of birth',
    'age' => 'Age',
    'sex' => 'Sex',
    'sex_m' => 'Male',
    'sex_f' => 'Female',
    'country' => 'Nationality',
    'number' => 'Number',
    'identification' => 'Identification (code)',
    'location' => 'Care location',
    'location_intervention' => 'Intervention',
    'location_cav' => 'Reception center',
    'none' => 'None',
    'in' => 'In',
    'out' => 'Out',
    'regulated' => 'Regulated by the doctor or the PC',
    'reason' => 'Reason for admission',
    'state' => 'Condition and care',
    'transport' => 'Transport',
    'carrier' => 'Evacuated by',
    'destination' => 'Destination',
    'hospital_time' => 'Arrival time',
    'comment' => 'Comment',
    'saved' => 'Casualty saved.',
    'deleted' => 'Casualty deleted.',
    'delete_confirm' => 'Delete casualty V:num and their assessment?',
    'assessment_saved' => 'Assessment saved.',
    'assessment_hint' => 'Transport, evacuation, destination, and arrival time are copied to the record.',
    'choose' => '--- Choose ---',
    'yes' => 'Yes',
    'no' => 'No',
    'save_first' => 'Save the record first to enter the assessment.',
    'identification_taken' => 'A casualty is already registered with this identification number.',

    // Centers
    'cavs' => 'Casualty reception centers',
    'cav_new' => 'New reception center',
    'cav_edit' => 'Reception center',
    'cav_col_name' => 'Center',
    'cav_col_victims' => 'Casualties',
    'intervention_col_title' => 'Intervention',
    'intervention_col_start' => 'Start',
    'cav_default' => 'Center no. :num',
    'cav_name' => 'Name',
    'cav_address' => 'Address',
    'cav_comment' => 'Comment',
    'cav_responsable' => 'Manager',
    'cav_open' => 'Open',
    'cav_saved' => 'Reception center saved.',
    'cav_deleted' => 'Reception center deleted.',
    'cav_delete_confirm' => 'Delete the center “:name” and its casualties?',
    'cav_victims' => '{0} no casualties|{1} 1 casualty|[2,*] :count casualties',
    'cav_closed' => 'closed',

    // Interventions
    'interventions' => 'Interventions',
    'intervention' => 'Intervention',
    'intervention_new' => 'New intervention',
    'intervention_title' => 'Title',
    'intervention_start' => 'Start',
    'intervention_on_site' => 'On site at',
    'intervention_end' => 'End',
    'intervention_address' => 'Address',
    'intervention_origin' => 'Call origin',
    'intervention_recipient' => 'Recipient',
    'intervention_comment' => 'Report',
    'intervention_responsable' => 'Manager',
    'intervention_important' => 'Important',
    'intervention_print' => 'Print on the report',
    'intervention_teams' => 'Teams assigned',
    'intervention_saved' => 'Intervention saved.',
    'intervention_deleted' => 'Intervention deleted.',
    'intervention_delete_confirm' => 'Delete the intervention and its casualties?',
    'intervention_victims' => 'Intervention casualties',
    'no_teams' => 'No teams on this activity.',

    // Scan
    'scan_title' => 'Scan a casualty code',
    'scan_help' => 'Hold the code (wristband, record) up to the camera, or enter it.',
    'scan_unsupported' => 'This browser cannot read codes: enter it instead.',
    'scan_go' => 'Continue',
];
