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

use App\Models\ObFeature;
use App\Models\User;
use App\Services\DutyAutoFillService;
use App\Services\DutyRosterService;
use App\Services\FeatureService;
use App\Services\OrganisationSetupService;
use App\Services\SitacDrawingService;
use App\Services\SitacService;
use App\Support\Habilitations\BaseHabilitations;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Development demo: a fictional volunteer first-aid association, the
 * "Brigade régionale Vallée-Rhône", in the middle of a regional flood crisis
 * (crue de la Drôme). Dev and test environments only (gated in
 * {@see DatabaseSeeder}); never production.
 *
 * Idempotent: every run wipes and rebuilds its own ID ranges, and dates are
 * relative to today so the crisis is always "in progress".
 *
 *   sections 900-999 · members P_ID 9001-9199 · vehicles / material /
 *   consumables / messages 9001-9199 · events 960000-960099
 *
 * Demo logins (password DemoScenarioSeeder::PASSWORD): see docs/dev/development.md.
 */
class DemoScenarioSeeder extends Seeder
{
    public const PASSWORD = 'Brigade-Test-2026!';

    /** Association de secourisme: roles Chef de section, Secouriste, Formateur, Logistique, Secrétaire. */
    private const ORG_TYPE = 1;

    private const EVENT_FIRST = 960000;

    private const EVENT_LAST = 960099;

    private const ID_FIRST = 9001;

    private const ID_LAST = 9199;

    /** Demo client companies (company.C_ID): the town hall, the trail organiser, the prefecture. */
    private const CLIENT_ID = 9001;

    private const TRAIL_CLIENT_ID = 9002;

    private const REGION_CLIENT_ID = 9003;

    /** Demo duty type (type_garde.EQ_ID). */
    private const DUTY_TYPE = 90;

    private CarbonImmutable $today;

    private string $hash;

    /** @var array<string, int> archetype => role id */
    private array $roles = [];

    /** @var array<string, int> TYPE => PS_ID */
    private array $postes = [];

    /** @var array<int, list<int>> section => member ids (home section) */
    private array $bySection = [];

    /** @var array<string, int> login => P_ID */
    private array $accounts = [];

    private int $nextMember = self::ID_FIRST;

    private int $nextAsset = self::ID_FIRST;

    public function run(): void
    {
        mt_srand(2026);
        $this->today = CarbonImmutable::today();
        $this->hash = Hash::make(self::PASSWORD);

        DB::transaction(function (): void {
            $this->wipe();
            $this->organisation();
            $this->sections();
            $this->competences();
            $this->members();
            $this->qualifications();
            $this->fleet();
            $this->events();
            $this->fullActivity();
            $this->finances();
            $this->duty();
            $this->messages();
        });
        $this->call(DemoDocumentsSeeder::class);
        $this->call(DemoPhotosSeeder::class);
    }

    // ── Reset ─────────────────────────────────────────────────────────────────

    private function wipe(): void
    {
        $oldMembers = DB::table('pompier')
            ->whereBetween('P_ID', [self::ID_FIRST, self::ID_LAST])
            ->orWhere('P_CODE', 'like', 'dev.user%')
            ->pluck('P_ID')->all();
        $manager = DB::table('pompier')->where('P_CODE', 'dev.manager')->value('P_ID');
        $people = array_merge($oldMembers, $manager !== null ? [(int) $manager] : []);

        $events = fn ($q) => $q->whereBetween('E_CODE', [self::EVENT_FIRST, self::EVENT_LAST])
            ->orWhereBetween('E_CODE', [900000, 900099]); // previous dev fixtures
        // The fully stocked activity's victims, centres, teams, options, map points, files, replacements.
        $logIds = DB::table('evenement_log')->where($events)->pluck('EL_ID');
        $victims = DB::table('victime')->whereIn('EL_ID', $logIds)
            ->orWhereIn('CAV_ID', DB::table('centre_accueil_victime')->where($events)->pluck('CAV_ID'))->pluck('VI_ID');
        DB::table('bilan_victime')->whereIn('V_ID', $victims)->delete();
        DB::table('victime')->whereIn('VI_ID', $victims)->delete();
        DB::table('intervention_equipe')->whereIn('EL_ID', $logIds)->delete();
        foreach (['centre_accueil_victime', 'evenement_option_choix', 'evenement_option', 'remplacement', 'bilan_evenement'] as $table) {
            DB::table($table)->where($events)->delete();
        }
        DB::table('geolocalisation')->where(fn ($q) => $q->whereBetween('CODE', [self::EVENT_FIRST, self::EVENT_LAST]))
            ->whereIn('TYPE', ['E', 'F', '1', '2', '3', '4', 'Q', 'I', 'C'])->delete();
        if (Schema::hasTable('ob_sitac_feature')) {
            DB::table('ob_sitac_snapshot')->whereBetween('e_code', [self::EVENT_FIRST, self::EVENT_LAST])->delete();
            DB::table('ob_sitac_feature')->whereBetween('e_code', [self::EVENT_FIRST, self::EVENT_LAST])->delete();
        }
        foreach (DB::table('document')->where($events)->get(['D_ID', 'E_CODE', 'D_NAME']) as $doc) {
            File::delete(storage_path('app/private/attachments/evenement/'.$doc->E_CODE.'/'.$doc->D_NAME));
        }
        DB::table('document')->where($events)->delete();
        // Every table keyed by E_CODE: a leftover row would collide with the next activity number.
        foreach (['evenement_participation', 'evenement_vehicule', 'evenement_materiel', 'evenement_chef', 'evenement_competences',
            'evenement_equipe', 'evenement_log', 'evenement_consommable', 'evenement_horaire', 'evenement'] as $table) {
            DB::table($table)->where($events)->delete();
        }
        DB::table('evenement_facturation')->where(fn ($q) => $q->whereBetween('E_ID', [self::EVENT_FIRST, self::EVENT_LAST]))->delete();
        DB::table('evenement_facturation_detail')->whereBetween('e_id', [self::EVENT_FIRST, self::EVENT_LAST])->delete();

        DB::table('personnel_cotisation')->whereIn('P_ID', $people)->delete();
        DB::table('rejet')->whereIn('P_ID', $people)->delete();
        DB::table('note_de_frais')->whereIn('P_ID', $people)->delete();
        DB::table('qualification')->whereIn('P_ID', $people)->delete();
        DB::table('personnel_preferences')->whereIn('P_ID', $oldMembers)->delete();
        DB::table('notification_block')->whereIn('P_ID', $oldMembers)->delete();
        DB::table('ob_personnel_group')->whereIn('person_id', $people)->delete();
        DB::table('ob_user_assignment')->whereIn('person_id', $people)->delete();
        DB::table('ob_personnel_section')->whereIn('person_id', $people)->delete();
        DB::table('pompier')->whereIn('P_ID', $oldMembers)->delete();

        DB::table('vehicule')->whereBetween('V_ID', [self::ID_FIRST, self::ID_LAST])->delete();
        DB::table('materiel')->whereBetween('MA_ID', [self::ID_FIRST, self::ID_LAST])->delete();
        DB::table('consommable')->whereBetween('C_ID', [self::ID_FIRST, self::ID_LAST])->delete();
        DB::table('message')->whereBetween('M_ID', [self::ID_FIRST, self::ID_LAST])->delete();
        DB::table('section')->whereBetween('S_ID', [901, 999])->delete();

        // Duty roster of the demo duty type, its competences and availabilities.
        $rosterEvents = DB::table('evenement')->where('TE_CODE', 'GAR')->where('E_EQUIPE', self::DUTY_TYPE)->pluck('E_CODE');
        foreach (['evenement_participation', 'evenement_vehicule', 'evenement_chef', 'evenement_competences', 'evenement_horaire', 'evenement'] as $table) {
            DB::table($table)->whereIn('E_CODE', $rosterEvents)->delete();
        }
        DB::table('planning_garde_status')->where('EQ_ID', self::DUTY_TYPE)->delete();
        DB::table('garde_competences')->where('EQ_ID', self::DUTY_TYPE)->delete();
        DB::table('type_garde')->where('EQ_ID', self::DUTY_TYPE)->delete();
        DB::table('disponibilite')->whereIn('P_ID', $people)->delete();
    }

    // ── Organisation ──────────────────────────────────────────────────────────

    private function organisation(): void
    {
        $setup = app(OrganisationSetupService::class);
        $setup->setOrgType(self::ORG_TYPE);
        $setup->saveIdentity(['organisation_name' => 'Brigade régionale Vallée-Rhône']);
        $setup->markCompleted();

        // Activity billing (Facturation) and expense notes are part of the demo.
        foreach (['client', 'notes'] as $key) {
            $feature = ObFeature::query()->where('key', $key)->first();
            if ($feature !== null && ! $feature->enabled) {
                app(FeatureService::class)->setEnabled($feature, true);
            }
        }

        // Preset roles are seeded by CoreSeeder; resolve their ids without
        // resetting grants an admin may have customised.
        $habilitations = new BaseHabilitations;
        foreach ((array) config('habilitations.roles_by_org_type.'.self::ORG_TYPE) as $index => $def) {
            $this->roles[$def['archetype']] = $habilitations->roleId(self::ORG_TYPE, (int) $index);
        }
    }

