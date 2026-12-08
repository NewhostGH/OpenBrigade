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

use App\Services\FeatureService;
use App\Services\FinancialReportService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Financial report (Bilan financier): native successor to legacy `report_cotisations.php`.
 * Read-only aggregation gated by permission 53
 * (financial data; exports too, the index lands on the other tabs without it) and section-scoped through {@see SectionScopeService}.
 */
class FinancialReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $service,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasPermission(53)) {
            // The menu entry is shared by the three tabs: land on the first one this person may open.
            $features = app(FeatureService::class);
            if ($request->user()->hasPermission(29) && $features->isEnabled('client')) {
                return redirect()->route('statistics.financial-report', ['tab' => 'billing']);
            }
            abort_unless($features->isEnabled('notes') && collect([59, 73, 74, 75])->contains(fn ($fid) => $request->user()->hasPermission($fid)), 403);

            return redirect()->route('statistics.financial-report', ['tab' => 'expenses']);
        }

        [$sectionId, $subsections, $from, $to, $hidden] = $this->parseFilters($request);

        $ledger = $this->service->ledger($sectionId, $subsections, $from, $to, $hidden);

        return view('statistics.financial-report', array_merge($ledger, [
            'from' => $from,
            'to' => $to,
            'sectionId' => $sectionId,
            'subsections' => $subsections,
            'hidden' => $hidden,
        ]));
    }

    public function exportXls(Request $request): StreamedResponse
    {
        return $this->export($request, 'xls');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        return $this->export($request, 'csv');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** The export is the ledger as shown: hidden lines are left out, the total follows. */
    private function export(Request $request, string $format): StreamedResponse
    {
        [$sectionId, $subsections, $from, $to, $hidden] = $this->parseFilters($request);

        $ledger = $this->service->ledger($sectionId, $subsections, $from, $to, $hidden);

        $columns = [
            ['Section', fn (array $r) => $r['section']],
            ['Type', fn (array $r) => $r['type']],
            ['Date', fn (array $r) => $r['date']],
            [__('messages.financial_report.entry'), fn (array $r) => $r['label']],
            [__('messages.financial_report.debit'), fn (array $r) => $r['debit']],
            [__('messages.financial_report.credit'), fn (array $r) => $r['credit']],
            ['Solde', fn (array $r) => $r['balance']],
        ];

        $rows = [];
        foreach ($ledger['sections'] as $section) {
            if ($section['hidden']) {
                continue;
            }
            foreach ($section['types'] as $group) {
                if ($group['hidden']) {
                    continue;
                }
                foreach ($group['lines'] as $line) {
                    if ($line['hidden']) {
                        continue;
                    }
                    $rows[] = ['section' => $section['label'], 'type' => __('statistics.financial_type_'.$group['type'])] + $line;
                }
            }
        }
        $rows[] = ['section' => __('statistics.financial_grand_total'), 'type' => '', 'date' => '', 'label' => ''] + $ledger['totals'];

        $filename = 'Bilan_financier_'.str_replace('-', '', $from).'_'.str_replace('-', '', $to);
        $service = new TableExportService;

        return $format === 'csv'
            ? $service->toCsv($columns, $rows, $filename)
            : $service->toXlsx($columns, $rows, $filename, [
                'sheetTitle' => 'Bilan financier',
                'headerRgb' => 'FFCC33',
                'freezeHeader' => true,
                'repeatHeader' => true,
                'zoomScale' => 85,
            ]);
    }

    /**
     * Resolve the filters: section scope + inclusive date range. The range
     * defaults to the current calendar year; malformed dates fall back to it.
     *
     * `hide[]` carries the ledger lines struck out by the user (`dues.c12`, a type `typ.<section>.<type>`, a section `sec.<section>`).
     *
     * @return array{0:?int,1:bool,2:string,3:string,4:list<string>}
     */
    private function parseFilters(Request $request): array
    {
        $sectionId = $this->scope->sectionFilter($request);
        $subsections = (bool) $request->integer('subsections', 1);

        $from = $this->parseDate($request->input('from'), Carbon::create(now()->year, 1, 1));
        $to = $this->parseDate($request->input('to'), Carbon::create(now()->year, 12, 31));

        // Guard against an inverted range so the query never silently returns nothing.
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $hidden = array_values(array_unique(array_filter(
            (array) $request->input('hide', []),
            fn ($h) => is_string($h) && preg_match('/^((dues|billing|expenses|refunds)\.[crenm]\d+|sec\.\d+|typ\.\d+\.(dues|billing|expenses|refunds))$/', $h) === 1,
        )));

        return [$sectionId, $subsections, $from, $to, $hidden];
    }

    private function parseDate(mixed $value, Carbon $default): string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return $default->toDateString();
        }

        foreach (['Y-m-d', 'd/m/Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $value)->toDateString();
            } catch (\Exception) {
                // try the next accepted format
            }
        }

        return $default->toDateString();
    }
}
