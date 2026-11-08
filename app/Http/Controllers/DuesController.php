<?php

// project: OpenBrigade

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

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\PaymentType;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\Lists\DuesList;
use App\Services\SectionScopeService;
use App\Services\SepaExportService;
use App\Services\TableExportService;
use App\Support\Audit;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DuesController extends Controller
{
    use UsesListSearch;

    private const ALLOWED_ORDERS = [
        'P_NOM', 'P_STATUT', 'P_SECTION', 'TP_DESCRIPTION',
        'PC_DATE', 'PC_ID', 'P_DATE_ENGAGEMENT', 'P_FIN',
    ];

    private const DESC_ORDERS = ['P_DATE_ENGAGEMENT', 'P_FIN', 'PC_DATE', 'PC_ID'];

    public function index(Request $request, DuesList $list, ListPreferenceService $prefs)
    {
        [$year, $periodeCode, $sectionId, $subsections, $tpId, $paid, $includeOld, $order]
            = $this->parseFilters($request);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get();
        $typesPaiement = PaymentType::orderBy('TP_DESCRIPTION')->get(['TP_ID', 'TP_DESCRIPTION']);
        $periode = $periodes->firstWhere('P_CODE', $periodeCode);

        $items = $this->listSearch(
            $this->buildQuery($year, $periodeCode, $periode, $sectionId, $subsections, $tpId, $paid, $includeOld),
            $list, $request, fn ($q) => $this->applyOrder($q, $order),
        )->get();

        return view('dues.index', [
            'items' => $items,
            'year' => $year,
            'currentYear' => now()->year,
            'periodeCode' => $periodeCode,
            'sectionId' => $sectionId,
            'subsections' => $subsections,
            'tpId' => $tpId,
            'paid' => $paid,
            'includeOld' => $includeOld,
            'order' => $order,
            'periodes' => $periodes,
            'typesPaiement' => $typesPaiement,
            'searchList' => $list,
            'shown' => $prefs->columns($list, (int) $request->user()->P_ID),
        ]);
    }

    public function batchSave(Request $request)
    {
        $year = (int) $request->integer('year', now()->year);
        $periodeCode = (string) $request->string('periode', 'A');
        $tpId = (int) $request->integer('type_paiement', 0);
        $people = array_filter(array_map('intval', (array) $request->input('people', [])));
        $today = now()->toDateString();

        $num = 0;
        $total = 0.0;

        foreach ($people as $pid) {
            if ($pid <= 0) {
                continue;
            }

            $paidFlag = $request->boolean("payments.{$pid}");
            $montant = (float) $request->input("montant.{$pid}", 0);
            $datePaid = trim((string) $request->input("date_paid.{$pid}", ''));
            $comment = substr((string) $request->input("commentaire.{$pid}", ''), 0, 100);

            DB::table('personnel_cotisation')
                ->where('P_ID', $pid)
                ->where('ANNEE', $year)
                ->where('PERIODE_CODE', $periodeCode)
                ->where('REMBOURSEMENT', 0)
                ->delete();

            if ($paidFlag) {
                if ($datePaid === '') {
                    $datePaid = $today;
                } else {
                    try {
                        $datePaid = Carbon::createFromFormat('d/m/Y', $datePaid)->toDateString();
                    } catch (\Exception) {
                        try {
                            $datePaid = Carbon::parse($datePaid)->toDateString();
                        } catch (\Exception) {
                            $datePaid = $today;
                        }
                    }
                }

                DB::table('personnel_cotisation')->insert([
                    'P_ID' => $pid,
                    'ANNEE' => $year,
                    'PERIODE_CODE' => $periodeCode,
                    'PC_DATE' => $datePaid,
                    'MONTANT' => $montant,
                    'TP_ID' => $tpId ?: 0,
                    'COMMENTAIRE' => $comment,
                    'REMBOURSEMENT' => 0,
                ]);

                $num++;
                $total += $montant;
            }
        }

        $filters = $request->only(['year', 'periode', 'section', 'subsections', 'type_paiement', 'paid', 'include_old', 'c', 'sort', 'dir']);

        return redirect()->route('dues.index', $filters)
            ->with('success', "Cotisations enregistrées pour {$num} personne(s). Total : ".Money::format($total));
    }

    public function export(Request $request, DuesList $list)
    {
        [$year, $periodeCode, $sectionId, $subsections, $tpId, $paid, $includeOld, $order]
            = $this->parseFilters($request);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get();
        $periode = $periodes->firstWhere('P_CODE', $periodeCode);

        $rows = $this->listSearch(
            $this->buildQuery($year, $periodeCode, $periode, $sectionId, $subsections, $tpId, $paid, $includeOld),
            $list, $request, fn ($q) => $this->applyOrder($q, $order),
        )->get();

        // The member columns the user shows, in order, then the payment columns.
        $member = [
            'name' => [__('dues.col_name'), fn ($r) => strtoupper($r->P_NOM).' '.ucfirst(strtolower($r->P_PRENOM))],
            'statut' => [__('dues.col_status'), fn ($r) => $r->P_STATUT],
            'section' => [__('dues.col_section'), fn ($r) => $r->S_CODE],
            'entree' => [__('dues.col_entry'), fn ($r) => $r->P_DATE_ENGAGEMENT ? Carbon::parse($r->P_DATE_ENGAGEMENT)->format('d/m/Y') : ''],
            'fin' => [__('dues.col_exit'), fn ($r) => $r->P_FIN ? Carbon::parse($r->P_FIN)->format('d/m/Y') : ''],
        ];
        $shown = array_filter(app(ListPreferenceService::class)->columns($list, (int) $request->user()->P_ID), fn ($k) => isset($member[$k]));
        $columns = [
            ...array_map(fn ($k) => $member[$k], array_values($shown)),
            [__('dues.col_paid'), fn ($r) => $r->PC_DATE ? __('list_search.yes') : __('list_search.no')],
            [__('dues.col_amount'), fn ($r) => $r->MONTANT ?? ''],
            [__('dues.col_date_paid'), fn ($r) => $r->PC_DATE ? Carbon::parse($r->PC_DATE)->format('d/m/Y') : ''],
            [__('dues.col_comment'), fn ($r) => $r->COMMENTAIRE ?? ''],
        ];

        return (new TableExportService)->toXlsx(
            $columns,
            $rows,
            "Cotisations_{$year}_{$periodeCode}",
            ['sheetTitle' => 'Cotisations', 'headerRgb' => 'FFCC33', 'freezeHeader' => true, 'zoomScale' => 85, 'repeatHeader' => true]
        );
    }

    // ── SEPA bank files (#35) ─────────────────────────────────────────────────

    /** Preview of the debits and refund transfers of a period, with download forms. */
    public function sepa(Request $request, SepaExportService $sepa): View
    {
        [$year, $periodeCode, $sectionId, $subsections] = $this->parseFilters($request);
        $scope = $this->sepaScope($sectionId, $subsections);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get();
        $accounts = $sepa->sectionAccounts(app(SectionScopeService::class)->visibleSectionIds());
        $issuer = $sepa->issuer();

        return view('dues.sepa', [
            'year' => $year,
            'periodeCode' => $periodeCode,
            'periode' => $periodes->firstWhere('P_CODE', $periodeCode),
            'periodes' => $periodes,
            'sectionId' => $sectionId,
            'subsections' => $subsections,
            'debits' => $sepa->operations('debit', $year, $periodeCode, $scope),
            'transfers' => $sepa->operations('transfer', $year, $periodeCode, $scope),
            'accounts' => $accounts,
            'defaultAccount' => ($accounts->firstWhere('S_ID', $sectionId) ?? $accounts->first())?->S_ID,
            'issuer' => $issuer,
            'missingSettings' => array_keys(array_filter(
                ['sepa_creditor_name' => $issuer['name'], 'sepa_creditor_id' => $issuer['creditor_id']],
                fn ($v) => $v === '',
            )),
        ]);
    }

    /** Download the pain.008 (debit) or pain.001 (transfer) file. */
    public function sepaDownload(Request $request, SepaExportService $sepa, string $kind): Response|RedirectResponse
    {
        abort_unless(in_array($kind, ['debit', 'transfer'], true), 404);

        [$year, $periodeCode, $sectionId, $subsections] = $this->parseFilters($request);
        $back = redirect()->route('dues.sepa', $request->only(['year', 'periode', 'section', 'subsections']));

        $v = $request->validate([
            'account' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $account = $sepa->sectionAccounts(app(SectionScopeService::class)->visibleSectionIds())
            ->firstWhere('S_ID', (int) $v['account']);
        $issuer = $sepa->issuer();
        if ($account === null || $issuer['name'] === '' || ($kind === 'debit' && $issuer['creditor_id'] === '')) {
            return $back->with('error', __('dues.sepa_not_ready'));
        }

        $ops = $sepa->operations($kind, $year, $periodeCode, $this->sepaScope($sectionId, $subsections))['included'];
        if ($ops->isEmpty()) {
            return $back->with('error', __('dues.sepa_nothing'));
        }

        $remittance = trim(($kind === 'debit' ? $issuer['label'] : __('dues.sepa_refund_label'))." {$year} {$periodeCode}");
        $date = Carbon::parse($v['date'])->toDateString();
        $bank = ['IBAN' => $account->IBAN, 'BIC' => $account->BIC];
        $xml = $kind === 'debit'
            ? $sepa->debitXml($ops, $bank, $date, $remittance)
            : $sepa->transferXml($ops, $bank, $date, $remittance);

        Audit::activity('dues.sepa_'.$kind.'_exported', [
            'year' => $year, 'periode' => $periodeCode, 'section' => $account->S_ID,
            'count' => $ops->count(), 'total' => round($ops->sum('amount'), 2),
        ]);

        $file = ($kind === 'debit' ? 'prelevements' : 'virements')."_{$year}_{$periodeCode}.xml";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$file.'"',
        ]);
    }

    /** @return callable(Builder): void */
    private function sepaScope(?int $sectionId, bool $subsections): callable
    {
        return function ($query) use ($sectionId, $subsections): void {
            app(SectionScopeService::class)->apply($query, 'p.P_SECTION', $sectionId, $subsections);
        };
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function parseFilters(Request $request): array
    {
        $year = (int) $request->integer('year', now()->year);
        $periodeCode = (string) $request->string('periode', 'A');
        $sectionId = app(SectionScopeService::class)->sectionFilter($request);
        $subsections = (bool) $request->integer('subsections', 1);
        $tpId = (string) $request->string('type_paiement', 'ALL');
        $paid = (string) $request->string('paid', '2');
        $includeOld = (bool) $request->integer('include_old', 0);
        $order = (string) $request->string('order', 'P_NOM');

        if (! in_array($order, self::ALLOWED_ORDERS, true)) {
            $order = 'P_NOM';
        }

        return [$year, $periodeCode, $sectionId, $subsections, $tpId, $paid, $includeOld, $order];
    }

    private function buildQuery(
        int $year, string $periodeCode, ?object $periode,
        ?int $sectionId, bool $subsections, mixed $tpId,
        string $paid, bool $includeOld,
    ): Builder {
        $query = DB::table('pompier as p')
            ->leftJoin('personnel_cotisation as pc', function ($join) use ($year, $periodeCode) {
                $join->on('pc.P_ID', '=', 'p.P_ID')
                    ->where('pc.ANNEE', $year)
                    ->where('pc.PERIODE_CODE', $periodeCode)
                    ->where('pc.REMBOURSEMENT', 0);
            })
            ->join('section as s', 'p.P_SECTION', '=', 's.S_ID')
            ->join('type_paiement as tp', 'p.TP_ID', '=', 'tp.TP_ID')
            ->select([
                'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_STATUT',
                'p.P_DATE_ENGAGEMENT', 'p.P_FIN', 'p.TP_ID',
                's.S_CODE',
                'tp.TP_DESCRIPTION',
                'pc.PC_ID', 'pc.MONTANT', 'pc.PC_DATE', 'pc.COMMENTAIRE',
            ])
            ->where('p.P_NOM', '!=', 'admin')
            ->where('p.P_STATUT', '!=', 'EXT');

        app(SectionScopeService::class)->apply($query, 'p.P_SECTION', $sectionId, $subsections);

        if ($tpId !== 'ALL' && is_numeric($tpId)) {
            $query->where('p.TP_ID', (int) $tpId);
        }

        if ($periode) {
            $this->applyPeriodFilter($query, $periode, $year);
        }

        if ($paid === '1') {
            $query->whereNotNull('pc.PC_DATE');
        } elseif ($paid === '0') {
            $query->whereNull('pc.PC_DATE');
        }

        if (! $includeOld) {
            $query->where('p.P_OLD_MEMBER', 0)->where('p.SUSPENDU', 0);
        }

        return $query;
    }

    /** Legacy ?order= sort (payment columns), used when no list search sort is asked. */
    private function applyOrder(Builder $query, string $order): Builder
    {
        $tableMap = [
            'TP_DESCRIPTION' => 'tp',
            'PC_DATE' => 'pc',
            'PC_ID' => 'pc',
            'P_DATE_ENGAGEMENT' => 'p',
            'P_FIN' => 'p',
            'P_STATUT' => 'p',
            'P_SECTION' => 's',
            'P_NOM' => 'p',
        ];
        $alias = $tableMap[$order] ?? 'p';

        if (in_array($order, self::DESC_ORDERS, true)) {
            return $query->orderByDesc("{$alias}.{$order}");
        }

        return $query->orderBy($order === 'P_SECTION' ? 's.S_CODE' : "{$alias}.{$order}");
    }

    private function applyPeriodFilter($query, object $periode, int $year): void
    {
        $pCode = $periode->P_CODE;
        $pDate = $periode->P_DATE;

        if ($pDate && is_numeric($pDate)) {
            $month = str_pad((string) $pDate, 2, '0', STR_PAD_LEFT);
            $start = "{$year}-{$month}-01";
            $nextStart = Carbon::createFromDate($year, (int) $month, 1)->addMonth()->toDateString();
            $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<', $nextStart)->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>', $start)->orWhereNull('p.P_FIN'));

            return;
        }

        match ($pCode) {
            'T1' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<', "{$year}-04-01")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>', "{$year}-01-01")->orWhereNull('p.P_FIN')),
            'T2' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<', "{$year}-07-01")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>', "{$year}-04-01")->orWhereNull('p.P_FIN')),
            'T3' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<', "{$year}-10-01")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>', "{$year}-07-01")->orWhereNull('p.P_FIN')),
            'T4' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<=', "{$year}-12-31")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>', "{$year}-10-01")->orWhereNull('p.P_FIN')),
            'S1' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<', "{$year}-07-01")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '>', "{$year}-01-01")->orWhereNull('p.P_DATE_ENGAGEMENT')),
            'S2' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<=', "{$year}-12-31")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '>', "{$year}-07-01")->orWhereNull('p.P_DATE_ENGAGEMENT')),
            'A' => $query->where(fn ($q) => $q->where('p.P_DATE_ENGAGEMENT', '<=', "{$year}-12-31")->orWhereNull('p.P_DATE_ENGAGEMENT'))
                ->where(fn ($q) => $q->where('p.P_FIN', '>=', "{$year}-01-01")->orWhereNull('p.P_FIN')),
            default => null,
        };
    }
}