    private function sections(): void
    {
        $rows = [
            // id, parent, code, description, city, zip, phone
            [900, 0, 'VR', 'Direction régionale Vallée-Rhône', 'Valence', '26000', '04 75 00 10 00'],
            [910, 900, 'D26', 'Délégation de la Drôme', 'Valence', '26000', '04 75 00 26 00'],
            [911, 910, 'D26-VAL', 'Antenne de Valence', 'Valence', '26000', '04 75 00 26 10'],
            [912, 910, 'D26-MON', 'Antenne de Montélimar', 'Montélimar', '26200', '04 75 00 26 20'],
            [913, 910, 'D26-DIE', 'Antenne de Die', 'Die', '26150', '04 75 00 26 30'],
            [920, 900, 'D07', 'Délégation de l\'Ardèche', 'Privas', '07000', '04 75 00 07 00'],
            [921, 920, 'D07-PRI', 'Antenne de Privas', 'Privas', '07000', '04 75 00 07 10'],
            [922, 920, 'D07-AUB', 'Antenne d\'Aubenas', 'Aubenas', '07200', '04 75 00 07 20'],
            [930, 900, 'D38', 'Délégation de l\'Isère', 'Grenoble', '38000', '04 76 00 38 00'],
            [931, 930, 'D38-GRE', 'Antenne de Grenoble', 'Grenoble', '38000', '04 76 00 38 10'],
            [932, 930, 'D38-VIE', 'Antenne de Vienne', 'Vienne', '38200', '04 74 00 38 20'],
            // Abroad: a partner antenna, so the organisation map shows another country's regions.
            [940, 900, 'BE-LIE', 'Antenne de Liège (Belgique)', 'Liège', '4000', '+32 4 220 00 00'],
        ];

        foreach ($rows as $order => [$id, $parent, $code, $label, $city, $zip, $phone]) {
            DB::table('section')->updateOrInsert(['S_ID' => $id], [
                'S_PARENT' => $parent, 'S_CODE' => $code, 'S_DESCRIPTION' => $label,
                'S_CITY' => $city, 'S_ZIP_CODE' => $zip, 'S_PHONE' => $phone,
                'S_EMAIL' => strtolower(str_replace('-', '.', $code)).'@brigade-vr.test',
                'S_ADDRESS' => ($order + 3).' avenue des Secours',
                'S_HIDE' => 0, 'S_INACTIVE' => 0, 'S_ORDER' => $id,
                'SHOW_PHONE3' => 1, 'SHOW_EMAIL3' => 1, 'SHOW_URL' => 1,
                'S_TIMEZONE' => $city === 'Liège' ? 'Europe/Brussels' : 'Europe/Paris', 'NB_DAYS_BEFORE_BLOCK' => 0, 'SMS_LOCAL_PROVIDER' => 0,
            ]);
        }

        // Positions of the towns, slightly apart when two sections share one (Organisation ▸ Carte).
        $towns = ['Valence' => [44.9334, 4.8924], 'Montélimar' => [44.5581, 4.7509], 'Die' => [44.7536, 5.3703],
            'Privas' => [44.7353, 4.5995], 'Aubenas' => [44.6197, 4.3903], 'Grenoble' => [45.1885, 5.7245], 'Vienne' => [45.5255, 4.8747], 'Liège' => [50.6326, 5.5797]];
        $seen = [];
        foreach ($rows as [$id, , , , $city]) {
            $n = $seen[$city] = ($seen[$city] ?? -1) + 1;
            [$lat, $lng] = $towns[$city];
            DB::table('geolocalisation')->updateOrInsert(['TYPE' => 'S', 'CODE' => $id, 'CODE2' => 0],
                ['LAT' => $lat + 0.012 * $n, 'LNG' => $lng + 0.012 * $n, 'ZOOMLEVEL' => null, 'MAPTYPEID' => null, 'COMMENT' => null]);
        }
    }

    private function competences(): void
    {
        foreach ([[1, 'Secourisme', 1], [2, 'Encadrement', 2], [3, 'Logistique et transmissions', 3], [4, 'Permis', 4]] as [$id, $name, $order]) {
            DB::table('equipe')->updateOrInsert(['EQ_ID' => $id], ['EQ_NOM' => $name, 'EQ_ORDER' => $order]);
        }

        $catalogue = [
            // TYPE, description, EQ_ID, expirable, PH_CODE, PH_LEVEL
            ['PSC1', 'Prévention et secours civiques', 1, 1, 'SEC', 1],
            ['PSE1', 'Premiers secours en équipe 1', 1, 1, 'SEC', 2],
            ['PSE2', 'Premiers secours en équipe 2', 1, 1, 'SEC', 3],
            ['FPSC', 'Formateur PSC', 1, 1, null, null],
            ['CE', 'Chef d\'équipe', 2, 0, null, null],
            ['CP', 'Chef de poste', 2, 0, null, null],
            ['CADRE', 'Cadre opérationnel', 2, 0, null, null],
            ['LOG', 'Logisticien', 3, 0, null, null],
            ['TRANS', 'Opérateur transmissions', 3, 0, null, null],
            ['VL', 'Permis voiture', 4, 0, null, null],
            ['PL', 'Permis poids lourd', 4, 0, null, null],
            ['BATEAU', 'Permis bateau', 4, 0, null, null],
        ];

        foreach ($catalogue as $order => [$type, $label, $eq, $expirable, $phCode, $phLevel]) {
            $id = DB::table('poste')->where('TYPE', $type)->value('PS_ID');
            $values = [
                'DESCRIPTION' => $label, 'EQ_ID' => $eq, 'PS_ORDER' => $order + 1,
                'PS_EXPIRABLE' => $expirable, 'DAYS_WARNING' => $expirable ? 60 : 0,
                'PH_CODE' => $phCode, 'PH_LEVEL' => $phLevel,
            ];
            if ($id === null) {
                $id = DB::table('poste')->insertGetId(['TYPE' => $type] + $values, 'PS_ID');
            } else {
                DB::table('poste')->where('PS_ID', $id)->update($values);
            }
            $this->postes[$type] = (int) $id;
        }
    }

    // ── People ────────────────────────────────────────────────────────────────

    private function members(): void
    {
        $user = (int) collect(config('habilitations.base_groups'))->search(fn ($d) => $d['default'] === 'user');
        $admin = (int) collect(config('habilitations.base_groups'))->search(fn ($d) => $d['default'] === 'admin');

        // Named demo accounts: [login, first, last, sex, home, group, [section => role archetype]]
        $named = [
            ['dev.manager', 'Hélène', 'Garnier', 'F', 900, $admin, [900 => 'chef']],
            ['secretariat.vr', 'Nadia', 'Benali', 'F', 900, $user, [900 => 'secretariat']],
            ['chef.drome', 'Julien', 'Roux', 'M', 910, $user, [910 => 'chef']],
            ['log.drome', 'Marc', 'Fabre', 'M', 910, $user, [910 => 'logistique']],
            ['chef.valence', 'Sophie', 'Lambert', 'F', 911, $user, [911 => 'chef', 910 => 'formation']],
            ['benevole.valence', 'Thomas', 'Girard', 'M', 911, $user, [911 => 'membre']],
            ['chef.ardeche', 'Laurent', 'Chabert', 'M', 920, $user, [920 => 'chef']],
            ['chef.isere', 'Camille', 'Perrin', 'F', 930, $user, [930 => 'chef']],
        ];
        foreach ($named as [$login, $first, $last, $sex, $home, $group, $roles]) {
            $pid = $this->member($login, $first, $last, $sex, $home, $group);
            $this->accounts[$login] = $pid;
            foreach ($roles as $section => $archetype) {
                $this->assignRole($pid, $section, $archetype);
            }
        }
        // The director also follows the Drôme delegation closely (multi-site).
        DB::table('ob_personnel_section')->insertOrIgnore(['person_id' => $this->accounts['dev.manager'], 'section_id' => 910]);

        // Volunteers per antenna, plus a couple of delegation staff.
        $counts = [911 => 8, 912 => 7, 913 => 5, 921 => 7, 922 => 6, 931 => 8, 932 => 6, 910 => 2, 920 => 2, 930 => 2];
        $first = ['Léa', 'Hugo', 'Chloé', 'Lucas', 'Manon', 'Nathan', 'Inès', 'Théo', 'Clara', 'Louis', 'Sarah', 'Maxime',
            'Emma', 'Antoine', 'Julie', 'Romain', 'Pauline', 'Nicolas', 'Mathilde', 'Alexandre', 'Océane', 'Quentin',
            'Lucie', 'Kevin', 'Anaïs', 'Baptiste', 'Margaux', 'Damien', 'Elodie', 'Yanis', 'Aurélie', 'Mehdi'];
        $last = ['Martin', 'Bernard', 'Dubois', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau', 'Simon',
            'Laurent', 'Michel', 'Lefebvre', 'Fournier', 'Morel', 'Girard', 'André', 'Mercier', 'Blanc', 'Guérin',
            'Boyer', 'Chevalier', 'François', 'Gauthier', 'Faure', 'Rousseau', 'Brun', 'Arnaud', 'Vidal', 'Rey',
            'Bonnet', 'Fontaine', 'Mathieu', 'Masson', 'Marchand', 'Duval', 'Denis', 'Barbier', 'Meunier', 'Bouvier'];
        $used = [];
        foreach ($counts as $section => $count) {
            for ($i = 0; $i < $count; $i++) {
                do {
                    $f = $first[mt_rand(0, count($first) - 1)];
                    $l = $last[mt_rand(0, count($last) - 1)];
                } while (isset($used[$f.$l]));
                $used[$f.$l] = true;
                $sex = in_array($f, ['Léa', 'Chloé', 'Manon', 'Inès', 'Clara', 'Sarah', 'Emma', 'Julie', 'Pauline',
                    'Mathilde', 'Océane', 'Lucie', 'Anaïs', 'Margaux', 'Elodie', 'Aurélie'], true) ? 'F' : 'M';
                $login = Str::limit(Str::ascii(strtolower($f[0].'.'.$l)), 20, '');
                if (DB::table('pompier')->where('P_CODE', $login)->exists()) {
                    $login = Str::limit(Str::ascii(strtolower($f.'.'.$l)), 20, '');
                }
                $pid = $this->member($login, $f, $l, $sex, $section, $user);
                $this->assignRole($pid, $section, 'membre');
            }
        }

        // Antenna deputies take the "Secouriste" role only; a logistician per delegation.
        foreach ([920 => 921, 930 => 931] as $delegation => $antenna) {
            $this->assignRole($this->bySection[$antenna][0], $delegation, 'logistique');
        }
        foreach ([912, 913, 921, 922, 931, 932] as $antenna) {
            $this->assignRole($this->bySection[$antenna][0], $antenna, 'chef');
        }
    }

