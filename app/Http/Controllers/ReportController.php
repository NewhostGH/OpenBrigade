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

use App\Services\BulletinService;
use App\Services\PdfService;
use App\Services\ReportBuilderService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use App\Support\Reports\ReportVocabulary;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Statistiques ▸ Rapports (#38, legacy export.php): the report
 * builder, saved reports and their XLS / CSV exports. Permission 27.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportBuilderService $reports,
        private readonly SectionScopeService $scope,
    ) {}

    /**
     * Bulletin de renseignement (legacy pdf_bulletin.php, permission 44): the
     * operational summary of the sections the user sees, over ?from= / ?to=
     * (today by default), as a PDF.
     */
    public function bulletin(Request $request, BulletinService $bulletin, PdfService $pdf): Response
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = CarbonImmutable::parse($data['from'] ?? 'today')->startOfDay();
        $to = CarbonImmutable::parse($data['to'] ?? $from)->startOfDay();
        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }
        $user = $request->user();
        $chosen = $this->scope->defaultSectionId();
        $name = $chosen !== null ? (string) DB::table('section')->where('S_ID', $chosen)->value('S_DESCRIPTION') : '';
        $printedBy = __('bulletin.printed_by', [
            'name' => trim($user->P_PRENOM.' '.mb_strtoupper((string) $user->P_NOM)), 'date' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download(
            $bulletin->pdf($this->scope->visibleSectionIds(), $name, $from, $to, $printedBy),
            'bulletin-'.$from->format('Y-m-d').($to->equalTo($from) ? '' : '-'.$to->format('Y-m-d')),
        );
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $saved = $request->filled('report') ? $this->reports->find((int) $request->query('report'), $user) : null;
        $def = $this->definition($request, $saved);
        $subjects = $this->reports->subjects();
        $result = $request->boolean('show') || ($saved !== null && ! $request->filled('q')) ? $this->reports->run($def) : null;

        return view('reports.index', [
            // A folder lies open on the desk once a report or a subject is chosen.
            'opened' => $saved !== null || $request->filled('subject') || $request->filled('q'),
            'bulletin' => $request->boolean('bulletin') && $user->hasPermission(44),
            'drawers' => $this->reports->drawers($user),
            'drawer' => $this->reports->drawerOf($def['subject']),
            'def' => $def,
            'subjects' => $subjects,
            'subject' => $subjects[$def['subject']],
            'current' => $saved,
            'result' => $result,
            'chart' => $result !== null ? $this->reports->chart($result) : null,
            'sql' => $result !== null ? $this->reports->sql($def) : null,
            'sectionOptions' => $this->scope->options(ignoreChosen: true),
            'query' => $this->query($def, $saved),
            'blueprint' => $this->blueprint($def, $subjects),
        ]);
    }

    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $user = $request->user();
        $def = $this->definition($request, $request->filled('report') ? $this->reports->find((int) $request->query('report'), $user) : null);
        $result = $this->reports->run($def);
        $columns = $this->reports->exportColumns($result['columns']);
        $filename = 'Rapport_'.$def['subject'].'_'.now()->format('Ymd');
        $export = new TableExportService;
        if ($format === 'pdf') {
            $saved = $request->filled('report') ? $this->reports->find((int) $request->query('report'), $user) : null;

            return $export->toPdf($columns, $result['rows'], $filename, $saved->name ?? __('reports.subjects.'.$def['subject']));
        }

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

    /**
     * The definition to run: the builder's `q` (JSON) when the form was sent, else the saved
     * report, else a blank report of ?subject=. ?from= / ?to= (the time picker) win over both.
     *
     * @return array<string, mixed>
     */
    private function definition(Request $request, ?stdClass $saved): array
    {
        if ($request->filled('q')) {
            $input = (array) json_decode((string) $request->query('q'), true);
        } elseif ($saved !== null && ! $request->filled('subject')) {
            $input = (array) json_decode((string) $saved->definition, true);
        } else {
            $input = $request->only(['subject']);
        }
        foreach (['from', 'to'] as $d) {
            if ($request->filled($d)) {
                $input[$d] = (string) $request->query($d);
            }
        }

        return $this->reports->normalize($input);
    }

    /**
     * The definition as query parameters (export links).
     *
     * @param  array<string, mixed>  $def
     * @return array<string, mixed>
     */
    private function query(array $def, ?stdClass $saved): array
    {
        return array_filter(['q' => json_encode($def, JSON_UNESCAPED_UNICODE), 'report' => $saved?->id], fn ($v) => $v !== null);
    }

    /**
     * What the builder script needs: the subject's columns with their calculations and operators,
     * the current definition and every text (the script holds no French).
     *
     * @param  array<string, mixed>  $def
     * @param  array<string, array<string, mixed>>  $subjects
     * @return array<string, mixed>
     */
    private function blueprint(array $def, array $subjects): array
    {
        $types = ['text', 'int', 'number', 'date', 'bool'];
        $words = fn (string $group, array $codes) => array_map(fn (string $c) => ['v' => $c, 'l' => __("reports.$group.$c")], $codes);

        return [
            'def' => $def,
            'columns' => array_map(fn (string $key, array $c) => ['key' => $key, 'label' => __($c['label']), 'type' => $c['type']],
                array_keys($subjects[$def['subject']]['columns']), array_values($subjects[$def['subject']]['columns'])),
            'aggs' => array_combine($types, array_map(fn (string $t) => $words('agg', ReportVocabulary::aggs($t)), $types)),
            'ops' => array_combine($types, array_map(fn (string $t) => $words('op', ReportVocabulary::ops($t)), $types)),
            'aggShort' => __('reports.agg_short'),
            'valueless' => ReportVocabulary::valueless(),
            'by' => $words('by', ReportVocabulary::BY),
            'rows' => ['key' => ReportVocabulary::ROWS, 'label' => __('reports.count_rows')],
            't' => __('reports.builder'),
        ];
    }
}
