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

use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Vehicle seats ("piquets", legacy save_piquet.php / automaticPiquet.php):
 * for each shift of an activity, the people sitting in each role of each
 * engaged vehicle. Roles come from the vehicle type (type_vehicule_role:
 * name and optional required competence); seats live in
 * evenement_piquets_feu (E_CODE, EH_ID, V_ID, ROLE_ID, P_ID).
 *
 * A person holds at most one seat per shift, and only the shift's present
 * participants holding the role's competence can sit in it.
 */
class VehicleSeatService
{
    /** @return list<object> ROLE_ID, ROLE_NAME, PS_ID */
    public function roles(string $vehicleType): array
    {
        return DB::table('type_vehicule_role')->where('TV_CODE', $vehicleType)->orderBy('ROLE_ID')
            ->get(['ROLE_ID', 'ROLE_NAME', 'PS_ID'])->all();
    }

    /**
     * Replace a vehicle type's roles; existing seats of removed roles go too.
     *
     * @param  list<array{name: string, ps: int}>  $roles  in seat order
     */
    public function saveRoles(string $vehicleType, array $roles): void
    {
        DB::transaction(function () use ($vehicleType, $roles): void {
            DB::table('type_vehicule_role')->where('TV_CODE', $vehicleType)->delete();
            foreach ($roles as $i => $role) {
                DB::table('type_vehicule_role')->insert([
                    'TV_CODE' => $vehicleType, 'ROLE_ID' => $i + 1,
                    'ROLE_NAME' => mb_substr($role['name'], 0, 40), 'PS_ID' => $role['ps'],
                ]);
            }
            $vehicles = DB::table('vehicule')->where('TV_CODE', $vehicleType)->pluck('V_ID');
            DB::table('evenement_piquets_feu')->whereIn('V_ID', $vehicles)->where('ROLE_ID', '>', count($roles))->delete();
        });
    }

    /**
     * The activity's seats: per shift, per engaged vehicle with roles, each
     * role with its holder and the participants who may sit in it.
     *
     * @return list<array{shift: int, label: string, vehicles: list<array{id: int, name: string, roles: list<array{id: int, name: string, competence: string, holder: ?int, candidates: list<array{id: int, name: string}>}>}>}>
     */
    public function board(int $code): array
    {
        $shifts = DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')->get(['EH_ID', 'EH_DESCRIPTION', 'EH_DATE_DEBUT', 'EH_DEBUT']);
        $vehicles = DB::table('evenement_vehicule as ev')->join('vehicule as v', 'v.V_ID', '=', 'ev.V_ID')
            ->where('ev.E_CODE', $code)->select('v.V_ID', 'v.TV_CODE', 'v.V_INDICATIF', 'v.V_IMMATRICULATION')->distinct()
            ->orderBy('v.TV_CODE')->orderBy('v.V_INDICATIF')->get();
        if ($shifts->isEmpty() || $vehicles->isEmpty()) {
            return [];
        }

        $roles = DB::table('type_vehicule_role as r')->leftJoin('poste as p', 'p.PS_ID', '=', 'r.PS_ID')
            ->whereIn('r.TV_CODE', $vehicles->pluck('TV_CODE')->unique())->orderBy('r.ROLE_ID')
            ->get(['r.TV_CODE', 'r.ROLE_ID', 'r.ROLE_NAME', 'r.PS_ID', 'p.TYPE'])->groupBy('TV_CODE');
        if ($roles->isEmpty()) {
            return [];
        }

        $seats = DB::table('evenement_piquets_feu')->where('E_CODE', $code)->get()
            ->keyBy(fn ($s) => $s->EH_ID.'-'.$s->V_ID.'-'.$s->ROLE_ID);
        $board = [];
        foreach ($shifts as $shift) {
            $eh = (int) $shift->EH_ID;
            $people = $this->participants($code, $eh);
            $entry = [
                'shift' => $eh,
                'label' => trim(($shift->EH_DESCRIPTION ?: '#'.$eh).' · '.Carbon::parse($shift->EH_DATE_DEBUT)->translatedFormat('D j M').' '.substr((string) $shift->EH_DEBUT, 0, 5)),
                'vehicles' => [],
            ];
            foreach ($vehicles as $v) {
                if (! isset($roles[$v->TV_CODE])) {
                    continue;
                }
                $entry['vehicles'][] = [
                    'id' => (int) $v->V_ID,
                    'name' => trim(($v->V_INDICATIF ?: $v->TV_CODE).($v->V_IMMATRICULATION ? ' ('.$v->V_IMMATRICULATION.')' : '')),
                    'roles' => $roles[$v->TV_CODE]->map(fn ($r) => [
                        'id' => (int) $r->ROLE_ID,
                        'name' => (string) $r->ROLE_NAME,
                        'competence' => (string) ($r->TYPE ?? ''),
                        'holder' => isset($seats[$eh.'-'.$v->V_ID.'-'.$r->ROLE_ID]) ? (int) $seats[$eh.'-'.$v->V_ID.'-'.$r->ROLE_ID]->P_ID : null,
                        'candidates' => array_values(array_map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']],
                            array_filter($people, fn ($p) => (int) $r->PS_ID === 0 || in_array((int) $r->PS_ID, $p['competences'], true)))),
                    ])->all(),
                ];
            }
            if ($entry['vehicles'] !== []) {
                $board[] = $entry;
            }
        }

