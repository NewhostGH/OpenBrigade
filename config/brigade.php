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
|--------------------------------------------------------------------------
| OpenBrigade application constants
|--------------------------------------------------------------------------
|
| Values migrated from the legacy config.php. Version tracking and
| organisation-type definitions live here so they are not scattered
| across procedural include chains.
|
*/

return [

    /*
     * Code version: the single source of truth is the root VERSION file
     * (kept in sync with CHANGELOG.md; see docs/dev/versioning.md). This is the *code* version; the *installed* version (what the
     * DB has been migrated to) lives in configuration row `version` and overlays
     * this at boot: see App\Services\GeneralSettingService::appVersion().
     */
    'version' => trim((string) @file_get_contents(dirname(__DIR__).'/VERSION')),

    /*
     * The software's own name, shown where OpenBrigade speaks of itself (About page and widget).
     * Never the organisation's: that is the application name set in Administration (app.name).
     */
    'product' => 'OpenBrigade',

    /*
     * Maximum file upload size in megabytes.
     * Must align with upload_max_filesize / post_max_size in php.ini.
     */
    'max_upload_mb' => 20,

    /*
     * Maximum rows returned in list/table views.
     */
    'max_list_rows' => 500,

    /*
     * Geolocation map defaults (Leaflet).
     * center: [lat, lng] fallback when no markers are present.
     * zoom: initial zoom when using center fallback.
     * zoom_fit: zoom used when centering on the first marker before fitBounds.
     */
    'geo' => [
        'center' => [46.5, 2.5],
        'zoom' => 6,
        'zoom_fit' => 8,
    ],

    /*
     * Endpoint receiving the anonymous weekly telemetry ping when the
     * "Aider à améliorer" setting (configuration row 80) is enabled.
     * The payload is strictly anonymous: see ob:telemetry:ping.
     */
    'telemetry_url' => 'https://telemetry.openbrigade.fr',

    /*
     * Available organisation type pre-configurations.
     * Index 0 is "no pre-configuration" and must remain first.
     */
    'organisation_types' => [
        0 => 'Sans préconfiguration',
        1 => 'Association de secourisme',
        2 => "Service d'incendie et Secours",
        3 => 'SDIS',
        4 => 'Armée',
        5 => 'SSLIA',
        6 => 'Hôpital',
    ],

];
