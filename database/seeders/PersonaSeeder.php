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

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Browser-test personas, on top of DemoScenarioSeeder.
 *
 * The demo already provides: Admin (dev.manager), Chef de centre over two
 * sections and Formateur (chef.valence), Secrétariat (secretariat.vr),
 * Logisticien (log.drome), Membre bénévole (benevole.valence). This adds the
 * missing ones, all with DemoScenarioSeeder::PASSWORD:
 *  - chef.garde: duty lead of the Isère delegation (owner of the demo duty type) (chef role + duty rights 5, 6);
 *  - salarie.valence: salaried secretary with working hours (horaires), sees the team timesheet;
 *  - auditeur: the read-only Auditor base group;
 *  - admin.systeme: super-administrator (system pages: modules, maintenance…).
 *
 * Idempotent; only touches its own rows (P_ID 9190-9193, role 1990). Test
 * stacks only: never run on production data.
 */
class PersonaSeeder extends Seeder
{
    private const ROLE_DUTY_LEAD = 1990;

    public function run(): void
    {
        $now = now();
        // Every feature on: the browser tests visit every module, and a run stopped half way
        // (the « features off » test) must not leave modules switched off for the next one.
        DB::table('ob_feature')->update(['enabled' => 1]);
        // Browser runs reuse the personas' logins for hours: a day without activity before they end.
        DB::table('configuration')->where('NAME', 'session_expiration')->update(['VALUE' => '1440']);
        $hash = Hash::make(DemoScenarioSeeder::PASSWORD);
        $user = (int) DB::table('ob_group')->where(['kind' => 'group', 'name' => 'User'])->value('id');
        $auditor = (int) DB::table('ob_group')->where(['kind' => 'group', 'name' => 'Auditor'])->value('id');
        $chief = (int) DB::table('ob_user_assignment as a')->join('ob_group as g', 'g.id', '=', 'a.group_id')
            ->where('a.person_id', DB::table('pompier')->where('P_CODE', 'chef.valence')->value('P_ID'))->where('a.section_id', 911)
            ->value('a.group_id');

        // Duty lead role: the chief's grants plus duty management (5 roster, 6 staffing).
        DB::table('ob_group')->updateOrInsert(['id' => self::ROLE_DUTY_LEAD], [
            'name' => 'Chef de garde', 'kind' => 'role', 'usage' => 'internes', 'org_type' => 1, 'ordering' => 60,
            'is_system' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('ob_group_permission')->where('group_id', self::ROLE_DUTY_LEAD)->delete();
        $grants = DB::table('ob_group_permission')->where('group_id', $chief)->where('effect', 'allow')->pluck('feature_id')
            ->merge([5, 6])->unique()->values();
        DB::table('ob_group_permission')->insert($grants->map(fn ($f) => [
            'group_id' => self::ROLE_DUTY_LEAD, 'feature_id' => (int) $f, 'effect' => 'allow', 'created_at' => $now, 'updated_at' => $now,
        ])->all());

        /** @var list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: int, 6: int, 7: string, 8: array<int, mixed>}> $people */
        $people = [
            [9190, 'chef.garde', 'Karim', 'Haddad', 'M', 930, $user, 'BEN', [930 => self::ROLE_DUTY_LEAD]],
            [9191, 'salarie.valence', 'Agnès', 'Morin', 'F', 911, $user, 'SAL', [911 => DB::table('ob_group')->where(['kind' => 'role', 'org_type' => 1, 'name' => 'Secrétaire'])->value('id')]],
            [9192, 'auditeur', 'Paul', 'Verdier', 'M', 900, $auditor, 'BEN', []],
            [9193, 'admin.systeme', 'Claire', 'Dumas', 'F', 900, $user, 'BEN', []],
        ];
        foreach ($people as [$pid, $login, $first, $last, $sex, $section, $group, $statut, $roles]) {
            DB::table('pompier')->updateOrInsert(['P_ID' => $pid], [
                'P_CODE' => $login, 'P_PRENOM' => $first, 'P_NOM' => $last, 'P_SEXE' => $sex, 'P_CIVILITE' => $sex === 'F' ? 2 : 1,
                'P_OLD_MEMBER' => 0, 'P_GRADE' => '-', 'P_PROFESSION' => 'SPP', 'P_STATUT' => $statut,
                'P_MDP' => $hash, 'P_MDP_EXPIRY' => $now->copy()->addYears(5)->toDateString(), 'P_PASSWORD_FAILURE' => null,
                'P_SECTION' => $section, 'C_ID' => 0, 'GP_ID' => $group, 'GP_ID2' => 0,
                'P_BIRTHDATE' => '1985-04-12', 'P_DATE_ENGAGEMENT' => '2019-09-01',
                'P_EMAIL' => $login.'@brigade-vr.test', 'P_PHONE' => '06 11 22 33 44',
                'P_HIDE' => 0, 'P_NB_CONNECT' => 0, 'GP_FLAG1' => 0, 'GP_FLAG2' => 0, 'P_NOSPAM' => 0, 'TP_ID' => 0,
                'NPAI' => 0, 'SUSPENDU' => 0, 'MONTANT_REGUL' => 0, 'P_MAITRE' => 0,
                'P_CREATE_DATE' => $now->toDateString(), 'P_ACCEPT_DATE' => $now, 'P_ACCEPT_DATE2' => $now,
                'TS_CODE' => $statut === 'SAL' ? 'TP' : null, 'TS_HEURES' => $statut === 'SAL' ? 35 : null,
                'P_SUPERADMIN' => $login === 'admin.systeme' ? 1 : 0,
            ]);
            DB::table('ob_personnel_group')->where('person_id', $pid)->delete();
            DB::table('ob_personnel_group')->insert(['person_id' => $pid, 'group_id' => $group]);
            DB::table('ob_personnel_section')->insertOrIgnore(['person_id' => $pid, 'section_id' => $section]);
            DB::table('ob_user_assignment')->where('person_id', $pid)->delete();
            foreach ($roles as $sid => $rid) {
                DB::table('ob_user_assignment')->insert(['person_id' => $pid, 'section_id' => $sid, 'group_id' => (int) $rid, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
