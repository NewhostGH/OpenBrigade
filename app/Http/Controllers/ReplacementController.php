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
use App\Services\ListSearch\Lists\ReplacementList;
use App\Services\ReplacementService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReplacementController extends Controller
{
    use FormModals;
    use UsesListSearch;

    // ── Request, follow and decide (legacy remplacement_edit.php) ─────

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

        // The activity desk shows the slip in a modal and reloads it in place (js/ob-replacement.js).
        if ($request->boolean('fragment') && $event !== null) {
            return view('replacement._slip', $data + ['inModal' => true, 'back' => route('event.show', [$event->E_CODE, 'tab' => 'replacements'], false)]);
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

        $message = __($approve ? 'replacement.approved_ok' : 'replacement.requested_ok');
        // Sent from the activity desk: back to it (a path of this site only).
        $back = (string) $request->input('back', '');
        if (str_starts_with($back, '/') && ! str_starts_with($back, '//')) {
            return redirect()->to($back)->with('success', $message);
        }

        return redirect()->route('replacement.show', $id)->with('success', $message);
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

    public function index(Request $request, ReplacementList $list): View
    {
        // The activity desk loads the bare slip into its own modal (js/ob-replacement.js).
        if ($request->query('modal') === 'add' && $request->boolean('fragment')) {
            return $this->create($request, app(ReplacementService::class));
        }
        $this->formModal($request, add: [fn () => $this->create($request, app(ReplacementService::class)), ['permission:41', 'feature:remplacements']]);
        $items = $this->buildFilteredQuery($request, $list)->paginate($this->perPage($request, 25))->withQueryString();

        return view('replacement.index', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $this->perPage($request, 25),
            'columns' => $this->shownColumns($list, $this->remplacementColumns()),
        ]);
    }

    /**
     * Replacement requests with the list search (« Concerne » mine /
     * my section is a criterion), shared by the list and the exports.
     */
    private function buildFilteredQuery(Request $request, ReplacementList $list): Builder
    {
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
                'r.R_ID', 'r.ACCEPTED', 'r.APPROVED', 'r.REJECTED', 'r.REQUEST_DATE',
                'e.E_CODE', 'e.E_LIBELLE', 'eh.EH_DATE_DEBUT',
                'p1.P_PRENOM as replaced_first', 'p1.P_NOM as replaced_last',
                'p2.P_PRENOM as substitute_first', 'p2.P_NOM as substitute_last',
            );

        // Never wider than the member's visible sections (plus the requests they are in).
        $pid = (int) auth()->user()->P_ID;
        $scope = app(SectionScopeService::class)->resolveScope(null);
        if ($scope !== null) {
            $query->where(fn ($w) => $w->whereIn('p1.P_SECTION', $scope)->orWhere('r.REPLACED', $pid)->orWhere('r.SUBSTITUTE', $pid));
        }

        return $this->listSearch($query, $list, $request, fn ($q) => $q->orderByDesc('r.REQUEST_DATE'));
    }

    public function exportXls(Request $request, ReplacementList $list)
    {
        return $this->export($request, $list, 'xlsx');
    }

    public function exportCsv(Request $request, ReplacementList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    public function exportPdf(Request $request, ReplacementList $list)
    {
        return $this->export($request, $list, 'pdf');
    }

    private function export(Request $request, ReplacementList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->remplacementColumns());
        $items = $this->buildFilteredQuery($request, $list)->get();
        $filename = 'Remplacements_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('messages.replacement.remplacements')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => __('messages.replacement.remplacements'), 'freezeHeader' => true]),
        };
    }

    private function remplacementColumns(): array
    {
        $empty = __('common.empty_value');
        $name = fn (?string $first, ?string $last) => trim(($first ?? '').' '.($last ?? ''));
        $status = [
            'APPROVED' => [__('replacement.status_approved'), 'ok'],
            'REJECTED' => [__('replacement.status_rejected'), 'red'],
            'ACCEPTED' => [__('replacement.status_accepted'), 'ink'],
            'PENDING' => [__('replacement.status_pending'), 'ink'],
        ];
        $state = fn ($r) => $r->APPROVED ? 'APPROVED' : ($r->REJECTED ? 'REJECTED' : ($r->ACCEPTED ? 'ACCEPTED' : 'PENDING'));

        return [
            ['key' => 'activite', 'sortField' => 'activite', 'label' => __('replacement.col_activity'), 'type' => 'html',
                'value' => fn ($r) => '<a href="'.route('event.show', $r->E_CODE).'" class="text-decoration-none">'.e($r->E_LIBELLE ?? $r->E_CODE).'</a>',
                'exportValue' => fn ($r) => $r->E_LIBELLE ?? $r->E_CODE],
            ['key' => 'date', 'sortField' => 'date', 'label' => __('replacement.col_date'), 'type' => 'html',
                'value' => fn ($r) => $r->EH_DATE_DEBUT ? e(Carbon::parse($r->EH_DATE_DEBUT)->locale(app()->getLocale())->isoFormat('ddd D MMM YYYY')) : $empty,
                'exportValue' => fn ($r) => $r->EH_DATE_DEBUT ? Carbon::parse($r->EH_DATE_DEBUT)->format('d/m/Y') : ''],
            ['key' => 'remplace', 'sortField' => 'remplace', 'label' => __('replacement.col_replaced'), 'type' => 'text',
                'value' => fn ($r) => $name($r->replaced_first, $r->replaced_last), 'exportValue' => fn ($r) => $name($r->replaced_first, $r->replaced_last)],
            ['key' => 'remplacant', 'sortField' => 'remplacant', 'label' => __('replacement.col_substitute'), 'type' => 'text',
                'value' => fn ($r) => $name($r->substitute_first, $r->substitute_last), 'exportValue' => fn ($r) => $name($r->substitute_first, $r->substitute_last)],
            ['key' => 'demande', 'sortField' => 'demande', 'label' => __('replacement.col_requested'), 'type' => 'date',
                'value' => fn ($r) => $r->REQUEST_DATE, 'exportValue' => fn ($r) => $r->REQUEST_DATE ? Carbon::parse($r->REQUEST_DATE)->format('d/m/Y') : ''],
            ['key' => 'statut', 'label' => __('replacement.col_status'), 'type' => 'html',
                'value' => fn ($r) => Blade::render('<x-ob-stamp :tone="$tone">{{ $label }}</x-ob-stamp>', ['label' => $status[$state($r)][0], 'tone' => $status[$state($r)][1]]), 'exportValue' => fn ($r) => $status[$state($r)][0]],
        ];
    }
}
