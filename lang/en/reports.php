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

// Statistics ▸ Reports: report builder (#38, replaces eBrigade's export.php).

return [
    'title' => 'Reports',
    'intro' => 'Build your report like a query: choose the source, the fields to show, filters, grouping, and sorting. The query text at the bottom shows what is run.',
    'subject' => 'Subject',
    'section' => 'Section',
    'all_sections' => 'All my sections',
    'sub' => 'Include subsections',
    'scope' => 'Section of',
    'show' => 'Show',
    'print' => 'Print',
    'count' => 'Count',
    'total' => 'Total',
    'rows' => '{0} No rows|{1} 1 row|[2,*] :count rows',
    'truncated' => 'Only the first :max rows are shown and exported: refine the filters.',
    'empty' => 'No data for these criteria.',
    'any' => '— All —',
    'saved' => 'Saved reports',
    'saved_empty' => 'No saved reports.',
    'predefined' => 'ready to use',
    'shared_badge' => 'shared',
    'save' => 'Save this report',
    'save_as' => 'Save under a new name',
    'name' => 'Report name',
    'shared' => 'Share with people who have access to Reports',
    'saved_ok' => 'Report saved.',
    'deleted' => 'Report deleted.',
    'delete_confirm' => 'Delete the report “:name”?',
    'open' => 'Open',

    'count_rows' => 'Number of rows',
    'agg' => [
        'value' => 'Value', 'count' => 'Count', 'sum' => 'Sum', 'avg' => 'Average', 'min' => 'Minimum', 'max' => 'Maximum', 'distinct' => 'Distinct count',
    ],
    'agg_short' => [
        'count' => 'count', 'sum' => 'sum', 'avg' => 'average', 'min' => 'minimum', 'max' => 'maximum', 'distinct' => 'distinct',
    ],
    'op' => [
        'is' => 'is', 'not' => 'is not', 'contains' => 'contains', 'starts' => 'starts with', 'empty' => 'is empty', 'filled' => 'is not empty',
        'in' => 'is in the list', 'eq' => '=', 'ne' => '≠', 'gt' => '>', 'gte' => '≥', 'lt' => '<', 'lte' => '≤', 'between' => 'between',
        'last_days' => 'in the last days', 'this_month' => 'this month', 'this_year' => 'this year', 'yes' => 'is yes', 'no' => 'is no',
    ],
    'by' => ['day' => 'day', 'month' => 'month', 'year' => 'year'],
    'builder' => [
        'source' => 'Source', 'period' => 'Period', 'no_period' => 'Whole period', 'fields' => 'Fields', 'add_field' => 'Add a field', 'label' => 'Display name',
        'column' => 'Column', 'calc' => 'Calculation', 'filters' => 'Filters', 'add_filter' => 'Add a filter', 'operator' => 'Operator',
        'value' => 'Value', 'value_to' => 'and', 'days' => 'days', 'list_hint' => 'Comma-separated values',
        'or' => 'or', 'and' => 'and', 'or_hint' => 'This filter is an alternative to the previous filter',
        'group' => 'Group by', 'add_group' => 'Add a grouping', 'by' => 'By', 'by_none' => 'As is',
        'sort' => 'Sort', 'add_sort' => 'Add a sort', 'sort_by' => 'Sort by', 'asc' => 'Ascending', 'desc' => 'Descending',
        'limit' => 'Limit', 'panel' => 'Display', 'remove' => 'Remove', 'up' => 'Move up', 'down' => 'Move down',
        'query' => 'Query', 'query_hint' => 'Read-only: this is what is run. Edit the report with the fields above.',
        'copy' => 'Copy', 'copied' => 'Copied', 'chart' => 'Report chart', 'no_number' => 'Add a numeric field (count, sum…) to draw it.',
        'panels' => ['table' => 'Table', 'bars' => 'Bars', 'line' => 'Line', 'pie' => 'Pie', 'stat' => 'Number'],
    ],

    'drawers' => [
        'personnel' => 'Staff',
        'activites' => 'Activities',
        'logistique' => 'Logistics',
        'organisation' => 'Organization',
    ],
    'cabinet' => 'Report binder',
    'new_report' => 'New report',
    'desk_hint' => 'Open a drawer and choose a folder: a ready-to-use report, one of yours, or a new report.',
    'export' => 'Export report',
    'export_xls' => 'Export as XLS (Excel)',
    'export_csv' => 'Export as CSV',
    'export_pdf' => 'Export as PDF',
    'close_folder' => 'Put the folder away',
    'subjects' => [
        'membres' => 'Members',
        'participations' => 'Participations',
        'activites' => 'Activities',
        'statistiques' => 'Activity statistics',
        'consommations' => 'Consumables used',
        'competences' => 'Skills',
        'formations' => 'Training attended',
        'vehicules' => 'Vehicles',
        'materiel' => 'Equipment',
        'clients' => 'Customers',
        'sections' => 'Sections',
    ],
    'scopes' => [
        'personne' => 'the person', 'activite' => 'the activity', 'vehicule' => 'the vehicle', 'materiel' => 'the equipment',
        'client' => 'the customer', 'section' => 'the section',
    ],

    'col' => [
        'absent' => 'Absent', 'activity' => 'Activity', 'activity_type' => 'Activity type', 'address' => 'Address', 'age' => 'Age',
        'birthdate' => 'Date of birth', 'callsign' => 'Call sign', 'cancelled' => 'Canceled', 'category' => 'Category', 'city' => 'City',
        'client' => 'Customer', 'client_type' => 'Customer type', 'closed' => 'Closed', 'code' => 'Code', 'competence' => 'Skill',
        'competence_type' => 'Skill type', 'consumable' => 'Consumable', 'contact' => 'Contact', 'date' => 'Date', 'description' => 'Description', 'diploma' => 'Diploma no.',
        'duration' => 'Duration (h)', 'email' => 'Email', 'end' => 'End', 'equipment_type' => 'Equipment type', 'expiry' => 'Expiry',
        'expiry_year' => 'Expiry year', 'function' => 'Role', 'grade' => 'Rank', 'hours' => 'Hours', 'inspection' => 'Technical inspection',
        'insurance' => 'Insurance', 'joined' => 'Joining date', 'joined_year' => 'Joining year', 'km' => 'Kilometers', 'last_login' => 'Last login',
        'login' => 'Username', 'members' => 'Active members', 'model' => 'Model', 'month' => 'Month', 'name' => 'Name', 'name_section' => 'Name',
        'number' => 'No.', 'operational' => 'Operational', 'organiser' => 'Organizer', 'parent' => 'Parent section', 'participants' => 'Participants',
        'passed' => 'Passed', 'person' => 'Person', 'person_section' => 'Person’s section', 'phone' => 'Phone', 'place' => 'Location',
        'position' => 'Position', 'profession' => 'Occupation', 'quantity' => 'Quantity', 'registration' => 'License plate', 'required' => 'People required',
        'responsable' => 'Manager', 'section' => 'Section', 'serial' => 'Serial no.', 'service' => 'Service', 'sex' => 'Sex', 'siret' => 'SIRET',
        'start' => 'Start', 'statistic' => 'Statistic', 'status' => 'Status', 'storage' => 'Storage location', 'training_type' => 'Training type', 'vehicle_type' => 'Vehicle type',
        'value' => 'Value', 'vehicle_year' => 'Year', 'year' => 'Year', 'zip' => 'ZIP code',
    ],
    'filter' => [
        'absents' => 'Absentees', 'members' => 'Members', 'reinforcements' => 'Reinforcements', 'state' => 'Status', 'validity' => 'Validity',
    ],
    'value' => [
        'absents_only' => 'Absentees only', 'active' => 'Active', 'all' => 'All', 'cancelled' => 'Canceled', 'closed' => 'Closed',
        'expired' => 'Expired', 'expiring' => 'Expiring within 90 days', 'former' => 'Former', 'main_only' => 'Main activities only',
        'no' => 'no', 'not_cancelled' => 'Not canceled', 'valid' => 'Valid', 'without_absents' => 'Without absentees',
        'with_reinforcements' => 'With reinforcements', 'yes' => 'yes',
    ],
];
