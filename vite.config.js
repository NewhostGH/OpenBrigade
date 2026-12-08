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

import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/ob-geolocation.js',
                'resources/js/ob-notification-editor.js',
                'resources/js/ob-document-editor.js',
                'resources/js/ob-message-compose.js',
                'resources/js/ob-alert.js',
                'resources/js/ob-pdf-billing.js',
                'resources/js/ob-pdf-expense.js',
                'resources/js/ob-mini-map.js',
                'resources/js/ob-chat.js',
                'resources/js/ob-dps.js',
                'resources/js/ob-sitac.js',
                'resources/js/ob-tacmap.js',
                'resources/js/ob-victim-scan.js',
                'resources/js/ob-qualif-bulk.js',
                'resources/js/ob-postal-code.js',
                'resources/js/ob-pdf-attestation.js',
                'resources/js/ob-auth-login.js',
                'resources/js/ob-personnel-form.js',
                'resources/js/ob-personnel-index.js',
                'resources/js/ob-personnel-show.js',
                'resources/js/ob-event-form.js',
                'resources/js/ob-event-show.js',
                'resources/js/ob-dues-index.js',
                'resources/js/ob-organization-org-chart.js',
                'resources/js/ob-statistics-index.js',
                'resources/js/ob-bilan-sheet.js',
                'resources/js/ob-report-builder.js',
                'resources/js/ob-pdf-personnel.js',
                'resources/js/ob-dashboard.js',
                'resources/js/ob-calendar.js',
                'resources/js/ob-board.js',
                'resources/js/ob-section-planning.js',
                'resources/js/ob-availability.js',
                'resources/js/ob-ruled.js',
                'resources/js/ob-repos.js',
                'resources/js/ob-timesheet.js',
            ],
            refresh: true,
        }),
    ],
    build: {
        // ECharts (~575 kB) and pdf-lib (~430 kB) are unavoidably large, but each
        // is split into its own chunk and only loaded on the pages that use it.
        // Raise the warning ceiling above those page-scoped vendor chunks.
        chunkSizeWarningLimit: 650,
    },
});
