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

use App\Exceptions\UploadRejectedException;
use App\Http\Controllers\Concerns\FormModals;
use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\User;
use App\Services\ExpenseNoteService;
use App\Services\ListSearch\Lists\ExpenseNoteList;
use App\Services\PdfService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Notes de frais (legacy note_frais_edit.php / note_frais_save.php).
 * Feature `notes`; rights in ExpenseNoteService.
 */
class ExpenseNoteController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(
        private readonly ExpenseNoteService $notes,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request, ExpenseNoteList $list): View
    {
        $this->formModal($request, add: [fn () => $this->create($request)]);

        return $this->listView($request, $list, false);
    }

    /** Reporting: the same list under Statistiques ▸ Financier (period, section and status criteria). */
    public function report(Request $request, ExpenseNoteList $list): View
    {
        abort_unless($this->seesOthers($request->user()), 403);

        return $this->listView($request, $list, true);
    }

    private function listView(Request $request, ExpenseNoteList $list, bool $report): View
    {
        $user = $request->user();
        abort_unless($this->mayUse($user), 403);
        $perPage = $this->perPage($request);

        return view('expense.list', [
            'items' => $this->listQuery($request, $list)->paginate($perPage)->withQueryString(),
            'searchList' => $list,
            'perPage' => $perPage,
            'columns' => $this->shownColumns($list, $this->listColumns()),
            'canCreate' => ! $report && $user->hasPermission(77),
            'report' => $report,
            'reportUrl' => ! $report && $this->seesOthers($user) ? route('statistics.financial-report', ['tab' => 'expenses']) : null,
        ]);
    }

    /** Visible notes with the list search; the old ?status= and ?person= links still filter. */
    private function listQuery(Request $request, ExpenseNoteList $list): Builder
    {
        $query = $this->notes->visibleQuery($request->user(), $request->filled('person') ? (int) $request->query('person') : null);
        $status = (string) $request->query('status', '');
        if ($status !== '' && ! $request->has('c')) {
            $query->whereIn('n.FS_CODE', $status === 'VAL' ? ['VAL', 'VAL1'] : [$status]);
        }

        return $this->listSearch($query, $list, $request, fn ($q) => $q->orderByDesc('n.NF_CREATE_DATE')->orderByDesc('n.NF_ID'));
    }

    public function exportListXls(Request $request, ExpenseNoteList $list)
    {
        return $this->exportList($request, $list, 'xlsx');
    }

    public function exportListCsv(Request $request, ExpenseNoteList $list)
    {
        return $this->exportList($request, $list, 'csv');
    }

    public function exportListPdf(Request $request, ExpenseNoteList $list)
    {
        return $this->exportList($request, $list, 'pdf');
    }

    private function exportList(Request $request, ExpenseNoteList $list, string $format)
    {
        abort_unless($this->mayUse($request->user()), 403);
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->listColumns());
        $items = $this->listQuery($request, $list)->get();
        $filename = 'Notes_de_frais_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, __('expense.title')),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => __('expense.title'), 'freezeHeader' => true]),
        };
    }

    private function listColumns(): array
    {
        $tone = ['REMB' => 'ok', 'REJ' => 'red', 'ANN' => 'red'];
        $label = fn ($n) => __('expense.status.'.$n->FS_CODE).((int) $n->NF_DON === 1 ? ' ('.__('expense.donation').')' : '');

        return [
            ['key' => 'numero', 'sortField' => 'numero', 'label' => __('expense.col_number'), 'type' => 'html',
                'value' => fn ($n) => '<a href="'.route('expense.show', $n->NF_ID).'" class="fw-semibold text-decoration-none">'.e($this->notes->number($n)).'</a>',
                'exportValue' => fn ($n) => $this->notes->number($n)],
            ['key' => 'date', 'sortField' => 'date', 'label' => __('expense.col_date'), 'type' => 'html',
                'value' => fn ($n) => e(Carbon::parse($n->NF_CREATE_DATE)->format('d/m/Y')),
                'exportValue' => fn ($n) => Carbon::parse($n->NF_CREATE_DATE)->format('d/m/Y')],
            ['key' => 'personne', 'sortField' => 'personne', 'label' => __('expense.col_person'), 'type' => 'text',
                'value' => fn ($n) => mb_strtoupper((string) $n->P_NOM).' '.$n->P_PRENOM, 'exportValue' => fn ($n) => mb_strtoupper((string) $n->P_NOM).' '.$n->P_PRENOM],
            ['key' => 'section', 'sortField' => 'section', 'label' => __('expense.col_section'), 'type' => 'text',
                'value' => fn ($n) => (string) $n->S_CODE, 'exportValue' => fn ($n) => (string) $n->S_CODE],
            ['key' => 'statut', 'label' => __('expense.col_status'), 'type' => 'html',
                'value' => fn ($n) => Blade::render('<x-ob-stamp :tone="$tone">{{ $label }}</x-ob-stamp>', ['label' => $label($n), 'tone' => $tone[$n->FS_CODE] ?? 'ink']),
                'exportValue' => $label],
            ['key' => 'montant', 'sortField' => 'montant', 'label' => __('expense.col_amount'), 'type' => 'text',
                'value' => fn ($n) => number_format((float) $n->TOTAL_AMOUNT, 2, ',', ' ').' €',
                'exportValue' => fn ($n) => round((float) $n->TOTAL_AMOUNT, 2)],
        ];
    }

    /** Statistiques ▸ Bilan financier ▸ Notes de frais: the legacy 1note_* reports (period, section, national, exports). */
    /** Legacy 1note_* / 1notN_* reports: the filtered list as XLS or CSV. */
    public function export(Request $request, string $format): StreamedResponse
    {
        $user = $request->user();
        abort_unless($this->mayUse($user), 403);
        $filters = $this->filters($request);
        $filename = 'Notes_de_frais'.($filters['from'] ? '_'.str_replace('-', '', $filters['from']) : '').($filters['to'] ? '_'.str_replace('-', '', $filters['to']) : '');
        $rows = $this->notes->list($user, $filters)->all();
        $export = new TableExportService;

        return $format === 'csv'
            ? $export->toCsv($this->notes->exportColumns(), $rows, $filename)
            : $export->toXlsx($this->notes->exportColumns(), $rows, $filename, ['sheetTitle' => __('messages.expense_note.notes_frais'), 'freezeHeader' => true]);
    }

    /** The note as a PDF on the section letterhead. */
    public function pdf(Request $request, int $id, PdfService $pdf): Response
    {
        $document = $this->notes->pdf($this->noteFor($request->user(), $id));

        return $pdf->download($document['bytes'], $document['filename']);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $person = $this->beneficiary($request, $user);

        return view('expense.show', $this->formData($user, null, $person) + [
            'eventCode' => $request->filled('event') ? (int) $request->query('event') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $person = $this->beneficiary($request, $user);
        [$header, $lines] = $this->validated($request);

        $id = $this->notes->create((int) $person->P_ID, (int) $person->P_SECTION, $header, $lines, $user);
        if ($request->input('then') === 'submit') {
            $this->notes->transition($id, 'submit', $user);
        }

        return redirect()->route('expense.show', $id)->with('success', __('expense.saved'));
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);

        return view('expense.show', $this->formData($user, $note, null) + ['eventCode' => $note->E_CODE]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);
        abort_unless($this->notes->canEdit($user, $note), 403);
        [$header, $lines] = $this->validated($request);

        $this->notes->update($id, $header, $lines);
        if ($request->input('then') === 'submit') {
            $this->notes->transition($id, 'submit', $user);
        }

        return redirect()->route('expense.show', $id)->with('success', __('expense.saved'));
    }

    public function action(Request $request, int $id, string $action): RedirectResponse
    {
        $user = $request->user();
        $this->noteFor($user, $id);
        $reason = null;
        if ($action === 'reject') {
            $reason = (string) $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];
        }

        $status = $this->notes->transition($id, $action, $user, $reason);

        return redirect()->route('expense.show', $id)->with('success', __('expense.status_now', ['status' => __('expense.status.'.$status)]));
    }

    public function verify(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);
        abort_unless($user->hasPermissionInSection(75, (int) $note->S_ID), 403);
        $this->notes->setVerified($id, $request->boolean('verified'), $user);

        return redirect()->route('expense.show', $id)->with('success', __('expense.saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);
        $own = (int) $note->P_ID === (int) $user->P_ID && $note->FS_CODE === 'CRE';
        abort_unless($own || $user->hasPermissionInSection(19, (int) $note->S_ID), 403);
        $this->notes->delete($id);

        return redirect()->route('expense.index')->with('success', __('expense.deleted'));
    }

    // ── Receipts ─────────────────────────────────────────────────────────────

    public function receiptStore(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);
        abort_unless($this->notes->canEdit($user, $note) || $this->notes->isManager($user, (int) $note->S_ID), 403);
        $request->validate(['receipt' => ['required', 'file']]);

        try {
            $this->notes->storeReceipt($id, $request->file('receipt'));
        } catch (UploadRejectedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('expense.show', $id)->with('success', __('expense.receipt_added'));
    }

    public function receipt(Request $request, int $id, string $name): BinaryFileResponse
    {
        $this->noteFor($request->user(), $id);
        $path = $this->notes->receiptPath($id, $name);
        abort_if($path === null, 404);

        return response()->download($path, basename($name));
    }

    public function receiptDestroy(Request $request, int $id, string $name): RedirectResponse
    {
        $user = $request->user();
        $note = $this->noteFor($user, $id);
        abort_unless($this->notes->canEdit($user, $note), 403);
        $this->notes->deleteReceipt($id, $name);

        return redirect()->route('expense.show', $id)->with('success', __('expense.receipt_deleted'));
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function mayUse(User $user): bool
    {
        foreach ([77, 59, 73, 74, 75] as $fid) {
            if ($user->hasPermission($fid)) {
                return true;
            }
        }

        return false;
    }

    private function seesOthers(User $user): bool
    {
        foreach ([59, 73, 74, 75] as $fid) {
            if ($user->hasPermission($fid)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{person: ?int, status: ?string, sections: list<int>|null, section: int, from: ?string, to: ?string, national: bool} */
    private function filters(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1 ? $v : null;
        $visible = $this->scope->visibleSectionIds();
        $section = (int) $request->query('section', 0);
        $sections = $section > 0 ? $this->scope->descendantIds($section) : $visible;
        if ($visible !== null && $sections !== null) {
            $sections = array_values(array_intersect($sections, $visible));
        }

        return [
            'person' => $request->filled('person') ? (int) $request->query('person') : null,
            'status' => $request->filled('status') ? (string) $request->query('status') : null,
            'sections' => $sections,
            'section' => $section,
            'from' => $date($request->query('from')),
            'to' => $date($request->query('to')),
            'national' => $request->boolean('national'),
        ];
    }

    private function noteFor(User $user, int $id): stdClass
    {
        $note = $this->notes->note($id);
        abort_if($note === null, 404);
        abort_unless($this->notes->canView($user, $note), 403);

        return $note;
    }

    /** The member the new note is for: oneself (permission 77), or someone of a section one validates for. */
    private function beneficiary(Request $request, User $user): stdClass
    {
        $pid = (int) ($request->input('person') ?? $user->P_ID);
        $person = DB::table('pompier')->where('P_ID', $pid)->first(['P_ID', 'P_NOM', 'P_PRENOM', 'P_SECTION']);
        abort_if($person === null, 404);
        $own = $pid === (int) $user->P_ID;
        abort_unless(($own && $user->hasPermission(77)) || (! $own && $this->notes->isManager($user, (int) $person->P_SECTION)), 403);

        return $person;
    }

    /** @return array{0: array<string, mixed>, 1: list<array{date: ?string, type: string, qty: ?int, amount: float, place: ?string, description: ?string}>} */
    private function validated(Request $request): array
    {
        $types = DB::table('note_de_frais_type_frais')->pluck('TF_CODE')->all();
        $data = $request->validate([
            'TM_CODE' => ['nullable', Rule::exists('note_de_frais_type_motif', 'TM_CODE')],
            'E_CODE' => ['nullable', 'integer', Rule::exists('evenement', 'E_CODE')],
            'COMMENT' => ['nullable', 'string', 'max:255'],
            'lines' => ['nullable', 'array', 'max:50'],
            'lines.*.date' => ['nullable', 'date'],
            'lines.*.type' => ['nullable', Rule::in($types)],
            'lines.*.qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'lines.*.place' => ['nullable', 'string', 'max:100'],
            'lines.*.description' => ['nullable', 'string', 'max:200'],
        ]);
        $header = [
            'TM_CODE' => $data['TM_CODE'] ?? null, 'E_CODE' => $data['E_CODE'] ?? null, 'COMMENT' => $data['COMMENT'] ?? null,
            'NF_DON' => $request->boolean('NF_DON'), 'NF_FRAIS_DEP' => $request->boolean('NF_FRAIS_DEP'), 'NF_JUSTIF_RECUS' => $request->boolean('NF_JUSTIF_RECUS'),
        ];
        $lines = collect($data['lines'] ?? [])
            ->filter(fn ($l) => ! empty($l['type']) && ((float) ($l['amount'] ?? 0) > 0 || (int) ($l['qty'] ?? 0) > 0))
            ->map(fn ($l) => [
                'date' => $l['date'] ?? null, 'type' => (string) $l['type'], 'qty' => isset($l['qty']) ? (int) $l['qty'] : null,
                'amount' => (float) ($l['amount'] ?? 0), 'place' => $l['place'] ?? null, 'description' => $l['description'] ?? null,
            ])->values()->all();

        return [$header, $lines];
    }

    /** @return array<string, mixed> */
    private function formData(User $user, ?stdClass $note, ?stdClass $person): array
    {
        $person ??= DB::table('pompier')->where('P_ID', $note?->P_ID)->first(['P_ID', 'P_NOM', 'P_PRENOM', 'P_SECTION']);
        $types = DB::table('note_de_frais_type_frais')->orderBy('TF_DESCRIPTION')->get(['TF_CODE', 'TF_DESCRIPTION', 'TF_PRIX_UNITAIRE', 'TF_UNITE']);
        $syndicate = (string) DB::table('configuration')->where('NAME', 'syndicate')->value('VALUE') === '1';

        return [
            'note' => $note,
            'person' => $person,
            'number' => $note !== null ? $this->notes->number($note) : null,
            'lines' => $note !== null ? $this->notes->lines((int) $note->NF_ID) : [],
            'editable' => $note === null || $this->notes->canEdit($user, $note),
            'actions' => $note !== null ? $this->notes->actions($user, $note) : [],
            'canVerify' => $note !== null && $user->hasPermissionInSection(75, (int) $note->S_ID),
            'canDelete' => $note !== null && (((int) $note->P_ID === (int) $user->P_ID && $note->FS_CODE === 'CRE') || $user->hasPermissionInSection(19, (int) $note->S_ID)),
            'receipts' => $note !== null ? $this->notes->receipts((int) $note->NF_ID) : [],
            'types' => $types,
            'motifs' => DB::table('note_de_frais_type_motif')->when(! $syndicate, fn ($q) => $q->where('TM_SYNDICATE', 0))
                ->orderBy('TM_DESCRIPTION')->pluck('TM_DESCRIPTION', 'TM_CODE'),
            'events' => DB::table('evenement as e')->join('evenement_participation as ep', 'ep.E_CODE', '=', 'e.E_CODE')
                ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'e.E_CODE')->where('eh.EH_ID', 1))
                ->where('ep.P_ID', $person->P_ID)->where('eh.EH_DATE_DEBUT', '>=', now()->subYear()->toDateString())
                ->orderByDesc('eh.EH_DATE_DEBUT')->distinct()->limit(60)->get(['e.E_CODE', 'e.E_LIBELLE', 'eh.EH_DATE_DEBUT']),
        ];
    }
}