    private function member(string $login, string $first, string $last, string $sex, int $section, int $group): int
    {
        $existing = DB::table('pompier')->where('P_CODE', $login)->value('P_ID');
        $pid = $existing !== null ? (int) $existing : $this->nextMember++;
        $born = $this->today->subYears(mt_rand(19, 63))->subDays(mt_rand(0, 364));

        DB::table('pompier')->updateOrInsert(['P_ID' => $pid], [
            'P_CODE' => $login, 'P_PRENOM' => $first, 'P_NOM' => $last, 'P_SEXE' => $sex,
            'P_CIVILITE' => $sex === 'F' ? 2 : 1, 'P_OLD_MEMBER' => 0, 'P_GRADE' => '-', 'P_PROFESSION' => 'SPP',
            'P_STATUT' => mt_rand(1, 12) === 1 ? 'SAL' : 'BEN',
            'P_MDP' => $this->hash, 'P_MDP_EXPIRY' => $this->today->addYears(5)->toDateString(), 'P_PASSWORD_FAILURE' => null,
            'P_SECTION' => $section, 'C_ID' => 0, 'GP_ID' => $group, 'GP_ID2' => 0, 'P_SUPERADMIN' => 0,
            'P_BIRTHDATE' => $born->toDateString(),
            'P_DATE_ENGAGEMENT' => $this->today->subYears(mt_rand(0, 15))->subDays(mt_rand(0, 364))->toDateString(),
            'P_EMAIL' => Str::ascii(strtolower($first.'.'.$last)).'@brigade-vr.test',
            'P_PHONE' => sprintf('06 %02d %02d %02d %02d', mt_rand(10, 99), mt_rand(10, 99), mt_rand(10, 99), mt_rand(10, 99)),
            'P_CITY' => DB::table('section')->where('S_ID', $section)->value('S_CITY'),
            'P_ZIP_CODE' => DB::table('section')->where('S_ID', $section)->value('S_ZIP_CODE'),
            'P_HIDE' => 0, 'P_NB_CONNECT' => 0, 'GP_FLAG1' => 0, 'GP_FLAG2' => 0, 'P_NOSPAM' => 0, 'TP_ID' => 0,
            'NPAI' => 0, 'SUSPENDU' => 0, 'MONTANT_REGUL' => 0, 'P_MAITRE' => 0,
            'P_CREATE_DATE' => $this->today->toDateString(),
            'P_ACCEPT_DATE' => now(), 'P_ACCEPT_DATE2' => now(),
        ]);

        DB::table('ob_personnel_group')->insertOrIgnore(['person_id' => $pid, 'group_id' => $group]);
        DB::table('ob_personnel_section')->insertOrIgnore(['person_id' => $pid, 'section_id' => $section]);
        $this->bySection[$section][] = $pid;

        return $pid;
    }

