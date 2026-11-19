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
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Clients ▸ Suivi de facturation: the billing reports of the legacy
 * export-sql.php "facturation" group (1facturation, 1facturationRecap,
 * fafacturer, 1tnonpaye, 1fnonpaye, 1paye, 1facturestoutes, 1cadps/1cafor,
 * 1facturepayeedps/for, 1evenement_annule_liste2).
 *
 * Each report returns typed columns (text, date, money, stage) and rows keyed
 * by column; money columns are totalled.
 */
class BillingReportService
{
    public const REPORTS = ['suivi', 'recap', 'a_facturer', 'non_payees', 'factures_non_payees', 'payees', 'factures', 'chiffre_affaires', 'encaissements', 'annulees'];

    /**
     * @param  list<int>|null  $sections  null = all
     * @return array{columns: array<string, string>, rows: list<array<string, mixed>>, sums: array<string, float>}
     */
    public function run(string $report, string $from, string $to, ?array $sections, ?string $type = null, bool $withReinforcements = true): array
    {
        $columns = $this->columns($report);
        $rows = match ($report) {
            'suivi' => $this->base($from, $to, $sections, $type)->where('e.E_CANCELED', 0)->get(),
            'recap' => $this->base($from, $to, $sections, $type)->where('e.E_CANCELED', 0)->get(),
            'a_facturer' => $this->base(null, null, $sections, $type)->where('e.E_CANCELED', 0)
                ->whereNotNull('f.E_ID')->whereNull('f.facture_date')->whereNull('f.paiement_date')
                ->where('eh.EH_DATE_FIN', '<=', now()->toDateString())->get(),
            'non_payees' => $this->base($from, $to, $sections, $type)->where('e.E_CANCELED', 0)->whereNull('f.paiement_date')
                ->where(fn ($q) => $q->where('f.devis_montant', '>', 0)->orWhere('f.facture_montant', '>', 0))
                ->where('eh.EH_DATE_FIN', '<', now()->toDateString())->get(),
            'factures_non_payees' => $this->base(null, null, $sections, $type)->where('e.E_CANCELED', 0)
                ->whereNull('f.paiement_date')->whereBetween('f.facture_date', [$from, $to])->get(),
            'payees' => $this->base(null, null, $sections, $type)->whereBetween('f.paiement_date', [$from, $to])->orderBy('f.paiement_date')->get(),
            'factures' => $this->base(null, null, $sections, $type)->whereBetween('f.facture_date', [$from, $to])->orderBy('f.facture_date')->get(),
            'chiffre_affaires' => $this->base($from, $to, $sections, $type)->where('e.E_CANCELED', 0)
                ->when(! $withReinforcements, fn ($q) => $q->where(fn ($w) => $w->whereNull('e.E_PARENT')->orWhere('e.E_PARENT', 0)))->get(),
            'encaissements' => $this->collections($from, $to, $sections, $type),
            'annulees' => $this->base($from, $to, $sections, $type)->where('e.E_CANCELED', 1)->get(),
            default => collect(),
        };

        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->row($report, $r);
        }
        $sums = [];
        foreach ($columns as $key => $kind) {
            if ($kind === 'money') {
                $sums[$key] = round(array_sum(array_map(fn ($row) => (float) ($row[$key] ?? 0), $out)), 2);
            }
        }

