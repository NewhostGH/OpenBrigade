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
    | Navigation strings (sidebar and top bar)
    |--------------------------------------------------------------------------
    */

    // Sidebar
    'home' => 'Home',
    'search_placeholder' => 'Search…',
    'search_aria' => 'Search the menu',
    'search_clear' => 'Clear search',
    'pin' => 'Pin to the bar',
    'unpin' => 'Remove from shortcuts',
    'pin_aria' => 'Pin',
    'unpin_aria' => 'Unpin',
    'collapse_menu' => 'Collapse menu',
    'expand_menu' => 'Expand menu',
    'main_menu' => 'Main menu',
    'menu' => 'Menu',
    'close_menu' => 'Close menu',
    'search_empty' => 'No results',

    // Top bar
    'shortcuts_hint' => 'Pin shortcuts from the side menu',
    'shortcuts_aria' => 'Pinned shortcuts',
    'more' => 'More',
    'context_aria' => 'Active section and role',
    'section_search' => 'Search a section…',
    'all_my_sections_sub' => 'Consolidated view',
    'act_as' => 'Act as',
    'all_my_roles_sub' => 'Combined permissions',
    'active_section' => 'Active section',
    'all_my_sections' => 'All',
    'no_section_assigned' => 'No section assigned',
    'section_badge_org' => 'organization',
    'section_badge_site' => 'site',
    'active_role' => 'Active role',
    'all_my_roles' => 'All',
    'role_inherited' => 'inherited',
    'quick_add' => 'Quick add',
    'add_personnel' => 'Staff',
    'add_event' => 'Activity',
    'add_vehicle' => 'Vehicle',
    'add_equipment' => 'Equipment',
    'add_consumable' => 'Consumable',
    'help' => 'About',

    // User menu
    'my_account' => 'My account',
    'my_profile' => 'My profile',
    'my_section' => 'My section',
    'my_preferences' => 'My preferences',
    'logout' => 'Sign out',
    'windows_dock' => 'Minimized windows',
    'windows_full' => 'Four windows at most: close one first.',
    'window_reopen' => 'Reopen window',
    'window_reduce' => 'Minimize',
    'window_main' => 'Open as main page',
    'window_close' => 'Close',
    'window_detach' => 'Open this page in a window',
    'window_open' => 'Open in a window',

    // Default fallback for context labels
    'section_fallback' => 'Section',
    'role_fallback' => 'Role',

    // Menu (config/navigation.php); the words that depend on the organisation come from vocab().
    'groups' => [
        'dashboard' => 'Dashboard',
        'planning' => 'My schedule',
        'operations' => 'Operations',
        'communication' => 'Communication',
        'documents' => 'Documents',
        'clients' => 'Customers',
        'organisation' => 'Organization',
        'statistics' => 'Statistics',
        'admin' => 'Administration',
    ],
    'items' => [
        'calendar' => 'Calendar',
        'availability' => 'Availability',
        'absences' => 'Absences',
        'rest' => 'Rest',
        'timesheet' => 'Timesheets',
        'replacements' => 'Replacements',
        'activity_map' => 'Activity map',
        'directory' => 'Directory',
        'photo_directory' => 'Photo directory',
        'skills' => 'Skills',
        'dues' => 'Dues',
        'expenses' => 'Expense reports',
        'geolocation' => 'Geolocation',
        'equipment' => 'Equipment',
        'consumables' => 'Consumables',
        'message' => 'Message',
        'alert' => 'Alert',
        'chat' => 'Chat',
        'news' => 'News',
        'sms_history' => 'SMS history',
        'library' => 'Library',
        'photos' => 'Photo album',
        'clients' => 'Customers',
        'billable' => 'Billable items',
        'org_chart' => 'Org chart',
        'map' => 'Mapping',
        'stats_dashboard' => 'Dashboard',
        'annual_report' => 'Annual assessment',
        'financial_report' => 'Financial assessment',
        'reporting' => 'Reports',
        'settings' => 'Options',
        'features' => 'Features',
        'references' => 'Configuration',
        'duty_types' => 'Duty types',
        'document_templates' => 'Document templates',
        'notifications' => 'Notifications',
        'security' => 'Security',
        'permissions' => 'Permissions',
        'monitoring' => 'Monitoring',
        'connected_users' => 'Connections',
        'backup' => 'Backup',
        'maintenance' => 'Maintenance',
        'plugins' => 'Plugins',
    ],
];
