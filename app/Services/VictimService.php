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
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use stdClass;

/**
 * Victims, interventions and victim reception centres (#56, legacy
 * victimes.php, intervention_edit.php, cav_edit.php, liste_victimes.php,
 * scan_victime.php), on eBrigade's tables:
 *  - interventions are main courante rows (evenement_log TEL_CODE 'I') with
 *    engaged teams (intervention_equipe);
 *  - centres: centre_accueil_victime;
 *  - victims: victime, linked to an intervention (EL_ID) or a centre
 *    (CAV_ID), 0 meaning "not linked"; numbered per activity
 *    (VI_NUMEROTATION); detailed assessment (PSE / PSSP) in bilan_victime,
 *    its form defined by bilan_victime_category / _param / _values.
 *
 * Managers: permission 15 in the organising section, chiefs (of the activity
 * or its parent), PC operators (participation function "PC", "Chef de poste",
 * "Rédacteur"), and the centre's responsable. Readers also need 24.
 * Saving a victim raises the activity statistics fed by victims
 * (type_bilan.VICTIME_DETAIL); like eBrigade, values only grow.
 */
class VictimService
{
    public const FLAGS = ['VI_DETRESSE_VITALE', 'VI_DECEDE', 'VI_MALAISE', 'VI_TRAUMATISME', 'VI_SOINS', 'VI_MEDICALISE', 'VI_TRANSPORT',
        'VI_REPOS', 'VI_INFORMATION', 'VI_IMPLIQUE', 'VI_REFUS', 'VI_REPARTI', 'VI_VETEMENT', 'VI_ALIMENTATION'];

    /** Legacy get_stats_evt whitelist. */
    private const STATS = ['INTERVENTIONS', 'MESSAGES', 'IMPORTANT', 'VICTIMES', 'VI_DETRESSE_VITALE', 'VI_DECEDE', 'VI_MALAISE', 'VI_INFORMATION',
        'VI_SOINS', 'VI_MEDICALISE', 'VI_REFUS', 'VI_IMPLIQUE', 'VI_TRANSPORT', 'TRANSPORT_ASS', 'TRANSPORT_AUTRE', 'VI_VETEMENT', 'VI_ALIMENTATION',
        'VI_REPOS', 'VI_TRAUMATISME'];

    public function __construct(private readonly GeneralSettingService $settings) {}

    // ── Rights ──────────────────────────────────────────────────────────────

    public function event(int $code): ?stdClass
    {
        return DB::table('evenement as e')->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->where('e.E_CODE', $code)->first(['e.*', 'te.TE_VICTIMES', 'te.TE_MAIN_COURANTE', 'te.TE_LIBELLE']);
    }

    public function canManage(User $user, stdClass $event, ?stdClass $cav = null): bool
    {
        $pid = (int) $user->P_ID;
        if ($cav !== null && (int) ($cav->CAV_RESPONSABLE ?? 0) === $pid) {
            return true;
        }
        if ($user->hasPermissionInSection(15, (int) $event->S_ID)) {
            return true;
        }
        $codes = array_filter([(int) $event->E_CODE, (int) ($event->E_PARENT ?? 0)]);
        if ((int) ($event->E_CHEF ?? 0) === $pid || DB::table('evenement_chef')->whereIn('E_CODE', $codes)->where('E_CHEF', $pid)->exists()) {
            return true;
        }

        return $this->isPcOperator($pid, (int) $event->E_CODE, (string) $event->TE_CODE);
    }

    public function canView(User $user, stdClass $event): bool
    {
        return $this->canManage($user, $event) || ($user->hasPermission(15) && $user->hasPermission(24));
    }

