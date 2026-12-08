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
 * DPS sizing (#54, legacy dps.php / dps_calc.php / dps_save.php,
 * fonctions_dps.php CalcRIS): the "grille d'évaluation des risques" of the
 * French national framework for first-aid posts (RNMSC-DPS).
 *
 * RIS = (P2 + E1 + E2) × P / 1000, where P is the declared public (P1),
 * halved above 100,000. The result gives the DPS type (PAPS, DPS-PE, ME,
 * GE), the first-aiders, and a split into sectors, posts, teams and pairs.
 * Inputs and results are kept in evenement_facturation (dim*), the total in
 * evenement.E_NB_DPS ("effectif minimum").
 */
class DpsSizingService
{
    public const LEVELS = ['0.25', '0.30', '0.35', '0.40'];

    public function applies(stdClass $event): bool
    {
        return (int) ($event->E_PARENT ?? 0) === 0
            && (int) DB::table('type_evenement')->where('TE_CODE', $event->TE_CODE)->value('TE_DPS') === 1;
    }

    /** Activity managers (15) of the organising section and the chiefs. */
    public function canEdit(User $user, stdClass $event): bool
    {
        $pid = (int) $user->P_ID;

        return $user->hasPermissionInSection(15, (int) $event->S_ID)
            || (int) ($event->E_CHEF ?? 0) === $pid
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $pid])->exists();
    }

    /** Saved inputs of the activity, or the legacy defaults. @return array{P1: int, P2: float, E1: float, E2: float, actors: int, actors_comment: string, saved: bool} */
    public function inputs(int $code): array
    {
        $row = DB::table('evenement_facturation')->where('E_ID', $code)->first();
        $saved = $row !== null && $row->dimP1 !== null;

        return [
            'P1' => $saved ? (int) $row->dimP1 : 0,
            'P2' => $saved ? (float) $row->dimP2 : 0.25,
            'E1' => $saved ? (float) $row->dimE1 : 0.25,
            'E2' => $saved ? (float) $row->dimE2 : 0.25,
            'actors' => $saved ? (int) $row->dimNbISActeurs : 0,
            'actors_comment' => $saved ? (string) $row->dimNbISActeursCom : '',
            'saved' => $saved,
        ];
    }

    /**
     * Port of CalcRIS (same thresholds and rounding).
     *
     * @return array{P: float, i: float, RIS: float, type: string, comment: string, first_aiders: int, actors: int, sectors: int, posts: int, teams: int, pairs: int, staff: int, management: int}
     */
    public function calculate(int $p1, float $p2, float $e1, float $e2, int $actors = 0): array
    {
        $p = $p1 <= 100000 ? (float) $p1 : 100000 + ($p1 - 100000) / 2;
        $i = $p2 + $e1 + $e2;
        $ris = round($i * ($p / 1000), 6);
        $calc = (int) ceil($ris);
        if ($calc % 2 === 1 && $ris > 4) {
            $calc++; // even number of first-aiders above 4
        }
        $nbIs = $calc;
        $type = 'DPS-GE';
        $comment = '';
        $management = 0;

        if ($ris <= 36) {
            $type = 'DPS-ME';
            $comment = __('dps.comment_me');
            $management = 3;
        }
        if ($ris <= 12) {
            $type = 'DPS-PE';
            $management = 0;
            $comment = '';
            if ($ris <= 4 && $ris > 1.125) {
                $nbIs = 4;
                $comment = __('dps.comment_pe_min');
            }
        }
        if ($ris <= 1.125) {
            $type = 'PAPS';
            $nbIs = 2;
            $comment = __('dps.comment_paps');
            if (abs($e2 - 0.40) < 0.001) {
                $type = 'DPS-PE';
                $nbIs = 4;
                $comment = __('dps.comment_paps_far');
            }
        }

        $posts = $nbIs > 2 ? (int) ceil($nbIs / 12) : 0;
        $sectors = 0;
        if ($posts >= 3) {
            $sectors = (int) ceil($posts / 3);
            $comment = __('dps.comment_sectors', ['count' => $sectors]);
            $management = 1 + $sectors + 2;
        }
        $teams = ($nbIs - $posts * 4) / 4 > $posts ? $posts : 0;
        $pairs = max(0, (int) floor(($nbIs - $posts * 4 - $teams * 4) / 2));
        $staff = $management + $nbIs + max(0, $actors);

        if ($ris <= 0.25) {
            $type = __('dps.type_authority');
            $comment = __('dps.comment_authority');
            [$nbIs, $posts, $teams, $pairs, $sectors, $management] = [0, 0, 0, 0, 0, 0];
            $staff = max(0, $actors);
        }

        return ['P' => $p, 'i' => $i, 'RIS' => $ris, 'type' => $type, 'comment' => $comment, 'first_aiders' => $nbIs, 'actors' => max(0, $actors),
            'sectors' => $sectors, 'posts' => $posts, 'teams' => $teams, 'pairs' => $pairs, 'staff' => $staff, 'management' => $management];
    }

    /**
     * Save the inputs and results; a new billing row takes the client's
     * contact as the quote recipient (legacy).
     *
     * @param  array{P1: int, P2: float, E1: float, E2: float, actors: int, actors_comment: ?string}  $in
     * @return array<string, mixed> the result
     */
    public function save(stdClass $event, array $in): array
    {
        $r = $this->calculate($in['P1'], $in['P2'], $in['E1'], $in['E2'], $in['actors']);
        $code = (int) $event->E_CODE;
        $values = [
            'dimP1' => $in['P1'], 'dimP2' => $in['P2'], 'dimE1' => $in['E1'], 'dimE2' => $in['E2'], 'dimP' => (int) $r['P'], 'dimI' => $r['i'],
            'dimRIS' => $r['RIS'], 'dimRISCalc' => (float) ceil($r['RIS']), 'dimNbIS' => $r['first_aiders'],
            'dimNbISActeurs' => $r['actors'], 'dimNbISActeursCom' => mb_substr(trim((string) ($in['actors_comment'] ?? '')), 0, 250),
            'dimTypeDPS' => mb_substr($r['type'], 0, 100), 'dimTypeDPSComment' => mb_substr($r['comment'], 0, 250),
            'dimSecteurs' => $r['sectors'], 'dimPostes' => $r['posts'], 'dimEquipes' => $r['teams'], 'dimBinomes' => $r['pairs'],
        ];

        DB::transaction(function () use ($code, $values, $event, $r): void {
            if (DB::table('evenement_facturation')->where('E_ID', $code)->exists()) {
                DB::table('evenement_facturation')->where('E_ID', $code)->update($values);
            } else {
                $client = $event->C_ID ? DB::table('company')->where('C_ID', $event->C_ID)->first() : null;
                $phone = (string) ($client->C_PHONE ?? '');
                $quote = $client === null || (string) $client->C_NAME === '' ? [] : [
                    'devis_orga' => $client->C_NAME, 'devis_contact' => $client->C_CONTACT_NAME, 'devis_adresse' => $client->C_ADDRESS,
                    'devis_cp' => $client->C_ZIP_CODE, 'devis_ville' => $client->C_CITY, 'devis_fax' => $client->C_FAX, 'devis_email' => $client->C_EMAIL,
                    'devis_tel1' => str_starts_with($phone, '06') ? $phone : null, 'devis_tel2' => str_starts_with($phone, '06') ? null : $phone,
                    'devis_civilite' => 'Madame, Monsieur',
                ];
                DB::table('evenement_facturation')->insert(['E_ID' => $code] + $values + $quote);
            }
            DB::table('evenement')->where('E_CODE', $code)->update(['E_NB_DPS' => $r['staff']]);
        });
        Audit::activity('event.dps_sizing', ['event' => $code, 'type' => $r['type'], 'staff' => $r['staff']]);

        return $r;
    }
}
