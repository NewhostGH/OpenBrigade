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

// À propos page: the project links and the free software and data it is built on, by family.
// Keep in step with composer.json and package.json (runtime dependencies only).

return [
    'repo' => 'https://github.com/NewhostGH/OpenBrigade',

    'credits' => [
        'origin' => [
            ['eBrigade', 'https://ebrigade.app', 'GPL-2.0'],
        ],
        'server' => [
            ['Laravel', 'https://laravel.com', 'MIT'],
            ['Laravel Fortify', 'https://github.com/laravel/fortify', 'MIT'],
            ['LdapRecord', 'https://ldaprecord.com', 'MIT'],
            ['PhpSpreadsheet', 'https://github.com/PHPOffice/PhpSpreadsheet', 'MIT'],
            ['tc-lib-pdf', 'https://github.com/tecnickcom/tc-lib-pdf', 'LGPL-3.0'],
            ['endroid/qr-code', 'https://github.com/endroid/qr-code', 'MIT'],
            ['sabre/vobject', 'https://sabre.io/vobject/', 'BSD-3-Clause'],
            ['Symfony HtmlSanitizer', 'https://symfony.com/components/HtmlSanitizer', 'MIT'],
            ['Flysystem', 'https://flysystem.thephpleague.com', 'MIT'],
            ['Predis', 'https://github.com/predis/predis', 'MIT'],
            ['Monolog', 'https://github.com/Seldaek/monolog', 'MIT'],
            ['Sentry SDK', 'https://github.com/getsentry/sentry-laravel', 'MIT'],
        ],
        'interface' => [
            ['Bootstrap', 'https://getbootstrap.com', 'MIT'],
            ['Font Awesome Free', 'https://fontawesome.com', 'CC BY 4.0 / SIL OFL / MIT'],
            ['Caveat', 'https://fonts.google.com/specimen/Caveat', 'SIL OFL 1.1'],
            ['TipTap', 'https://tiptap.dev', 'MIT'],
            ['FullCalendar', 'https://fullcalendar.io', 'MIT'],
            ['Apache ECharts', 'https://echarts.apache.org', 'Apache-2.0'],
            ['pdf-lib', 'https://pdf-lib.js.org', 'MIT'],
            ['Rough.js', 'https://roughjs.com', 'MIT'],
            ['bs5-lightbox', 'https://github.com/trvswgnr/bs5-lightbox', 'MIT'],
            ['jQuery', 'https://jquery.com', 'MIT'],
        ],
        'maps' => [
            ['Leaflet', 'https://leafletjs.com', 'BSD-2-Clause'],
            ['MapLibre GL JS', 'https://maplibre.org', 'BSD-3-Clause'],
            ['amCharts 5 geodata', 'https://www.amcharts.com', 'Licence amCharts (lien)'],
            ['OpenStreetMap', 'https://www.openstreetmap.org/copyright', 'ODbL'],
            ['OpenFreeMap', 'https://openfreemap.org', 'ODbL / CC BY 4.0'],
            ['IGN Géoplateforme', 'https://www.ign.fr/', 'Licence Ouverte 2.0'],
            ['Sentinel-2 cloudless (EOX)', 'https://s2maps.eu', 'CC BY 4.0'],
            ['GeoNames', 'https://www.geonames.org', 'CC BY 4.0'],
        ],
    ],
];