        return ['columns' => $columns, 'rows' => $out, 'sums' => $sums];
    }

    /** @return array<string, string> column key => kind (text|date|money|stage) */
    public function columns(string $report): array
    {
        return match ($report) {
            'suivi' => ['stage' => 'stage', 'type' => 'text', 'label' => 'text', 'place' => 'text', 'start' => 'date', 'end' => 'date'],
            'recap' => ['code' => 'text', 'type' => 'text', 'label' => 'text', 'start' => 'date', 'quote_date' => 'date', 'quote_comment' => 'text',
                'invoice_date' => 'date', 'invoice_amount' => 'money', 'invoice_comment' => 'text', 'reminder_date' => 'date',
                'reminder_comment' => 'text', 'payment_date' => 'date', 'payment_comment' => 'text'],
            'a_facturer' => ['type' => 'text', 'label' => 'text', 'place' => 'text', 'start' => 'date', 'quote_date' => 'date', 'quote_amount' => 'money'],
            'non_payees' => ['stage' => 'stage', 'type' => 'text', 'label' => 'text', 'start' => 'date', 'end' => 'date', 'invoice_date' => 'date',
                'reminder' => 'text', 'quote_amount' => 'money', 'invoice_amount' => 'money', 'invoice_number' => 'text'],
            'factures_non_payees' => ['type' => 'text', 'label' => 'text', 'start' => 'date', 'invoice_date' => 'date', 'reminder' => 'text',
                'invoice_number' => 'text', 'invoice_amount' => 'money'],
            'payees' => ['type' => 'text', 'label' => 'text', 'start' => 'date', 'invoice_number' => 'text', 'invoice_date' => 'date',
                'payment_date' => 'date', 'invoice_amount' => 'money'],
            'factures' => ['paid' => 'text', 'type' => 'text', 'label' => 'text', 'start' => 'date', 'invoice_number' => 'text',
                'invoice_date' => 'date', 'payment_date' => 'date', 'invoice_amount' => 'money'],
            'chiffre_affaires' => ['stage' => 'stage', 'type' => 'text', 'label' => 'text', 'section' => 'text', 'reinforcement' => 'text',
                'start' => 'date', 'invoice_amount' => 'money'],
            'encaissements' => ['payment_date' => 'date', 'type' => 'text', 'label' => 'text', 'start' => 'date', 'quote_amount' => 'money', 'invoice_amount' => 'money'],
            'annulees' => ['type' => 'text', 'label' => 'text', 'start' => 'date', 'reason' => 'text', 'quote_amount' => 'money', 'invoice_amount' => 'money'],
            default => [],
        };
    }

    /**
     * One row per activity (first shift), its billing record and section.
     *
     * @param  list<int>|null  $sections
     */
    private function base(?string $from, ?string $to, ?array $sections, ?string $type): Builder
    {
        return DB::table('evenement as e')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'e.E_CODE')->where('eh.EH_ID', 1))
            ->leftJoin('evenement_facturation as f', 'f.E_ID', '=', 'e.E_CODE')
            ->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')
            ->where('e.TE_CODE', '<>', 'MC')
            ->when($from !== null, fn ($q) => $q->where('eh.EH_DATE_DEBUT', '<=', $to)->where('eh.EH_DATE_FIN', '>=', $from))
            ->when($sections !== null, fn ($q) => $q->whereIn('e.S_ID', $sections))
            ->when($type !== null && $type !== '', fn ($q) => $q->where('e.TE_CODE', $type))
            ->orderBy('eh.EH_DATE_DEBUT')->orderBy('e.TE_CODE')
            ->select('e.E_CODE', 'e.TE_CODE', 'e.E_LIBELLE', 'e.E_LIEU', 'e.E_PARENT', 'e.E_CANCEL_DETAIL', 's.S_CODE',
                'eh.EH_DATE_DEBUT', 'eh.EH_DATE_FIN', 'f.E_ID as billed',
                'f.devis_date', 'f.devis_montant', 'f.devis_comment', 'f.devis_accepte', 'f.facture_date', 'f.facture_numero',
                'f.facture_montant', 'f.facture_comment', 'f.relance_date', 'f.relance_num', 'f.relance_comment',
                'f.paiement_date', 'f.paiement_comment');
    }

    /**
     * Money received in the period (legacy 1facturepayee*): paid activities,
     * plus participants who paid their individual price.
     *
     * @param  list<int>|null  $sections
     * @return Collection<int, \stdClass>
     */
    private function collections(string $from, string $to, ?array $sections, ?string $type): Collection
    {
        $activities = $this->base(null, null, $sections, $type)->where('e.E_CANCELED', 0)
            ->whereBetween('f.paiement_date', [$from, $to])->get();

        $participants = DB::table('evenement_participation as ep')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'e.E_CODE')->where('eh.EH_ID', 1))
            ->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->where('ep.EH_ID', 1)->where('ep.EP_PAID', 1)->where('e.E_CANCELED', 0)
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->whereBetween('eh.EH_DATE_FIN', [$from, $to])
            ->when($sections !== null, fn ($q) => $q->whereIn('e.S_ID', $sections))
            ->when($type !== null && $type !== '', fn ($q) => $q->where('e.TE_CODE', $type))
            ->get(['e.E_CODE', 'e.TE_CODE', 'e.E_LIBELLE', 'eh.EH_DATE_DEBUT', 'eh.EH_DATE_FIN', 'ep.EP_TARIF', 'p.P_NOM', 'p.P_PRENOM', 'e.E_TARIF'])
            ->map(fn ($r) => (object) [
                'E_CODE' => $r->E_CODE, 'TE_CODE' => $r->TE_CODE,
                'E_LIBELLE' => $r->E_LIBELLE.Typography::dash().$r->P_PRENOM.' '.mb_strtoupper((string) $r->P_NOM),
                'EH_DATE_DEBUT' => $r->EH_DATE_DEBUT, 'paiement_date' => $r->EH_DATE_FIN,
                'devis_montant' => $r->EP_TARIF ?? $r->E_TARIF, 'facture_montant' => $r->EP_TARIF ?? $r->E_TARIF,
            ]);

        return $activities->concat($participants)->sortBy('paiement_date')->values();
    }

    /** @return array<string, mixed> */
    private function row(string $report, object $r): array
    {
        $stage = app(EventBillingService::class)->stage(($r->billed ?? null) !== null ? $r : null);

        return [
            'code' => (int) $r->E_CODE,
            'stage' => $stage,
            'stage_date' => match ($stage) {
                'P' => $r->paiement_date ?? null, 'R' => $r->relance_date ?? null, 'F' => $r->facture_date ?? null,
                'D', 'Q' => $r->devis_date ?? null, default => null,
            },
            'type' => (string) $r->TE_CODE,
            'label' => (string) $r->E_LIBELLE,
            'place' => (string) ($r->E_LIEU ?? ''),
            'section' => (string) ($r->S_CODE ?? ''),
            'reinforcement' => ! empty($r->E_PARENT) ? __('billing.report.reinforcement') : '',
            'start' => $r->EH_DATE_DEBUT ?? null,
            'end' => $r->EH_DATE_FIN ?? null,
            'quote_date' => $r->devis_date ?? null,
            'quote_amount' => $r->devis_montant !== null ? round((float) $r->devis_montant, 2) : null,
            'quote_comment' => $r->devis_comment ?? '',
            'invoice_date' => $r->facture_date ?? null,
            'invoice_number' => (string) ($r->facture_numero ?? ''),
            'invoice_amount' => ($r->facture_montant ?? null) !== null ? round((float) $r->facture_montant, 2) : null,
            'invoice_comment' => $r->facture_comment ?? '',
            'reminder_date' => $r->relance_date ?? null,
            'reminder_comment' => $r->relance_comment ?? '',
            'reminder' => ! empty($r->relance_date) ? Carbon::parse($r->relance_date)->format('d/m/Y').' (n° '.(int) ($r->relance_num ?? 1).')' : '',
            'payment_date' => $r->paiement_date ?? null,
            'payment_comment' => $r->paiement_comment ?? '',
            'paid' => ! empty($r->paiement_date) ? __('billing.stage.P') : __('billing.report.unpaid'),
            'reason' => (string) ($r->E_CANCEL_DETAIL ?? ''),
        ];
    }
}
