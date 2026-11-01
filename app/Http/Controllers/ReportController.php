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

use App\Services\FeatureService;
use App\Services\ReportBuilderService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Statistiques ▸ Reporting ▸ Rapports (#38, legacy export.php): the report
 * builder, saved reports and their XLS / CSV exports. Permission 27.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportBuilderService $reports,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission(27)) {
            abort_unless($user->hasPermission(29) && app(FeatureService::class)->isEnabled('client'), 403);

            return redirect()->route('billing.reports');
        }
        $saved = $request->filled('report') ? $this->reports->find((int) $request->query('report'), $user) : null;
        $def = $this->definition($request, $saved);
        $subjects = $this->reports->subjects();

        return view('reports.index', [
            'def' => $def,
            'subjects' => $subjects,
            'subject' => $subjects[$def['subject']],
            'current' => $saved,
            'savedReports' => $this->reports->saved($user),
            'result' => $request->boolean('show') || $saved !== null ? $this->reports->run($def) : null,
            'sectionOptions' => $this->scope->options(ignoreChosen: true),
            'query' => $this->query($def),
        ]);
    }

    public function export(Request $request, string $format): StreamedResponse
    {
        $user = $request->user();
        $def = $this->definition($request, $request->filled('report') ? $this->reports->find((int) $request->query('report'), $user) : null);
        $result = $this->reports->run($def);
        $columns = $this->reports->exportColumns($result['columns']);
        $filename = 'Rapport_'.$def['subject'].'_'.now()->format('Ymd');
        $export = new TableExportService;

        return $format === 'csv'
            ? $export->toCsv($columns, $result['rows'], $filename)
            : $export->toXlsx($columns, $result['rows'], $filename, ['sheetTitle' => mb_substr(__('reports.subjects.'.$def['subject']), 0, 30), 'freezeHeader' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'id' => ['nullable', 'integer']]);
        $user = $request->user();
        $def = $this->reports->normalize((array) json_decode((string) $request->input('definition', '{}'), true));
        $existing = ! empty($data['id']) ? $this->reports->find((int) $data['id'], $user) : null;
        if ($existing !== null) {
            abort_unless($this->reports->canManage($existing, $user), 403);
        }
        $id = $this->reports->save($data['name'], $def, $request->boolean('shared'), $user, $existing?->id);

        return redirect()->route('reports.index', ['report' => $id])->with('success', __('reports.saved_ok'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $report = $this->reports->find($id, $request->user());
        abort_if($report === null, 404);
        abort_unless($this->reports->canManage($report, $request->user()), 403);
        $this->reports->delete($id);

        return redirect()->route('reports.index')->with('success', __('reports.deleted'));
    }

    /** @return array{subject: string, columns: list<string>, group: list<string>, sums: list<string>, filters: array<string, string>, sort: ?string, dir: string} */
    private function definition(Request $request, ?stdClass $saved): array
    {
        if ($saved !== null && ! $request->filled('subject')) {
            return $this->reports->normalize((array) json_decode((string) $saved->definition, true));
        }

        return $this->reports->normalize($request->only(['subject', 'columns', 'group', 'sums', 'filters', 'sort', 'dir']));
    }

    /** The definition as query parameters (export links). @param  array<string, mixed>  $def @return array<string, mixed> */
    private function query(array $def): array
    {
        return array_filter(['subject' => $def['subject'], 'columns' => $def['columns'], 'group' => $def['group'], 'sums' => $def['sums'],
            'filters' => $def['filters'], 'sort' => $def['sort'], 'dir' => $def['dir']], fn ($v) => $v !== null && $v !== []);
    }
}