    private function assignRole(int $pid, int $section, string $archetype): void
    {
        DB::table('ob_user_assignment')->insertOrIgnore([
            'person_id' => $pid, 'section_id' => $section, 'group_id' => $this->roles[$archetype],
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function qualifications(): void
    {
        $chiefs = DB::table('ob_user_assignment')->where('group_id', $this->roles['chef'])->pluck('person_id')->all();
        $trainers = DB::table('ob_user_assignment')->where('group_id', $this->roles['formation'])->pluck('person_id')->all();
        $logisticians = DB::table('ob_user_assignment')->where('group_id', $this->roles['logistique'])->pluck('person_id')->all();

        foreach (array_merge(...array_values($this->bySection)) as $pid) {
            $isChief = in_array($pid, $chiefs, true);
            $q = ['PSC1' => null, 'VL' => null];
            if ($isChief || mt_rand(1, 10) <= 8) {
                $q['PSE1'] = $this->expiry();
                if ($isChief || mt_rand(1, 10) <= 5) {
                    $q['PSE2'] = $q['PSE1'];
                }
            }
            if ($isChief || mt_rand(1, 10) <= 2) {
                $q['CE'] = null;
            }
            if ($isChief) {
                $q['CP'] = null;
                $q['CADRE'] = null;
            }
            if (in_array($pid, $trainers, true) || mt_rand(1, 20) === 1) {
                $q['FPSC'] = $this->today->addMonths(mt_rand(4, 30))->endOfMonth();
            }
            if (in_array($pid, $logisticians, true) || mt_rand(1, 5) === 1) {
                $q['LOG'] = null;
            }
            if (mt_rand(1, 5) === 1) {
                $q['TRANS'] = null;
            }
            if (mt_rand(1, 7) === 1) {
                $q['PL'] = null;
            }
            if (mt_rand(1, 9) === 1) {
                $q['BATEAU'] = null;
            }
            if (mt_rand(1, 12) === 1) {
                unset($q['VL']);
            }

            foreach ($q as $type => $expiry) {
                DB::table('qualification')->insert([
                    'P_ID' => $pid, 'PS_ID' => $this->postes[$type], 'Q_VAL' => '1',
                    'Q_EXPIRATION' => $expiry?->toDateString(),
                    'Q_UPDATED_BY' => $this->accounts['dev.manager'], 'Q_UPDATE_DATE' => now(),
                ]);
            }
        }
    }

    /** PSE recyclage due date: mostly valid, some expiring within 60 days, a few overdue. */
    private function expiry(): CarbonImmutable
    {
        return match (true) {
            mt_rand(1, 10) === 1 => $this->today->subDays(mt_rand(5, 120)),
            mt_rand(1, 6) === 1 => $this->today->addDays(mt_rand(3, 55)),
            default => $this->today->addMonths(mt_rand(3, 14))->endOfMonth(),
        };
    }

    // ── Fleet, material, consumables ──────────────────────────────────────────

    private function fleet(): void
    {
        foreach ([
            ['VPSP', 'Véhicule de premiers secours à personnes', 4],
            ['VTU', 'Véhicule tous usages', 3],
            ['BLS', 'Bateau léger de sauvetage', 4],
        ] as [$code, $label, $seats]) {
            DB::table('type_vehicule')->insertOrIgnore([
                'TV_CODE' => $code, 'TV_LIBELLE' => $label, 'TV_NB' => $seats, 'TV_USAGE' => 'SECOURS',
                'TV_ICON' => 'images/vehicules/icones/VL.png',
            ]);
        }

        // Crew roles (Équipages) of the demo vehicle types, only where none are defined.
        foreach (['VPSP' => [["chef d'agrès", 'CE'], ['conducteur', 'VL'], ['équipier', 'PSE2'], ['équipier', 'PSE1']],
            'VTU' => [['chef', 'CE'], ['conducteur', 'VL']]] as $code => $roles) {
            if (! DB::table('type_vehicule_role')->where('TV_CODE', $code)->exists()) {
                foreach ($roles as $i => [$name, $poste]) {
                    DB::table('type_vehicule_role')->insert(['TV_CODE' => $code, 'ROLE_ID' => $i + 1, 'ROLE_NAME' => $name, 'PS_ID' => $this->postes[$poste]]);
                }
            }
        }

        // section, type, call sign, model, plate, position, insurance due in N days
        $vehicles = [
            [900, 'VL', 'VL PC 1', 'Duster', 'GA-101-VR', 'OP', 200],
            [900, 'VTP', 'VTP 1', 'Master', 'GA-102-VR', 'OP', 120],
            [910, 'VPSP', 'VPSP 26-1', 'Sprinter', 'GB-261-VR', 'OP', 300],
            [910, 'VPSP', 'VPSP 26-2', 'Sprinter', 'GB-262-VR', 'OP', 25],
            [910, 'VTU', 'VTU 26', 'Trafic', 'GB-263-VR', 'OP', 150],
            [910, 'BLS', 'BLS 26', 'Zodiac MK3', 'BAT-26-01', 'OP', 90],
            [911, 'VL', 'VL 26-VAL', 'Clio', 'GB-264-VR', 'OP', 180],
            [913, 'VLHR', 'VLHR 26-DIE', 'Hilux', 'GB-265-VR', 'LIM', 60],
            [920, 'VPSP', 'VPSP 07-1', 'Sprinter', 'GC-071-VR', 'OP', 210],
            [920, 'BLS', 'BLS 07', 'Zodiac MK3', 'BAT-07-01', 'OP', 240],
            [922, 'VL', 'VL 07-AUB', 'Berlingo', 'GC-072-VR', 'PAN', 100],
            [930, 'VPSP', 'VPSP 38-1', 'Sprinter', 'GD-381-VR', 'REV', -4],
            [930, 'VTU', 'VTU 38', 'Trafic', 'GD-382-VR', 'OP', 270],
            [931, 'VL', 'VL 38-GRE', 'Clio', 'GD-383-VR', 'OP', 160],
        ];
        // A busy fleet for the key board: more vehicles in every section, mostly operational.
        $fleet = [
            'VL' => ['Clio', 'Berlingo', 'Duster', 'Partner'], 'VTU' => ['Trafic', 'Transit'], 'VPSP' => ['Sprinter', 'Master'],
            'VTP' => ['Master', 'Boxer'], 'VLHR' => ['Hilux', 'Ranger'],
        ];
        $towns = [900 => 'REG', 910 => '26', 911 => 'VAL', 912 => 'MON', 913 => 'DIE', 920 => '07', 921 => 'PRI', 922 => 'AUB', 930 => '38', 931 => 'GRE', 932 => 'VIE'];
        $n = 200;
        foreach ($towns as $section => $tag) {
            foreach (array_slice(array_keys($fleet), 0, $section % 3 === 0 ? 5 : 4) as $i => $type) {
                $n++;
                $vehicles[] = [$section, $type, sprintf('%s %s-%02d', $type, $tag, $i + 2), $fleet[$type][$n % count($fleet[$type])],
                    sprintf('GF-%03d-VR', $n), $n % 17 === 0 ? 'PAN' : ($n % 11 === 0 ? 'LIM' : 'OP'), 40 + ($n * 7) % 300];
            }
        }
        foreach ($vehicles as [$section, $type, $callSign, $model, $plate, $position, $insurance]) {
            DB::table('vehicule')->insert([
                'V_ID' => $this->nextAsset++, 'TV_CODE' => $type, 'V_INDICATIF' => $callSign, 'V_MODELE' => $model,
                'V_IMMATRICULATION' => $plate, 'VP_ID' => $position, 'S_ID' => $section,
                'V_ANNEE' => (int) $this->today->year - mt_rand(1, 9), 'V_KM' => mt_rand(8000, 140000),
                'V_ASS_DATE' => $this->today->addDays($insurance)->toDateString(),
                'V_CT_DATE' => $this->today->addDays(mt_rand(40, 500))->toDateString(),
                'V_REV_DATE' => $this->today->addDays(mt_rand(20, 300))->toDateString(),
                'V_EXTERNE' => 0, 'V_FLAG1' => 0, 'V_FLAG2' => 0, 'V_FLAG3' => 0, 'V_FLAG4' => 0,
                'V_COMMENT' => $position === 'PAN' ? 'Embrayage HS, en attente du garage.' : null,
            ]);
        }

        // section, TM_ID, count, model, storage
        $material = [
            [900, 13, 1, 'Valise PC 150 MHz', 'Direction régionale'],
            [900, 5, 60, 'Lits picots', 'Entrepôt régional'],
            [900, 32, 120, 'Couvertures de survie et laine', 'Entrepôt régional'],
            [900, 20, 4, 'Tentes 6x3 m', 'Entrepôt régional'],
            [910, 52, 3, 'Motopompe 60 m³/h', 'Local délégation'],
            [910, 16, 2, 'Groupe électrogène 6 kVA', 'Local délégation'],
            [910, 56, 4, 'Vide-cave électrique', 'Local délégation'],
            [910, 10, 8, 'Radio 150 MHz', 'Local délégation'],
            [920, 52, 2, 'Motopompe 60 m³/h', 'Local délégation'],
            [920, 16, 1, 'Groupe électrogène 6 kVA', 'Local délégation'],
            [930, 16, 1, 'Groupe électrogène 3 kVA', 'Local délégation'],
            [930, 44, 4, 'Trépied halogène', 'Local délégation'],
        ];
        foreach ([911, 912, 913, 921, 922, 931, 932] as $antenna) {
            $material[] = [$antenna, 2, 2, 'Sac lot A', 'Local antenne'];
            $material[] = [$antenna, 6, 1, 'DAE', 'Local antenne'];
        }
        foreach ($material as [$section, $type, $count, $model, $storage]) {
            DB::table('materiel')->insert([
                'MA_ID' => $this->nextAsset++, 'TM_ID' => $type, 'MA_NB' => $count, 'MA_MODELE' => $model,
                'MA_LIEU_STOCKAGE' => $storage, 'S_ID' => $section, 'VP_ID' => 'OP', 'MA_EXTERNE' => 0,
                'MA_ANNEE' => (int) $this->today->year - mt_rand(0, 6), 'MA_ADDED' => now(),
            ]);
        }

        // section, TC_ID, label, stock, minimum, best-before in N days
        $consumables = [
            [900, 1, 'Eau en bouteille 1,5 L', 180, 400, 300],
            [900, 3, 'Soupe déshydratée', 90, 60, 200],
            [900, 7, 'Gobelets', 300, 200, null],
            [910, 24, 'Gasoil groupes électrogènes (L)', 40, 100, null],
            [910, 12, 'Compresses stériles', 150, 100, 18],
            [911, 21, 'Solution hydro-alcoolique', 6, 10, 240],
            [920, 12, 'Compresses stériles', 80, 100, -10],
            [930, 15, 'Masques haute concentration adulte', 25, 20, 400],
        ];
        $consumableId = self::ID_FIRST;
        foreach ($consumables as [$section, $type, $label, $stock, $min, $days]) {
            DB::table('consommable')->insert([
                'C_ID' => $consumableId++, 'S_ID' => $section, 'TC_ID' => $type, 'C_DESCRIPTION' => $label,
                'C_NOMBRE' => $stock, 'C_MINIMUM' => $min,
                'C_DATE_PEREMPTION' => $days === null ? null : $this->today->addDays($days)->toDateString(),
                'C_LIEU_STOCKAGE' => 'Réserve',
            ]);
        }
    }

    // ── Activities ────────────────────────────────────────────────────────────

    private function events(): void
    {
        $vehicle = fn (string $callSign) => (int) DB::table('vehicule')->where('V_INDICATIF', $callSign)->value('V_ID');
        $material = fn (int $section, int $type) => (int) DB::table('materiel')->where('S_ID', $section)->where('TM_ID', $type)->value('MA_ID');
        $drome = array_merge($this->bySection[910], $this->bySection[911], $this->bySection[912], $this->bySection[913]);
        $ardeche = array_merge($this->bySection[920], $this->bySection[921], $this->bySection[922]);
        $isere = array_merge($this->bySection[930], $this->bySection[931], $this->bySection[932]);
        $staff = [$this->accounts['dev.manager'], $this->accounts['secretariat.vr'], $this->accounts['chef.drome'],
            $this->accounts['chef.ardeche'], $this->accounts['chef.isere'], $this->accounts['log.drome']];

        // The crisis: day-by-day shifts from D-2 to D+2.
        $this->event(960001, 'REN', 900, 'dev.manager', 'Crue de la Drôme : dispositif régional', 'Livron-sur-Drôme / Loriol',
            $this->days(-2, 4, '07:00', '19:00'), $drome, perShift: 9,
            comment: 'Vigilance rouge crues. Évacuations préventives en basse vallée de la Drôme, reconnaissance des zones inondées, pompage chez les particuliers. Point de situation quotidien à 8 h en cellule de crise.',
            vehicles: [$vehicle('VPSP 26-1'), $vehicle('VPSP 26-2'), $vehicle('VTU 26'), $vehicle('BLS 26'), $vehicle('VL PC 1')],
            material: [[$material(910, 52), 3], [$material(910, 16), 2], [$material(910, 56), 4], [$material(910, 10), 8]],
            extra: ['E_ALLOW_REINFORCEMENT' => 1, 'E_NB' => 20, 'E_CONTACT_LOCAL' => 'PC mairie de Livron', 'E_CONTACT_TEL' => '04 75 00 99 99']);

        $this->event(960002, 'REN', 920, 'chef.ardeche', 'Renfort Ardèche vers la Drôme', 'Loriol-sur-Drôme',
            $this->days(-1, 3, '06:30', '20:00'), $ardeche, perShift: 6, parent: 960001,
            vehicles: [$vehicle('VPSP 07-1'), $vehicle('BLS 07')], material: [[$material(920, 52), 2]]);

        $this->event(960003, 'REN', 930, 'chef.isere', 'Renfort Isère vers la Drôme', 'Livron-sur-Drôme',
            $this->days(0, 3, '06:30', '20:00'), $isere, perShift: 5, parent: 960001,
            vehicles: [$vehicle('VTU 38')], material: [[$material(930, 16), 1], [$material(930, 44), 4]]);

        $this->event(960004, 'MLA', 910, 'log.drome', 'Hébergement d\'urgence, gymnase de Livron', 'Gymnase municipal, Livron-sur-Drôme',
            $this->days(-1, 5, '19:00', '08:00'), $drome, perShift: 4,
            comment: '120 personnes évacuées accueillies. Distribution de repas chauds, lits picots, couvertures.',
            material: [[$material(900, 5), 60], [$material(900, 32), 120]],
            extra: ['E_REPAS' => 1]);

        $this->event(960005, 'REU', 900, 'dev.manager', 'Cellule de crise régionale : point de situation', 'Direction régionale, Valence',
            $this->days(-2, 5, '08:00', '09:00'), $staff, perShift: 6, all: true);

        $this->event(960006, 'MC', 900, 'secretariat.vr', 'Main courante : crue de la Drôme', 'Direction régionale, Valence',
            $this->days(-2, 5, '00:00', '23:59'), [$this->accounts['secretariat.vr']], perShift: 1, all: true);

        $this->event(960007, 'REU', 900, 'dev.manager', 'RETEX crue de la Drôme', 'Direction régionale, Valence',
            [[10, 10, '18:30', '21:00']], $staff, perShift: 4);

        // A client for the public PSC1 course (Facturation).
        DB::table('company')->where('C_ID', self::CLIENT_ID)->delete();
        DB::table('company')->insert([
            'C_ID' => self::CLIENT_ID, 'TC_CODE' => 'MAIRIE', 'C_NAME' => 'Mairie de Privas', 'S_ID' => 920,
            'C_ADDRESS' => '1 place de l\'Hôtel de Ville', 'C_ZIP_CODE' => '07000', 'C_CITY' => 'Privas',
            'C_EMAIL' => 'accueil@mairie-privas.test', 'C_PHONE' => '04 75 00 00 07', 'C_CONTACT_NAME' => 'Mme Arnaud',
            'C_CREATED_BY' => $this->accounts['dev.manager'], 'C_CREATE_DATE' => $this->today->toDateString(),
        ]);

        // The trail organiser, for its DPS convention; sports activities print one.
        DB::table('company')->where('C_ID', self::TRAIL_CLIENT_ID)->delete();
        DB::table('company')->insert([
            'C_ID' => self::TRAIL_CLIENT_ID, 'TC_CODE' => 'ASSOC', 'C_NAME' => 'Association Trail des Monts d\'Ardèche', 'S_ID' => 920,
            'C_ADDRESS' => '12 rue du Serre', 'C_ZIP_CODE' => '07210', 'C_CITY' => 'Saint-Lager-Bressac',
            'C_EMAIL' => 'contact@trail-ardeche.test', 'C_PHONE' => '04 75 00 00 21', 'C_CONTACT_NAME' => 'M. Faure, président',
            'C_CREATED_BY' => $this->accounts['dev.manager'], 'C_CREATE_DATE' => $this->today->toDateString(),
        ]);
        DB::table('type_evenement')->where('TE_CODE', 'SPO')->update(['CONVENTION' => 1]);

        // A client of the regional direction, so its list and record are not empty.
        DB::table('company')->where('C_ID', self::REGION_CLIENT_ID)->delete();
        DB::table('company')->insert([
            'C_ID' => self::REGION_CLIENT_ID, 'TC_CODE' => 'MAIRIE', 'C_NAME' => 'Mairie de Valence', 'S_ID' => 900,
            'C_ADDRESS' => '1 place de la Liberté', 'C_ZIP_CODE' => '26000', 'C_CITY' => 'Valence',
            'C_EMAIL' => 'accueil@mairie-valence.test', 'C_PHONE' => '04 75 00 00 26', 'C_CONTACT_NAME' => 'M. Roux, service des sports',
            'C_CREATED_BY' => $this->accounts['dev.manager'], 'C_CREATE_DATE' => $this->today->toDateString(),
        ]);

        // Business as usual around the crisis.
        $pse1 = $this->postes['PSE1'];
        $this->event(960010, 'FOR', 911, 'chef.valence', 'Recyclage PSE1', 'Antenne de Valence',
            [[9, 9, '08:30', '17:30'], [10, 10, '08:30', '12:30']], $this->bySection[911], perShift: 5,
            extra: ['PS_ID' => $pse1, 'TF_CODE' => 'R', 'E_NB' => 12]);
        $this->event(960011, 'FOR', 921, 'chef.ardeche', 'Initiation PSC1 grand public', 'Salle des fêtes de Privas',
            [[14, 14, '09:00', '17:00']], array_slice($this->bySection[921], 0, 2), perShift: 2,
            extra: ['PS_ID' => $this->postes['PSC1'], 'TF_CODE' => 'I', 'E_OPEN_TO_EXT' => 1, 'E_NB' => 10, 'C_ID' => self::CLIENT_ID, 'E_TARIF' => 60]);
        $this->event(960012, 'SPO', 920, 'chef.ardeche', 'Trail des Monts d\'Ardèche : poste de secours', 'Col de l\'Escrinet',
            [[21, 21, '06:00', '18:00']], array_slice($this->bySection[922], 0, 3), perShift: 3,
            comment: 'Besoin de 10 secouristes dont 2 chefs d\'équipe. Inscriptions ouvertes.', extra: [
                'E_NB' => 10, 'C_ID' => self::TRAIL_CLIENT_ID, 'E_CONVENTION' => 'DPS-07-2026-014', 'E_NB_VPSP' => 1, 'E_NB_AUTRES_VEHICULES' => 1,
                'E_REPAS' => 1, 'E_TRANSPORT' => 0, 'E_CONTACT_LOCAL' => 'M. Faure', 'E_CONTACT_TEL' => '06 00 00 00 21',
                'E_MOYENS_INSTALLATION' => 'Une tente de 3 x 3 m au départ, un point d\'eau et un accès véhicule au col.',
            ]);
        $this->event(960013, 'GAR', 930, 'chef.isere', 'Garde week-end : délégation de l\'Isère', 'Local de Grenoble',
            [[$this->daysUntilSaturday(), $this->daysUntilSaturday() + 1, '08:00', '20:00']], $this->bySection[931], perShift: 4);
        $this->event(960014, 'TEC', 930, 'chef.isere', 'Révision VPSP 38-1', 'Garage partenaire, Échirolles',
            [[5, 5, '09:00', '12:00']], [$this->bySection[930][0]], perShift: 1, vehicles: [$vehicle('VPSP 38-1')]);
        $this->event(960015, 'CER', 910, 'chef.drome', 'Remerciement des bénévoles mobilisés', 'Mairie de Livron-sur-Drôme',
            [[35, 35, '18:00', '20:00']], $drome, perShift: 12);

        // History.
        $this->event(960020, 'DIV', 913, 'chef.drome', 'Exercice plan communal de sauvegarde, Die', 'Die',
            [[-30, -30, '09:00', '16:00']], $this->bySection[913], perShift: 5, closed: true);
        $this->event(960021, 'SPO', 911, 'chef.valence', 'Foulées valentinoises : poste de secours', 'Parc Jouvet, Valence',
            [[-15, -15, '07:30', '13:00']], $this->bySection[911], perShift: 6, closed: true, vehicles: [$vehicle('VPSP 26-1')]);
    }

    // ── A fully stocked activity (D8 desk) ───────────────────────────────────

    /**
     * 960008: a DPS where every part of the activity holds data, so the desk
     * shows each object filled: positions, absent member, vehicles, material,
     * reinforcements, options and answers, main courante, teams on the map,
     * victims with their full assessment, a reception centre, files, a quote
     * and a replacement request.
     */
    private function fullActivity(): void
    {
        $code = 960008;
        // Legacy eBrigade ships a DPS type (type_bilan has its rows); add it where missing.
        if (! DB::table('type_evenement')->where('TE_CODE', 'DPS')->exists()) {
            $gar = (array) DB::table('type_evenement')->where('TE_CODE', 'GAR')->first();
            DB::table('type_evenement')->insert(array_merge($gar, [
                'TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Dispositif prévisionnel de secours', 'CLIENT' => 1, 'TE_DPS' => 1,
                'CONVENTION' => 1, 'TE_MAP' => 1, 'TE_VICTIMES' => 1, 'TE_MAIN_COURANTE' => 1, 'REMPLACEMENT' => 1,
            ]));
        }
        $vehicle = fn (string $callSign) => (int) DB::table('vehicule')->where('V_INDICATIF', $callSign)->value('V_ID');
        $material = fn (int $section, int $type) => (int) DB::table('materiel')->where('S_ID', $section)->where('TM_ID', $type)->value('MA_ID');
        $drome = array_merge($this->bySection[910], $this->bySection[911], $this->bySection[912]);
        $chief = $this->accounts['chef.drome'];

        $this->event($code, 'DPS', 910, 'chef.drome', 'Foire de Crest : dispositif de secours', 'Champ de foire, Crest',
            [[-1, -1, '08:00', '20:00'], [0, 0, '08:00', '20:00'], [1, 1, '08:00', '22:00']], $drome, perShift: 10,
            comment: '15 000 visiteurs attendus sur trois jours. Poste de secours sous la halle, une équipe mobile à pied, un VPSP en réserve à l\'entrée nord. Briefing à 7 h 45 au poste.',
            vehicles: [$vehicle('VPSP 26-1'), $vehicle('VPSP 26-2'), $vehicle('VTU 26'), $vehicle('VL 26-VAL')],
            material: [[$material(910, 52), 2], [$material(910, 16), 1], [$material(910, 56), 3], [$material(910, 10), 6]],
            extra: ['E_ALLOW_REINFORCEMENT' => 1, 'E_NB' => 12, 'C_ID' => self::CLIENT_ID, 'E_TARIF' => 0,
                'E_CONVENTION' => 'DPS-26-2026-031', 'E_NB_VPSP' => 2, 'E_NB_AUTRES_VEHICULES' => 2, 'E_REPAS' => 1,
                'E_CONTACT_LOCAL' => 'M. Bonnet, comité des fêtes', 'E_CONTACT_TEL' => '06 00 00 00 31',
                'E_MOYENS_INSTALLATION' => 'Halle couverte avec point d\'eau et électricité, accès véhicules par la rue du Champ de foire.']);
        DB::table('evenement')->where('E_CODE', $code)->update(['E_ADDRESS' => 'Place du Champ de foire, 26400 Crest']);

        // Required positions on each shift, one member marked absent.
        foreach ([1, 2, 3] as $eh) {
            foreach (['CE' => 2, 'PSE2' => 4, 'PSE1' => 4, 'VL' => 2] as $poste => $nb) {
                DB::table('evenement_competences')->insert(['E_CODE' => $code, 'EH_ID' => $eh, 'PS_ID' => $this->postes[$poste], 'NB' => $nb]);
            }
        }
        $absent = DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => 2])->orderBy('P_ID')->value('P_ID');
        DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => 2, 'P_ID' => $absent])->update(['EP_ABSENT' => 1, 'EP_EXCUSE' => 1]);
        DB::table('evenement_chef')->insertOrIgnore(['E_CODE' => $code, 'E_CHEF' => $this->accounts['chef.valence']]);

