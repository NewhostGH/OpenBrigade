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

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\PaymentType;
use App\Services\DirectDebitService;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\Lists\DuesList;
use App\Services\SectionScopeService;
use App\Services\SepaExportService;
use App\Services\TableExportService;
use App\Support\Audit;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        [$year, $periodeCode, $sectionId, $subsections, $order]
            = $this->parseFilters($request);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get();
        $typesPaiement = PaymentType::orderBy('TP_DESCRIPTION')->get(['TP_ID', 'TP_DESCRIPTION']);
        $periode = $periodes->firstWhere('P_CODE', $periodeCode);

        $query = $this->listSearch(
            $this->buildQuery($year, $periodeCode, $periode, $sectionId, $subsections),
            $list, $request, fn ($q) => $this->applyOrder($q, $order),
        );
        // Counters cover the whole search, not only the page.
        $stats = DB::query()->fromSub((clone $query)->reorder(), 'd')
            ->selectRaw('COALESCE(SUM(d.PC_DATE IS NOT NULL), 0) as paid, COALESCE(SUM(d.PC_DATE IS NULL), 0) as pending, COALESCE(SUM(CASE WHEN d.PC_DATE IS NOT NULL THEN d.MONTANT ELSE 0 END), 0) as total')
            ->first();
        $perPage = $this->perPage($request);
        $items = $query->paginate($perPage)->withQueryString();

        return view('dues.index', [
            'items' => $items,
            'perPage' => $perPage,
            'paidCount' => (int) $stats->paid,
            'unpaidCount' => (int) $stats->pending,
            'totalPaid' => (float) $stats->total,
            'year' => $year,
            'currentYear' => now()->year,
            'periodeCode' => $periodeCode,
            'sectionId' => $sectionId,
            'subsections' => $subsections,
            'order' => $order,
            'periodes' => $periodes,
            'typesPaiement' => $typesPaiement,
            'searchList' => $list,
            'shown' => $prefs->columns($list, (int) $request->user()->P_ID),
        ]);
    }

    /**
     * Live save of the sheet (no save button): the rows the page just changed, as JSON.
     * Each row replaces the member's payment of the period; the payment mode, when sent,
     * is also the member's mode from now on.
     */
    public function saveRows(Request $request): JsonResponse
    {
        $year = (int) $request->integer('year', now()->year);
        $periodeCode = (string) $request->string('periode', 'A');
        $rows = collect((array) $request->input('rows', []))->filter(fn ($r) => is_array($r) && (int) ($r['pid'] ?? 0) > 0)->keyBy(fn ($r) => (int) $r['pid']);

        // Only members of the sections the user may see.
        $allowedQuery = DB::table('pompier as p')->whereIn('p.P_ID', $rows->keys()->all() ?: [0]);
        app(SectionScopeService::class)->apply($allowedQuery, 'p.P_SECTION', null, true);
        $members = $allowedQuery->pluck('p.TP_ID', 'p.P_ID');
        $modeIds = PaymentType::pluck('TP_ID')->map(fn ($v) => (int) $v)->all();
        $today = now()->toDateString();

        $saved = [];
        foreach ($rows as $pid => $row) {
            if (! $members->has($pid)) {
                continue;
            }
            $mode = isset($row['mode']) && in_array((int) $row['mode'], $modeIds, true) ? (int) $row['mode'] : null;
            if ($mode !== null && $mode !== (int) $members[$pid]) {
                DB::table('pompier')->where('P_ID', $pid)->update(['TP_ID' => $mode]);
            }
            $mode ??= (int) $members[$pid];

            $paid = filter_var($row['paid'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $montant = max(0.0, (float) ($row['montant'] ?? 0));
            $comment = substr((string) ($row['comment'] ?? ''), 0, 100);
            $date = $today;
            if (! empty($row['date'])) {
                try {
                    $date = Carbon::parse((string) $row['date'])->toDateString();
                } catch (\Exception) {
                    $date = $today;
                }
            }

            DB::table('personnel_cotisation')
                ->where('P_ID', $pid)->where('ANNEE', $year)->where('PERIODE_CODE', $periodeCode)->where('REMBOURSEMENT', 0)
                ->delete();

            if ($paid) {
                DB::table('personnel_cotisation')->insert([
                    'P_ID' => $pid, 'ANNEE' => $year, 'PERIODE_CODE' => $periodeCode, 'PC_DATE' => $date,
                    'MONTANT' => $montant, 'TP_ID' => $mode, 'COMMENTAIRE' => $comment, 'REMBOURSEMENT' => 0,
                ]);
            }

            $saved[] = ['pid' => $pid, 'paid' => $paid, 'montant' => $montant, 'date' => $paid ? $date : null, 'mode' => $mode];
        }

        return response()->json(['saved' => $saved]);
    }

    /** Records the pending direct-debit dues of the searched period (#127). */
    public function recordDebits(Request $request, DirectDebitService $debits): RedirectResponse
    {
        [$year, $periodeCode, $sectionId, $subsections] = $this->parseFilters($request);
        $date = Carbon::parse($request->date('date') ?? now())->toDateString();
        $periode = DB::table('periode')->where('P_CODE', $periodeCode)->first();

        $pending = $debits->pending($this->buildQuery($year, $periodeCode, $periode, $sectionId, $subsections), $periodeCode);
        $back = redirect()->route('dues.index', $request->only(['year', 'periode', 'section', 'subsections']));
        if ($pending === []) {
            return $back->with('error', __('dues.debit_none'));
        }
        $done = $debits->record($pending, $year, $periodeCode, $date);

        return $back->with('success', __('dues.debit_done', [
            'count' => $done['count'], 'total' => Money::format($done['total']), 'regul' => Money::format($done['regul']),
        ]));
    }

    public function export(Request $request, DuesList $list, string $format = 'xlsx')
    {
        [$year, $periodeCode, $sectionId, $subsections, $order]
            = $this->parseFilters($request);

        $periodes = DB::table('periode')->orderBy('P_ORDER')->get();
        $periode = $periodes->firstWhere('P_CODE', $periodeCode);

        $rows = $this->listSearch(
            $this->buildQuery($year, $periodeCode, $periode, $sectionId, $subsections),
            $list, $request, fn ($q) => $this->applyOrder($q, $order),
        )->get();

        // The member columns the user shows, in order, then the payment columns.
        $member = [
            'name' => [__('dues.col_name'), fn ($r) => mb_strtoupper($r->P_NOM).' '.Str::ucfirst(mb_strtolower($r->P_PRENOM))],
            'statut' => [__('dues.col_status'), fn ($r) => $r->P_STATUT],
            'section' => [__('dues.col_section'), fn ($r) => $r->S_CODE],
            'entree' => [__('dues.col_entry'), fn ($r) => $r->P_DATE_ENGAGEMENT ? Carbon::parse($r->P_DATE_ENGAGEMENT)->format('d/m/Y') : ''],
            'fin' => [__('dues.col_exit'), fn ($r) => $r->P_FIN ? Carbon::parse($r->P_FIN)->format('d/m/Y') : ''],
            'mode' => [__('dues.mode_label'), fn ($r) => $r->TP_DESCRIPTION ?? ''],
        ];
        $shown = array_filter(app(ListPreferenceService::class)->columns($list, (int) $request->user()->P_ID), fn ($k) => isset($member[$k]));
        $columns = [
            ...array_map(fn ($k) => $member[$k], array_values($shown)),
            [__('dues.col_paid'), fn ($r) => $r->PC_DATE ? __('list_search.yes') : __('list_search.no')],
            [__('dues.col_amount'), fn ($r) => $r->MONTANT ?? ''],
            [__('dues.col_date_paid'), fn ($r) => $r->PC_DATE ? Carbon::parse($r->PC_DATE)->format('d/m/Y') : ''],
            [__('dues.col_comment'), fn ($r) => $r->COMMENTAIRE ?? ''],
        ];

        $service = new TableExportService;
        $filename = "Cotisations_{$year}_{$periodeCode}";

        return match ($format) {
            'csv' => $service->toCsv($columns, $rows, $filename),
            'pdf' => $service->toPdf($columns, $rows, $filename, 'Cotisations '.$year.' · '.($periode->P_DESCRIPTION ?? $periodeCode)),
            default => $service->toXlsx($columns, $rows, $filename, ['sheetTitle' => 'Cotisations', 'headerRgb' => 'FFCC33', 'freezeHeader' => true, 'zoomScale' => 85, 'repeatHeader' => true]),
        };
    }

    public function exportCsv(Request $request, DuesList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    public function exportPdf(Request $request, DuesList $list)
    {
        return $this->export($request, $list, 'pdf');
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
        $order = (string) $request->string('order', 'P_NOM');

        if (! in_array($order, self::ALLOWED_ORDERS, true)) {
            $order = 'P_NOM';
        }

        return [$year, $periodeCode, $sectionId, $subsections, $order];
    }

    private function buildQuery(
        int $year, string $periodeCode, ?object $periode,
        ?int $sectionId, bool $subsections,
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

        if ($periode) {
            $this->applyPeriodFilter($query, $periode, $year);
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