    /** Legacy is_operateur_pc: a "PC" function on the activity or a reinforcement; any participant of an AH activity. */
    private function isPcOperator(int $pid, int $code, string $type): bool
    {
        return DB::table('evenement_participation as ep')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->leftJoin('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
            ->where('ep.P_ID', $pid)
            ->where(fn ($q) => $q->where('e.E_CODE', $code)->orWhere('e.E_PARENT', $code))
            ->where(fn ($q) => $q->where('e.TE_CODE', 'AH')
                ->orWhere('tp.TP_LIBELLE', 'like', '% P.C%')->orWhere('tp.TP_LIBELLE', 'like', '% PC%')
                ->orWhereIn('tp.TP_LIBELLE', ['Chef de poste', 'Rédacteur']))
            ->exists();
    }

    // ── Lookups ─────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    public function lookups(int $code): array
    {
        return [
            'destinations' => DB::table('destination')->orderBy('D_NAME')->pluck('D_NAME', 'D_CODE'),
            'carriers' => DB::table('transporteur')->orderBy('T_NAME')->pluck('T_NAME', 'T_CODE'),
            'countries' => DB::table('pays')->orderBy('NAME')->pluck('NAME', 'ID'),
            'cavs' => DB::table('centre_accueil_victime')->where('E_CODE', $code)->orderBy('CAV_NAME')->get(['CAV_ID', 'CAV_NAME', 'CAV_OUVERT']),
            'interventions' => DB::table('evenement_log')->where('E_CODE', $code)->where('TEL_CODE', 'I')->orderByDesc('EL_DEBUT')->get(['EL_ID', 'EL_TITLE', 'EL_DEBUT']),
        ];
    }

    /** Non-absent participants of the activity and its reinforcements (responsables). @return Collection<int, stdClass> */
    public function staff(int $code): Collection
    {
        return DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->where(fn ($q) => $q->where('e.E_CODE', $code)->orWhere(fn ($w) => $w->where('e.E_PARENT', $code)->where('e.E_CANCELED', 0)))
            ->where('ep.EP_ABSENT', 0)->distinct()->orderBy('p.P_NOM')->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM']);
    }

    // ── Interventions ───────────────────────────────────────────────────────

    public function intervention(int $code, int $id): ?stdClass
    {
        return DB::table('evenement_log')->where(['E_CODE' => $code, 'EL_ID' => $id, 'TEL_CODE' => 'I'])->first();
    }

    /** Teams of the activity with the ones engaged on the intervention. @return Collection<int, stdClass> */
    public function teams(int $code, ?int $interventionId): Collection
    {
        $engaged = $interventionId ? DB::table('intervention_equipe')->where('EL_ID', $interventionId)->pluck('EE_ID')->map(fn ($v) => (int) $v)->all() : [];

        return DB::table('evenement_equipe')->where('E_CODE', $code)->orderBy('EE_ORDER')->get(['EE_ID', 'EE_NAME'])
            // map, not each: each() stops at the first callback returning false (a team not engaged).
            ->map(function ($t) use ($engaged) {
                $t->engaged = in_array((int) $t->EE_ID, $engaged, true);

                return $t;
            });
    }

    /**
     * Create or update an intervention and its engaged teams; teams get the
     * SITAC status of the intervention (engaged, on site, back available).
     *
     * @param  array<string, mixed>  $d
     */
    public function saveIntervention(stdClass $event, ?stdClass $current, array $d, User $by): int
    {
        $code = (int) $event->E_CODE;
        $values = [
            'EL_TITLE' => mb_substr(trim((string) $d['title']), 0, 50),
            'EL_DEBUT' => str_replace('T', ' ', (string) $d['start']),
            'EL_SLL' => ($d['on_site'] ?? null) ?: null,
            'EL_FIN' => ($d['end'] ?? null) ? str_replace('T', ' ', (string) $d['end']) : null,
            'EL_ADDRESS' => ($v = trim((string) ($d['address'] ?? ''))) !== '' ? mb_substr($v, 0, 150) : null,
            'EL_ORIGINE' => ($v = trim((string) ($d['origin'] ?? ''))) !== '' ? mb_substr($v, 0, 50) : null,
            'EL_DESTINATAIRE' => ($v = trim((string) ($d['recipient'] ?? ''))) !== '' ? mb_substr($v, 0, 50) : null,
            'EL_COMMENTAIRE' => ($v = trim((string) ($d['comment'] ?? ''))) !== '' ? mb_substr($v, 0, 3000) : null,
            'EL_RESPONSABLE' => ! empty($d['responsable']) ? (int) $d['responsable'] : null,
            'EL_IMPORTANT' => ! empty($d['important']) ? 1 : 0,
            'EL_IMPRIMER' => ! empty($d['print']) ? 1 : 0,
        ];
        $teams = array_map('intval', (array) ($d['teams'] ?? []));

        return DB::transaction(function () use ($code, $current, $values, $teams, $by): int {
            if ($current === null) {
                $id = (int) DB::table('evenement_log')->insertGetId($values + ['E_CODE' => $code, 'TEL_CODE' => 'I', 'EL_DATE_ADD' => now(), 'EL_AUTHOR' => (int) $by->P_ID], 'EL_ID');
                $before = [];
                DB::afterCommit(fn () => app(SitacService::class)->logged($code, $by));
            } else {
                $id = (int) $current->EL_ID;
                DB::table('evenement_log')->where('EL_ID', $id)->update($values + ['EL_DATE_UPDATE' => now(), 'EL_UPDATED_BY' => (int) $by->P_ID]);
                $before = DB::table('intervention_equipe')->where('EL_ID', $id)->pluck('EE_ID')->map(fn ($v) => (int) $v)->all();
            }
            $valid = DB::table('evenement_equipe')->where('E_CODE', $code)->whereIn('EE_ID', $teams)->pluck('EE_ID')->map(fn ($v) => (int) $v)->all();
            DB::table('intervention_equipe')->where('EL_ID', $id)->delete();
            foreach ($valid as $ee) {
                DB::table('intervention_equipe')->insert(['EL_ID' => $id, 'E_CODE' => $code, 'EE_ID' => $ee]);
            }
            $this->syncTeamStatus($code, $id, $valid, array_diff($before, $valid));
            Audit::activity($current === null ? 'intervention.created' : 'intervention.updated', ['event' => $code, 'intervention' => $id]);

            return $id;
        });
    }

    /** Legacy intervention_edit.php: engaged teams follow the intervention (3 engaged, 5 on site, 1 finished); released ones back to 1. @param list<int> $engaged @param array<int, int> $released */
    private function syncTeamStatus(int $code, int $id, array $engaged, array $released): void
    {
        $codes = DB::table('evenement')->where('E_PARENT', $code)->where('E_CANCELED', 0)->pluck('E_CODE')->push($code)->all();
        if ($released !== []) {
            DB::table('evenement_equipe')->whereIn('E_CODE', $codes)->whereIn('EE_ID', $released)->update(['IS_ID' => 1]);
        }
        $i = DB::table('evenement_log')->where('EL_ID', $id)->first(['EL_DEBUT', 'EL_SLL', 'EL_FIN']);
        if ($engaged === [] || $i === null || now()->lt($i->EL_DEBUT)) {
            return;
        }
        $status = $i->EL_FIN !== null && now()->gt($i->EL_FIN) ? 1
            : ($i->EL_SLL !== null && now()->format('H:i:s') > substr((string) $i->EL_SLL, 0, 8) ? 5 : 3);
        DB::table('evenement_equipe')->whereIn('E_CODE', $codes)->whereIn('EE_ID', $engaged)->update(['IS_ID' => $status]);
    }

    public function deleteIntervention(stdClass $i): void
    {
        DB::transaction(function () use ($i): void {
            $victims = DB::table('victime')->where('EL_ID', $i->EL_ID)->pluck('VI_ID')->all();
            DB::table('bilan_victime')->whereIn('V_ID', $victims)->delete();
            DB::table('victime')->whereIn('VI_ID', $victims)->delete();
            DB::table('intervention_equipe')->where('EL_ID', $i->EL_ID)->delete();
            DB::table('evenement_log')->where('EL_ID', $i->EL_ID)->delete();
        });
        Audit::activity('intervention.deleted', ['event' => (int) $i->E_CODE, 'intervention' => (int) $i->EL_ID]);
    }

    // ── Victim reception centres ────────────────────────────────────────────

    public function cav(int $code, int $id): ?stdClass
    {
        return DB::table('centre_accueil_victime')->where(['E_CODE' => $code, 'CAV_ID' => $id])->first();
    }

    /** @param  array<string, mixed>  $d */
    public function saveCav(int $code, ?stdClass $current, array $d): int
    {
        $values = [
            'CAV_NAME' => mb_substr(trim((string) $d['name']), 0, 30),
            'CAV_ADDRESS' => ($v = trim((string) ($d['address'] ?? ''))) !== '' ? mb_substr($v, 0, 300) : null,
            'CAV_COMMENTAIRE' => ($v = trim((string) ($d['comment'] ?? ''))) !== '' ? mb_substr($v, 0, 500) : null,
            'CAV_RESPONSABLE' => ! empty($d['responsable']) ? (int) $d['responsable'] : null,
            'CAV_OUVERT' => ! empty($d['open']) ? 1 : 0,
        ];
        if ($current !== null) {
            DB::table('centre_accueil_victime')->where('CAV_ID', $current->CAV_ID)->update($values);

            return (int) $current->CAV_ID;
        }

        return (int) DB::table('centre_accueil_victime')->insertGetId($values + ['E_CODE' => $code], 'CAV_ID');
    }

    public function deleteCav(stdClass $cav): void
    {
        DB::transaction(function () use ($cav): void {
            $victims = DB::table('victime')->where('CAV_ID', $cav->CAV_ID)->pluck('VI_ID')->all();
            DB::table('bilan_victime')->whereIn('V_ID', $victims)->delete();
            DB::table('victime')->whereIn('VI_ID', $victims)->delete();
            DB::table('centre_accueil_victime')->where('CAV_ID', $cav->CAV_ID)->delete();
        });
        Audit::activity('cav.deleted', ['event' => (int) $cav->E_CODE, 'cav' => (int) $cav->CAV_ID]);
    }

    // ── Victims ─────────────────────────────────────────────────────────────

    /** The victim and its activity (through its intervention or centre). */
    public function victim(int $id): ?stdClass
    {
        return DB::table('victime as v')
            ->leftJoin('evenement_log as el', fn ($j) => $j->on('el.EL_ID', '=', 'v.EL_ID')->where('v.EL_ID', '>', 0))
            ->leftJoin('centre_accueil_victime as c', fn ($j) => $j->on('c.CAV_ID', '=', 'v.CAV_ID')->where('v.CAV_ID', '>', 0))
            ->where('v.VI_ID', $id)
            ->first(['v.*', DB::raw('COALESCE(c.E_CODE, el.E_CODE) as E_CODE'), 'c.CAV_RESPONSABLE', 'c.CAV_NAME', 'el.EL_TITLE']);
    }

    /**
     * Victims of the activity, filtered like liste_victimes.php.
     *
     * @param  array{scope?: string, in_progress?: bool, to_regulate?: bool, order?: string}  $f
     * @return Collection<int, stdClass>
     */
    public function list(int $code, array $f = []): Collection
    {
        $els = DB::table('evenement_log')->where('E_CODE', $code)->select('EL_ID');
        $cavs = DB::table('centre_accueil_victime')->where('E_CODE', $code)->select('CAV_ID');
        $scope = (string) ($f['scope'] ?? 'all');
        $q = DB::table('victime as v')
            ->leftJoin('evenement_log as el', fn ($j) => $j->on('el.EL_ID', '=', 'v.EL_ID')->where('v.EL_ID', '>', 0))
            ->leftJoin('centre_accueil_victime as c', fn ($j) => $j->on('c.CAV_ID', '=', 'v.CAV_ID')->where('v.CAV_ID', '>', 0))
            ->leftJoin('pays as p', 'p.ID', '=', 'v.VI_PAYS')
            ->leftJoin('destination as d', 'd.D_CODE', '=', 'v.D_CODE')
            ->leftJoin('transporteur as t', 't.T_CODE', '=', 'v.T_CODE');
        match (true) {
            $scope === 'intervention' => $q->whereIn('v.EL_ID', $els),
            $scope === 'cav' => $q->whereIn('v.CAV_ID', $cavs),
            ctype_digit($scope) && (int) $scope > 0 => $q->where('v.CAV_ID', (int) $scope)->whereIn('v.CAV_ID', $cavs),
            default => $q->where(fn ($w) => $w->whereIn('v.EL_ID', $els)->orWhereIn('v.CAV_ID', $cavs)),
        };
        if (! empty($f['in_progress'])) {
            $q->where(fn ($w) => $w->where(fn ($c) => $c->where('v.CAV_ID', '>', 0)->whereNull('v.CAV_SORTIE'))
                ->orWhere(fn ($c) => $c->where('v.CAV_ID', 0)->whereNull('el.EL_FIN')));
        }
        if (! empty($f['to_regulate'])) {
            $q->where('v.CAV_ID', '>', 0)->where('v.CAV_REGULATED', 0);
        }
        $order = (string) ($f['order'] ?? 'VI_NUMEROTATION');
        $sortable = array_merge(self::FLAGS, ['VI_NUMEROTATION', 'VI_AGE', 'VI_SEXE', 'CAV_ENTREE', 'CAV_SORTIE', 'CAV_REGULATED', 'IDENTIFICATION']);
        match (true) {
            $order === 'VI_NOM' => $q->orderBy('v.VI_NOM')->orderBy('v.VI_PRENOM'),
            $order === 'place' => $q->orderBy('c.CAV_NAME')->orderBy('el.EL_TITLE'),
            in_array($order, self::FLAGS, true) || in_array($order, ['CAV_ENTREE', 'CAV_SORTIE'], true) => $q->orderByDesc('v.'.$order),
            in_array($order, $sortable, true) => $q->orderBy('v.'.$order),
            default => $q->orderBy('v.VI_NUMEROTATION'),
        };

        return $q->get(['v.*', 'el.EL_TITLE', 'el.EL_DEBUT', 'el.EL_FIN', 'c.CAV_NAME', 'p.NAME as PAYS', 'd.D_NAME', 't.T_NAME']);
    }

    /** IDENTIFICATION (QR code) already used, anywhere (legacy check is global). */
    public function identificationTaken(string $identification, ?int $except = null): ?int
    {
        $id = DB::table('victime')->where('IDENTIFICATION', $identification)->when($except, fn ($q) => $q->where('VI_ID', '<>', $except))->value('VI_ID');

        return $id === null ? null : (int) $id;
    }

    /**
     * Create or update a victim sheet (the "simple" sheet of eBrigade).
     *
     * @param  array<string, mixed>  $d
     */
    public function saveVictim(stdClass $event, ?stdClass $current, array $d): int
    {
        $code = (int) $event->E_CODE;
        $confidential = $this->setting('store_confidential_data') === 1;
        $name = mb_strtolower(trim((string) ($d['last_name'] ?? '')));
        $first = mb_strtolower(trim((string) ($d['first_name'] ?? '')));
        if (! $confidential) {
            $name = mb_substr($name, 0, 1); // CNIL: initials only unless the organisation stores identities
            $first = mb_substr($first, 0, 1);
        }
        if ($name === '' && $first === '') {
            $name = '?';
        }
        $cav = (int) ($d['cav'] ?? 0);
        $at = fn (?string $date, ?string $time) => $date ? trim($date.' '.($time ?: '00:00')) : null;
        $values = [
            'VI_NOM' => mb_substr($name, 0, 30), 'VI_PRENOM' => mb_substr($first, 0, 20),
            'VI_ADDRESS' => ($v = trim((string) ($d['address'] ?? ''))) !== '' ? mb_substr($v, 0, 150) : null,
            'VI_BIRTHDATE' => ($d['birthdate'] ?? null) ?: null,
            'VI_AGE' => ($d['age'] ?? '') !== '' && $d['age'] !== null ? max(0, min(127, (int) $d['age'])) : null,
            'VI_SEXE' => in_array($d['sex'] ?? 'M', ['M', 'F'], true) ? ($d['sex'] ?? 'M') : 'M',
            'VI_PAYS' => (int) ($d['country'] ?? 0) ?: ($this->setting('default_pays_id') ?: 65),
            'D_CODE' => DB::table('destination')->where('D_CODE', $d['destination'] ?? '')->exists() ? $d['destination'] : 'NR',
            'T_CODE' => DB::table('transporteur')->where('T_CODE', $d['carrier'] ?? '')->exists() ? $d['carrier'] : 'ASS',
            'VI_COMMENTAIRE' => ($v = trim((string) ($d['comment'] ?? ''))) !== '' ? mb_substr($v, 0, 1000) : null,
            'CAV_ID' => $cav,
            'CAV_ENTREE' => $cav > 0 ? ($at($d['in_date'] ?? null, $d['in_time'] ?? null) ?? now()->format('Y-m-d H:i')) : null,
            'CAV_SORTIE' => $cav > 0 && (! empty($d['out_date']) || ! empty($d['out_time'])) ? $at(($d['out_date'] ?? null) ?: (($d['in_date'] ?? null) ?: now()->toDateString()), $d['out_time'] ?? null) : null,
            'CAV_REGULATED' => ! empty($d['regulated']) ? 1 : 0,
            'CAV_RAISON' => ($v = trim((string) ($d['reason'] ?? ''))) !== '' ? mb_substr($v, 0, 50) : null,
            'IDENTIFICATION' => ($v = trim((string) ($d['identification'] ?? ''))) !== '' ? mb_substr($v, 0, 40) : null,
            'HEURE_HOPITAL' => ($d['hospital_time'] ?? null) ?: null,
        ];
        foreach (self::FLAGS as $flag) {
            $values[$flag] = ! empty($d['flags'][$flag]) ? 1 : 0;
        }
        if ($values['VI_BIRTHDATE']) {
            $values['VI_AGE'] = Carbon::parse($values['VI_BIRTHDATE'])->age;
        }

        $id = DB::transaction(function () use ($code, $current, $values, $d): int {
            if ($current !== null) {
                $values['VI_NUMEROTATION'] = (int) ($d['number'] ?? 0) ?: null;
                DB::table('victime')->where('VI_ID', $current->VI_ID)->update($values);

                return (int) $current->VI_ID;
            }
            $max = DB::table('victime')->where(fn ($q) => $q->whereIn('EL_ID', DB::table('evenement_log')->where('E_CODE', $code)->select('EL_ID'))
                ->orWhereIn('CAV_ID', DB::table('centre_accueil_victime')->where('E_CODE', $code)->select('CAV_ID')))->lockForUpdate()->max('VI_NUMEROTATION');

            return (int) DB::table('victime')->insertGetId($values + ['EL_ID' => (int) ($d['intervention'] ?? 0), 'VI_NUMEROTATION' => (int) $max + 1], 'VI_ID');
        });

        $victim = DB::table('victime')->where('VI_ID', $id)->first();
        // Simple sheet -> assessment: transport, carrier, destination, arrival time.
        DB::table('bilan_victime')->where('V_ID', $id)->whereIn('BVP_ID', [1050, 1060, 1070, 1072])->delete();
        if ((int) $victim->VI_TRANSPORT === 1) {
            $index = fn (int $param, string $special) => DB::table('bilan_victime_values')->where(['BVP_ID' => $param, 'BVP_SPECIAL' => $special])->value('BVP_INDEX');
            $rows = [[1050, '1'], [1060, $index(1060, (string) $victim->T_CODE)], [1070, $index(1070, (string) $victim->D_CODE)], [1072, $victim->HEURE_HOPITAL ? substr((string) $victim->HEURE_HOPITAL, 0, 5) : null]];
            foreach ($rows as [$param, $value]) {
                if ($value !== null && DB::table('bilan_victime_param')->where('BVP_ID', $param)->exists()) {
                    DB::table('bilan_victime')->insert(['V_ID' => $id, 'BVP_ID' => $param, 'BVP_VALUE' => (string) $value]);
                }
            }
        }
        // Death or vital distress marks the intervention as important.
        if (((int) $victim->VI_DECEDE === 1 || (int) $victim->VI_DETRESSE_VITALE === 1) && (int) $victim->EL_ID > 0) {
            DB::table('evenement_log')->where('EL_ID', $victim->EL_ID)->update(['EL_IMPORTANT' => 1]);
        }
        $this->updateStatistics($event);
        Audit::activity($current === null ? 'victim.created' : 'victim.updated', ['event' => $code, 'victim' => $id]);

        return $id;
    }

    /**
     * The detailed assessment form of a page (PSE or PSSP) with the victim's answers.
     *
     * @return list<array{code: string, title: string, fields: list<array{id: int, title: string, comment: ?string, type: string, value: ?string, options: array<int|string, string>}>}>
     */
    public function assessment(int $victimId, string $page): array
    {
        $rows = DB::table('bilan_victime_category as c')->join('bilan_victime_param as p', 'p.BVC_CODE', '=', 'c.BVC_CODE')
            ->leftJoin('bilan_victime as b', fn ($j) => $j->on('b.BVP_ID', '=', 'p.BVP_ID')->where('b.V_ID', '=', $victimId))
            ->where('c.BVC_PAGE', $page)->orderBy('c.BVC_ORDER')->orderBy('p.BVP_ID')
            ->get(['c.BVC_CODE', 'c.BVC_TITLE', 'p.BVP_ID', 'p.BVP_TITLE', 'p.BVP_COMMENT', 'p.BVP_TYPE', 'b.BVP_VALUE']);
        // Secondary traumatisms reuse the choices of the main ones (legacy).
        $alias = [531 => 500, 535 => 500, 532 => 510, 536 => 510, 533 => 520, 537 => 520, 534 => 530, 538 => 530];
        $choices = DB::table('bilan_victime_values')->orderBy('BVP_INDEX')->get()->groupBy('BVP_ID');

        $out = [];
        foreach ($rows->groupBy('BVC_CODE') as $codeRows) {
            $first = $codeRows->first();
            $out[] = [
                'code' => (string) $first->BVC_CODE,
                'title' => (string) $first->BVC_TITLE,
                'fields' => $codeRows->map(fn ($r) => [
                    'id' => (int) $r->BVP_ID, 'title' => (string) $r->BVP_TITLE, 'comment' => $r->BVP_COMMENT, 'type' => (string) $r->BVP_TYPE,
                    'value' => $r->BVP_VALUE,
                    'options' => ($choices[$alias[(int) $r->BVP_ID] ?? (int) $r->BVP_ID] ?? collect())->pluck('BVP_TEXT', 'BVP_INDEX')->all(),
                ])->values()->all(),
            ];
        }

        return $out;
    }

    /**
     * Save one assessment page; transport, carrier, destination and arrival
     * time are copied back to the sheet.
     *
     * @param  array<int, mixed>  $answers  BVP_ID => value
     */
    public function saveAssessment(stdClass $event, int $victimId, string $page, array $answers): void
    {
        $params = DB::table('bilan_victime_param as p')->join('bilan_victime_category as c', 'c.BVC_CODE', '=', 'p.BVC_CODE')
            ->where('c.BVC_PAGE', $page)->pluck('p.BVP_ID')->map(fn ($v) => (int) $v)->all();
        DB::transaction(function () use ($victimId, $params, $answers): void {
            DB::table('bilan_victime')->where('V_ID', $victimId)->whereIn('BVP_ID', $params)->delete();
            foreach ($params as $param) {
                $value = trim((string) ($answers[$param] ?? ''));
                if ($value !== '') {
                    DB::table('bilan_victime')->insert(['V_ID' => $victimId, 'BVP_ID' => $param, 'BVP_VALUE' => mb_substr($value, 0, 250)]);
                }
            }
            $special = fn (int $param) => DB::table('bilan_victime as b')->join('bilan_victime_values as v', fn ($j) => $j->on('v.BVP_ID', '=', 'b.BVP_ID')->on('v.BVP_INDEX', '=', 'b.BVP_VALUE'))
                ->where('b.V_ID', $victimId)->where('b.BVP_ID', $param)->value('v.BVP_SPECIAL');
            $sheet = ['VI_TRANSPORT' => 0];
            if ($t = $special(1060)) {
                $sheet = ['VI_TRANSPORT' => 1, 'T_CODE' => $t];
            }
            if ($d = $special(1070)) {
                $sheet = ['VI_TRANSPORT' => 1, 'D_CODE' => $d] + $sheet;
            }
            $time = DB::table('bilan_victime')->where(['V_ID' => $victimId, 'BVP_ID' => 1072])->value('BVP_VALUE');
            $sheet['HEURE_HOPITAL'] = $time && preg_match('/^\d{1,2}:\d{2}/', (string) $time) ? $time : null;
            DB::table('victime')->where('VI_ID', $victimId)->update($sheet);
        });
        $this->updateStatistics($event);
    }

    public function deleteVictim(stdClass $victim): void
    {
        DB::transaction(function () use ($victim): void {
            DB::table('bilan_victime')->where('V_ID', $victim->VI_ID)->delete();
            DB::table('victime')->where('VI_ID', $victim->VI_ID)->delete();
            foreach (DB::table('document')->where('VI_ID', $victim->VI_ID)->get() as $doc) {
                app(AttachmentService::class)->delete($doc);
            }
        });
        File::deleteDirectory(storage_path('app/private/attachments/victime/'.$victim->VI_ID));
        Audit::activity('victim.deleted', ['victim' => (int) $victim->VI_ID]);
    }

    // ── Statistics (legacy update_main_stats / get_stats_evt) ───────────────

    /** Raise the activity figures fed by victims and interventions; never lowers them. */
    public function updateStatistics(stdClass $event): void
    {
        $code = (int) $event->E_CODE;
        foreach (DB::table('type_bilan')->where('TE_CODE', $event->TE_CODE)->get() as $field) {
            $value = $this->count($code, (string) $field->VICTIME_DETAIL, (string) $field->VICTIME_DETAIL2);
            $key = ['E_CODE' => $code, 'TB_NUM' => (int) $field->TB_NUM];
            $current = DB::table('bilan_evenement')->where($key)->value('BE_VALUE');
            if ($current === null) {
                DB::table('bilan_evenement')->insert($key + ['BE_VALUE' => $value]);
            } elseif ((int) $current < $value) {
                DB::table('bilan_evenement')->where($key)->update(['BE_VALUE' => $value]);
            }
        }
    }

    public function count(int $code, string $stat, string $stat2 = ''): int
    {
        if (! in_array($stat, self::STATS, true)) {
            return 0;
        }
        $log = DB::table('evenement_log')->where('E_CODE', $code);
        if ($stat === 'INTERVENTIONS') {
            return $log->where('TEL_CODE', 'I')->count();
        }
        if ($stat === 'MESSAGES' || $stat === 'IMPORTANT') {
            return $log->where('TEL_CODE', 'M')->when($stat === 'IMPORTANT', fn ($q) => $q->where('EL_IMPORTANT', 1))->count();
        }
        $q = DB::table('victime')->where(fn ($w) => $w->whereIn('EL_ID', DB::table('evenement_log')->where('E_CODE', $code)->select('EL_ID'))
            ->orWhereIn('CAV_ID', DB::table('centre_accueil_victime')->where('E_CODE', $code)->select('CAV_ID')));
        $flag = fn ($w, string $s) => match ($s) {
            'TRANSPORT_ASS' => $w->where(fn ($c) => $c->where('VI_TRANSPORT', 1)->where('T_CODE', 'ASS')),
            'TRANSPORT_AUTRE' => $w->where(fn ($c) => $c->where('VI_TRANSPORT', 1)->where('T_CODE', '<>', 'ASS')),
            default => $w->where($s, 1),
        };
        if ($stat !== 'VICTIMES') {
            // A second victim property counts victims having either one.
            $second = in_array($stat2, self::STATS, true) && ! in_array($stat2, ['INTERVENTIONS', 'MESSAGES', 'IMPORTANT', 'VICTIMES'], true);
            $q->where(fn ($w) => $second
                ? $w->where(fn ($a) => $flag($a, $stat))->orWhere(fn ($b) => $flag($b, $stat2))
                : $flag($w, $stat));
        }

        return $q->count();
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