        return $board;
    }

    /**
     * Seat $personId (or empty the seat with null). Returns false when the
     * person may not sit there (not on the shift, or missing the competence).
     */
    public function assign(int $code, int $shift, int $vehicle, int $role, ?int $personId): bool
    {
        $where = ['E_CODE' => $code, 'EH_ID' => $shift, 'V_ID' => $vehicle, 'ROLE_ID' => $role];
        if ($personId === null) {
            DB::table('evenement_piquets_feu')->where($where)->delete();

            return true;
        }

        $required = (int) DB::table('type_vehicule_role as r')->join('vehicule as v', 'v.TV_CODE', '=', 'r.TV_CODE')
            ->where('v.V_ID', $vehicle)->where('r.ROLE_ID', $role)->value('r.PS_ID');
        $person = collect($this->participants($code, $shift))->firstWhere('id', $personId);
        if ($person === null || ($required > 0 && ! in_array($required, $person['competences'], true))) {
            return false;
        }

        DB::transaction(function () use ($where, $code, $shift, $personId): void {
            // One seat per person and shift.
            DB::table('evenement_piquets_feu')->where(['E_CODE' => $code, 'EH_ID' => $shift, 'P_ID' => $personId])->delete();
            DB::table('evenement_piquets_feu')->where($where)->delete();
            DB::table('evenement_piquets_feu')->insert($where + ['P_ID' => $personId]);
        });

        return true;
    }

    /**
     * Fill the empty seats (legacy automaticAffect): roles needing a
     * competence first, people with the fewest seats in the activity first,
     * preferring someone already seated on the same vehicle type.
     *
     * @return array{assigned: int, missing: int}
     */
    public function autoAssign(int $code): array
    {
        $assigned = 0;
        $missing = 0;
        $counts = DB::table('evenement_piquets_feu')->where('E_CODE', $code)->selectRaw('P_ID, count(*) as n')
            ->groupBy('P_ID')->pluck('n', 'P_ID')->map(fn ($v) => (int) $v)->all();
        $types = DB::table('evenement_piquets_feu as s')->join('vehicule as v', 'v.V_ID', '=', 's.V_ID')
            ->where('s.E_CODE', $code)->get(['s.P_ID', 'v.TV_CODE'])
            ->groupBy('P_ID')->map(fn ($g) => $g->pluck('TV_CODE')->unique()->all())->all();
        $typeOf = DB::table('vehicule')->pluck('TV_CODE', 'V_ID');

        foreach ($this->board($code) as $shift) {
            $seated = DB::table('evenement_piquets_feu')->where(['E_CODE' => $code, 'EH_ID' => $shift['shift']])
                ->pluck('P_ID')->map(fn ($v) => (int) $v)->flip()->all();
            $open = [];
            foreach ($shift['vehicles'] as $vehicle) {
                foreach ($vehicle['roles'] as $role) {
                    if ($role['holder'] === null) {
                        $open[] = [$vehicle['id'], $role];
                    }
                }
            }
            // Roles needing a competence first: their candidates are scarcer.
            usort($open, fn ($a, $b) => ($b[1]['competence'] !== '') <=> ($a[1]['competence'] !== ''));

            foreach ($open as [$vehicleId, $role]) {
                $tv = (string) ($typeOf[$vehicleId] ?? '');
                $choice = collect($role['candidates'])
                    ->reject(fn ($c) => isset($seated[$c['id']]))
                    ->sortBy(fn ($c) => [($counts[$c['id']] ?? 0), in_array($tv, $types[$c['id']] ?? [], true) ? 0 : 1, $c['name']])
                    ->first();
                if ($choice === null) {
                    $missing++;

                    continue;
                }
                DB::table('evenement_piquets_feu')->insert([
                    'E_CODE' => $code, 'EH_ID' => $shift['shift'], 'V_ID' => $vehicleId, 'ROLE_ID' => $role['id'], 'P_ID' => $choice['id'],
                ]);
                $seated[$choice['id']] = true;
                $counts[$choice['id']] = ($counts[$choice['id']] ?? 0) + 1;
                $types[$choice['id']][] = $tv;
                $assigned++;
            }
        }
        Audit::activity('event.seats_assigned', ['event' => $code, 'assigned' => $assigned, 'missing' => $missing]);

        return ['assigned' => $assigned, 'missing' => $missing];
    }

    /**
     * Present participants of a shift with their valid competences.
     *
     * @return list<array{id: int, name: string, competences: list<int>}>
     */
    private function participants(int $code, int $shift): array
    {
        $date = (string) DB::table('evenement_horaire')->where(['E_CODE' => $code, 'EH_ID' => $shift])->value('EH_DATE_DEBUT');
        $people = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->where(['ep.E_CODE' => $code, 'ep.EH_ID' => $shift])
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM']);
        $competences = DB::table('qualification')->whereIn('P_ID', $people->pluck('P_ID'))->where('Q_VAL', '>', 0)
            ->where(fn ($q) => $q->whereNull('Q_EXPIRATION')->orWhere('Q_EXPIRATION', '>=', substr($date, 0, 10)))
            ->get(['P_ID', 'PS_ID'])->groupBy('P_ID');

        return $people->map(fn ($p) => [
            'id' => (int) $p->P_ID,
            'name' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM,
            'competences' => ($competences[$p->P_ID] ?? collect())->pluck('PS_ID')->map(fn ($v) => (int) $v)->all(),
        ])->all();
    }
}
