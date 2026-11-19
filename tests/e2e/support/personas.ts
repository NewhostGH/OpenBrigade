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

// Seeded personas (DemoScenarioSeeder + PersonaSeeder), all with the demo password.
export const PASSWORD = 'Brigade-Test-2026!';

export const personas = {
    admin: 'dev.manager',
    superadmin: 'admin.systeme',
    chefCentre: 'chef.valence', // Chef de section at 911, Formateur at 910
    chefGarde: 'chef.garde',
    formateur: 'chef.valence',
    logisticien: 'log.drome',
    secretariat: 'secretariat.vr',
    membre: 'benevole.valence',
    salarie: 'salarie.valence',
    auditeur: 'auditeur',
} as const;

export type Persona = keyof typeof personas;

export const stateFile = (login: string) => `storage/e2e/auth/${login}.json`;
