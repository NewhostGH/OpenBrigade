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

use App\Services\BillingReportService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Clients ▸ Suivi de facturation (legacy export-sql.php, "facturation"
 * group): billing reports by period, section and activity type, with XLS /
 * CSV export. Permission 29 (Comptabilité), feature `client`.
 */
class BillingReportController extends Controller
{
    public function __construct(
        private readonly BillingReportService $reports,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $result = $this->reports->run($filters['report'], $filters['from'], $filters['to'], $filters['sections'], $filters['type'], $filters['reinforcements']);

        return view('billing.reports', $filters + [
            'result' => $result,
            'sectionOptions' => $this->scope->options(ignoreChosen: true),
            'types' => DB::table('type_evenement')->where('CLIENT', 1)->orderBy('TE_LIBELLE')->pluck('TE_LIBELLE', 'TE_CODE'),
        ]);
    }

    public function export(Request $request, string $format): StreamedResponse
    {
        $filters = $this->filters($request);
        $result = $this->reports->run($filters['report'], $filters['from'], $filters['to'], $filters['sections'], $filters['type'], $filters['reinforcements']);

        $columns = [];
        foreach ($result['columns'] as $key => $kind) {
            $columns[] = [__('billing.report.col.'.$key), fn (array $row) => match ($kind) {
                'date' => $row[$key] ? Carbon::parse($row[$key])->format('d/m/Y') : '',
                'stage' => $row['stage'] ? __('billing.stage.'.$row['stage']).($row['stage_date'] ? ' '.Carbon::parse($row['stage_date'])->format('d/m/Y') : '') : '',
                'money' => $row[$key] === null ? '' : $row[$key],
                default => $row[$key],
            }];
        }
        $filename = 'Facturation_'.$filters['report'].'_'.str_replace('-', '', $filters['from']).'_'.str_replace('-', '', $filters['to']);
        $export = new TableExportService;

        return $format === 'csv'
            ? $export->toCsv($columns, $result['rows'], $filename)
            : $export->toXlsx($columns, $result['rows'], $filename, ['sheetTitle' => 'Facturation', 'freezeHeader' => true]);
    }

    /** @return array{report: string, from: string, to: string, section: int, sections: list<int>|null, type: ?string, reinforcements: bool} */
    private function filters(Request $request): array
    {
        $report = in_array($request->query('report'), BillingReportService::REPORTS, true) ? (string) $request->query('report') : 'suivi';
        $from = $this->date($request->query('from')) ?? now()->startOfYear()->toDateString();
        $to = $this->date($request->query('to')) ?? now()->endOfYear()->toDateString();
        $section = (int) $request->query('section', 0);
        $visible = $this->scope->visibleSectionIds();
        $sections = $section > 0 ? $this->scope->descendantIds($section) : $visible;
        if ($visible !== null && $sections !== null) {
            $sections = array_values(array_intersect($sections, $visible));
        }

        return [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'section' => $section,
            'sections' => $sections,
            'type' => $request->filled('type') ? (string) $request->query('type') : null,
            'reinforcements' => ! $request->boolean('no_reinforcements'),
        ];
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
