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

// Full field names shown in “Search criteria” and “Columns” (UI plan D2.6):
// list key => field key => name. The table headers keep their short labels; a field
// missing here falls back to its header label.
return [
    'vehicle' => [
        'type' => 'Vehicle type',
        'indicatif' => 'Call sign',
        'immat' => 'License plate',
        'section' => 'Section',
        'modele' => 'Make and model',
        'annee' => 'Year in service',
        'statut' => 'Operational status',
        'assurance' => 'Insurance expiry',
        'ct' => 'Technical inspection due date',
        'revision' => 'Next service',
        'titre' => 'Access pass expiry',
        'neige' => 'Snow equipment',
        'clim' => 'Air conditioning',
        'pa' => 'Public address (PA)',
        'att' => 'Hitch',
    ],
    'equipment' => [
        'type' => 'Equipment type',
        'modele' => 'Make and model',
        'section' => 'Section',
        'serie' => 'Serial number',
        'inventaire' => 'Inventory number',
        'lieu' => 'Storage location',
        'statut' => 'Position',
        'annee' => 'Year',
        'revision' => 'Next service or expiry',
        'qte' => 'Quantity',
    ],
    'consumable' => [
        'type' => 'Consumable type',
        'description' => 'Description',
        'section' => 'Section',
        'qte_min' => 'Quantity in stock',
        'minimum' => 'Minimum stock',
        'lieu' => 'Storage location',
        'peremption' => 'Expiry date',
        'statut' => 'Stock status',
        'alerte' => 'On alert (expires within 90 days or low stock)',
    ],
    'personnel' => [
        'photo' => 'Photo',
        'grade' => 'Rank',
        'name' => 'Last name',
        'prenom' => 'First name',
        'birthdate' => 'Date of birth',
        'phone' => 'Main phone',
        'code' => 'Member ID',
        'section' => 'Main section',
        'entree' => 'Joining date',
        'statut' => 'Status',
        'etat' => 'Position',
        'email' => 'Email address',
        'phone2' => 'Secondary phone',
        'city' => 'City',
        'zip' => 'ZIP code',
        'profession' => 'Occupation',
        'sexe' => 'Sex',
        'fin' => 'End date',
        'licence' => 'Driver’s license',
        'licenceExpiry' => 'License expiry',
    ],
    'qualification' => [
        'personnel' => 'Member name',
        'type' => 'Skill',
        'valeur' => 'Level',
        'expiration' => 'Expiry date',
        'statut' => 'Validity',
    ],
    'event' => [
        'icon' => 'Type icon',
        'activite' => 'Activity title',
        'type' => 'Activity type',
        'lieu' => 'Location',
        'date' => 'Date',
        'section' => 'Organizing section',
        'statut' => 'Status',
        'code' => 'Activity number',
        'periode' => 'Period',
    ],
    'replacement' => [
        'activite' => 'Activity',
        'date' => 'Activity date',
        'remplace' => 'Name of the person replaced',
        'remplacant' => 'Name of the replacement',
        'demande' => 'Request date',
        'statut' => 'Request status',
        'concerne' => 'Concerns',
        'decision' => 'Decision',
    ],
    'unavailability' => [
        'personnel' => 'Member name',
        'type' => 'Absence type',
        'debut' => 'Start date',
        'fin' => 'End date',
        'statut' => 'Status',
        'commentaire' => 'Comment',
        'concerne' => 'Concerns',
        'decision' => 'Decision',
    ],
    'company' => [
        'nom' => 'Customer name',
        'type' => 'Customer type',
        'contact' => 'Contact name',
        'ville' => 'City',
        'cp' => 'ZIP code',
        'telephone' => 'Phone',
        'email' => 'Email address',
    ],
    'document' => [
        'name' => 'File name',
        'type' => 'Document type',
        'created_by' => 'Name of the uploader',
        'date' => 'Upload date',
    ],
    'document_type' => [
        'code' => 'Code',
        'libelle' => 'Label',
        'security' => 'Visible to',
        'syndicate' => 'Union only',
    ],
    'dues' => [
        'name' => 'Name',
        'statut' => 'Status',
        'section' => 'Section',
        'entree' => 'Joining date',
        'fin' => 'Leaving date',
        'mode' => 'Payment method',
        'paye' => 'Dues paid',
        'archive' => 'Archived or suspended member',
    ],
    'on_call' => [
        'debut' => 'On-call start',
        'fin' => 'On-call end',
        'personnel' => 'Member name',
        'role' => 'Role',
    ],
    'sms_history' => [
        'name' => 'Recipient name',
        'section' => 'Recipient section',
        'date' => 'Send date',
        'nb' => 'Number of SMS',
        'account' => 'SMS account (section)',
        'text' => 'Message text',
    ],
    'monitoring_log' => [
        'date' => 'Date',
        'canal' => 'Channel',
        'level' => 'Level',
        'message' => 'Message',
        'url' => 'Address (URL)',
        'user' => 'User',
        'details' => 'Context',
    ],
];
