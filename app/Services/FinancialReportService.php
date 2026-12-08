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

use App\Support\Typography;
use Illuminate\Support\Facades\DB;

/**
 * Bilan financier: native successor to legacy `report_cotisations.php`.
 *
 * A ledger of credits (cotisations, paid invoices) and debits (rejections, refunds, reimbursed
 * expense notes) over a date range, by section ▸ type ▸ line. Honours `SectionScopeService`
 * (multi_site isolation + navbar scope). The SQL stays in {@see self::ledger()}; totals and
 * hidden lines are assembled by the pure {@see self::assembleLedger()}.
 */
class FinancialReportService implements ServiceInterface
{
    /** Ledger groups, in display order. */
    public const LEDGER_TYPES = ['dues', 'billing', 'expenses', 'refunds'];

    public function __construct(
        private readonly SectionScopeService $scope,
    ) {}

    /**
     * Paper-ledger view: section ▸ type ▸ entry, each with a date, credit, debit and balance
     * (credit − debit). Types: cotisations (credit, rejections in debit), refunds of cotisations
     * (debit), billing (invoices paid in the period, credit) and expense notes reimbursed in the
     * period (debit). One line per entry, keyed `type.c<id>` (payment), `dues.r<id>` (rejection),
     * `billing.e<activity>` or `expenses.n<note>`; a section (`sec.<id>`), a type (`typ.<id>.<type>`) or a line
     * whose key is in $hidden stays listed (struck out in the view) but counts for nothing in the totals.
     *
     * @param  list<string>  $hidden
     * @return array{sections: list<array<string,mixed>>, totals: array{credit:float,debit:float,balance:float}}
     */
    public function ledger(?int $sectionId, bool $subsections, string $from, string $to, array $hidden = []): array
    {
        /** @var array<int,array<string,array<string,array{label:string,date:string,credit:float,debit:float,ref:string}>>> $acc [sid][type][key] */
        $acc = [];
        $add = function (int $sid, string $type, string $key, string $label, ?string $date, float $credit, float $debit, string $ref) use (&$acc): void {
            $acc[$sid][$type][$key] = ['label' => $label, 'date' => (string) $date, 'credit' => $credit, 'debit' => $debit, 'ref' => $ref];
        };

        $member = 'concat(p.P_NOM, " ", p.P_PRENOM)';

        $q = DB::table('personnel_cotisation as pc')->join('pompier as p', 'p.P_ID', '=', 'pc.P_ID')
            ->whereBetween('pc.PC_DATE', [$from, $to])->where('p.P_NOM', '<>', 'admin')
            ->select('p.P_SECTION as sid', 'pc.PC_ID as id', 'pc.PC_DATE as date', DB::raw("$member as label"), 'pc.P_ID as pid', 'pc.REMBOURSEMENT as refund', 'pc.MONTANT as total');
        $this->scope->apply($q, 'p.P_SECTION', $sectionId, $subsections);
        foreach ($q->get() as $r) {
            $refund = (int) $r->refund === 1;
            $add((int) $r->sid, $refund ? 'refunds' : 'dues', 'c'.$r->id, (string) $r->label, $r->date, $refund ? 0.0 : (float) $r->total, $refund ? (float) $r->total : 0.0, 'm'.$r->pid);
        }

        $q = DB::table('rejet as r')->join('pompier as p', 'p.P_ID', '=', 'r.P_ID')
            ->where(fn ($w) => $w->where('r.REGUL_ID', 3)->orWhere('r.REGULARISE', 0))
            ->whereBetween('r.DATE_REJET', [$from, $to])->where('p.P_NOM', '<>', 'admin')
            ->select('p.P_SECTION as sid', 'r.R_ID as id', 'r.P_ID as pid', 'r.DATE_REJET as date', DB::raw("$member as label"), 'r.MONTANT_REJET as total');
        $this->scope->apply($q, 'p.P_SECTION', $sectionId, $subsections);
        foreach ($q->get() as $r) {
            $add((int) $r->sid, 'dues', 'r'.$r->id, (string) $r->label, $r->date, 0.0, (float) $r->total, 'm'.$r->pid);
        }

        $q = DB::table('evenement_facturation as f')->join('evenement as e', 'e.E_CODE', '=', 'f.E_ID')
            ->whereNotNull('f.paiement_date')->whereBetween('f.paiement_date', [$from, $to])->where('e.E_CANCELED', 0)
            ->select('e.S_ID as sid', 'e.E_CODE as id', 'f.paiement_date as date', 'e.E_LIBELLE as label', 'f.facture_montant as total');
        $this->scope->apply($q, 'e.S_ID', $sectionId, $subsections);
        foreach ($q->get() as $r) {
            $add((int) $r->sid, 'billing', 'e'.$r->id, (string) ($r->label ?: '-'), $r->date, (float) $r->total, 0.0, 'e'.$r->id);
        }

        $q = DB::table('note_de_frais as n')->join('pompier as p', 'p.P_ID', '=', 'n.P_ID')
            ->where('n.FS_CODE', 'REMB')->where('n.NF_DON', 0)->whereBetween('n.NF_REMBOURSE_DATE', [$from.' 00:00:00', $to.' 23:59:59'])
            ->select('n.S_ID as sid', 'n.NF_ID as id', 'n.NF_REMBOURSE_DATE as date', DB::raw("$member as label"), 'n.TOTAL_AMOUNT as total');
        $this->scope->apply($q, 'n.S_ID', $sectionId, $subsections);
        foreach ($q->get() as $r) {
            $add((int) $r->sid, 'expenses', 'n'.$r->id, (string) $r->label, $r->date, 0.0, (float) $r->total, 'n'.$r->id);
        }

        $labels = collect($this->sectionLabels(array_keys($acc)))->keyBy('S_ID');

        return $this->assembleLedger($acc, $labels->map(fn ($s) => $s['label'])->all(), $hidden);
    }

