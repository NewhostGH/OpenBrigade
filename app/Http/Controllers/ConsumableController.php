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

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FormModals;
use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\Section;
use App\Services\ConsumableService;
use App\Services\ListSearch\Lists\ConsumableList;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

class ConsumableController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(
        private readonly SectionScopeService $sectionScope,
        private readonly ConsumableService $consumables,
    ) {}

    // ── Add / edit / delete (legacy upd_consommable.php) ──────────────

    public function create(Request $request): View
    {
        $sections = $this->consumables->sections($request->user());
        abort_if($sections->isEmpty(), 403);

        return view('consumable.form', ['stock' => null, 'editable' => true, 'sections' => $sections, 'movements' => 0,
            'defaultSection' => $this->sectionScope->defaultSectionId()] + $this->consumables->lookups());
    }

    public function store(Request $request): RedirectResponse
    {
        $id = $this->consumables->save(null, $this->validated($request));

        return redirect()->route('consumable.edit', $id)->with('success', __('consumable.saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $stock = $this->find($request, $id);
        $editable = $this->consumables->canEdit($request->user(), $stock);

        return view('consumable.form', [
            'stock' => $stock, 'editable' => $editable, 'movements' => $this->consumables->movements($id), 'defaultSection' => null,
            'sections' => $editable ? $this->consumables->sections($request->user()) : Section::where('S_ID', $stock->S_ID)->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']),
        ] + $this->consumables->lookups());
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $stock = $this->find($request, $id);
        abort_unless($this->consumables->canEdit($request->user(), $stock), 403);
        $this->consumables->save($stock, $this->validated($request));

        return redirect()->route('consumable.edit', $id)->with('success', __('consumable.saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $stock = $this->find($request, $id);
        abort_unless($this->consumables->canEdit($request->user(), $stock), 403);
        $this->consumables->delete($stock);

        return redirect()->route('consumable.index')->with('success', __('consumable.deleted'));
    }

    private function find(Request $request, int $id): stdClass
    {
        $stock = $this->consumables->stock($id);
        abort_if($stock === null, 404);
        abort_unless($this->consumables->canView($request->user(), $stock), 403);

        return $stock;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'TC_ID' => ['required', 'integer', Rule::exists('type_consommable', 'TC_ID')],
            'S_ID' => ['required', 'integer', Rule::in($this->consumables->sections($request->user())->pluck('S_ID')->all())],
            'C_NOMBRE' => ['required', 'integer', 'min:0', 'max:9999999'],
            'C_MINIMUM' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'C_DESCRIPTION' => ['nullable', 'string', 'max:25'],
            'C_DATE_ACHAT' => ['nullable', 'date'],
            'C_DATE_PEREMPTION' => ['nullable', 'date'],
            'C_LIEU_STOCKAGE' => ['nullable', 'string', 'max:25'],
            'MA_PARENT' => ['nullable', 'integer', Rule::exists('materiel', 'MA_ID')],
        ]);
    }

    public function index(Request $request, ConsumableList $list): View
    {
        $this->formModal($request, add: [fn () => $this->create($request), ['permission:71', 'feature:consommables']]);
        $items = $this->buildFilteredQuery($request, $list)->paginate($this->perPage($request))->withQueryString();

        return view('consumable.index', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $this->perPage($request),
            'columns' => $this->shownColumns($list, $this->consommableColumns()),
        ]);
    }

    /**
     * Section-scoped consumable query shared by the list and the exports: list
     * search criteria and sort (« En alerte » is a criterion).
     */
    private function buildFilteredQuery(Request $request, ConsumableList $list): Builder
    {
        $today = now()->toDateString();
        $soon = now()->addDays(90)->toDateString();

        $query = DB::table('consommable as c')
            ->leftJoin('type_consommable as tc', 'c.TC_ID', '=', 'tc.TC_ID')
            ->leftJoin('section as s', 'c.S_ID', '=', 's.S_ID')
            ->select(
                'c.C_ID', 'c.C_DESCRIPTION', 'c.C_NOMBRE',
                'c.C_MINIMUM', 'c.C_DATE_PEREMPTION', 'c.C_LIEU_STOCKAGE',
                'tc.TC_DESCRIPTION as TC_LIBELLE', 's.S_CODE',
            )
            ->selectRaw("CASE
                    WHEN c.C_DATE_PEREMPTION IS NOT NULL AND c.C_DATE_PEREMPTION < ? THEN 'expired'
                    WHEN c.C_DATE_PEREMPTION IS NOT NULL AND c.C_DATE_PEREMPTION <= ? THEN 'expiring'
                    WHEN c.C_MINIMUM > 0 AND c.C_NOMBRE < c.C_MINIMUM THEN 'low'
                    ELSE 'ok'
                END as alert_level", [$today, $soon]);

        $this->sectionScope->apply($query, 'c.S_ID', null);

        return $this->listSearch($query, $list, $request,
            fn ($q) => $q->orderBy('tc.TC_DESCRIPTION')->orderBy('c.C_DESCRIPTION'));
    }

    public function exportXls(Request $request, ConsumableList $list)
    {
        return $this->export($request, $list, 'xlsx');
    }

    public function exportCsv(Request $request, ConsumableList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    public function exportPdf(Request $request, ConsumableList $list)
    {
        return $this->export($request, $list, 'pdf');
    }

    private function export(Request $request, ConsumableList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->consommableColumns());
        $items = $this->buildFilteredQuery($request, $list)->get();
        $filename = 'Consommables_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('messages.consumable.consommables')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => __('messages.consumable.consommables'), 'freezeHeader' => true]),
        };
    }

    /** Bin gauge: full at twice the alert threshold; empty string without threshold. */
    private function levelGauge(int $stock, int $threshold): string
    {
        if ($threshold <= 0) {
            return '';
        }
        $level = (int) round(min(100, max(0, $stock) / max(1, 2 * $threshold) * 100));

        return '<span class="ob-level'.($stock <= $threshold ? ' is-low' : '').'" style="--level: '.$level.'%" aria-hidden="true"><span></span></span>';
    }

    private function consommableColumns(): array
    {
        $empty = __('common.empty_value');
        $status = [
            'expired' => [__('consumable.status_expired'), 'ob-badge-bloqued'],
            'expiring' => [__('consumable.status_expiring'), 'ob-badge-ben'],
            'low' => [__('consumable.status_low'), 'ob-badge-pres'],
            'ok' => [__('consumable.status_ok'), 'ob-badge-actif'],
        ];

        return [
            ['key' => 'type', 'label' => __('consumable.col_type'), 'sortField' => 'type', 'type' => 'text',
                'value' => fn ($c) => $c->TC_LIBELLE ?? $empty, 'exportValue' => fn ($c) => $c->TC_LIBELLE ?? ''],
            ['key' => 'description', 'label' => __('consumable.col_description'), 'sortField' => 'description', 'type' => 'text',
                'value' => fn ($c) => $c->C_DESCRIPTION ?: $empty, 'exportValue' => fn ($c) => $c->C_DESCRIPTION ?? ''],
            ['key' => 'section', 'label' => __('consumable.col_section'), 'sortField' => 'section', 'type' => 'text',
                'value' => fn ($c) => $c->S_CODE ?? $empty, 'exportValue' => fn ($c) => $c->S_CODE ?? ''],
            ['key' => 'qte_min', 'label' => __('consumable.col_quantity_min'), 'sortField' => 'qte_min', 'type' => 'html',
                'value' => fn ($c) => (($c->C_MINIMUM > 0 && $c->C_NOMBRE < $c->C_MINIMUM) ? '<span class="text-danger fw-semibold">'.e($c->C_NOMBRE).'</span>' : e($c->C_NOMBRE))
                    .($c->C_MINIMUM > 0 ? ' <span class="text-muted">/ '.e($c->C_MINIMUM).'</span>'.$this->levelGauge((int) $c->C_NOMBRE, (int) $c->C_MINIMUM) : ''),
                'exportValue' => fn ($c) => $c->C_NOMBRE],
            ['key' => 'minimum', 'label' => __('consumable.col_minimum'), 'sortField' => 'minimum', 'type' => 'text',
                'value' => fn ($c) => $c->C_MINIMUM ?? $empty, 'exportValue' => fn ($c) => $c->C_MINIMUM ?? ''],
            ['key' => 'lieu', 'label' => __('consumable.col_place'), 'sortField' => 'lieu', 'type' => 'text',
                'value' => fn ($c) => $c->C_LIEU_STOCKAGE ?: $empty, 'exportValue' => fn ($c) => $c->C_LIEU_STOCKAGE ?? ''],
            ['key' => 'peremption', 'label' => __('consumable.col_expiry'), 'sortField' => 'peremption', 'type' => 'html',
                'value' => fn ($c) => $c->C_DATE_PEREMPTION
                    ? (in_array($c->alert_level, ['expired', 'expiring'], true) ? '<i class="fas fa-exclamation-triangle text-warning me-1" title="'.e(__('consumable.status_expiring')).'"></i>' : '')
                        .e(Carbon::parse($c->C_DATE_PEREMPTION)->format('d/m/Y'))
                    : $empty,
                'exportValue' => fn ($c) => $c->C_DATE_PEREMPTION ? Carbon::parse($c->C_DATE_PEREMPTION)->format('d/m/Y') : ''],
            ['key' => 'statut', 'label' => __('consumable.col_status'), 'sortField' => 'statut', 'type' => 'badge',
                'value' => fn ($c) => $c->alert_level ?? 'ok', 'badgeMap' => $status,
                'exportValue' => fn ($c) => $status[$c->alert_level ?? 'ok'][0]],
        ];
    }
}
