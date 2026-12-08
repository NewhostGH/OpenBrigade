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
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Key board of the vehicles: is the key on its hook? A vehicle is out when an
 * activity it is assigned to is running now (nothing to record), or when
 * someone took its key on the board (ob_vehicle_checkout, until it is hung
 * back). Vehicles that are not operational have no key on the board.
 */
class VehicleKeyService
{
    /** The rail of free keys folds behind a count from this many keys. */
    public const FOLD_AT = 24;

    /** Drawings of a key (see x-ob-keyboard); each vehicle keeps the same one. */
    public const KEY_MODELS = 4;

    /**
     * Activities running now for these vehicles: vehicle id => activity.
     *
     * @param  list<int>  $vehicleIds
     * @return array<int, array{code: int, label: string, since: CarbonImmutable}>
     */
    public function onActivity(array $vehicleIds, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        if ($vehicleIds === []) {
            return [];
        }
        // Shifts whose days cover today or started yesterday (a night shift ends the next morning).
        $rows = DB::table('evenement_vehicule as ev')
            ->join('evenement as e', 'e.E_CODE', '=', 'ev.E_CODE')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ev.E_CODE')->on('eh.EH_ID', '=', 'ev.EH_ID'))
            ->whereIn('ev.V_ID', $vehicleIds)->where('e.E_CANCELED', 0)
            ->where('eh.EH_DATE_DEBUT', '<=', $now->toDateString())
            ->where('eh.EH_DATE_FIN', '>=', $now->subDay()->toDateString())
            ->orderBy('eh.EH_DATE_DEBUT')
            ->get(['ev.V_ID', 'e.E_CODE', 'e.E_LIBELLE', 'eh.EH_DATE_DEBUT', 'eh.EH_DATE_FIN', 'eh.EH_DEBUT', 'eh.EH_FIN']);

        $running = [];
        foreach ($rows as $r) {
            $start = CarbonImmutable::parse(substr((string) $r->EH_DATE_DEBUT, 0, 10).' '.($r->EH_DEBUT ?: '00:00:00'));
            $end = CarbonImmutable::parse(substr((string) ($r->EH_DATE_FIN ?: $r->EH_DATE_DEBUT), 0, 10).' '.($r->EH_FIN ?: '23:59:59'));
            if ($end->lessThanOrEqualTo($start)) {
                $end = $end->addDay(); // 20:00 → 08:00
            }
            if ($now->betweenIncluded($start, $end)) {
                $running[(int) $r->V_ID] = ['code' => (int) $r->E_CODE, 'label' => (string) $r->E_LIBELLE, 'since' => $start];
            }
        }

        return $running;
    }

    /**
     * Keys taken by hand and not hung back: vehicle id => who and since when.
     *
     * @param  list<int>  $vehicleIds
     * @return array<int, array{by: string, since: CarbonImmutable}>
     */
    public function taken(array $vehicleIds): array
    {
        if ($vehicleIds === []) {
            return [];
        }

        return DB::table('ob_vehicle_checkout as c')->leftJoin('pompier as p', 'p.P_ID', '=', 'c.taken_by')
            ->whereIn('c.vehicle_id', $vehicleIds)->whereNull('c.returned_at')
            ->get(['c.vehicle_id', 'c.taken_at', 'p.P_NOM', 'p.P_PRENOM'])
            ->mapWithKeys(fn ($c) => [(int) $c->vehicle_id => [
                'by' => trim(($c->P_PRENOM ?? '').' '.mb_strtoupper((string) ($c->P_NOM ?? ''))),
                'since' => CarbonImmutable::parse($c->taken_at),
            ]])->all();
    }

    /**
     * The board: rails « out » and « in » with their keys (vehicles out of service have none).
     *
     * @param  iterable<object>  $vehicles  rows with V_ID, V_INDICATIF, TV_CODE, V_IMMATRICULATION, VP_OPERATIONNEL
     * @return list<array{key: string, label: string, tone: string, drop: bool, fold: bool, keys: list<array<string, mixed>>}>
     */
    public function rails(iterable $vehicles, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $rows = collect($vehicles);
        $ids = $rows->map(fn ($v) => (int) $v->V_ID)->all();
        $activity = $this->onActivity($ids, $now);
        $taken = $this->taken($ids);
        $since = fn (CarbonImmutable $t) => $t->isSameDay($now) ? $t->format('H:i') : $t->format('d/m H:i');

        $keys = ['out' => [], 'in' => []];
        foreach ($rows as $v) {
            $id = (int) $v->V_ID;
            $name = (string) ($v->V_INDICATIF ?: $v->TV_CODE ?: $id);
            $key = ['id' => $id, 'label' => $name, 'sub' => (string) ($v->V_IMMATRICULATION ?? ''), 'url' => route('vehicle.show', $id), 'by' => null, 'move' => null, 'held' => null,
                'model' => crc32((string) $id) % self::KEY_MODELS];

            if (isset($activity[$id])) {
                // Held by a running activity: it comes back when the shift ends.
                $keys['out'][] = ['held' => 'activity', 'by' => __('vehicle.key_by', ['who' => $activity[$id]['label'], 'time' => $since($activity[$id]['since'])]),
                    'byUrl' => route('event.show', $activity[$id]['code'])] + $key;
            } elseif (isset($taken[$id])) {
                $keys['out'][] = ['held' => 'manual', 'by' => __('vehicle.key_by', ['who' => $taken[$id]['by'], 'time' => $since($taken[$id]['since'])]),
                    'move' => ['to' => 'in', 'label' => __('vehicle.key_return'), 'aria' => __('vehicle.key_return_of', ['name' => $name])]] + $key;
            } elseif ((int) ($v->VP_OPERATIONNEL ?? -999) >= 1) {
                $keys['in'][] = ['move' => ['to' => 'out', 'label' => __('vehicle.key_take'), 'aria' => __('vehicle.key_take_of', ['name' => $name])]] + $key;
            }
        }

        return [
            ['key' => 'out', 'label' => __('vehicle.key_out'), 'tone' => 'warn', 'drop' => true, 'fold' => false, 'keys' => $keys['out']],
            ['key' => 'in', 'label' => __('vehicle.key_in'), 'tone' => 'ok', 'drop' => true, 'fold' => count($keys['in']) > self::FOLD_AT, 'keys' => $keys['in']],
        ];
    }

    /**
     * Take the key (out) or hang it back (in). Returns null when done, else why not.
     */
    public function move(object $vehicle, bool $out, User $by, ?CarbonImmutable $now = null): ?string
    {
        $now ??= CarbonImmutable::now();
        $id = (int) $vehicle->V_ID;
        if (isset($this->onActivity([$id], $now)[$id])) {
            return __('vehicle.key_refused_activity');
        }
        $open = DB::table('ob_vehicle_checkout')->where('vehicle_id', $id)->whereNull('returned_at');

        if (! $out) {
            // Hanging back a key that is already there changes nothing.
            $open->update(['returned_by' => (int) $by->P_ID, 'returned_at' => $now]);

            return null;
        }
        if ((int) ($vehicle->VP_OPERATIONNEL ?? -999) < 1) {
            return __('vehicle.key_refused_off');
        }
        if ($open->exists()) {
            return __('vehicle.key_refused_taken');
        }
        DB::table('ob_vehicle_checkout')->insert(['vehicle_id' => $id, 'taken_by' => (int) $by->P_ID, 'taken_at' => $now]);

        return null;
    }
}
