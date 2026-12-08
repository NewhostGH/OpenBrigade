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

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Behaviour flags of competence hierarchies (poste_hierarchie):
 *
 * - PH_HIDE_LOWER: event participant lists show only the highest competence a
 *   member holds in the hierarchy (legacy get_competences()).
 * - PH_UPDATE_LOWER_EXPIRY: a new expiry date on a competence also prolongs the
 *   lower expirable competences of the same hierarchy (legacy save_qualif.php,
 *   evenement_diplome.php).
 * - PH_UPDATE_MANDATORY: on formation validation that prolongation is applied
 *   without asking (otherwise the trainer may opt out).
 */
class CompetenceHierarchyService
{
    public const MODE_NONE = 'none';

    public const MODE_OPTIONAL = 'optional';

    public const MODE_MANDATORY = 'mandatory';

    /**
     * Legacy special case: renewing the PSE trainer competence also renews the
     * PSC trainer one, which sits in another hierarchy.
     *
     * @var array<string, string>
     */
    private const CROSS_HIERARCHY = ['FDF PSE' => 'PAE PSC'];

    /**
     * How a new expiry date on this competence affects the lower ones.
     */
    public function prolongationMode(int $psId): string
    {
        $row = $this->hierarchyOf($psId);

        if ($row === null || ! (int) $row->PH_UPDATE_LOWER_EXPIRY) {
            return self::MODE_NONE;
        }

        return (int) $row->PH_UPDATE_MANDATORY ? self::MODE_MANDATORY : self::MODE_OPTIONAL;
    }

    /**
     * Prolong the member's lower competences of the hierarchy up to $expiration.
     * Only moves dates forward, and only on expirable competences that already
     * have a date. $requested is the trainer's choice when the mode is
     * optional; null means no choice was offered (personnel edit), as in legacy.
     *
     * @return int number of qualification rows updated
     */
    public function prolongLowerExpiries(int $personId, int $psId, ?string $expiration, ?bool $requested = null): int
    {
        if ($expiration === null || $expiration === '') {
            return 0;
        }

        $mode = $this->prolongationMode($psId);
        if ($mode === self::MODE_NONE || ($mode === self::MODE_OPTIONAL && $requested === false)) {
            return 0;
        }

        $row = $this->hierarchyOf($psId);
        $date = Carbon::parse($expiration)->toDateString();

        $lowerIds = DB::table('poste')
            ->where('PS_EXPIRABLE', 1)
            ->where('PH_CODE', $row->PH_CODE)
            ->where('PH_LEVEL', '<=', (int) $row->PH_LEVEL)
            ->where('PS_ID', '<>', $psId)
            ->pluck('PS_ID')
            ->all();

        $cross = self::CROSS_HIERARCHY[$row->TYPE] ?? null;
        if ($cross !== null) {
            $lowerIds = array_merge($lowerIds, DB::table('poste')->where('TYPE', $cross)->pluck('PS_ID')->all());
        }

        if ($lowerIds === []) {
            return 0;
        }

        return DB::table('qualification')
            ->where('P_ID', $personId)
            ->whereIn('PS_ID', $lowerIds)
            ->whereNotNull('Q_EXPIRATION')
            ->where('Q_EXPIRATION', '<', $date)
            ->update(['Q_EXPIRATION' => $date]);
    }

    /**
     * Competences to show next to each participant of an event of type $teCode:
     * only the competence teams flagged for the event category
     * (categorie_evenement_affichage), and only the highest level of a
     * hierarchy when PH_HIDE_LOWER is set. Status is valid, held, expiring or
     * expired (legacy green, dark blue, orange, red).
     *
     * @param  array<int, int>  $personIds
     * @return array<int, list<array{type: string, description: string, status: string}>>
     */
    public function eventCompetences(array $personIds, ?string $teCode): array
    {
        if ($personIds === [] || $teCode === null || $teCode === '') {
            return [];
        }

        $rows = DB::table('qualification as q')
            ->join('poste as p', 'p.PS_ID', '=', 'q.PS_ID')
            ->leftJoin('poste_hierarchie as ph', 'ph.PH_CODE', '=', 'p.PH_CODE')
            ->join('categorie_evenement_affichage as cea', 'cea.EQ_ID', '=', 'p.EQ_ID')
            ->join('type_evenement as te', 'te.CEV_CODE', '=', 'cea.CEV_CODE')
            ->where('te.TE_CODE', $teCode)
            ->where('cea.FLAG1', 1)
            ->whereIn('q.P_ID', $personIds)
            ->orderBy('q.P_ID')
            ->orderByDesc('p.PH_LEVEL')
            ->orderBy('p.PS_ORDER')
            ->get(['q.P_ID', 'q.Q_VAL', 'q.Q_EXPIRATION', 'p.TYPE', 'p.DESCRIPTION', 'p.PH_CODE',
                'p.PH_LEVEL', 'p.DAYS_WARNING', 'ph.PH_HIDE_LOWER']);

        $today = Carbon::today();
        $highest = [];
        $result = [];

        foreach ($rows as $r) {
            $pid = (int) $r->P_ID;
            $code = (string) ($r->PH_CODE ?? '');
            $level = (int) $r->PH_LEVEL;

            if ($code !== '' && (int) $r->PH_HIDE_LOWER) {
                // Rows come highest level first: the first one seen sets the bar.
                $highest[$pid][$code] ??= $level;
                if ($level < $highest[$pid][$code]) {
                    continue;
                }
            }

            $status = (string) $r->Q_VAL === '1' ? 'valid' : 'held';
            if ($r->Q_EXPIRATION) {
                $days = $today->diffInDays(Carbon::parse($r->Q_EXPIRATION), false);
                if ($days <= 0) {
                    $status = 'expired';
                } elseif ($days < (int) $r->DAYS_WARNING) {
                    $status = 'expiring';
                }
            }

            $result[$pid][] = [
                'type' => (string) $r->TYPE,
                'description' => (string) $r->DESCRIPTION,
                'status' => $status,
            ];
        }

        return $result;
    }

    private function hierarchyOf(int $psId): ?object
    {
        return DB::table('poste as p')
            ->join('poste_hierarchie as ph', 'ph.PH_CODE', '=', 'p.PH_CODE')
            ->where('p.PS_ID', $psId)
            ->first(['p.TYPE', 'p.PH_CODE', 'p.PH_LEVEL', 'ph.PH_UPDATE_LOWER_EXPIRY', 'ph.PH_UPDATE_MANDATORY']);
    }
}
