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
use App\Services\AttachmentService;
use App\Services\EquipmentService;
use App\Services\ListSearch\Lists\EquipmentList;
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

class EquipmentController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(
        private readonly SectionScopeService $sectionScope,
        private readonly EquipmentService $equipment,
    ) {}

    // ── Add / edit / delete (legacy ins_materiel.php / upd_materiel.php) ─

    public function create(Request $request): View
    {
        $sections = $this->equipment->sections($request->user());
        abort_if($sections->isEmpty(), 403);

        return view('equipment.form', ['item' => null, 'editable' => true, 'canDelete' => false, 'sections' => $sections,
            'contents' => null, 'defaultSection' => $this->sectionScope->defaultSectionId()] + $this->equipment->lookups(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $id = $this->equipment->save(null, $this->validated($request), $request->user());

        return redirect()->route('equipment.edit', $id)->with('success', __('equipment.saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $item = $this->find($request, $id);
        $editable = $this->equipment->canEdit($request->user(), $item);

        return view('equipment.form', [
            'item' => $item, 'editable' => $editable, 'canDelete' => $this->equipment->canDelete($request->user(), $item),
            'sections' => $editable ? $this->equipment->sections($request->user()) : Section::where('S_ID', $item->S_ID)->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']),
            'contents' => (int) $item->TM_LOT === 1 ? $this->equipment->contents($id) : null, 'defaultSection' => null,
            'attachments' => app(AttachmentService::class)->panel($request->user(), 'materiel', $id),
        ] + $this->equipment->lookups($item));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = $this->find($request, $id);
        abort_unless($this->equipment->canEdit($request->user(), $item), 403);
        $this->equipment->save($item, $this->validated($request), $request->user());

        return redirect()->route('equipment.edit', $id)->with('success', __('equipment.saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $item = $this->find($request, $id);
        abort_unless($this->equipment->canDelete($request->user(), $item), 403);
        $this->equipment->delete($item);

        return redirect()->route('equipment.index')->with('success', __('equipment.deleted'));
    }

    /** Take an item or a consumable out of this lot. */
    public function removeFromLot(Request $request, int $id, string $kind, int $child): RedirectResponse
    {
        $item = $this->find($request, $id);
        abort_unless($this->equipment->canEdit($request->user(), $item), 403);
        $this->equipment->removeFromLot($id, $kind, $child);

        return redirect()->route('equipment.edit', $id)->with('success', __('equipment.removed_from_lot'));
    }

    private function find(Request $request, int $id): stdClass
    {
        $item = $this->equipment->item($id);
        abort_if($item === null, 404);
        abort_unless($this->equipment->canView($request->user(), $item), 403);

        return $item;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $sections = $this->equipment->sections($request->user())->pluck('S_ID')->all();

        return $request->validate([
            'TM_ID' => ['required', 'integer', Rule::exists('type_materiel', 'TM_ID')],
            'MA_MODELE' => ['required', 'string', 'max:40'],
            'S_ID' => ['required', 'integer', Rule::in($sections)],
            'MA_NB' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'VP_ID' => ['required', 'string', Rule::exists('vehicule_position', 'VP_ID')],
            'MA_NUMERO_SERIE' => ['nullable', 'string', 'max:40'],
            'MA_ANNEE' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'MA_COMMENT' => ['nullable', 'string', 'max:255'],
            'MA_INVENTAIRE' => ['nullable', 'string', 'max:40'],
            'MA_LIEU_STOCKAGE' => ['nullable', 'string', 'max:40'],
            'MA_REV_DATE' => ['nullable', 'date'],
            'TV_ID' => ['nullable', 'integer'],
            'AFFECTED_TO' => ['nullable', 'integer', Rule::exists('pompier', 'P_ID')],
            'container' => ['nullable', 'string', 'regex:/^[VM]\d+$/'],
            'MA_EXTERNE' => ['nullable', 'boolean'],
        ]);
    }

    public function index(Request $request, EquipmentList $list): View
    {
        $this->formModal($request, add: [fn () => $this->create($request), ['permission:70', 'feature:materiel']]);
        $items = $this->buildFilteredQuery($request, $list)->paginate($this->perPage($request))->withQueryString();

        return view('equipment.index', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $this->perPage($request),
            'columns' => $this->shownColumns($list, $this->equipmentColumns()),
        ]);
    }

    /**
     * Section-scoped equipment query shared by the list and exports, with the
     * list search criteria and sort.
     */
    private function buildFilteredQuery(Request $request, EquipmentList $list): Builder
    {
        $query = DB::table('materiel as m')
            ->leftJoin('type_materiel as tm', 'm.TM_ID', '=', 'tm.TM_ID')
            ->leftJoin('section as s', 'm.S_ID', '=', 's.S_ID')
            ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'm.VP_ID')
            ->select(
                'm.MA_ID', 'm.MA_MODELE', 'm.MA_NUMERO_SERIE', 'm.MA_INVENTAIRE', 'm.MA_ANNEE',
                'm.MA_LIEU_STOCKAGE', 'm.MA_REV_DATE', 'm.MA_NB', 's.S_CODE', 'vp.VP_LIBELLE',
                'tm.TM_DESCRIPTION as TM_LIBELLE', 'tm.TM_USAGE'
            );

        $this->sectionScope->apply($query, 'm.S_ID', null);

        return $this->listSearch($query, $list, $request,
            fn ($q) => $q->orderBy('tm.TM_DESCRIPTION')->orderBy('m.MA_MODELE'));
    }

    public function exportXls(Request $request, EquipmentList $list)
    {
        return $this->export($request, $list, 'xlsx');
    }

    public function exportCsv(Request $request, EquipmentList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    public function exportPdf(Request $request, EquipmentList $list)
    {
        return $this->export($request, $list, 'pdf');
    }

    private function export(Request $request, EquipmentList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->equipmentColumns());
        $items = $this->buildFilteredQuery($request, $list)->get();
        $filename = 'Materiel_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('messages.equipment.materiel')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => __('messages.equipment.materiel'), 'freezeHeader' => true]),
        };
    }

    private function equipmentColumns(): array
    {
        $empty = __('common.empty_value');
        $text = fn (string $key, string $label, string $prop) => [
            'key' => $key, 'label' => __($label), 'sortField' => $key, 'type' => 'text',
            'value' => fn ($m) => ($m->{$prop} ?? '') !== '' ? $m->{$prop} : $empty,
            'exportValue' => fn ($m) => $m->{$prop} ?? '',
        ];

        return [
            $text('type', 'equipment.col_type', 'TM_LIBELLE'),
            $text('modele', 'equipment.col_model', 'MA_MODELE'),
            $text('section', 'equipment.field_section', 'S_CODE'),
            $text('serie', 'equipment.col_serial', 'MA_NUMERO_SERIE'),
            $text('inventaire', 'equipment.field_inventory', 'MA_INVENTAIRE'),
            $text('lieu', 'equipment.col_place', 'MA_LIEU_STOCKAGE'),
            $text('statut', 'equipment.field_position', 'VP_LIBELLE'),
            $text('annee', 'equipment.field_year', 'MA_ANNEE'),
            [
                'key' => 'revision', 'label' => __('equipment.col_revision'), 'sortField' => 'revision', 'type' => 'html',
                'value' => fn ($m) => $m->MA_REV_DATE
                    ? (Carbon::parse($m->MA_REV_DATE)->lte(now()->addDays(30))
                        ? '<i class="fas fa-exclamation-triangle text-warning me-1" title="'.e(__('equipment.col_revision_soon')).'"></i>' : '')
                        .e(Carbon::parse($m->MA_REV_DATE)->format('d/m/Y'))
                    : $empty,
                'exportValue' => fn ($m) => $m->MA_REV_DATE ? Carbon::parse($m->MA_REV_DATE)->format('d/m/Y') : '',
            ],
            [
                'key' => 'qte', 'label' => __('equipment.col_quantity'), 'sortField' => 'qte', 'type' => 'text',
                'value' => fn ($m) => $m->MA_NB ?? 1, 'exportValue' => fn ($m) => $m->MA_NB ?? 1,
            ],
        ];
    }
}
