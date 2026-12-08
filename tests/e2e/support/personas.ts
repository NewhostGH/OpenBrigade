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
