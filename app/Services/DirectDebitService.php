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

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Batch recording of direct-debit dues (#127, legacy prelevements.php / save_prelevements.php):
 * every member paying by direct debit (payment type 1) who has no payment yet for the period
 * gets one, dated on the debit day. Amount = the tariff of the member's section for their
 * profession (own section, else the parent's) divided by the period's fraction, plus the
 * member's pending regularisation, which the debit then settles.
 */
class DirectDebitService
{
    public const TP_DEBIT = 1;

    /** Tariff (full year) for a profession in a section, falling back to the parent section. */
    public function tariff(int $sectionId, ?int $parentId, string $profession): float
    {
        foreach (array_filter([$sectionId, $parentId]) as $id) {
            $amount = DB::table('section_cotisation')->where('S_ID', $id)->where('TP_CODE', $profession)->value('MONTANT');
            if ($amount !== null && $amount !== '') {
                return (float) $amount;
            }
        }

        return 0.0;
    }

    public function fraction(string $periodeCode): int
    {
        return max(1, (int) DB::table('periode')->where('P_CODE', $periodeCode)->value('P_FRACTION'));
    }

    /**
     * Members still to be recorded, from the Cotisations query (filters, section scope, period).
     *
     * @return list<array{pid: int, amount: float, regul: float, comment: string, iban: ?string, bic: ?string}>
     */
    public function pending(Builder $dues, string $periodeCode): array
    {
        $fraction = $this->fraction($periodeCode);
        $months = intdiv(12, $fraction);

        $rows = (clone $dues)->reorder()
            ->where('p.TP_ID', self::TP_DEBIT)->whereNull('pc.PC_ID')
            ->where('p.P_OLD_MEMBER', 0)->where('p.SUSPENDU', 0)
            ->leftJoin('compte_bancaire as cb', fn ($j) => $j->on('cb.CB_ID', '=', 'p.P_ID')->where('cb.CB_TYPE', 'P'))
            ->addSelect('p.P_PROFESSION', 'p.MONTANT_REGUL', 's.S_ID', 's.S_PARENT', 'cb.IBAN', 'cb.BIC')
            ->get();

        return $rows->map(function ($r) use ($fraction, $months): array {
            $expected = round($this->tariff((int) $r->S_ID, $r->S_PARENT ? (int) $r->S_PARENT : null, (string) $r->P_PROFESSION) / $fraction, 2);
            $regul = max(0.0, (float) $r->MONTANT_REGUL);
            $comment = trans('dues.debit_comment', ['months' => $months, 'amount' => $expected]);
            if ($regul > 0) {
                $comment .= trans('dues.debit_comment_regul', ['amount' => $regul]);
            }

            return [
                'pid' => (int) $r->P_ID, 'amount' => round($expected + $regul, 2), 'regul' => $regul,
                'comment' => mb_substr($comment, 0, 100), 'iban' => $r->IBAN, 'bic' => $r->BIC,
            ];
        })->all();
    }

    /**
     * @param  list<array{pid: int, amount: float, regul: float, comment: string, iban: ?string, bic: ?string}>  $pending
     * @return array{count: int, total: float, regul: float}
     */
    public function record(array $pending, int $year, string $periodeCode, string $date): array
    {
        $total = $regul = 0.0;
        DB::transaction(function () use ($pending, $year, $periodeCode, $date, &$total, &$regul): void {
            foreach ($pending as $d) {
                DB::table('personnel_cotisation')->insert([
                    'P_ID' => $d['pid'], 'ANNEE' => $year, 'PERIODE_CODE' => $periodeCode, 'PC_DATE' => $date,
                    'MONTANT' => $d['amount'], 'TP_ID' => self::TP_DEBIT, 'COMMENTAIRE' => $d['comment'],
                    'IBAN' => $d['iban'], 'BIC' => $d['bic'], 'REMBOURSEMENT' => 0,
                ]);
                $total += $d['amount'];
                if ($d['regul'] > 0) {
                    // The debit settles the regularisation (legacy behaviour).
                    $regul += $d['regul'];
                    DB::table('pompier')->where('P_ID', $d['pid'])->update(['MONTANT_REGUL' => 0]);
                    DB::table('rejet')->where('P_ID', $d['pid'])->where('REPRESENTER', 1)
                        ->update(['REGULARISE' => 1, 'REPRESENTER' => 0, 'DATE_REGUL' => $date, 'REGUL_ID' => 3]);
                }
            }
        });

        return ['count' => count($pending), 'total' => round($total, 2), 'regul' => round($regul, 2)];
    }
}
