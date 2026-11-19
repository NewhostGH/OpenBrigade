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

/*
 * URL vocabulary (docs/dev/conventions.md §11 URLs), checked by `php artisan ob:urls:lint`.
 * Every word of a URL path, of a route parameter name and of a tab, modal, view or mode value
 * must be listed here: English only. Add a word only when it is plain English.
 */
return [
    'words' => [
        // Sections and records
        'about', 'absences', 'access', 'account', 'acl', 'activities', 'admin', 'album', 'alert', 'animal', 'annual', 'api',
        'attachments', 'attestations', 'authentication', 'availability', 'background', 'backup', 'badge', 'banner', 'billable',
        'billing', 'board', 'bulk', 'bulletin', 'calendar', 'card', 'category', 'ceiling', 'challenge', 'chart', 'charter', 'chat',
        'clients', 'code', 'codes', 'communication', 'companies', 'company', 'competence', 'compose', 'confirmed', 'connected',
        'consumable', 'consumables', 'contact', 'contacts', 'context', 'convention', 'count', 'credentials', 'csv', 'custom',
        'customization', 'dashboard', 'data', 'diplomas', 'doc', 'docs', 'document', 'documents', 'download', 'dues', 'duplicate',
        'duty', 'elements', 'emergency', 'employment', 'equipment', 'event', 'events', 'expense', 'expenses', 'export', 'factor',
        'fallback', 'features', 'feeds', 'field', 'fields', 'file', 'filename', 'financial', 'fiscal', 'folder', 'format',
        'function', 'general', 'geo', 'geolocation', 'grade', 'group', 'groups', 'hardening', 'health', 'hierarchy', 'history',
        'ical', 'id', 'identity', 'info', 'intervention', 'interventions', 'invoice', 'issued', 'items', 'key', 'kind', 'layout',
        'ldap', 'ledger', 'letter', 'letterhead', 'list', 'lists', 'locate', 'location', 'logbook', 'login', 'logistics', 'logout', 'logs', 'lookup',
        'maintenance', 'map', 'maps', 'me', 'meetings', 'membership', 'merge', 'messages', 'mode', 'monitoring', 'monthly',
        'name', 'namesakes', 'network', 'news', 'notice', 'notifications', 'operations', 'options', 'org', 'organization',
        'other', 'overrides', 'overview', 'participants', 'participation', 'password', 'passwords', 'path', 'payment', 'pdf',
        'permissions', 'personnel', 'photo', 'photos', 'pick', 'placeholder', 'planning', 'plugins', 'policy', 'position',
        'postal', 'preferences', 'preview', 'print', 'programme', 'proxy', 'qr', 'qualification', 'qualifications', 'queue', 'reception',
        'centre', 'centres', 'receipts', 'recipients', 'record', 'recovery', 'references', 'registries', 'reinforcement', 'reinforcements',
        'replacement', 'replacements', 'report', 'reports', 'request', 'reset', 'rest', 'restrictions', 'results', 'rib', 'role',
        'roles', 'rooms', 'roster', 'scan', 'schedule', 'search', 'searches', 'secret', 'section', 'sections', 'security',
        'send', 'sepa', 'sessions', 'settings', 'setup', 'sheet', 'signature', 'skills', 'sms', 'snapshot', 'snapshots',
        'source', 'staffing', 'statistics', 'status', 'storage', 'summary', 'tactical', 'team', 'teams', 'templates', 'timesheet',
        'today', 'token', 'totp', 'training', 'two', 'type', 'types', 'uniforms', 'up', 'user', 'users', 'vcard', 'vehicle',
        'vehicles', 'victim', 'victims', 'view', 'weekly', 'welcome', 'xls', '2fa',
        // Modal verbs and things
        'add', 'edit', 'delete', 'share', 'restore', 'move', 'assign', 'send', 'view', 'cancel', 'duplicate', 'reject',
        'deactivate', 'upload', 'save', 'import', 'mail', 'plugin', 'members', 'domain', 'participant', 'option', 'choices',
        'restriction', 'album', 'caption',
        // Tab keys
        'approvals', 'appearance', 'catalog', 'first', 'aid', 'advanced', 'instructions', 'all', 'crews', 'log', 'resources',
    ],

    // Values of a modal URL: <verb> or <verb>-<thing> (?modal=add, ?modal=edit-vehicle).
    'modal_verbs' => ['add', 'edit', 'delete', 'share', 'restore', 'move', 'assign', 'send', 'view', 'cancel', 'duplicate', 'reject', 'deactivate', 'upload', 'save', 'import'],
];
