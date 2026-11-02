<?php

/*
|--------------------------------------------------------------------------
| Application navigation (UI migration plan §4, information architecture §3)
|--------------------------------------------------------------------------
|
| Groups of the sidebar. A group is either a direct link (`route`) or a list
| of `items`; empty groups disappear.
|
| Item keys:
|   key         stable id (pinned shortcuts are stored by key: never rename)
|   label       lang key in lang/fr/nav.php, or
|   vocab       a term of the organisation's vocabulary (vocab())
|   route       route name; `params` optional
|   active      route-name patterns that highlight the item; the most
|               specific match wins, so two entries leading to related pages
|               never light up together (default: the route itself)
|   icon        Font Awesome name (fas)
|   permission  same permission as the route's middleware (an int, or a list
|               where any one is enough); tests/Feature/NavigationAlignmentTest
|               checks it
|   feature     ob_feature flag the route also requires
|
| Group `owners`: role archetypes that use the group. When the user acts as
| one role (navbar "Tous mes rôles"), the groups it never uses fade out but
| stay clickable (user decision, 2026-11-01). No owners: never faded.
|
*/

return [
    'top' => [

        ['code' => 'dashboard', 'label' => 'groups.dashboard', 'icon' => 'tachometer-alt', 'route' => 'dashboard'],

        // ── Mon planning: the agent's own time ─────────────────────────────
        [
            'code' => 'planning',
            'label' => 'groups.planning',
            'icon' => 'calendar-check',
            'items' => [
                ['key' => 'planning.calendar',     'label' => 'items.calendar',      'route' => 'planning.index',       'active' => ['planning.*'],       'icon' => 'calendar'],
                ['key' => 'planning.availability', 'label' => 'items.availability',  'route' => 'availability.index',   'active' => ['availability.*'],   'icon' => 'calendar-check', 'permission' => 38, 'feature' => 'disponibilites'],
                ['key' => 'planning.absences',     'label' => 'items.absences',      'route' => 'unavailability.index', 'active' => ['unavailability.*'], 'icon' => 'user-times',     'permission' => 11, 'feature' => 'disponibilites'],
                ['key' => 'planning.rest',         'label' => 'items.rest',          'route' => 'repos.index',          'active' => ['repos.*'],          'icon' => 'bed',            'permission' => 11, 'feature' => 'disponibilites'],
                ['key' => 'planning.timesheet',    'label' => 'items.timesheet',     'route' => 'timesheet.index',      'active' => ['timesheet.*'],      'icon' => 'clock',                                'feature' => 'horaires'],
                ['key' => 'planning.replacement',  'label' => 'items.replacements',  'route' => 'replacement.index',    'active' => ['replacement.*'],    'icon' => 'exchange-alt',   'permission' => 41, 'feature' => 'remplacements'],
            ],
        ],

        // ── Opérations: activities, duty, day logs ─────────────────────────
        [
            'code' => 'operations',
            'label' => 'groups.operations',
            'icon' => 'bullhorn',
            'owners' => ['chef', 'adjoint', 'membre', 'formation'],
            'items' => [
                ['key' => 'activities.list', 'vocab' => 'activities',    'route' => 'event.index',            'active' => ['event.*', 'victim.*', 'training.*', 'attestation.*'], 'icon' => 'calendar-alt', 'permission' => 41],
                ['key' => 'duty.today',      'vocab' => 'duty_today',    'route' => 'duty.today',             'active' => ['duty.today'],                                       'icon' => 'calendar-day', 'permission' => 61],
                ['key' => 'duty.board',      'vocab' => 'duty_board',    'route' => 'duty.index',             'active' => ['duty.index', 'duty.calendar*', 'duty.roster*', 'duty.on-call*', 'duty.staffing*'], 'icon' => 'th', 'permission' => 61],
                ['key' => 'activities.mc',   'vocab' => 'main_courante', 'route' => 'main-courante.index',    'active' => ['main-courante.*'],                                  'icon' => 'clipboard-list', 'permission' => 52, 'feature' => 'main_courante'],
                ['key' => 'activities.map',  'label' => 'items.activity_map', 'route' => 'geolocation.activities', 'active' => ['geolocation.activities'],                       'icon' => 'map-marked-alt', 'permission' => 41, 'feature' => 'geolocalize_enabled'],
            ],
        ],

        // ── Personnel ──────────────────────────────────────────────────────
        [
            'code' => 'personnel',
            'vocab' => 'personnel',
            'icon' => 'users',
            'owners' => ['chef', 'adjoint', 'secretariat', 'formation'],
            'items' => [
                ['key' => 'personnel.list',        'label' => 'items.directory',     'route' => 'personnel.index',          'active' => ['personnel.*', 'attachment.*'],  'icon' => 'address-book'],
                ['key' => 'personnel.photos',      'label' => 'items.photo_directory', 'route' => 'personnel.photo-directory', 'active' => ['personnel.photo-directory'], 'icon' => 'id-card'],
                ['key' => 'personnel.skills',      'label' => 'items.skills',        'route' => 'personnel.qualifications', 'active' => ['personnel.qualifications*'], 'icon' => 'certificate',  'permission' => 56, 'feature' => 'competences'],
                ['key' => 'personnel.dues',        'label' => 'items.dues',          'route' => 'dues.index',               'active' => ['dues.*'],                     'icon' => 'receipt',      'permission' => 53, 'feature' => 'cotisations'],
                ['key' => 'personnel.expenses',    'label' => 'items.expenses',      'route' => 'expense.index',            'active' => ['expense.*'],                  'icon' => 'file-invoice', 'permission' => [77, 73, 74, 75], 'feature' => 'notes'],
                ['key' => 'personnel.geolocation', 'label' => 'items.geolocation',   'route' => 'geolocation.members',      'active' => ['geolocation.members'],        'icon' => 'map-marker-alt', 'permission' => 76, 'feature' => 'geolocalize_enabled'],
            ],
        ],

        // ── Logistique ─────────────────────────────────────────────────────
        [
            'code' => 'logistics',
            'vocab' => 'logistics',
            'icon' => 'truck',
            'owners' => ['logistique', 'chef', 'adjoint'],
            'items' => [
                ['key' => 'logistics.vehicles',    'vocab' => 'vehicles',          'route' => 'vehicle.index',    'active' => ['vehicle.*'],    'icon' => 'truck',   'permission' => 42, 'feature' => 'vehicules'],
                ['key' => 'logistics.equipment',   'label' => 'items.equipment',   'route' => 'equipment.index',  'active' => ['equipment.*'],  'icon' => 'toolbox', 'permission' => 42, 'feature' => 'materiel'],
                ['key' => 'logistics.consumables', 'label' => 'items.consumables', 'route' => 'consumable.index', 'active' => ['consumable.*'], 'icon' => 'boxes',   'permission' => 42, 'feature' => 'consommables'],
            ],
        ],

        // ── Communication ──────────────────────────────────────────────────
        [
            'code' => 'communication',
            'label' => 'groups.communication',
            'icon' => 'envelope',
            'owners' => ['chef', 'adjoint', 'secretariat'],
            'items' => [
                ['key' => 'comm.message',     'label' => 'items.message',     'route' => 'communication.compose',     'active' => ['communication.compose*'], 'icon' => 'paper-plane', 'permission' => 43],
                ['key' => 'comm.alert',       'label' => 'items.alert',       'route' => 'communication.alert',       'active' => ['communication.alert*'],   'icon' => 'bell',        'permission' => 43],
                ['key' => 'comm.chat',        'label' => 'items.chat',        'route' => 'chat.index',                'active' => ['chat.*'],                 'icon' => 'comments',    'permission' => 51, 'feature' => 'chat'],
                ['key' => 'comm.news',        'label' => 'items.news',        'route' => 'news.index',                'active' => ['news.*', 'message.*'],     'icon' => 'newspaper',   'permission' => 44],
                ['key' => 'comm.sms_history', 'label' => 'items.sms_history', 'route' => 'communication.sms-history', 'active' => ['communication.sms-history*'], 'icon' => 'sms',     'permission' => 23],
            ],
        ],

        // ── Documents ──────────────────────────────────────────────────────
        [
            'code' => 'documents',
            'label' => 'groups.documents',
            'icon' => 'folder-open',
            'items' => [
                ['key' => 'docs.library', 'label' => 'items.library', 'route' => 'document.index', 'active' => ['document.*'], 'icon' => 'folder-open', 'permission' => 44],
                ['key' => 'docs.photos',  'label' => 'items.photos',  'route' => 'photo.index',    'active' => ['photo.*'],    'icon' => 'images',      'permission' => 44],
            ],
        ],

        // ── Clients ────────────────────────────────────────────────────────
        [
            'code' => 'clients',
            'label' => 'groups.clients',
            'icon' => 'user-circle',
            'owners' => ['secretariat', 'chef'],
            'items' => [
                ['key' => 'companies.list',     'label' => 'items.clients',  'route' => 'company.index',          'active' => ['company.*'],          'icon' => 'building',   'permission' => 29, 'feature' => 'client'],
                ['key' => 'companies.billable', 'label' => 'items.billable', 'route' => 'billable-element.index', 'active' => ['billable-element.*'], 'icon' => 'file-invoice-dollar', 'permission' => 29, 'feature' => 'client'],
            ],
        ],

        // ── Organisation ───────────────────────────────────────────────────
        [
            'code' => 'organisation',
            'label' => 'groups.organisation',
            'icon' => 'sitemap',
            'owners' => ['chef', 'secretariat'],
            'items' => [
                ['key' => 'org.sections',  'vocab' => 'sections',       'route' => 'organization.sections',  'active' => ['organization.sections*', 'organization.section*'], 'icon' => 'building',        'permission' => 52],
                ['key' => 'org.org-chart', 'label' => 'items.org_chart', 'route' => 'organization.org-chart', 'active' => ['organization.org-chart*'],                       'icon' => 'project-diagram', 'permission' => 52, 'feature' => 'multi_site'],
                ['key' => 'org.map',       'label' => 'items.map',       'route' => 'organization.map',       'active' => ['organization.map*'],                             'icon' => 'map',             'permission' => 27, 'feature' => 'carte'],
            ],
        ],

        // ── Statistiques ───────────────────────────────────────────────────
        [
            'code' => 'statistics',
            'label' => 'groups.statistics',
            'icon' => 'chart-bar',
            'owners' => ['chef', 'secretariat'],
            'items' => [
                ['key' => 'stats.dashboard', 'label' => 'items.stats_dashboard', 'route' => 'statistics.dashboard',          'active' => ['statistics.dashboard*', 'statistics.index'], 'icon' => 'chart-line', 'permission' => 27],
                ['key' => 'stats.report',    'label' => 'items.annual_report',   'route' => 'statistics.annual-report.overview', 'active' => ['statistics.annual-report*'],          'icon' => 'chart-pie',  'permission' => 27],
                ['key' => 'stats.dues',      'label' => 'items.financial_report', 'route' => 'statistics.financial-report',  'active' => ['statistics.financial-report*'],             'icon' => 'euro-sign',  'permission' => 53],
                ['key' => 'stats.reporting', 'label' => 'items.reporting',       'route' => 'reports.index',                 'active' => ['reports.*', 'statistics.billing*', 'statistics.expenses*'], 'icon' => 'table', 'permission' => [27, 29, 73, 74, 75]],
            ],
        ],

        // ── Administration ─────────────────────────────────────────────────
        [
            'code' => 'admin',
            'label' => 'groups.admin',
            'icon' => 'cog',
            'items' => [
                ['key' => 'admin.configuration',      'label' => 'items.settings',           'route' => 'admin.settings',                 'active' => ['admin.settings*'],                     'icon' => 'sliders-h',      'permission' => 14],
                ['key' => 'admin.features',           'label' => 'items.features',           'route' => 'admin.features',                 'active' => ['admin.features*'],                     'icon' => 'puzzle-piece',   'permission' => 14],
                ['key' => 'admin.references',         'label' => 'items.references',         'route' => 'admin.references',               'active' => ['admin.references*'],                   'icon' => 'list-alt',       'permission' => 5],
                ['key' => 'duty.types',               'label' => 'items.duty_types',         'route' => 'duty.types.index',               'active' => ['duty.types.*'],                        'icon' => 'cogs',           'permission' => 5],
                ['key' => 'admin.document-templates', 'label' => 'items.document_templates', 'route' => 'admin.document-templates.index', 'active' => ['admin.document-templates*', 'admin.diplomas*'], 'icon' => 'file-alt', 'permission' => [14, 54]],
                ['key' => 'admin.notifications',      'label' => 'items.notifications',      'route' => 'admin.notifications',            'active' => ['admin.notifications*'],                'icon' => 'bell',           'permission' => 14],
                ['key' => 'admin.security',           'label' => 'items.security',           'route' => 'admin.security',                 'active' => ['admin.security*'],                     'icon' => 'shield-alt',     'permission' => 14],
                ['key' => 'admin.permissions',        'label' => 'items.permissions',        'route' => 'admin.permissions',              'active' => ['admin.permissions*'],                  'icon' => 'id-badge',       'permission' => 9],
                ['key' => 'admin.monitoring',         'label' => 'items.monitoring',         'route' => 'admin.monitoring',               'active' => ['admin.monitoring*'],                   'icon' => 'heartbeat',      'permission' => 49],
                ['key' => 'account.connected-users',  'label' => 'items.connected_users',    'route' => 'account.connected-users',        'active' => ['account.connected-users*'],            'icon' => 'user-clock',     'permission' => 20],
                ['key' => 'admin.backup',             'label' => 'items.backup',             'route' => 'admin.backup',                   'active' => ['admin.backup*'],                       'icon' => 'database',       'permission' => 14],
                ['key' => 'admin.maintenance',        'label' => 'items.maintenance',        'route' => 'admin.maintenance',              'active' => ['admin.maintenance*'],                  'icon' => 'tools',          'permission' => 14],
                ['key' => 'admin.plugins',            'label' => 'items.plugins',            'route' => 'admin.plugins',                  'active' => ['admin.plugins*'],                      'icon' => 'plug',           'permission' => 14],
            ],
        ],
    ],
];