        // Reinforcements answering the activity.
        $this->event(960016, 'REN', 911, 'chef.valence', 'Renfort Valence : équipe mobile foire de Crest', 'Champ de foire, Crest',
            [[0, 0, '10:00', '20:00']], $this->bySection[911], perShift: 4, parent: $code, vehicles: [$vehicle('VL 26-VAL')]);
        $this->event(960017, 'REN', 920, 'chef.ardeche', 'Renfort Ardèche : binôme PSE2 nocturne', 'Champ de foire, Crest',
            [[1, 1, '16:00', '22:00']], array_slice($this->bySection[921], 0, 2), perShift: 2, parent: $code);

        // Registration options and answers.
        $options = [
            ['Repas du midi', 'Pris en charge par le comité des fêtes', 'checkbox'],
            ['Taille de polo', 'Pour la dotation de l\'événement', 'text'],
            ['Arrivée prévue', 'Heure d\'arrivée au poste', 'hour'],
        ];
        $participants = DB::table('evenement_participation')->where('E_CODE', $code)->distinct()->pluck('P_ID')->all();
        foreach ($options as $i => [$title, $comment, $type]) {
            $eo = (int) DB::table('evenement_option')->insertGetId(['E_CODE' => $code, 'EO_TITLE' => $title, 'EO_COMMENT' => $comment, 'EO_TYPE' => $type, 'EO_ORDER' => $i + 1, 'EOG_ID' => 0], 'EO_ID');
            foreach (array_slice($participants, 0, 8) as $j => $pid) {
                DB::table('evenement_option_choix')->insert(['EO_ID' => $eo, 'P_ID' => $pid, 'E_CODE' => $code,
                    'EOC_VALUE' => match ($type) {
                        'checkbox' => '1', 'text' => ['S', 'M', 'L', 'XL'][$j % 4], default => sprintf('07:%02d', 30 + $j * 3)
                    }]);
            }
        }

        // Teams on the ground, with their status.
        foreach ([[1, 'Poste de secours', 1, 'Halle du champ de foire'], [2, 'Équipe mobile 1', 5, 'Allée des forains'], [3, 'Équipe mobile 2', 7, 'Parking nord'], [4, 'VPSP réserve', 6, 'Entrée nord']] as [$ee, $name, $status, $where]) {
            DB::table('evenement_equipe')->insert(['E_CODE' => $code, 'EE_ID' => $ee, 'EE_NAME' => $name, 'EE_ORDER' => $ee, 'EE_DESCRIPTION' => null, 'EE_ADDRESS' => $where, 'IS_ID' => $status]);
        }
        DB::table('evenement_participation')->where('E_CODE', $code)->update(['EE_ID' => DB::raw('1 + (P_ID % 4)')]);