    /**
     * Pure ledger assembly: totals and balances, types in a fixed order.
     *
     * @param  array<int,array<string,array<string,array{label:string,date:string,credit:float,debit:float,ref:string}>>>  $acc
     * @param  array<int,string>  $sectionLabels  [sid => label], display order
     * @param  list<string>  $hidden  `type.key` lines left out of every total
     * @return array{sections: list<array<string,mixed>>, totals: array{credit:float,debit:float,balance:float}}
     */
    public function assembleLedger(array $acc, array $sectionLabels, array $hidden = []): array
    {
        $sections = [];
        $gc = $gd = 0.0;

        foreach ($sectionLabels as $sid => $label) {
            $types = [];
            $sc = $sd = 0.0;
            foreach (self::LEDGER_TYPES as $type) {
                if (empty($acc[$sid][$type])) {
                    continue;
                }
                $lines = [];
                $tc = $td = 0.0;
                uasort($acc[$sid][$type], fn ($a, $b) => [$a['date'], $a['label']] <=> [$b['date'], $b['label']]);
                foreach ($acc[$sid][$type] as $key => $v) {
                    $id = $type.'.'.$key;
                    $off = in_array($id, $hidden, true);
                    $lines[] = [
                        'key' => $id, 'hidden' => $off, 'label' => $v['label'], 'date' => $v['date'], 'ref' => $v['ref'],
                        'credit' => round($v['credit'], 2), 'debit' => round($v['debit'], 2), 'balance' => round($v['credit'] - $v['debit'], 2),
                    ];
                    if (! $off) {
                        $tc += $v['credit'];
                        $td += $v['debit'];
                    }
                }
                // A hidden type still shows what it would hold, but adds nothing above it.
                $typeOff = in_array('typ.'.$sid.'.'.$type, $hidden, true);
                $types[] = [
                    'type' => $type, 'key' => 'typ.'.$sid.'.'.$type, 'hidden' => $typeOff,
                    'credit' => round($tc, 2), 'debit' => round($td, 2), 'balance' => round($tc - $td, 2), 'lines' => $lines,
                ];
                if (! $typeOff) {
                    $sc += $tc;
                    $sd += $td;
                }
            }
            if ($types === []) {
                continue;
            }
            $secOff = in_array('sec.'.$sid, $hidden, true);
            // Section figures: the types that are not hidden, or, for a hidden section, what they hold.
            if ($secOff) {
                $sc = array_sum(array_column(array_filter($types, fn ($t) => ! $t['hidden']), 'credit'));
                $sd = array_sum(array_column(array_filter($types, fn ($t) => ! $t['hidden']), 'debit'));
            }
            $sections[] = [
                'S_ID' => $sid, 'key' => 'sec.'.$sid, 'hidden' => $secOff, 'label' => $label,
                'credit' => round($sc, 2), 'debit' => round($sd, 2), 'balance' => round($sc - $sd, 2), 'types' => $types,
            ];
            if (! $secOff) {
                $gc += $sc;
                $gd += $sd;
            }
        }

        return ['sections' => $sections, 'totals' => ['credit' => round($gc, 2), 'debit' => round($gd, 2), 'balance' => round($gc - $gd, 2)]];
    }

    /**
     * Labels for the involved sections, in org-chart order (S_ORDER, S_CODE).
     *
     * @param  int[]  $sectionIds
     * @return array<int,array{S_ID:int,label:string}>
     */
    private function sectionLabels(array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        return DB::table('section')
            ->whereIn('S_ID', $sectionIds)
            ->orderBy('S_ORDER')
            ->orderBy('S_CODE')
            ->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->map(fn ($s) => [
                'S_ID' => (int) $s->S_ID,
                'label' => Typography::join($s->S_CODE, $s->S_DESCRIPTION ?? '') ?: 'Section '.$s->S_ID,
            ])
            ->all();
    }
}
