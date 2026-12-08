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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * GDPR tools (#7): a member's data export (portability), anonymisation of
 * former members (erasure), and the retention purge of former members and
 * victim identities (Administration ▸ Configuration ▸ Technique, IDs 174-175).
 *
 * Anonymising keeps what the organisation must keep (participations,
 * competences, dues, expense notes, statistics) but removes every way to
 * identify the person: identity, contact details, emergency contact, photo,
 * bank details, custom fields, attached files, map position, login.
 */
class PersonalDataService
{
    public const ANONYMOUS = 'ANONYME';

    public function __construct(private readonly GeneralSettingService $settings) {}

    /** Everything held about a member, readable by them. @return array<string, mixed> */
    public function export(int $pid): array
    {
        $table = fn (string $name) => Schema::hasTable($name);
        $profile = (array) DB::table('pompier')->where('P_ID', $pid)->first();
        foreach (['P_MDP', 'two_factor_secret', 'two_factor_recovery_codes', 'ID_API'] as $secret) {
            unset($profile[$secret]);
        }

        return [
            'export_date' => now()->toIso8601String(),
            'profil' => $profile,
            'section' => DB::table('section')->where('S_ID', $profile['P_SECTION'] ?? 0)->value('S_DESCRIPTION'),
            'contacts' => $table('personnel_contact') ? DB::table('personnel_contact')->where('P_ID', $pid)->get()->all() : [],
            'champs_personnalises' => $table('custom_field_personnel') ? DB::table('custom_field_personnel as v')->join('custom_field as f', 'f.CF_ID', '=', 'v.CF_ID')
                ->where('v.P_ID', $pid)->get(['f.CF_TITLE', 'v.CFP_VALUE', 'v.CFP_DATE'])->all() : [],
            'competences' => DB::table('qualification as q')->leftJoin('poste as p', 'p.PS_ID', '=', 'q.PS_ID')->where('q.P_ID', $pid)
                ->get(['p.TYPE', 'p.DESCRIPTION', 'q.Q_VAL', 'q.Q_EXPIRATION'])->all(),
            'formations' => $table('personnel_formation') ? DB::table('personnel_formation')->where('P_ID', $pid)->get()->all() : [],
            'participations' => DB::table('evenement_participation as ep')->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
                ->leftJoin('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
                ->where('ep.P_ID', $pid)->orderBy('eh.EH_DATE_DEBUT')
                ->get(['e.E_LIBELLE', 'e.TE_CODE', 'eh.EH_DATE_DEBUT', 'eh.EH_DEBUT', 'eh.EH_FIN', 'ep.EP_ABSENT'])->all(),
            'absences' => $table('indisponibilite') ? DB::table('indisponibilite')->where('P_ID', $pid)->get(['TI_CODE', 'I_DEBUT', 'I_FIN', 'I_STATUS', 'I_COMMENT'])->all() : [],
            'cotisations' => $table('personnel_cotisation') ? DB::table('personnel_cotisation')->where('P_ID', $pid)->get()->all() : [],
            'notes_de_frais' => $table('note_de_frais') ? DB::table('note_de_frais')->where('P_ID', $pid)->get(['NF_ID', 'NF_CREATE_DATE', 'FS_CODE', 'TOTAL_AMOUNT', 'COMMENT'])->all() : [],
            'documents_attaches' => DB::table('document')->where('P_ID', $pid)->pluck('D_NAME')->all(),
            'preferences' => $table('personnel_preferences') ? DB::table('personnel_preferences')->where('P_ID', $pid)->get()->all() : [],
            'connexions' => $table('audit') ? DB::table('audit')->where('P_ID', $pid)->orderByDesc('A_DEBUT')->limit(100)->get(['A_DEBUT', 'A_FIN', 'A_OS', 'A_BROWSER', 'A_IP'])->all() : [],
        ];
    }

    public function isAnonymised(object $member): bool
    {
        return (string) $member->P_NOM === self::ANONYMOUS;
    }

    /** Only former members are anonymised, by holders of permission 2 in their section. */
    public function canAnonymise(User $user, object $member): bool
    {
        return (int) $member->P_OLD_MEMBER > 0 && ! $this->isAnonymised($member)
            && (int) $member->P_ID !== (int) $user->P_ID && $user->hasPermissionInSection(2, (int) $member->P_SECTION);
    }

    public function anonymise(int $pid, ?User $by = null): void
    {
        $member = DB::table('pompier')->where('P_ID', $pid)->first();
        if ($member === null || $this->isAnonymised($member)) {
            return;
        }
        DB::transaction(function () use ($pid): void {
            DB::table('pompier')->where('P_ID', $pid)->update([
                'P_NOM' => self::ANONYMOUS, 'P_PRENOM' => (string) $pid, 'P_PRENOM2' => null, 'P_NOM_NAISSANCE' => null,
                'P_CODE' => 'anonyme'.$pid, 'P_MDP' => bcrypt(Str::random(40)), 'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null, 'ID_API' => null,
                'P_BIRTHDATE' => null, 'P_BIRTHPLACE' => null, 'P_BIRTH_DEP' => null, 'P_EMAIL' => null, 'P_PHONE' => null, 'P_PHONE2' => null,
                'P_ABBREGE' => null, 'P_ADDRESS' => null, 'P_ZIP_CODE' => null, 'P_CITY' => null,
                'P_RELATION_PRENOM' => null, 'P_RELATION_NOM' => null, 'P_RELATION_PHONE' => null, 'P_RELATION_MAIL' => null, 'P_URGENCE_PERSON_ID' => null,
                'P_PHOTO' => null, 'OBSERVATION' => null, 'P_PROFESSION' => '', 'P_LICENCE' => null, 'MOTIF_RADIATION' => null, 'P_HIDE' => 1,
            ]);
            foreach (['personnel_contact' => 'P_ID', 'custom_field_personnel' => 'P_ID', 'personnel_preferences' => 'P_ID'] as $table => $col) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where($col, $pid)->delete();
                }
            }
            if (Schema::hasTable('compte_bancaire')) {
                DB::table('compte_bancaire')->where(['CB_TYPE' => 'P', 'CB_ID' => $pid])->delete();
            }
            if (Schema::hasTable('geolocalisation')) {
                DB::table('geolocalisation')->where(['TYPE' => 'P', 'CODE' => $pid])->delete();
            }
            foreach (DB::table('document')->where('P_ID', $pid)->get() as $doc) {
                app(AttachmentService::class)->delete($doc);
            }
        });
        if ($member->P_PHOTO) {
            File::delete(storage_path('app/private/profile_pictures/'.basename((string) $member->P_PHOTO)));
        }
        Audit::activity('personnel.anonymised', ['person' => $pid, 'by' => $by?->P_ID]);
    }

    /**
     * Retention purge: former members who left more than N years ago, and the
     * identity of victims of activities older than M years. 0 disables each.
     *
     * @return array{members: int, victims: int}
     */
    public function purge(): array
    {
        $memberYears = $this->setting('gdpr_member_retention_years');
        $victimYears = $this->setting('gdpr_victim_retention_years');
        $members = 0;
        if ($memberYears > 0) {
            $cutoff = now()->subYears($memberYears)->toDateString();
            $ids = DB::table('pompier')->where('P_OLD_MEMBER', '>', 0)->where('P_NOM', '<>', self::ANONYMOUS)
                ->whereNotNull('P_FIN')->where('P_FIN', '<', $cutoff)->pluck('P_ID');
            foreach ($ids as $id) {
                $this->anonymise((int) $id);
                $members++;
            }
        }
        $victims = 0;
        if ($victimYears > 0 && Schema::hasTable('victime')) {
            $old = DB::table('evenement_horaire')->groupBy('E_CODE')->havingRaw('MAX(EH_DATE_DEBUT) < ?', [now()->subYears($victimYears)->toDateString()])->select('E_CODE');
            $victims = DB::table('victime')
                ->where(fn ($q) => $q->whereIn('EL_ID', DB::table('evenement_log')->whereIn('E_CODE', $old)->select('EL_ID'))
                    ->orWhereIn('CAV_ID', DB::table('centre_accueil_victime')->whereIn('E_CODE', $old)->select('CAV_ID')))
                ->where(fn ($q) => $q->where('VI_NOM', '<>', '?')->orWhereNotNull('VI_ADDRESS')->orWhereNotNull('VI_BIRTHDATE')->orWhereNotNull('IDENTIFICATION'))
                ->update(['VI_NOM' => '?', 'VI_PRENOM' => null, 'VI_ADDRESS' => null, 'VI_BIRTHDATE' => null, 'IDENTIFICATION' => null, 'VI_COMMENTAIRE' => null]);
        }
        if ($members + $victims > 0) {
            Audit::activity('gdpr.purge', ['members' => $members, 'victims' => $victims]);
        }

        return ['members' => $members, 'victims' => $victims];
    }

    private function setting(string $name): int
    {
        try {
            return $this->settings->int($name);
        } catch (\Throwable) {
            return 0;
        }
    }
}