        // Main courante: messages and interventions over the first two days.
        $day = fn (int $d, string $t) => $this->today->addDays($d)->setTimeFromTimeString($t);
        $log = function (string $type, CarbonImmutable $at, string $title, string $text, bool $important = false, ?string $address = null) use ($code, $chief): int {
            return (int) DB::table('evenement_log')->insertGetId([
                'E_CODE' => $code, 'TEL_CODE' => $type, 'EL_IMPORTANT' => $important ? 1 : 0, 'EL_IMPRIMER' => 1,
                'EL_DEBUT' => $at, 'EL_SLL' => $type === 'I' ? $at->addMinutes(4)->format('H:i:s') : null, 'EL_FIN' => $type === 'I' ? $at->addMinutes(40) : null,
                'EL_ADDRESS' => $address, 'EL_ORIGINE' => $type === 'I' ? 'Public' : 'PC', 'EL_DESTINATAIRE' => 'Chef de poste',
                'EL_TITLE' => $title, 'EL_COMMENTAIRE' => $text, 'EL_RESPONSABLE' => $chief, 'EL_DATE_ADD' => $at, 'EL_AUTHOR' => $chief,
            ], 'EL_ID');
        };
        $log('M', $day(-1, '07:50'), 'Prise de poste', 'Poste ouvert, 10 secouristes présents, liaison radio établie avec le PC de la mairie.');
        $fall = $log('I', $day(-1, '10:12'), 'Chute d\'un visiteur', 'Homme de 67 ans, chute de sa hauteur devant le stand 42, douleur au poignet droit.', false, 'Allée des forains, stand 42');
        $faint = $log('I', $day(-1, '13:40'), 'Malaise sous la halle', 'Femme de 34 ans, malaise vagal, chaleur. Prise en charge au poste.', false, 'Halle du champ de foire');
        $log('M', $day(-1, '15:05'), 'Point de situation', 'Affluence forte, 2 interventions, pas de renfort nécessaire.');
        $burn = $log('I', $day(0, '11:25'), 'Brûlure stand de restauration', 'Employé de 22 ans, brûlure de l\'avant-bras par huile chaude. Évacué par nos soins vers le CH de Crest.', true, 'Stand de restauration, allée centrale');
        $child = $log('I', $day(0, '16:50'), 'Enfant égaré', 'Enfant de 7 ans retrouvé seul près du manège, confié au centre d\'accueil en attendant ses parents.', false, 'Manège, parking nord');
        $log('M', $day(0, '18:30'), 'Demande de renfort', 'Renfort de deux PSE2 demandé pour la soirée de demain (concert).', true);
        foreach ([[$fall, [2]], [$faint, [1]], [$burn, [4, 1]], [$child, [3]]] as [$el, $teams]) {
            foreach ($teams as $ee) {
                DB::table('intervention_equipe')->insert(['EL_ID' => $el, 'E_CODE' => $code, 'EE_ID' => $ee]);
            }
        }

        // Reception centre and victims, every sheet filled in.
        $cav = (int) DB::table('centre_accueil_victime')->insertGetId(['E_CODE' => $code, 'CAV_NAME' => 'Poste de secours de la halle',
            'CAV_ADDRESS' => 'Halle du champ de foire, Crest', 'CAV_COMMENTAIRE' => 'Six lits picots, point d\'eau, coin enfants.', 'CAV_RESPONSABLE' => $chief, 'CAV_OUVERT' => 1], 'CAV_ID');
        $victims = [
            [$fall, 0, 1, 'MARTIN', 'Gérard', 'M', 67, '12 rue des Remparts, 26400 Crest', ['VI_SOINS' => 1, 'VI_TRAUMATISME' => 1, 'VI_TRANSPORT' => 1, 'T_CODE' => 'AP', 'D_CODE' => 'HOSP'], '11:05:00',
                'Douleur poignet droit, déformation, immobilisé par attelle. Transport en ambulance privée vers le CH de Crest.',
                [10 => 1, 20 => 1, 130 => 'Oui', 140 => 1, 200 => 1, 230 => 4, 240 => 5, 250 => 6, 300 => 'Oui', 310 => 16, 320 => 'Oui', 330 => 'Oui', 340 => 'Oui', 390 => 98,
                    400 => 'Oui', 410 => 88, 420 => 'Oui', 430 => 'Oui', 440 => 'Oui', 450 => '14/8', 480 => 1, 500 => 7, 510 => 34, 520 => 1, 530 => 4,
                    620 => 1, 660 => 1, 688 => 1, 1050 => 1, 1060 => 4, 1070 => 2, 1072 => '11:05', 1075 => 'Urgences du CH de Crest', 1200 => '10:30', 1220 => 'Victime calme, coopérante. Pouls radial présent sous l\'attelle.',
                    1900 => '06 00 00 10 01', 1910 => 'Mme Martin (épouse)']],
            [$faint, 0, 2, 'ROCHE', 'Amélie', 'F', 34, '4 chemin du Pré, 26400 Aouste-sur-Sye', ['VI_MALAISE' => 1, 'VI_SOINS' => 1, 'VI_REPOS' => 1, 'VI_REPARTI' => 1], null,
                'Malaise vagal à la chaleur, allongée, jambes surélevées, resucrée. Repartie par ses propres moyens après 40 minutes.',
                [10 => 4, 20 => 3, 130 => 'Oui', 140 => 2, 200 => 1, 230 => 4, 240 => 5, 250 => 6, 300 => 'Oui', 310 => 20, 320 => 'Oui', 390 => 99,
                    400 => 'Oui', 410 => 56, 420 => 'Oui', 430 => 'Oui', 440 => 'Non', 450 => '9/6', 470 => 1, 480 => 2, 540 => 'Pas d\'antécédent. A peu mangé ce matin.',
                    650 => 1, 800 => 36.8, 810 => 0.82, 1100 => 1, 1200 => '13:55', 1220 => 'Constantes normalisées à 14 h 15.']],
            [$burn, 0, 3, 'BENSAÏD', 'Karim', 'M', 22, '7 avenue Jean Jaurès, 26400 Crest', ['VI_SOINS' => 1, 'VI_TRAUMATISME' => 1, 'VI_TRANSPORT' => 1, 'VI_MEDICALISE' => 1, 'T_CODE' => 'ASS', 'D_CODE' => 'HOSP'], '12:20:00',
                'Brûlure du 2e degré de l\'avant-bras gauche (environ 3 %). Refroidie 15 minutes, pansement, avis SAMU, évacué par notre VPSP.',
                [10 => 3, 20 => 1, 130 => 'Oui', 140 => 1, 230 => 4, 240 => 5, 250 => 6, 300 => 'Oui', 310 => 22, 390 => 99, 400 => 'Oui', 410 => 104, 450 => '13/7',
                    500 => 2, 510 => 31, 520 => 2, 530 => 5, 687 => 1, 1020 => 1, 1050 => 1, 1060 => 1, 1070 => 2, 1072 => '12:20', 1200 => '11:35', 1210 => '11:40',
                    1220 => 'Douleur forte calmée après refroidissement. Bijoux retirés.', 1900 => '06 00 00 10 03', 1910 => 'Gérant du stand']],
            [$child, $cav, 4, 'PETIT', 'Lucas', 'M', 7, null, ['VI_INFORMATION' => 1, 'VI_IMPLIQUE' => 1, 'VI_ALIMENTATION' => 1], null,
                'Enfant égaré, rassuré, goûter donné. Remis à sa mère à 17 h 35 sur présentation d\'une pièce d\'identité.',
                [2000 => 0, 2012 => 1, 2016 => 1, 2030 => 1, 2035 => 1, 2100 => 2, 2103 => 'Calme après dix minutes, joue au coin enfants.', 2129 => 0, 2130 => 1, 1900 => '06 00 00 10 04', 1910 => 'Mme Petit (mère)']],
        ];
        foreach ($victims as [$el, $centre, $num, $name, $first, $sex, $age, $address, $flags, $hospital, $comment, $answers]) {
            $vi = (int) DB::table('victime')->insertGetId(array_merge([
                'EL_ID' => $el, 'CAV_ID' => $centre, 'VI_NUMEROTATION' => $num, 'VI_NOM' => $name, 'VI_PRENOM' => $first, 'VI_SEXE' => $sex,
                'VI_AGE' => $age, 'VI_BIRTHDATE' => $this->today->subYears($age)->subDays(40 * $num)->toDateString(), 'VI_ADDRESS' => $address, 'VI_PAYS' => 65,
                'VI_COMMENTAIRE' => $comment, 'HEURE_HOPITAL' => $hospital, 'IDENTIFICATION' => 'CREST-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT),
                'CAV_ENTREE' => $centre ? $day(0, '16:55') : null, 'CAV_SORTIE' => $centre ? $day(0, '17:35') : null, 'CAV_RAISON' => $centre ? 'Remis à sa mère' : null, 'CAV_REGULATED' => 1,
            ], $flags), 'VI_ID');
            foreach ($answers as $param => $value) {
                if ($value !== 0) {
                    DB::table('bilan_victime')->insert(['V_ID' => $vi, 'BVP_ID' => $param, 'BVP_VALUE' => (string) $value]);
                }
            }
        }
        foreach (DB::table('type_bilan')->where('TE_CODE', 'DPS')->get() as $i => $field) {
            DB::table('bilan_evenement')->insert(['E_CODE' => $code, 'TB_NUM' => $field->TB_NUM, 'BE_VALUE' => [3, 2, 1][$i] ?? 1]);
        }

