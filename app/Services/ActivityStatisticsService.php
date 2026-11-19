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
use stdClass;

/**
 * Activity statistics (#123, legacy type_bilan / bilan_evenement).
 *
 * Each activity type defines numbered fields (TB_NUM 1..n, "personnes
 * secourues"...); a main activity (not a reinforcement) records one value per
 * field. Fields are numbered without gaps, so only the last one is deleted, as
 * in eBrigade, together with the values recorded for it. A field can also be
 * fed automatically by the victims and interventions report (VICTIME_DETAIL).
 */
class ActivityStatisticsService
{
    /** Victim / intervention properties a field may count (legacy upd_type_evenement.php). */
    public const AUTO_SOURCES = ['VICTIMES', 'INTERVENTIONS', 'VI_INFORMATION', 'VI_REFUS', 'VI_IMPLIQUE', 'VI_MALAISE', 'VI_SOINS',
        'VI_MEDICALISE', 'VI_DETRESSE_VITALE', 'VI_DECEDE', 'VI_VETEMENT', 'VI_ALIMENTATION', 'VI_REPOS', 'VI_TRAUMATISME', 'VI_REPARTI',
        'VI_TRANSPORT', 'TRANSPORT_AUTRE', 'TRANSPORT_ASS'];

    /** @return list<stdClass> TB_ID, TB_NUM, TB_LIBELLE, VICTIME_DETAIL, VICTIME_DETAIL2 */
    public function fields(string $type): array
    {
        return DB::table('type_bilan')->where('TE_CODE', $type)->orderBy('TB_NUM')->get()->all();
    }

    /** Number of activities that recorded each field. @return array<int, int> TB_NUM => count */
    public function usage(string $type): array
    {
        return DB::table('bilan_evenement as be')->join('evenement as e', 'e.E_CODE', '=', 'be.E_CODE')
            ->where('e.TE_CODE', $type)->groupBy('be.TB_NUM')->selectRaw('be.TB_NUM, count(*) as n')
            ->pluck('n', 'TB_NUM')->map(fn ($n) => (int) $n)->all();
    }

    public function addField(string $type): int
    {
        $num = (int) DB::table('type_bilan')->where('TE_CODE', $type)->max('TB_NUM') + 1;
        DB::table('type_bilan')->insert(['TE_CODE' => $type, 'TB_NUM' => $num, 'TB_LIBELLE' => __('event.stats_default_label', ['num' => $num])]);
        // Legacy: statistics live in the report, which needs the main courante.
        DB::table('type_evenement')->where('TE_CODE', $type)->update(['TE_MAIN_COURANTE' => 1]);
        Audit::activity('event_type.statistic_added', ['type' => $type, 'num' => $num]);

        return $num;
    }

    /** @param  array<int, array{label: string, auto1?: ?string, auto2?: ?string}>  $fields  TB_NUM => values */
    public function updateFields(string $type, array $fields): void
    {
        foreach ($fields as $num => $f) {
            $auto = fn (?string $v) => in_array($v, self::AUTO_SOURCES, true) ? $v : null;
            DB::table('type_bilan')->where(['TE_CODE' => $type, 'TB_NUM' => (int) $num])->update([
                'TB_LIBELLE' => mb_substr(trim(str_replace('"', '', $f['label'])), 0, 40),
                'VICTIME_DETAIL' => $auto($f['auto1'] ?? null),
                'VICTIME_DETAIL2' => $auto($f['auto2'] ?? null),
            ]);
        }
        Audit::activity('event_type.statistics_updated', ['type' => $type]);
    }

    /** Delete the last field and the values recorded for it. */
    public function deleteLastField(string $type): void
    {
        $num = (int) DB::table('type_bilan')->where('TE_CODE', $type)->max('TB_NUM');
        if ($num === 0) {
            return;
        }
        DB::transaction(function () use ($type, $num): void {
            DB::table('type_bilan')->where(['TE_CODE' => $type, 'TB_NUM' => $num])->delete();
            DB::table('bilan_evenement')->where('TB_NUM', $num)
                ->whereIn('E_CODE', DB::table('evenement')->where('TE_CODE', $type)->select('E_CODE'))->delete();
        });
        Audit::activity('event_type.statistic_deleted', ['type' => $type, 'num' => $num]);
    }

    /** Fields of the activity with their recorded value (null when not entered). @return list<array{num: int, label: string, value: ?int}> */
    public function forEvent(stdClass $event): array
    {
        $values = DB::table('bilan_evenement')->where('E_CODE', $event->E_CODE)->pluck('BE_VALUE', 'TB_NUM');

        return array_map(fn ($f) => [
            'num' => (int) $f->TB_NUM,
            'label' => (string) $f->TB_LIBELLE,
            'value' => isset($values[$f->TB_NUM]) ? (int) $values[$f->TB_NUM] : null,
        ], $this->fields((string) $event->TE_CODE));
    }

    /** Only main activities record statistics; reinforcements report to their parent. */
    public function applies(stdClass $event): bool
    {
        return (int) ($event->E_PARENT ?? 0) === 0 && DB::table('type_bilan')->where('TE_CODE', $event->TE_CODE)->exists();
    }

    /** Activity managers (15 in its section) and chiefs; for "AH" activities, the participants too (legacy). */
    public function canEnter(User $user, stdClass $event): bool
    {
        $pid = (int) $user->P_ID;

        return $user->hasPermissionInSection(15, (int) $event->S_ID)
            || (int) ($event->E_CHEF ?? 0) === $pid
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $pid])->exists()
            || ($event->TE_CODE === 'AH' && DB::table('evenement_participation')->where(['E_CODE' => $event->E_CODE, 'P_ID' => $pid])->exists());
    }

    /** @param  array<int, mixed>  $values  TB_NUM => number or '' (cleared) */
    public function save(stdClass $event, array $values): void
    {
        $known = array_map(fn ($f) => (int) $f->TB_NUM, $this->fields((string) $event->TE_CODE));
        DB::transaction(function () use ($event, $values, $known): void {
            foreach ($values as $num => $value) {
                if (! in_array((int) $num, $known, true)) {
                    continue;
                }
                $key = ['E_CODE' => (int) $event->E_CODE, 'TB_NUM' => (int) $num];
                if ($value === null || $value === '') {
                    DB::table('bilan_evenement')->where($key)->delete();
                } else {
                    DB::table('bilan_evenement')->updateOrInsert($key, ['BE_VALUE' => max(0, min(32767, (int) $value))]);
                }
            }
        });
        Audit::activity('event.statistics', ['event' => (int) $event->E_CODE]);
    }
}
