<?php

namespace App\Http\Controllers;

use App\Services\ReplacementService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReplacementController extends Controller
{
    // ── Request, follow and decide (#120, legacy remplacement_edit.php) ─────

    public function create(Request $request, ReplacementService $replacements): View
    {
        $user = $request->user();
        $event = $request->filled('event') ? $replacements->event((int) $request->query('event')) : null;
        $data = ['events' => $replacements->eventsFor($user), 'event' => $event];
        if ($event !== null) {
            $manager = $replacements->isManager($user, $event);
            $participates = $replacements->participants((int) $event->E_CODE)->contains('P_ID', (int) $user->P_ID);
            abort_unless($manager || $participates, 403);
            $replaced = $manager ? (int) $request->query('replaced', 0) : (int) $user->P_ID;
            $period = (int) $request->query('period', ReplacementService::WHOLE);
            $data += [
                'manager' => $manager,
                'participants' => $manager ? $replacements->participants((int) $event->E_CODE) : collect(),
                'shifts' => $replacements->shifts((int) $event->E_CODE),
                'replaced' => $replaced, 'period' => $period,
                'candidates' => $replacements->candidates($event, $period, $replaced),
            ];
        }

        return view('replacement.create', $data);
    }

    public function store(Request $request, ReplacementService $replacements): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'event' => ['required', 'integer'],
            'replaced' => ['nullable', 'integer'],
            'substitute' => ['nullable', 'integer', Rule::exists('pompier', 'P_ID')],
            'period' => ['required', 'integer', 'min:0'],
            'approve' => ['nullable', 'boolean'],
        ]);
        $event = $replacements->event((int) $data['event']);
        abort_if($event === null, 404);
        $manager = $replacements->isManager($user, $event);
        $replaced = $manager && ! empty($data['replaced']) ? (int) $data['replaced'] : (int) $user->P_ID;
        abort_unless($replacements->participants((int) $event->E_CODE)->contains('P_ID', $replaced), 422, __('replacement.not_participant'));
        $approve = $manager && $request->boolean('approve');
        if ($approve && empty($data['substitute'])) {
            return back()->withInput()->with('error', __('replacement.substitute_required'));
        }
        $id = $replacements->create($event, $replaced, ! empty($data['substitute']) ? (int) $data['substitute'] : null, (int) $data['period'], $user, $approve);

        return redirect()->route('replacement.show', $id)->with('success', __($approve ? 'replacement.approved_ok' : 'replacement.requested_ok'));
    }

    public function show(Request $request, int $id, ReplacementService $replacements): View
    {
        [$r, $event] = $this->find($request, $id, $replacements);
        $actions = $replacements->actions($request->user(), $r, $event);

        return view('replacement.show', [
            'r' => $r, 'event' => $event, 'status' => $replacements->status($r), 'actions' => $actions,
            'period' => $replacements->periodLabel($r), 'shifts' => $replacements->shifts((int) $event->E_CODE),
            'candidates' => in_array('update', $actions, true) ? $replacements->candidates($event, (int) $r->EH_ID, (int) $r->REPLACED) : collect(),
            'people' => DB::table('pompier')->whereIn('P_ID', array_filter([$r->REPLACED, $r->SUBSTITUTE, $r->REQUEST_BY, $r->ACCEPT_BY, $r->APPROVED_BY, $r->REJECT_BY]))
                ->get(['P_ID', 'P_NOM', 'P_PRENOM'])->keyBy('P_ID'),
        ]);
    }

    public function act(Request $request, int $id, string $action, ReplacementService $replacements): RedirectResponse
    {
        $user = $request->user();
        [$r, $event] = $this->find($request, $id, $replacements);
        abort_unless(in_array($action, $replacements->actions($user, $r, $event), true), 403);
        if ($action === 'update') {
            $data = $request->validate(['substitute' => ['nullable', 'integer', Rule::exists('pompier', 'P_ID')], 'period' => ['required', 'integer', 'min:0']]);
            $replacements->update($r, ! empty($data['substitute']) ? (int) $data['substitute'] : null, (int) $data['period'], $user);
        } elseif ($action === 'delete') {
            $replacements->delete($r);

            return redirect()->route('replacement.index')->with('success', __('replacement.deleted'));
        } else {
            $replacements->{$action}($r, $user);
        }

        return redirect()->route('replacement.show', $id)->with('success', __('replacement.done.'.$action));
    }

    /** @return array{0: \stdClass, 1: \stdClass} */
    private function find(Request $request, int $id, ReplacementService $replacements): array
    {
        $r = $replacements->replacement($id);
        abort_if($r === null, 404);
        $event = $replacements->event((int) $r->E_CODE);
        abort_if($event === null, 404);
        $me = (int) $request->user()->P_ID;
        abort_unless(in_array($me, [(int) $r->REPLACED, (int) $r->SUBSTITUTE, (int) $r->REQUEST_BY], true)
            || $replacements->isManager($request->user(), $event) || $request->user()->hasPermissionInSection(41, (int) $event->S_ID), 403);

        return [$r, $event];
    }

    public function index(Request $request): View
    {
        $tab = (string) $request->string('tab', 'mine'); // mine | section

        $items = $this->buildFilteredQuery($request)->paginate(30)->withQueryString();

        return view('replacement.index', compact('items', 'tab')
            + ['columns' => $this->remplacementColumns()]);
    }

    /**
     * Replacement-request query for the active tab (mine | section), shared by
     * the list and the exports. Pagination is applied by the caller.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $user = auth()->user();
        $pid = (int) $user->P_ID;
        $sectionId = (int) $user->P_SECTION;
        $tab = (string) $request->string('tab', 'mine'); // mine | section

        $query = DB::table('remplacement as r')
            ->join('pompier as p1', 'r.REPLACED', '=', 'p1.P_ID')
            ->leftJoin('pompier as p2', 'r.SUBSTITUTE', '=', 'p2.P_ID') // no substitute yet
            ->join('evenement as e', 'r.E_CODE', '=', 'e.E_CODE')
            ->join('evenement_horaire as eh', function ($j) {
                // EH_ID 0 = the whole activity: date of its first part.
                $j->on('eh.E_CODE', '=', 'r.E_CODE')
                    ->on('eh.EH_ID', '=', DB::raw('CASE WHEN r.EH_ID = 0 THEN 1 ELSE r.EH_ID END'));
            })
            ->select(
                'r.R_ID', 'r.ACCEPTED', 'r.APPROVED', 'r.REJECTED',
                'r.REQUEST_DATE',
                'e.E_CODE', 'e.E_LIBELLE',
                'eh.EH_DATE_DEBUT',
                DB::raw("CONCAT(p1.P_PRENOM, ' ', p1.P_NOM) as replaced_name"),
                DB::raw("COALESCE(CONCAT(p2.P_PRENOM, ' ', p2.P_NOM), '') as substitute_name")
            )
            ->orderByDesc('r.REQUEST_DATE');

        if ($tab === 'section') {
            $query->where(function ($q) use ($sectionId) {
                $q->where('p1.P_SECTION', $sectionId)
                    ->orWhere('p2.P_SECTION', $sectionId);
            });
        } else {
            // Show replacements where the user is involved
            $query->where(function ($q) use ($pid) {
                $q->where('r.REPLACED', $pid)
                    ->orWhere('r.SUBSTITUTE', $pid);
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
        // 'activite' / 'remplace' are alwaysVisible, so resolveColumns skips them.
        $columns = $service->resolveColumns($this->remplacementColumns(), $request, [
            ['Activité', fn ($r) => $r->E_LIBELLE ?? $r->E_CODE],
            ['Remplacé', fn ($r) => $r->replaced_name],
        ]);

        $items = $this->buildFilteredQuery($request)->get();
        $tab = (string) $request->string('tab', 'mine');
        $filename = 'Remplacements_'.$tab.'_'.date('Ymd');

        return $format === 'csv'
            ? $service->toCsv($columns, $items, $filename)
            : $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Remplacements', 'freezeHeader' => true]);
    }

    private function remplacementColumns(): array
    {
        return [
            ['key' => 'activite', 'label' => 'Activité', 'type' => 'html', 'value' => fn ($r) => '<a href="'.route('event.show', $r->E_CODE).'" class="text-decoration-none">'.e($r->E_LIBELLE ?? $r->E_CODE).'</a>', 'alwaysVisible' => true, 'mobile' => true, 'exportable' => true, 'exportValue' => fn ($r) => $r->E_LIBELLE ?? $r->E_CODE],
            ['key' => 'date', 'label' => 'Date', 'type' => 'html', 'value' => fn ($r) => $r->EH_DATE_DEBUT ? Carbon::parse($r->EH_DATE_DEBUT)->locale('fr')->isoFormat('ddd D MMM YYYY') : __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($r) => $r->EH_DATE_DEBUT ? Carbon::parse($r->EH_DATE_DEBUT)->format('d/m/Y') : ''],
            ['key' => 'remplace', 'label' => 'Remplacé', 'type' => 'text', 'value' => fn ($r) => $r->replaced_name, 'alwaysVisible' => true, 'mobile' => true, 'exportable' => true, 'exportValue' => fn ($r) => $r->replaced_name],
            ['key' => 'remplacant', 'label' => 'Remplaçant', 'type' => 'text', 'value' => fn ($r) => $r->substitute_name, 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($r) => $r->substitute_name],
            ['key' => 'statut', 'label' => 'Statut', 'type' => 'badge', 'value' => fn ($r) => $r->APPROVED ? 'APPROVED' : ($r->REJECTED ? 'REJECTED' : ($r->ACCEPTED ? 'ACCEPTED' : 'PENDING')), 'badgeMap' => ['APPROVED' => ['Approuvé', 'ob-badge-actif'], 'REJECTED' => ['Refusé', 'ob-badge-bloqued'], 'ACCEPTED' => ['Accepté', 'ob-badge-int'], 'PENDING' => ['En attente', 'ob-badge-ben']], 'exportable' => true, 'exportValue' => fn ($r) => $r->APPROVED ? 'Approuvé' : ($r->REJECTED ? 'Refusé' : ($r->ACCEPTED ? 'Accepté' : 'En attente')), 'mobile' => true],
        ];
    }
}