        // SITAC: the activity, a drawing (PC, gathering point, access, perimeter, sector label), teams,
        // interventions and the centre.
        $at = fn (float $dLat, float $dLng) => ['LAT' => 44.7285 + $dLat, 'LNG' => 5.0225 + $dLng];
        $geo = fn (string $type, int $id, array $pos, ?string $comment = null, ?int $zoom = null) => DB::table('geolocalisation')->insert(
            ['TYPE' => $type, 'CODE' => $code, 'CODE2' => $id, 'ZOOMLEVEL' => $zoom, 'MAPTYPEID' => null, 'COMMENT' => $comment] + $pos);
        $geo('E', 0, $at(0, 0), null, 17);
        $lngLat = fn (float $dLat, float $dLng) => [5.0225 + $dLng, 44.7285 + $dLat];
        $feature = fn (string $kind, string $symbol, array $geometry, ?string $label, array $style) => DB::table('ob_sitac_feature')->insert([
            'e_code' => $code, 'kind' => $kind, 'symbol' => $symbol, 'geometry' => json_encode($geometry), 'label' => $label, 'style' => json_encode($style),
            'created_by' => $chief, 'updated_by' => $chief, 'created_at' => now(), 'updated_at' => now()]);
        if (Schema::hasTable('ob_sitac_feature')) {
            // Drawn with the graphic chart: PC, PRV, access, security perimeter, sensitive point, sector label, north.
            $feature('point', 'means.pc', ['type' => 'Point', 'coordinates' => $lngLat(0.0006, -0.0012)], 'PC', ['color' => 'magenta', 'level' => 3]);
            $feature('point', 'means.infra', ['type' => 'Point', 'coordinates' => $lngLat(-0.0011, 0.0016)], 'Point de rassemblement des victimes', ['color' => 'green', 'code' => 'PRV']);
            $feature('point', 'danger.target', ['type' => 'Point', 'coordinates' => $lngLat(0.0004, 0.0004)], 'Public de la foire', ['color' => 'green']);
            $feature('area', 'action.defense_perimeter', ['type' => 'Polygon', 'coordinates' => [array_map(fn ($p) => $lngLat($p[0], $p[1]),
                [[0.0018, -0.0021], [0.0019, 0.0022], [-0.0016, 0.0024], [-0.0017, -0.0019], [0.0018, -0.0021]])]], 'Périmètre de la foire', ['color' => 'green']);
            $feature('line', 'route.penetrante', ['type' => 'LineString', 'coordinates' => [$lngLat(0.0030, 0.0009), $lngLat(0.0014, 0.0009)]], 'Accès secours, entrée nord', ['color' => 'black']);
            $feature('text', 'free.text', ['type' => 'Point', 'coordinates' => $lngLat(-0.0002, -0.0016)], 'Secteur Ouest', ['color' => 'magenta', 'rotation' => 0]);
            $feature('point', 'context.north', ['type' => 'Point', 'coordinates' => $lngLat(0.0016, -0.0030)], null, ['color' => 'black']);
        }
        foreach ([[1, 0, 0], [2, -0.0007, -0.0010], [3, 0.0012, 0.0011], [4, 0.0015, 0.0006]] as [$ee, $a, $b]) {
            $geo('Q', $ee, $at($a, $b));
        }
        foreach ([[$fall, -0.0008, -0.0012], [$faint, 0.0001, 0.0002], [$burn, -0.0003, 0.0009], [$child, 0.0011, 0.0013]] as [$el, $a, $b]) {
            $geo('I', $el, $at($a, $b));
        }
        $geo('C', $cav, $at(0.0002, -0.0003));

        // Timeline: three frozen situations as the post was set up, for the replay.
        $sitac = app(SitacService::class);
        $event = $sitac->event($code);
        if ($event !== null && Schema::hasTable('ob_sitac_snapshot')) {
            $full = $sitac->board($event);
            $drawing = app(SitacDrawingService::class);
            foreach ([[180, 2, false, 'manual', 'Mise en place du dispositif'], [120, 5, true, 'manual', 'Ouverture au public'], [40, 99, true, 'log', null]] as [$minutes, $count, $live, $reason, $label]) {
                $board = ['features' => array_slice($full['features'], 0, $count)] + ($live ? $full : []);
                $s = $drawing->snapshot($code, $board, $reason, null, $label);
                $s->forceFill(['taken_at' => now()->subMinutes($minutes)])->save();
            }
        }

        // Files of the activity.
        $dir = storage_path('app/private/attachments/evenement/'.$code);
        File::ensureDirectoryExists($dir);
        foreach (['Plan_du_dispositif.pdf' => 2, 'Convention_comite_des_fetes.pdf' => 9, 'Consignes_de_poste.pdf' => 3, 'Liste_des_frequences.pdf' => 2] as $file => $daysAgo) {
            File::put($dir.'/'.$file, "%PDF-1.4\n% Démonstration OpenBrigade : {$file}\n");
            DB::table('document')->insert(['S_ID' => 910, 'E_CODE' => $code, 'P_ID' => 0, 'V_ID' => 0, 'M_ID' => 0, 'NF_ID' => 0, 'VI_ID' => 0, 'EL_ID' => 0,
                'TD_CODE' => 'AC', 'D_NAME' => $file, 'DS_ID' => 1, 'D_CREATED_BY' => $chief, 'D_CREATED_DATE' => now()->subDays($daysAgo), 'DF_ID' => 0]);
        }

