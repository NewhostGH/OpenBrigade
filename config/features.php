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
| What each feature owns
|--------------------------------------------------------------------------
|
| A feature switched off (Administration ▸ Fonctionnalités, table ob_feature)
| never shows: its routes answer 404 (App\Http\Middleware\GateFeatureRoutes),
| the menu hides their entries (NavigationService), and no page may link to
| them (App\Http\Middleware\DetectFeatureLeaks fails the page for requests
| sent with X-OB-Feature-Check: 1, as the e2e « features off » run does).
|
| routes:  route-name patterns (Str::is) the feature owns.
| markers: CSS selectors of the parts of shared pages that belong to the
|          feature (form fields, tabs): the e2e checks they are gone when the
|          feature is off.
|
*/

return [
    'routes' => [
        'activités' => ['event.*', 'planning.*'],
        'bank_accounts' => ['personnel.bank-account.*', 'organization.sections.rib*'],
        'bilan' => ['statistics.annual-report*'],
        'carte' => ['organization.map'],
        'chat' => ['chat.*'],
        'client' => ['company.*', 'billable-element.*', 'event.billing.*', 'statistics.financial-report.billing.*'],
        'competences' => ['personnel.qualification*', 'admin.references.position*', 'admin.references.competence-hierarchy*', 'event.required-position.*'],
        'consommables' => ['consumable.*', 'event.consumable.*', 'admin.references.consumable-*'],
        'cotisations' => ['dues.*', 'personnel.dues.*', 'attestation.dues-invoice', 'attestation.membership', 'attestation.fiscal'],
        'disponibilites' => ['availability.*', 'unavailability.*'],
        'gardes' => ['duty.*'],
        'geolocalize_enabled' => ['geolocation.*', 'locate.*', 'owntracks', 'personnel.location-requests.*', 'personnel.gps.update'],
        'grades' => ['admin.references.grade*', 'personnel.grade-image'],
        'horaires' => ['timesheet.*', 'personnel.salarie.update'],
        'main_courante' => ['logbook.*', 'event.log.*', 'personnel.logbook'],
        'materiel' => ['equipment.*', 'event.equipment.*', 'event.team.equipment.*', 'vehicle.equipment.*', 'admin.references.equipment-*', 'personnel.uniforms*'],
        'notes' => ['expense.*', 'admin.references.expense-type*'],
        'remplacements' => ['replacement.*'],
        'renfort' => ['event.reinforcement*'],
        'repos' => ['repos.*'],
        'staff_assignment' => ['event.seat.*'],
        'vehicules' => ['vehicle.*', 'event.vehicle.*', 'event.export.vehicles', 'admin.references.vehicle-*'],
        'victime' => ['victim.*'],
    ],

    'markers' => [
        'licences' => ['[name="P_LICENCE"]', '[name="P_LICENCE_DATE"]', '[name="P_LICENCE_EXPIRY"]'],
        'whatsapp' => ['[name="E_WHATSAPP"]', '[name="S_WHATSAPP"]', 'a[href^="https://wa.me"]', 'a[href*="chat.whatsapp.com"]'],
        'matricule' => ['[data-ob-feature="matricule"]'],
        'bank_accounts' => ['[data-ob-feature="bank_accounts"]'],
        'externes' => ['[data-ob-feature="externes"]'],
        'multi_site' => ['[data-ob-feature="multi_site"]'],
        'notification' => ['[data-ob-feature="notification"]'],
    ],
];
