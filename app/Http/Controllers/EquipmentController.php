<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Services\AttachmentService;
use App\Services\EquipmentService;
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
    public function __construct(
        private readonly SectionScopeService $sectionScope,
        private readonly EquipmentService $equipment,
    ) {}

    // ── Add / edit / delete (#120, legacy ins_materiel.php / upd_materiel.php) ─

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

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $filtSect = $this->sectionScope->sectionFilter($request);

        $items = $this->buildFilteredQuery($request)->paginate(50)->withQueryString();
        $sections = Section::query()->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']);

        return view('equipment.index', compact('items', 'search', 'filtSect', 'sections')
            + ['columns' => $this->equipmentColumns()]);
    }

    /**
     * Section-scoped, searched equipment query shared by the list and exports.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->string('q'));
        $filtSect = $this->sectionScope->sectionFilter($request);

        $query = DB::table('materiel as m')
            ->leftJoin('type_materiel as tm', 'm.TM_ID', '=', 'tm.TM_ID')
            ->leftJoin('section as s', 'm.S_ID', '=', 's.S_ID');

        $this->sectionScope->apply($query, 'm.S_ID', $filtSect);

        $query
            ->select(
                'm.MA_ID', 'm.MA_MODELE', 'm.MA_NUMERO_SERIE',
                'm.MA_LIEU_STOCKAGE', 'm.MA_REV_DATE', 'm.MA_NB',
                'tm.TM_DESCRIPTION as TM_LIBELLE', 'tm.TM_USAGE'
            )
            ->orderBy('tm.TM_DESCRIPTION')
            ->orderBy('m.MA_MODELE');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('m.MA_MODELE', 'like', "%{$search}%")
                    ->orWhere('m.MA_NUMERO_SERIE', 'like', "%{$search}%")
                    ->orWhere('tm.TM_DESCRIPTION', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function exportXls(Request $request)
    {
        return $this->export($request, 'xlsx');
    }

    public function exportCsv(Request $request)
    {
        return $this->export($request, 'csv');
    }

    private function export(Request $request, string $format)
    {
        $service = new TableExportService;
        // 'type' / 'modele' are alwaysVisible, so resolveColumns skips them.
        $columns = $service->resolveColumns($this->equipmentColumns(), $request, [
            ['Type',   fn ($m) => $m->TM_LIBELLE ?? ''],
            ['Modèle', fn ($m) => $m->MA_MODELE ?? ''],
        ]);

        $items = $this->buildFilteredQuery($request)->get();
        $filename = 'Materiel_'.date('Ymd');

        return $format === 'csv'
            ? $service->toCsv($columns, $items, $filename)
            : $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Matériel', 'freezeHeader' => true]);
    }

    private function equipmentColumns(): array
    {
        return [
            ['key' => 'type', 'label' => 'Type', 'type' => 'text', 'value' => fn ($m) => $m->TM_LIBELLE ?? __('common.empty_value'), 'alwaysVisible' => true, 'mobile' => true],
            ['key' => 'modele', 'label' => 'Modèle', 'type' => 'text', 'value' => fn ($m) => $m->MA_MODELE ?: __('common.empty_value'), 'alwaysVisible' => true, 'mobile' => true],
            ['key' => 'serie', 'label' => 'N° série', 'type' => 'text', 'value' => fn ($m) => $m->MA_NUMERO_SERIE ?: __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($m) => $m->MA_NUMERO_SERIE ?? ''],
            ['key' => 'lieu', 'label' => 'Lieu', 'type' => 'text', 'value' => fn ($m) => $m->MA_LIEU_STOCKAGE ?: __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($m) => $m->MA_LIEU_STOCKAGE ?? ''],
            ['key' => 'revision', 'label' => 'Révision', 'type' => 'html', 'value' => fn ($m) => $m->MA_REV_DATE ? ((Carbon::parse($m->MA_REV_DATE)->lte(now()->addDays(30))) ? '<i class="fas fa-exclamation-triangle text-warning me-1" title="Révision prochaine"></i>' : '').e(Carbon::parse($m->MA_REV_DATE)->format('d/m/Y')) : __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($m) => $m->MA_REV_DATE ? Carbon::parse($m->MA_REV_DATE)->format('d/m/Y') : ''],
            ['key' => 'qte', 'label' => 'Qté', 'type' => 'text', 'value' => fn ($m) => $m->MA_NB ?? 1, 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($m) => $m->MA_NB ?? 1],
        ];
    }
}
