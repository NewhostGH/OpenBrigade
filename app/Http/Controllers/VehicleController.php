<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\Vehicle;
use App\Services\AttachmentService;
use App\Services\FeatureService;
use App\Services\ListSearch\Lists\VehicleList;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VehicleController extends Controller
{
    /** Keys shown on the board (the list below pages through the rest). */
    private const BOARD_KEYS = 60;

    use UsesListSearch;

    public function index(Request $request, VehicleList $list): View
    {
        $query = $this->buildFilteredQuery($request, $list);
        $items = (clone $query)->paginate($this->perPage($request, 25))->withQueryString();

        return view('vehicle.index', [
            'items' => $items,
            'keyRails' => $this->keyRails((clone $query)->limit(self::BOARD_KEYS)->get()),
            'searchList' => $list,
            'perPage' => $this->perPage($request, 25),
            'columns' => $this->shownColumns($list, $this->vehicleColumns()),
        ]);
    }

    /**
     * The key board above the list: the searched vehicles hung by state
     * (operational, limited, unavailable).
     *
     * @param  iterable<Model>  $vehicles  Vehicle rows of the list query
     * @return list<array{label: string, tone: string, keys: list<array{label: string, sub: string, url: string}>}>
     */
    private function keyRails(iterable $vehicles): array
    {
        $rails = [
            3 => ['label' => __('vehicle.status_operational'), 'tone' => 'ok', 'keys' => []],
            1 => ['label' => __('vehicle.status_limited'), 'tone' => 'warn', 'keys' => []],
            0 => ['label' => __('vehicle.status_unavailable'), 'tone' => 'off', 'keys' => []],
        ];
        foreach ($vehicles as $v) {
            /** @var Vehicle $v */
            $state = (int) ($v->VP_OPERATIONNEL ?? -999);
            $rails[$state >= 3 ? 3 : ($state >= 1 ? 1 : 0)]['keys'][] = [
                'label' => (string) ($v->V_INDICATIF ?: $v->TV_CODE ?: $v->V_ID),
                'sub' => (string) ($v->V_IMMATRICULATION ?? ''),
                'url' => route('vehicle.show', $v->V_ID),
            ];
        }

        return array_values($rails);
    }

    /**
     * Section-scoped vehicle query shared by the list and the exports, with
     * the list search criteria and sort (D2.4a).
     */
    private function buildFilteredQuery(Request $request, VehicleList $list): Builder
    {
        $query = Vehicle::query()
            ->with(['section'])
            ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'vehicule.VP_ID')
            ->leftJoin('type_vehicule as tv', 'tv.TV_CODE', '=', 'vehicule.TV_CODE')
            ->select(
                'vehicule.V_ID', 'vehicule.V_IMMATRICULATION', 'vehicule.V_INDICATIF',
                'vehicule.TV_CODE', 'vehicule.V_MODELE', 'vehicule.V_ANNEE',
                'vehicule.S_ID', 'vehicule.V_EXTERNE',
                'vehicule.V_FLAG1', 'vehicule.V_FLAG2', 'vehicule.V_FLAG3', 'vehicule.V_FLAG4',
                'vehicule.V_ASS_DATE', 'vehicule.V_CT_DATE',
                'vehicule.V_REV_DATE', 'vehicule.V_TITRE_DATE',
                'vp.VP_LIBELLE', 'vp.VP_OPERATIONNEL',
                'tv.TV_LIBELLE'
            );

        app(SectionScopeService::class)->apply($query, 'vehicule.S_ID', null, subsections: false);

        return $this->listSearch($query, $list, $request, fn ($q) => $q->orderBy('vehicule.V_INDICATIF'));
    }

    /** Stream the searched vehicle list (shown columns) as an XLSX download. */
    public function exportXls(Request $request, VehicleList $list)
    {
        return $this->export($request, $list, 'xlsx');
    }

    /** Stream the searched vehicle list as a CSV download. */
    public function exportCsv(Request $request, VehicleList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    /** The searched vehicle list as a PDF. */
    public function exportPdf(Request $request, VehicleList $list)
    {
        return $this->export($request, $list, 'pdf');
    }

    private function export(Request $request, VehicleList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->vehicleColumns());
        $items = $this->buildFilteredQuery($request, $list)->get();
        $filename = 'Vehicules_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('vehicle.title')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Véhicules', 'freezeHeader' => true]),
        };
    }

    private function vehicleColumns(): array
    {
        $warn = fn (?string $date) => $date && Carbon::parse($date)->lte(now()->addDays(30))
            ? '<i class="fas fa-exclamation-triangle text-warning me-1" title="'.e(__('vehicle.expires_soon')).'"></i>'
            : '';

        return [
            [
                'key' => 'type', 'label' => __('vehicle.col_type'), 'sortField' => 'type', 'type' => 'html',
                'value' => fn ($v) => $v->TV_CODE
                    ? '<i class="'.self::tvIcon($v->TV_CODE).' fa-lg" title="'.e($v->TV_LIBELLE ?? $v->TV_CODE).'"></i>'
                    : __('common.empty_value'),
                'exportValue' => fn ($v) => $v->TV_LIBELLE ?? $v->TV_CODE ?? '',
                'default' => true,
            ],
            [
                'key' => 'indicatif', 'label' => __('vehicle.col_indicatif'), 'type' => 'text',
                'value' => fn ($v) => $v->V_INDICATIF ?? __('common.empty_value'),
                'alwaysVisible' => true, 'sortField' => 'indicatif',
            ],
            [
                'key' => 'immat', 'label' => __('vehicle.col_immat'), 'type' => 'html',
                'value' => fn ($v) => trim((string) $v->V_IMMATRICULATION) !== ''
                    ? '<span class="ob-plate">'.e($v->V_IMMATRICULATION).'</span>' : e(__('common.empty_value')),
                'exportValue' => fn ($v) => $v->V_IMMATRICULATION ?? '',
                'alwaysVisible' => true, 'sortField' => 'immat',
            ],
            // Only meaningful with several sites.
            ...(app(FeatureService::class)->isEnabled('multi_site') ? [[
                'key' => 'section', 'label' => __('vehicle.col_section'), 'sortField' => 'section', 'type' => 'text',
                'value' => fn ($v) => $v->section->S_CODE ?? __('common.empty_value'),
                'default' => true,
            ]] : []),
            [
                'key' => 'modele', 'label' => __('vehicle.col_modele'), 'sortField' => 'modele', 'type' => 'text',
                'value' => fn ($v) => $v->V_MODELE ?? __('common.empty_value'),
                'default' => true,
            ],
            [
                'key' => 'annee', 'label' => __('vehicle.col_annee'), 'sortField' => 'annee', 'type' => 'text',
                'value' => fn ($v) => $v->V_ANNEE ?? __('common.empty_value'),
                'default' => false,
            ],
            [
                'key' => 'statut', 'label' => __('vehicle.col_statut'), 'sortField' => 'statut', 'type' => 'badge',
                'value' => fn ($v) => (int) ($v->VP_OPERATIONNEL ?? -999) >= 3 ? '3'
                    : ((int) ($v->VP_OPERATIONNEL ?? -999) >= 1 ? '1' : '0'),
                'badgeMap' => [
                    '3' => [__('vehicle.status_operational'), 'ob-badge-actif'],
                    '1' => [__('vehicle.status_limited'), 'ob-badge-ben'],
                    '0' => [__('vehicle.status_unavailable'), 'ob-badge-bloqued'],
                ],
                'default' => true,
                'exportValue' => fn ($v) => match (true) {
                    (int) ($v->VP_OPERATIONNEL ?? -999) >= 3 => __('vehicle.status_operational'),
                    (int) ($v->VP_OPERATIONNEL ?? -999) >= 1 => __('vehicle.status_limited'),
                    default => __('vehicle.status_unavailable'),
                },
            ],
            [
                'key' => 'assurance', 'label' => __('vehicle.col_assurance'), 'sortField' => 'assurance', 'type' => 'html',
                'value' => fn ($v) => $v->V_ASS_DATE
                    ? $warn($v->V_ASS_DATE).e(Carbon::parse($v->V_ASS_DATE)->format('d/m/Y'))
                    : __('common.empty_value'),
                'default' => true,
                'exportValue' => fn ($v) => $v->V_ASS_DATE ? Carbon::parse($v->V_ASS_DATE)->format('d/m/Y') : '',
            ],
            [
                'key' => 'ct', 'label' => __('vehicle.col_ct'), 'sortField' => 'ct', 'type' => 'html',
                'value' => fn ($v) => $v->V_CT_DATE
                    ? $warn($v->V_CT_DATE).e(Carbon::parse($v->V_CT_DATE)->format('d/m/Y'))
                    : __('common.empty_value'),
                'default' => true,
                'exportValue' => fn ($v) => $v->V_CT_DATE ? Carbon::parse($v->V_CT_DATE)->format('d/m/Y') : '',
            ],
            [
                'key' => 'revision', 'label' => __('vehicle.col_revision'), 'sortField' => 'revision', 'type' => 'html',
                'value' => fn ($v) => $v->V_REV_DATE
                    ? $warn($v->V_REV_DATE).e(Carbon::parse($v->V_REV_DATE)->format('d/m/Y'))
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_REV_DATE ? Carbon::parse($v->V_REV_DATE)->format('d/m/Y') : '',
            ],
            [
                'key' => 'titre', 'label' => __('vehicle.col_titre'), 'sortField' => 'titre', 'type' => 'html',
                'value' => fn ($v) => $v->V_TITRE_DATE
                    ? $warn($v->V_TITRE_DATE).e(Carbon::parse($v->V_TITRE_DATE)->format('d/m/Y'))
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_TITRE_DATE ? Carbon::parse($v->V_TITRE_DATE)->format('d/m/Y') : '',
            ],
            [
                'key' => 'neige', 'label' => __('vehicle.col_neige'), 'sortField' => 'neige', 'type' => 'html',
                'value' => fn ($v) => $v->V_FLAG1
                    ? '<i class="fas fa-snowflake text-info" title="'.e(__('vehicle.flag_snow')).'"></i>'
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_FLAG1 ? __('list_search.yes') : '',
            ],
            [
                'key' => 'clim', 'label' => __('vehicle.col_clim'), 'sortField' => 'clim', 'type' => 'html',
                'value' => fn ($v) => $v->V_FLAG2
                    ? '<i class="fas fa-wind text-primary" title="'.e(__('vehicle.flag_ac')).'"></i>'
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_FLAG2 ? __('list_search.yes') : '',
            ],
            [
                'key' => 'pa', 'label' => __('vehicle.col_pa'), 'sortField' => 'pa', 'type' => 'html',
                'value' => fn ($v) => $v->V_FLAG3
                    ? '<i class="fas fa-bullhorn text-warning" title="'.e(__('vehicle.flag_pa')).'"></i>'
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_FLAG3 ? __('list_search.yes') : '',
            ],
            [
                'key' => 'att', 'label' => __('vehicle.col_att'), 'sortField' => 'att', 'type' => 'html',
                'value' => fn ($v) => $v->V_FLAG4
                    ? '<i class="fas fa-link text-secondary" title="'.e(__('vehicle.flag_hitch')).'"></i>'
                    : __('common.empty_value'),
                'default' => false,
                'exportValue' => fn ($v) => $v->V_FLAG4 ? __('list_search.yes') : '',
            ],
        ];
    }

    // ── Create ────────────────────────────────────────────────────────────────

    public function create(): View
    {
        [$types, $positions] = $this->formLookups();

        return view('vehicle.form', [
            'vehicule' => null,
            'types' => $types,
            'positions' => $positions,
            'userSection' => app(SectionScopeService::class)->defaultSectionId(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateVehicle($request);

        $v = Vehicle::create($data);

        return redirect()->route('vehicle.show', $v->V_ID)
            ->with('success', 'Véhicule créé avec succès.');
    }

    // ── Edit / Update ─────────────────────────────────────────────────────────

    public function edit(Vehicle $vehicule): View
    {
        [$types, $positions] = $this->formLookups();

        return view('vehicle.form', [
            'vehicule' => $vehicule,
            'types' => $types,
            'positions' => $positions,
            'userSection' => (int) $vehicule->S_ID,
        ]);
    }

    public function update(Request $request, Vehicle $vehicule): RedirectResponse
    {
        $data = $this->validateVehicle($request);
        $vehicule->update($data);

        return redirect()->route('vehicle.show', $vehicule->V_ID)
            ->with('success', 'Véhicule mis à jour.');
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function destroy(Vehicle $vehicule): RedirectResponse
    {
        DB::transaction(function () use ($vehicule) {
            DB::table('evenement_vehicule')->where('V_ID', $vehicule->V_ID)->delete();
            $vehicule->delete();
        });

        return redirect()->route('vehicle.index')
            ->with('success', 'Véhicule supprimé.');
    }

    // ── Shared helpers ────────────────────────────────────────────────────────

    /** Map TV_CODE → Font Awesome 5 icon class (free tier). */
    private static function tvIcon(string $code): string
    {
        return match ($code) {
            'ASSU', 'VSAV', 'VPS', 'MPS' => 'fas fa-ambulance',
            'CTU', 'VTU', 'VPI' => 'fas fa-truck',
            'ERS' => 'fas fa-ship',
            'GER' => 'fas fa-bolt',
            'MOTO', 'QUAD' => 'fas fa-motorcycle',
            'PCM' => 'fas fa-satellite-dish',
            'REM' => 'fas fa-trailer',
            'VCYN' => 'fas fa-dog',
            'VELO' => 'fas fa-bicycle',
            'VL', 'VLC', 'SSV' => 'fas fa-car',
            'VLHR' => 'fas fa-truck-monster',
            'VSR' => 'fas fa-truck-pickup',
            'VTD' => 'fas fa-hard-hat',
            'VTH' => 'fas fa-bed',
            'VTI' => 'fas fa-boxes',
            'VTP' => 'fas fa-bus',
            default => 'fas fa-car-side',
        };
    }

    private function formLookups(): array
    {
        $types = DB::table('type_vehicule')
            ->orderBy('TV_USAGE')
            ->orderBy('TV_CODE')
            ->get(['TV_CODE', 'TV_LIBELLE', 'TV_USAGE']);

        $positions = DB::table('vehicule_position')
            ->orderByDesc('VP_OPERATIONNEL')
            ->orderBy('VP_LIBELLE')
            ->get(['VP_ID', 'VP_LIBELLE', 'VP_OPERATIONNEL']);

        return [$types, $positions];
    }

    private function validateVehicle(Request $request): array
    {
        // HTML submits "" for empty <select>: pre-convert numeric fields to null/int.
        // VP_ID is varchar('OP','LIM'…): keep as string, just normalise empty → null.
        $intOrNull = fn (string $key) => $request->filled($key) ? (int) $request->input($key) : null;
        $strOrNull = fn (string $key) => $request->filled($key) ? $request->input($key) : null;

        $request->merge([
            'VP_ID' => $strOrNull('VP_ID'),
            'V_ANNEE' => $intOrNull('V_ANNEE'),
            'V_KM' => $intOrNull('V_KM'),
            'V_KM_REVISION' => $intOrNull('V_KM_REVISION'),
            // V_EXTERNE handled via $request->boolean(): remove from validate to avoid
            // boolean failing when the checkbox is absent from the POST body.
        ]);

        $raw = $request->validate([
            'TV_CODE' => ['required', 'string', 'max:20'],
            'V_IMMATRICULATION' => ['required', 'string', 'max:20'],
            'V_INDICATIF' => ['nullable', 'string', 'max:50'],
            'V_MODELE' => ['nullable', 'string', 'max:50'],
            'V_ANNEE' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'VP_ID' => ['required', 'string', 'max:5'],
            'S_ID' => ['required', 'integer'],
            'V_KM' => ['nullable', 'integer', 'min:0'],
            'V_KM_REVISION' => ['nullable', 'integer', 'min:0'],
            'V_ASS_DATE' => ['nullable', 'date'],
            'V_CT_DATE' => ['nullable', 'date'],
            'V_REV_DATE' => ['nullable', 'date'],
            'V_TITRE_DATE' => ['nullable', 'date'],
            'V_INVENTAIRE' => ['nullable', 'string', 'max:50'],
            'V_COMMENT' => ['nullable', 'string', 'max:2000'],
        ]);

        // Normalise date fields to Y-m-d strings (or null)
        foreach (['V_ASS_DATE', 'V_CT_DATE', 'V_REV_DATE', 'V_TITRE_DATE'] as $f) {
            if (! empty($raw[$f])) {
                try {
                    $raw[$f] = Carbon::parse($raw[$f])->toDateString();
                } catch (\Exception) {
                    $raw[$f] = null;
                }
            }
        }

        // Checkboxes: absent when unchecked, so read with boolean() outside validate()
        $raw['V_EXTERNE'] = $request->boolean('V_EXTERNE') ? 1 : 0;
        $raw['V_FLAG1'] = $request->boolean('V_FLAG1') ? 1 : 0;
        $raw['V_FLAG2'] = $request->boolean('V_FLAG2') ? 1 : 0;
        $raw['V_FLAG3'] = $request->boolean('V_FLAG3') ? 1 : 0;
        $raw['V_FLAG4'] = $request->boolean('V_FLAG4') ? 1 : 0;

        // Enforce section isolation: a vehicle can only be attached to a
        // section inside the editor's visible scope.
        $raw['S_ID'] = app(SectionScopeService::class)->coerce((int) $raw['S_ID']);

        return $raw;
    }

    public function show(Vehicle $vehicule): View
    {
        $vehicule->load(['section']);

        // Position / operational status
        $position = DB::table('vehicule_position')
            ->where('VP_ID', $vehicule->VP_ID)
            ->first();

        // Vehicle type details (for icon tooltip on show page)
        $vehicleType = DB::table('type_vehicule')
            ->where('TV_CODE', $vehicule->TV_CODE)
            ->first();

        // Event history with year filter
        $year = (int) request('year', (int) now()->format('Y'));

        $eventHistory = DB::table('evenement_vehicule as ev')
            ->join('evenement as e', 'ev.E_CODE', '=', 'e.E_CODE')
            ->join('evenement_horaire as eh', function ($j) {
                $j->on('eh.E_CODE', '=', 'ev.E_CODE')
                    ->on('eh.EH_ID', '=', 'ev.EH_ID');
            })
            ->leftJoin('type_fonction_vehicule as tfv', 'tfv.TFV_ID', '=', 'ev.TFV_ID')
            ->where('ev.V_ID', $vehicule->V_ID)
            ->whereRaw('YEAR(eh.EH_DATE_DEBUT) = ?', [$year])
            ->orderByDesc('eh.EH_DATE_DEBUT')
            ->select('e.E_CODE', 'e.E_LIBELLE', 'eh.EH_DATE_DEBUT', 'ev.EV_KM', 'tfv.TFV_NAME')
            ->paginate(20)
            ->withQueryString();

        // Total stats across all time
        $vehicleStats = DB::table('evenement_vehicule as ev')
            ->join('evenement_horaire as eh', function ($j) {
                $j->on('eh.E_CODE', '=', 'ev.E_CODE')
                    ->on('eh.EH_ID', '=', 'ev.EH_ID');
            })
            ->where('ev.V_ID', $vehicule->V_ID)
            ->selectRaw('COUNT(DISTINCT ev.E_CODE) as total_events, SUM(NULLIF(ev.EV_KM, 0)) as total_km')
            ->first();

        // Years with data for the filter selector
        $eventYears = DB::table('evenement_vehicule as ev')
            ->join('evenement_horaire as eh', function ($j) {
                $j->on('eh.E_CODE', '=', 'ev.E_CODE')
                    ->on('eh.EH_ID', '=', 'ev.EH_ID');
            })
            ->where('ev.V_ID', $vehicule->V_ID)
            ->whereNotNull('eh.EH_DATE_DEBUT')
            ->selectRaw('YEAR(eh.EH_DATE_DEBUT) as y')
            ->groupByRaw('YEAR(eh.EH_DATE_DEBUT)')
            ->orderByDesc('y')
            ->pluck('y');

        // Materials assigned to this vehicle
        $materiels = DB::table('materiel as m')
            ->leftJoin('type_materiel as tm', 'm.TM_ID', '=', 'tm.TM_ID')
            ->where('m.V_ID', $vehicule->V_ID)
            ->orderBy('tm.TM_DESCRIPTION')
            ->orderBy('m.MA_MODELE')
            ->select(
                'm.MA_ID', 'm.MA_MODELE', 'm.MA_NUMERO_SERIE',
                'm.MA_NB', 'm.MA_INVENTAIRE', 'm.MA_LIEU_STOCKAGE',
                'tm.TM_DESCRIPTION', 'tm.TM_CODE'
            )
            ->get();

        // Equipment available to embark (same section, not already on a vehicle, not habillement)
        $availableEquipment = auth()->user()->hasPermission(17)
            ? DB::table('materiel as m')
                ->leftJoin('type_materiel as tm', 'm.TM_ID', '=', 'tm.TM_ID')
                ->where('m.S_ID', $vehicule->S_ID)
                ->whereNull('m.V_ID')
                ->where(fn ($q) => $q->whereNull('tm.TM_USAGE')->orWhere('tm.TM_USAGE', '<>', 'Habillement'))
                ->orderBy('tm.TM_DESCRIPTION')
                ->orderBy('m.MA_MODELE')
                ->select('m.MA_ID', 'm.MA_MODELE', 'm.MA_NUMERO_SERIE', 'tm.TM_CODE', 'tm.TM_DESCRIPTION')
                ->get()
            : collect();

        // Files attached to this vehicle (#125).
        $attachments = app(AttachmentService::class)->panel(auth()->user(), 'vehicule', (int) $vehicule->V_ID);

        return view('vehicle.show', compact(
            'vehicule', 'position', 'vehicleType',
            'eventHistory', 'vehicleStats', 'eventYears', 'year',
            'materiels', 'availableEquipment', 'attachments'
        ));
    }

    public function equipmentAttach(Request $request, Vehicle $vehicule): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission(17), 403);

        $v = $request->validate(['MA_ID' => ['required', 'integer']]);

        // Verify the equipment belongs to the same section and isn't already on a vehicle.
        $mat = DB::table('materiel')
            ->where('MA_ID', $v['MA_ID'])
            ->where('S_ID', $vehicule->S_ID)
            ->whereNull('V_ID')
            ->first();

        if (! $mat) {
            return redirect()->route('vehicle.show', $vehicule->V_ID)
                ->with('error', 'Ce matériel n\'est pas disponible.');
        }

        DB::table('materiel')->where('MA_ID', $mat->MA_ID)->update(['V_ID' => $vehicule->V_ID]);

        return redirect()->route('vehicle.show', $vehicule->V_ID)
            ->with('success', 'Matériel embarqué.');
    }

    public function equipmentDetach(Vehicle $vehicule, int $maId): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission(17), 403);

        DB::table('materiel')
            ->where('MA_ID', $maId)
            ->where('V_ID', $vehicule->V_ID)
            ->update(['V_ID' => null]);

        return redirect()->route('vehicle.show', $vehicule->V_ID)
            ->with('success', 'Matériel débarqué.');
    }
}
