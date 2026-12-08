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

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillingReportController;
use App\Http\Controllers\EventBillingController;
use App\Http\Controllers\ExpenseNoteController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationAdminController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\QualificationBulkController;
use App\Http\Controllers\SitacController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\VictimController;
use App\Services\FeatureService;
use Illuminate\Http\Request;

/*
 * The redirects of the app (docs/dev/conventions.md §11 URLs), read by App\Routing\TabbedPages.
 * The only others are the two eBrigade bookmarks of routes/web.php (`ebrigade.*`):
 *
 * - `home`: the site root / opens the dashboard, or the login page when signed out.
 * - `tabs`: every page with tabs, by route name. A tab is ?tab=<key> of its page, never a path
 *   of its own. The bare page URL redirects to its default tab (the first one, or `default`;
 *   `default` => null: the bare URL is a view of its own, no redirect),
 *   done by App\Http\Middleware\DefaultTab; an unknown key is a 404. A tab is either handled by
 *   the page's own action (a plain key), or by its own controller action:
 *   key => [Controller::class, 'method', [extra middleware]], run by
 *   App\Http\Controllers\TabbedPageController for the page route.
 */
return [
    'home' => fn (Request $request) => route($request->user() ? 'dashboard' : 'login'),

    'tabs' => [
        'admin.maintenance' => ['tabs' => [
            'general' => [MaintenanceController::class, 'index'],
            'backup' => [BackupController::class, 'index'],
        ]],
        'admin.monitoring' => [
            'tabs' => ['logs', 'health', 'settings', 'connected-users'],
            // The menu entry is shared by the log tabs (permission 49) and « Connexions » (permission 20).
            'default' => fn (Request $request) => $request->user()?->hasPermission(49) ? 'logs' : 'connected-users',
        ],
        'admin.notifications' => ['tabs' => [
            'settings' => [AdminController::class, 'notifications'],
            'notifications' => [NotificationAdminController::class, 'index'],
            'templates' => [NotificationAdminController::class, 'templates'],
            'layout' => [NotificationAdminController::class, 'layout'],
            'queue' => [NotificationAdminController::class, 'queue'],
        ]],
        'admin.permissions' => [
            'tabs' => ['ceiling', 'groups', 'roles', 'overrides'],
            // Without multi-site there is one section: the screen opens on the groups matrix.
            'default' => fn () => app(FeatureService::class)->isEnabled('multi_site') ? 'ceiling' : 'groups',
        ],
        'admin.plugins' => ['tabs' => ['catalog', 'registries']],
        'admin.security' => ['tabs' => ['passwords', 'charter', 'banner', 'sessions', 'authentication', 'network', 'hardening']],
        'victim.edit' => ['tabs' => ['record', 'team-first-aid', 'advanced-first-aid', 'documents']],
        'news.index' => ['tabs' => ['news', 'instructions', 'all']],
        // The bare URL is the desk, nothing lifted. The panes with an action are drawn by it in the
        // desk's frame (?tab=<key>&embed=1, EventController::show).
        'event.show' => ['default' => null, 'tabs' => [
            'programme', 'participants', 'crews', 'log', 'replacements', 'resources', 'reinforcements', 'summary', 'options', 'documents',
            'tactical-map' => [SitacController::class, 'show'],
            'victims' => [VictimController::class, 'index'],
            'billing' => [EventBillingController::class, 'show', ['feature:client']],
        ]],
        'organization.sections.show' => ['tabs' => ['info', 'org-chart', 'customization', 'approvals', 'dues', 'restrictions']],
        'personnel.show' => ['tabs' => ['info', 'skills', 'training', 'dues', 'participation', 'issued-items', 'documents', 'expenses', 'availability', 'calendar', 'absences', 'geo', 'access', 'contacts', 'custom-fields', 'employment', 'namesakes', 'history']],
        'personnel.preferences' => ['tabs' => ['appearance', 'notifications', 'security', 'location']],
        'personnel.qualifications' => ['tabs' => [
            'list' => [PersonnelController::class, 'qualifications'],
            'bulk' => [QualificationBulkController::class, 'edit'],
        ]],
        'statistics.annual-report' => ['tabs' => [
            'overview' => [StatisticsController::class, 'reportOverview'],
            'activities' => [StatisticsController::class, 'reportActivities'],
            'training' => [StatisticsController::class, 'reportTraining'],
        ]],
        'statistics.financial-report' => ['tabs' => [
            'ledger' => [FinancialReportController::class, 'index'],
            'billing' => [BillingReportController::class, 'index', ['permission:29', 'feature:client']],
            'expenses' => [ExpenseNoteController::class, 'report', ['feature:notes']],
        ]],
    ],
];
