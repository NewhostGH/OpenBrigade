// CSS lint (UI migration plan §3). Rules apply to the Transition design files.
// Files still in the old look are listed in LEGACY and leave the list as their
// page migrates; the list is empty at the end of phase 6.
const LEGACY = [
        'resources/css/app.css',
        'resources/css/base.css',
        'resources/css/ob-availability.css',
        'resources/css/ob-avatar.css',
        'resources/css/ob-badge.css',
        'resources/css/ob-billable.css',
        'resources/css/ob-breadcrumb.css',
        'resources/css/ob-calendar.css',
        'resources/css/ob-card.css',
        'resources/css/ob-commandbar.css',
        'resources/css/ob-components.css',
        'resources/css/ob-dashboard.css',
        'resources/css/ob-documents.css',
        'resources/css/ob-errors.css',
        'resources/css/ob-layout.css',
        'resources/css/ob-login.css',
        'resources/css/ob-motion.css',
        'resources/css/ob-navbar.css',
        'resources/css/ob-organization.css',
        'resources/css/ob-permissions.css',
        'resources/css/ob-personnel.css',
        'resources/css/ob-photos.css',
        'resources/css/ob-planning.css',
        'resources/css/ob-plugins.css',
        'resources/css/ob-section-planning.css',
        'resources/css/ob-sidebar.css',
        'resources/css/ob-statistics.css',
        'resources/css/ob-table.css',
        'resources/css/ob-timesheet.css',
        'resources/css/ob-toggle.css',
        'resources/css/ob-toolbar.css',
];

export default {
    extends: ['stylelint-config-standard'],
    ignoreFiles: LEGACY,
    rules: {
        // Colours only as tokens: hex values live in variables.css.
        'color-no-hex': true,
        'color-named': 'never',
        'selector-max-specificity': '0,3,0',
        'declaration-no-important': true,
        'selector-class-pattern': null,
        'custom-property-pattern': null,
        'no-descending-specificity': null,
        'import-notation': 'string',
        'custom-property-empty-line-before': null,
    },
    overrides: [
        { files: ['resources/css/variables.css'], rules: { 'color-no-hex': null, 'color-named': null } },
        { files: ['resources/css/ob-utilities.css'], rules: { 'declaration-no-important': null } },
    ],
};