        // Quote accepted (Facturation) and a pending replacement request.
        DB::table('evenement_facturation')->insert(['E_ID' => $code, 'devis_numero' => 'D-2026-031', 'devis_date' => $this->today->subDays(30)->toDateString(),
            'devis_montant' => 1850, 'devis_acompte' => 500, 'devis_orga' => 'Mairie de Privas', 'devis_contact' => 'Mme Arnaud', 'devis_accepte' => 1,
            'devis_comment' => 'Trois jours de dispositif, deux VPSP.']);
        $replaced = DB::table('evenement_participation')->where(['E_CODE' => $code, 'EH_ID' => 3, 'EP_ABSENT' => 0])->orderByDesc('P_ID')->value('P_ID');
        DB::table('remplacement')->insert(['E_CODE' => $code, 'EH_ID' => 3, 'REPLACED' => $replaced, 'SUBSTITUTE' => 0,
            'REQUEST_DATE' => now()->subHours(5), 'REQUEST_BY' => $replaced, 'ACCEPTED' => 0, 'APPROVED' => 0, 'REJECTED' => 0]);
    }

    /**
     * One shift per day.
     *
     * @return list<array{int, int, string, string}>
     */
    private function days(int $from, int $count, string $start, string $end): array
    {
        $shifts = [];
        for ($d = $from; $d < $from + $count; $d++) {
            $shifts[] = [$d, $end < $start ? $d + 1 : $d, $start, $end];
        }

        return $shifts;
    }

    private function daysUntilSaturday(): int
    {
        $days = (6 - $this->today->dayOfWeekIso + 7) % 7;

        return $days === 0 ? 7 : $days;
    }

    /**
     * @param  list<array{int, int, string, string}>  $shifts  [start day offset, end day offset, start time, end time]
     * @param  list<int>  $pool  candidates for the shifts
     * @param  list<int>  $vehicles
     * @param  list<array{int, int}>  $material  [MA_ID, count]
     * @param  array<string, mixed>  $extra
     */
    private function event(
        int $code, string $type, int $section, string $chief, string $label, string $place,
        array $shifts, array $pool, int $perShift, ?int $parent = null, ?string $comment = null,
        array $vehicles = [], array $material = [], array $extra = [], bool $closed = false, bool $all = false,
    ): void {
        $creator = $this->accounts[$chief];
        DB::table('evenement')->insert(array_merge([
            'E_CODE' => $code, 'TE_CODE' => $type, 'S_ID' => $section, 'E_CHEF' => $creator,
            'E_LIBELLE' => Str::limit($label, 60, ''), 'E_LIEU' => Str::limit($place, 50, ''), 'E_COMMENT' => $comment,
            'E_PARENT' => $parent, 'E_CREATED_BY' => $creator, 'E_CREATE_DATE' => now()->subDays(3),
            'E_NB' => $perShift, 'E_NB_DPS' => 0, 'E_OPEN_TO_EXT' => 0, 'E_CLOSED' => $closed ? 1 : 0, 'E_CANCELED' => 0,
            'E_MAIL1' => 0, 'E_MAIL2' => 0, 'E_MAIL3' => 0, 'E_ALLOW_REINFORCEMENT' => 0, 'TAV_ID' => 1,
            'E_FLAG1' => 0, 'E_VISIBLE_OUTSIDE' => 0, 'E_REPAS' => 0, 'E_TRANSPORT' => 0, 'E_PARTIES' => count($shifts),
            'E_EQUIPE' => 0, 'E_VISIBLE_INSIDE' => 1, 'E_EXTERIEUR' => 0, 'E_COLONNE_RENFORT' => $parent !== null ? 1 : 0,
            'E_ANOMALIE' => 0,
        ], $extra));

        foreach ($shifts as $i => [$fromDay, $toDay, $start, $end]) {
            $eh = $i + 1;
            $begin = $this->today->addDays($fromDay)->setTimeFromTimeString($start);
            $finish = $this->today->addDays($toDay)->setTimeFromTimeString($end);
            DB::table('evenement_horaire')->insert([
                'E_CODE' => $code, 'EH_ID' => $eh,
                'EH_DATE_DEBUT' => $begin->toDateString(), 'EH_DATE_FIN' => $finish->toDateString(),
                'EH_DEBUT' => $start.':00', 'EH_FIN' => $end.':00',
                'EH_DUREE' => round($begin->diffInMinutes($finish) / 60, 2),
                'EH_DESCRIPTION' => count($shifts) > 1 ? Str::limit('Jour '.$eh, 20, '') : null,
            ]);

            $team = $all ? array_slice($pool, 0, $perShift) : $this->pick($pool, $perShift);
            foreach ($team as $pid) {
                DB::table('evenement_participation')->insert([
                    'E_CODE' => $code, 'EH_ID' => $eh, 'P_ID' => $pid,
                    'EP_DATE' => $begin->subDays(mt_rand(1, 5)), 'EP_BY' => $creator,
                    // Upcoming activities: participants asked for the day-before reminder.
                    'EP_FLAG1' => 0, 'EP_REMINDER' => $fromDay > 0 ? 1 : 0, 'EP_ABSENT' => 0, 'EP_EXCUSE' => 0,
                    'EP_ASA' => 0, 'EP_DAS' => 0, 'EP_ASTREINTE' => 0, 'TSP_ID' => 0,
                ]);
            }
            foreach ($vehicles as $vId) {
                DB::table('evenement_vehicule')->insert(['E_CODE' => $code, 'EH_ID' => $eh, 'V_ID' => $vId]);
            }
        }

        foreach ($material as [$maId, $count]) {
            DB::table('evenement_materiel')->insert(['E_CODE' => $code, 'MA_ID' => $maId, 'EM_NB' => $count]);
        }
    }

    /**
     * @param  list<int>  $pool
     * @return list<int>
     */
    /** Dues, a rejection, refunds, paid invoices and reimbursed expense notes, so the Bilan financier has entries. */
    private function finances(): void
    {
        $year = $this->today->year;
        foreach ($this->bySection as $members) {
            foreach (array_slice($members, 0, 6) as $i => $pid) {
                $section = (int) DB::table('pompier')->where('P_ID', $pid)->value('P_SECTION');
                foreach ([1, 4, 7] as $month) {
                    DB::table('personnel_cotisation')->insert([
                        'P_ID' => $pid, 'ANNEE' => $year, 'PERIODE_CODE' => [1 => 'JAN', 4 => 'APR', 7 => 'JUL'][$month],
                        'PC_DATE' => $this->today->setMonth($month)->setDay(5)->min($this->today)->toDateString(),
                        'MONTANT' => 15 + 5 * ($i % 3), 'TP_ID' => [1, 2, 4, 5][($i + $month) % 4], 'REMBOURSEMENT' => 0,
                    ]);
                }
                if ($i === 0) {
                    DB::table('rejet')->insert([
                        'P_ID' => $pid, 'ANNEE' => (string) $year, 'PERIODE_CODE' => 'A', 'DATE_REJET' => $this->today->subDays(20)->toDateString(),
                        'DEFAUT_ID' => 1, 'MONTANT_REJET' => 15, 'REGULARISE' => 0, 'REGUL_ID' => 0,
                    ]);
                }
                if ($i === 1) {
                    DB::table('personnel_cotisation')->insert([
                        'P_ID' => $pid, 'ANNEE' => $year, 'PERIODE_CODE' => 'A', 'PC_DATE' => $this->today->subDays(10)->toDateString(),
                        'MONTANT' => 10, 'TP_ID' => 2, 'REMBOURSEMENT' => 1,
                    ]);
                }
                if ($i < 2) {
                    $created = $this->today->subDays(30);
                    DB::table('note_de_frais')->insert([
                        'NF_CODE1' => $created->year, 'NF_CODE2' => $created->month,
                        'NF_CODE3' => (int) DB::table('note_de_frais')->where(['NF_CODE1' => $created->year, 'NF_CODE2' => $created->month])->max('NF_CODE3') + 1,
                        'NF_CREATE_DATE' => $created, 'NF_CREATE_BY' => $pid, 'P_ID' => $pid, 'S_ID' => $section,
                        'NF_NATIONAL' => 0, 'NF_DEPARTEMENTAL' => 0, 'TOTAL_AMOUNT' => 24.5 + 12 * $i, 'FS_CODE' => 'REMB', 'TM_CODE' => 'OP',
                        'NF_REMBOURSE_DATE' => $this->today->subDays(12)->setTime(9 + 3 * $i, 20), 'NF_REMBOURSE_BY' => $pid, 'NF_DON' => 0, 'NF_FRAIS_DEP' => 0,
                        'NF_JUSTIF_RECUS' => 1, 'NF_VERIFIED' => 0,
                    ]);
                }
            }
        }

        $events = DB::table('evenement')->whereBetween('E_CODE', [self::EVENT_FIRST, self::EVENT_LAST])
            ->where('TE_CODE', '<>', 'MC')->where('E_CANCELED', 0)->orderBy('E_CODE')->limit(4)->pluck('E_CODE');
        foreach ($events as $n => $code) {
            DB::table('evenement_facturation')->updateOrInsert(['E_ID' => $code], [
                'facture_date' => $this->today->subDays(25)->toDateString(), 'facture_numero' => 'F'.$year.'-'.(100 + $n),
                'facture_montant' => 350 + 120 * $n, 'paiement_date' => $this->today->subDays(8 + $n)->toDateString(),
            ]);
        }
    }

    private function pick(array $pool, int $count): array
    {
        $copy = $pool;
        for ($i = count($copy) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$copy[$i], $copy[$j]] = [$copy[$j], $copy[$i]];
        }

        return array_slice($copy, 0, min($count, count($copy)));
    }

    /**
     * A weekend duty for the Isère delegation (Garde ▸ Tableau de garde):
     * day and night shifts, PSE slots, its operational VTU, and availabilities
     * entered by its volunteers for the next five weeks, and this month's
     * roster filled and published.
     */
    private function duty(): void
    {
        DB::table('type_garde')->insert([
            'EQ_ID' => self::DUTY_TYPE, 'S_ID' => 930, 'EQ_NOM' => 'Garde week-end D38', 'EQ_JOUR' => 1, 'EQ_NUIT' => 1,
            'EQ_DEBUT1' => '08:00:00', 'EQ_FIN1' => '20:00:00', 'EQ_DUREE1' => 12,
            'EQ_DEBUT2' => '20:00:00', 'EQ_FIN2' => '08:00:00', 'EQ_DUREE2' => 12,
            'EQ_PERSONNEL1' => 4, 'EQ_PERSONNEL2' => 3, 'EQ_VEHICULES' => 1, 'EQ_SPP' => 0, 'EQ_DEFAULT' => 1,
            'EQ_ORDER' => 1, 'EQ_LIEU' => 'Local de Grenoble', 'EQ_ADDRESS' => '', 'EQ_ICON' => 'images/gardes/GAR.png',
            'EQ_REGIME_TRAVAIL' => 0, 'ASSURE_PAR1' => 0, 'ASSURE_PAR2' => 0, 'ASSURE_PAR_DATE' => $this->today->toDateString(),
        ]);
        foreach ([[1, 'PSE2', 1], [1, 'PSE1', 2], [2, 'PSE2', 1], [2, 'PSE1', 1]] as [$shift, $poste, $nb]) {
            DB::table('garde_competences')->insert(['EQ_ID' => self::DUTY_TYPE, 'EH_ID' => $shift, 'PS_ID' => $this->postes[$poste], 'NB' => $nb]);
        }
        DB::table('vehicule')->where('V_INDICATIF', 'VTU 38')->update(['EQ_ID' => self::DUTY_TYPE]);

        // Availabilities: each volunteer of the delegation is free some days and/or nights.
        $isere = array_merge($this->bySection[930], $this->bySection[931], $this->bySection[932]);
        for ($d = 0; $d < 35; $d++) {
            $date = $this->today->addDays($d)->toDateString();
            foreach ($isere as $pid) {
                $roll = mt_rand(1, 10);
                $periods = match (true) {
                    $roll <= 3 => [],
                    $roll <= 6 => [1, 2],
                    $roll <= 8 => [3, 4],
                    default => [1, 2, 3, 4],
                };
                foreach ($periods as $period) {
                    DB::table('disponibilite')->insert(['P_ID' => $pid, 'D_DATE' => $date, 'PERIOD_ID' => $period]);
                }
            }
        }

        // This month's roster, filled from the availabilities and published: there is a garde today
        // (Garde du jour, Tableau de garde, e2e W5).
        $by = User::find($this->accounts['chef.isere']);
        if ($by !== null) {
            $roster = app(DutyRosterService::class);
            $roster->create(self::DUTY_TYPE, $this->today->year, $this->today->month, null, true, false, $by);
            app(DutyAutoFillService::class)->fill(self::DUTY_TYPE, $this->today->year, $this->today->month, $by);
            $roster->setPublished(self::DUTY_TYPE, $this->today->year, $this->today->month, true, false, $by);
        }
    }

    private function messages(): void
    {
        $rows = [
            [900, 'dev.manager', 2, 'Vigilance rouge crues : Drôme et Ardèche',
                'Montée rapide de la Drôme et de ses affluents. Tous les bénévoles disponibles se signalent auprès de leur délégation. Ne vous engagez jamais sur une route inondée.', 7, 0],
            [900, 'secretariat.vr', 0, 'Point de situation',
                '3 communes en évacuation préventive, 120 personnes hébergées au gymnase de Livron, 2 renforts départementaux engagés.', 3, 0],
            [910, 'log.drome', 0, 'Appel à volontaires : hébergement de nuit',
                'Le centre d\'hébergement de Livron recherche des bénévoles pour les nuits de 19 h à 8 h. Inscription sur l\'activité.', 5, 1],
            [911, 'chef.valence', 1, 'Recyclage PSE1 : pensez à vous inscrire',
                'Session de recyclage dans 9 jours à l\'antenne. Obligatoire pour les secouristes dont le PSE1 expire avant la fin de l\'année.', 30, 3],
            [910, 'chef.drome', 0, 'Repas de fin d\'année de la délégation',
                'Le repas de l\'association aura lieu le 12 décembre à Livron. Inscriptions auprès du secrétariat jusqu\'au 30 novembre.', 30, 2, 'amicale'],
            [911, 'secretariat.vr', 0, 'Nouveaux maillots de l\'antenne',
                'Les maillots aux couleurs de l\'antenne sont arrivés : à retirer au local pendant la permanence du mercredi.', 20, 5, 'amicale'],
        ];
        $id = self::ID_FIRST;
        foreach ($rows as $row) {
            [$section, $author, $kind, $subject, $text, $days, $ageDays, $type] = array_pad($row, 8, 'consigne');
            DB::table('message')->insert([
                'M_ID' => $id++, 'S_ID' => $section, 'P_ID' => $this->accounts[$author],
                'M_DATE' => now()->subDays($ageDays), 'M_OBJET' => Str::limit($subject, 50, ''), 'M_TEXTE' => $text,
                'M_DUREE' => $days, 'M_TYPE' => $type, 'TM_ID' => $kind,
            ]);
        }

        // General chat: a short exchange between several members, so the diary has answers to show.
        $talk = [
            ['chef.drome', 'Bonjour à tous, la maraude de ce soir est maintenue, départ 19 h au centre.'],
            ['log.drome', 'Le véhicule VPSP est prêt, plein fait et sacs vérifiés.'],
            ['chef.valence', 'Parfait. Les stagiaires PSE1 arrivent à 18 h 30, qui les accueille ?'],
            ['secretariat.vr', 'Je m\'en charge, les convocations sont parties ce matin.'],
            ['chef.drome', 'Merci. Pensez à signaler toute absence avant 17 h.'],
            ['log.drome', 'Il nous manque deux couvertures de survie, je commande demain.'],
            ['chef.valence', 'Noté, je passe en prendre une boîte au dépôt en venant.'],
        ];
        DB::table('chat')->whereIn('P_ID', array_values($this->accounts))->delete();
        $at = now()->subHours(2);
        foreach ($talk as $i => [$author, $text]) {
            if (! isset($this->accounts[$author])) {
                continue;
            }
            DB::table('chat')->insert([
                'P_ID' => $this->accounts[$author], 'C_MSG' => $text, 'C_DATE' => $at->copy()->addMinutes($i * 9),
                'C_COLOR' => '#000000', 'C_ROOM' => 'all',
            ]);
        }
    }
}
