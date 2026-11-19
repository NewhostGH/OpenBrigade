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

use App\Http\Controllers\Concerns\FormModals;
use App\Services\AttachmentService;
use App\Services\VictimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use stdClass;

/**
 * Activité ▸ Victimes (#56): victim list and reception centres, intervention
 * sheets, victim sheets with the PSE / PSSP assessment, QR identification.
 */
class VictimController extends Controller
{
    use FormModals;

    /** Tab key in the URL (routes/redirects.php) => sheet of the victim form. */
    public const TABS = ['record' => 'fiche', 'team-first-aid' => 'pse', 'advanced-first-aid' => 'pssp', 'documents' => 'documents'];

    public function __construct(private readonly VictimService $victims) {}

    public function index(Request $request, int $code): View|RedirectResponse
    {
        if ($out = $this->outsideDesk($request, $code)) {
            return $out;
        }
        // The victim, reception centre and intervention forms are modals of this pane.
        $this->formModal($request, add: [fn () => $this->create($request, $code)], more: [
            'add-reception-centre' => [fn () => $this->cavForm($request, $code)],
            'edit-reception-centre' => [fn (string $id) => $this->cavForm($request, $code, (int) $id)],
            'add-intervention' => [fn () => $this->interventionForm($request, $code)],
            'edit-intervention' => [fn (string $id) => $this->interventionForm($request, $code, (int) $id)],
        ]);
        $event = $this->event($request, $code, false);
        $filters = [
            'scope' => (string) $request->string('scope', 'all'),
            'in_progress' => $request->boolean('in_progress'),
            'to_regulate' => $request->boolean('to_regulate'),
            'order' => (string) $request->string('order', 'VI_NUMEROTATION'),
        ];
        $list = $this->victims->list($code, $filters);

        return view('victim.index', [
            'event' => $event, 'filters' => $filters, 'victims' => $list,
            'toRegulate' => $list->where('CAV_ID', '>', 0)->where('CAV_REGULATED', 0)->count(),
            'canManage' => $this->victims->canManage($request->user(), $event),
            'flags' => VictimService::FLAGS,
        ] + $this->victims->lookups($code));
    }

    // ── Centres ─────────────────────────────────────────────────────────────

    public function cavForm(Request $request, int $code, ?int $cav = null): View|RedirectResponse
    {
        if ($out = $this->outsideDesk($request, $code)) {
            return $out;
        }
        $event = $this->event($request, $code, true);
        $current = $cav ? $this->victims->cav($code, $cav) : null;
        abort_if($cav && $current === null, 404);

        return view('victim.cav', ['event' => $event, 'cav' => $current, 'staff' => $this->victims->staff($code),
            'defaultName' => __('victim.cav_default', ['num' => $this->victims->lookups($code)['cavs']->count() + 1])]);
    }

    public function cavSave(Request $request, int $code, ?int $cav = null): RedirectResponse
    {
        $current = $cav ? $this->victims->cav($code, $cav) : null;
        $event = $this->victims->event($code);
        abort_if($event === null || ($cav && $current === null), 404);
        abort_unless($this->victims->canManage($request->user(), $event, $current), 403);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:300'], 'comment' => ['nullable', 'string', 'max:500'],
            'responsable' => ['nullable', 'integer'], 'open' => ['nullable', 'boolean'],
        ]);
        $this->victims->saveCav($code, $current, $d);

        return redirect()->route('event.show', [$code, 'tab' => 'victims'])->with('success', __('victim.cav_saved'));
    }

    public function cavDestroy(Request $request, int $code, int $cav): RedirectResponse
    {
        $this->event($request, $code, true);
        $current = $this->victims->cav($code, $cav);
        abort_if($current === null, 404);
        $this->victims->deleteCav($current);

        return redirect()->route('event.show', [$code, 'tab' => 'victims'])->with('success', __('victim.cav_deleted'));
    }

    // ── Interventions ───────────────────────────────────────────────────────

    public function interventionForm(Request $request, int $code, ?int $intervention = null): View|RedirectResponse
    {
        if ($out = $this->outsideDesk($request, $code)) {
            return $out;
        }
        $event = $this->event($request, $code, false);
        $current = $intervention ? $this->victims->intervention($code, $intervention) : null;
        abort_if($intervention && $current === null, 404);

        return view('victim.intervention', [
            'event' => $event, 'intervention' => $current,
            'canManage' => $this->victims->canManage($request->user(), $event),
            'teams' => $this->victims->teams($code, $intervention),
            'staff' => $this->victims->staff($code),
            'victims' => $current ? $this->victims->list($code)->where('EL_ID', $current->EL_ID)->values() : collect(),
        ]);
    }

    public function interventionSave(Request $request, int $code, ?int $intervention = null): RedirectResponse
    {
        $event = $this->event($request, $code, true);
        $current = $intervention ? $this->victims->intervention($code, $intervention) : null;
        abort_if($intervention && $current === null, 404);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'start' => ['required', 'date_format:Y-m-d\TH:i'], 'on_site' => ['nullable', 'date_format:H:i'], 'end' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:start'],
            'address' => ['nullable', 'string', 'max:150'], 'origin' => ['nullable', 'string', 'max:50'], 'recipient' => ['nullable', 'string', 'max:50'],
            'comment' => ['nullable', 'string', 'max:3000'], 'responsable' => ['nullable', 'integer'],
            'important' => ['nullable', 'boolean'], 'print' => ['nullable', 'boolean'], 'teams' => ['array'], 'teams.*' => ['integer'],
        ]);
        $id = $this->victims->saveIntervention($event, $current, $d, $request->user());
        $this->victims->updateStatistics($event);

        return redirect()->route('event.show', [$code, 'tab' => 'victims', 'modal' => 'edit-intervention', 'item' => $id])->with('success', __('victim.intervention_saved'));
    }

    public function interventionDestroy(Request $request, int $code, int $intervention): RedirectResponse
    {
        $this->event($request, $code, true);
        $current = $this->victims->intervention($code, $intervention);
        abort_if($current === null, 404);
        $this->victims->deleteIntervention($current);

        return redirect()->route('event.show', [$code, 'tab' => 'victims'])->with('success', __('victim.intervention_deleted'));
    }

    // ── Victims ─────────────────────────────────────────────────────────────

    public function create(Request $request, int $code): View|RedirectResponse
    {
        if ($out = $this->outsideDesk($request, $code)) {
            return $out;
        }
        $event = $this->event($request, $code, true);
        $identification = trim((string) $request->query('identification', ''));
        if ($identification !== '' && ($existing = $this->victims->identificationTaken($identification))) {
            return redirect()->route('victim.edit', $existing)->with('error', __('victim.identification_taken'));
        }

        return view('victim.form', $this->formData($request, $event, null) + [
            'preset' => ['intervention' => (int) $request->integer('intervention'), 'cav' => (int) $request->integer('cav'), 'identification' => $identification],
        ]);
    }

    public function store(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($request, $code, true);
        $d = $this->validated($request, $code);
        if (! empty($d['identification']) && ($existing = $this->victims->identificationTaken($d['identification']))) {
            return redirect()->route('victim.edit', $existing)->with('error', __('victim.identification_taken'));
        }
        $id = $this->victims->saveVictim($event, null, $d);

        return redirect()->route('victim.edit', $id)->with('success', __('victim.saved'));
    }

    public function edit(Request $request, int $victim): View|RedirectResponse
    {
        [$event, $row] = $this->victim($request, $victim, false);
        if ($out = $this->outsideDesk($request, (int) $event->E_CODE)) {
            return $out;
        }

        return view('victim.form', $this->formData($request, $event, $row) + ['preset' => []]);
    }

    public function update(Request $request, int $victim): RedirectResponse
    {
        [$event, $row] = $this->victim($request, $victim, true);
        $d = $this->validated($request, (int) $event->E_CODE);
        if (! empty($d['identification']) && $this->victims->identificationTaken($d['identification'], $victim)) {
            return back()->withInput()->with('error', __('victim.identification_taken'));
        }
        $this->victims->saveVictim($event, $row, $d);

        return redirect()->route('victim.edit', $victim)->with('success', __('victim.saved'));
    }

    public function saveAssessment(Request $request, int $victim, string $page): RedirectResponse
    {
        [$event] = $this->victim($request, $victim, true);
        $this->victims->saveAssessment($event, $victim, strtoupper($page), (array) $request->input('bilan', []));

        return redirect()->route('victim.edit', [$victim, 'tab' => array_search($page, self::TABS, true) ?: 'record'])->with('success', __('victim.assessment_saved'));
    }

    public function destroy(Request $request, int $victim): RedirectResponse
    {
        [$event, $row] = $this->victim($request, $victim, true);
        $this->victims->deleteVictim($row);

        return redirect()->route('event.show', [$event->E_CODE, 'tab' => 'victims'])->with('success', __('victim.deleted'));
    }

    public function scan(Request $request, int $code): View|RedirectResponse
    {
        if ($out = $this->outsideDesk($request, $code)) {
            return $out;
        }

        return view('victim.scan', ['event' => $this->event($request, $code, true), 'cav' => (int) $request->integer('cav')]);
    }

    /** @return array<string, mixed> */
    private function formData(Request $request, stdClass $event, ?stdClass $victim): array
    {
        $code = (int) $event->E_CODE;

        return [
            'event' => $event, 'victim' => $victim, 'flags' => VictimService::FLAGS,
            'canManage' => $this->victims->canManage($request->user(), $event),
            'tab' => self::TABS[(string) $request->query('tab')] ?? 'fiche',
            'pse' => $victim ? $this->victims->assessment((int) $victim->VI_ID, 'PSE') : [],
            'pssp' => $victim ? $this->victims->assessment((int) $victim->VI_ID, 'PSSP') : [],
            'attachments' => $victim ? app(AttachmentService::class)->panel($request->user(), 'victime', (int) $victim->VI_ID) : null,
        ] + $this->victims->lookups($code);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, int $code): array
    {
        $d = $request->validate([
            'intervention' => ['nullable', 'integer'], 'cav' => ['nullable', 'integer'], 'number' => ['nullable', 'integer', 'min:0'],
            'last_name' => ['nullable', 'string', 'max:30'], 'first_name' => ['nullable', 'string', 'max:20'], 'address' => ['nullable', 'string', 'max:150'],
            'birthdate' => ['nullable', 'date', 'before_or_equal:today'], 'age' => ['nullable', 'integer', 'min:0', 'max:127'], 'sex' => ['nullable', 'in:M,F'],
            'country' => ['nullable', 'integer'], 'flags' => ['array'], 'destination' => ['nullable', 'string', 'max:6'], 'carrier' => ['nullable', 'string', 'max:6'],
            'hospital_time' => ['nullable', 'date_format:H:i'], 'comment' => ['nullable', 'string', 'max:1000'],
            'in_date' => ['nullable', 'date'], 'in_time' => ['nullable', 'date_format:H:i'], 'out_date' => ['nullable', 'date'], 'out_time' => ['nullable', 'date_format:H:i'],
            'regulated' => ['nullable', 'boolean'], 'reason' => ['nullable', 'string', 'max:50'], 'identification' => ['nullable', 'string', 'max:40'],
        ]);
        // The intervention and the centre must belong to the activity.
        $lookups = $this->victims->lookups($code);
        if (! $lookups['interventions']->contains('EL_ID', (int) ($d['intervention'] ?? 0))) {
            $d['intervention'] = 0;
        }
        if (! $lookups['cavs']->contains('CAV_ID', (int) ($d['cav'] ?? 0))) {
            $d['cav'] = 0;
        }
        $d['flags'] = array_intersect_key((array) ($d['flags'] ?? []), array_flip(VictimService::FLAGS));

        return $d;
    }

    /**
     * Victims, centres and interventions are documents of the activity desk, not pages of their
     * own: opened without ?embed=1 (typed address, bookmark), they send the visitor to the desk.
     */
    private function outsideDesk(Request $request, int $code): ?RedirectResponse
    {
        return $request->query('embed') === '1' ? null : redirect()->route('event.show', [$code, 'tab' => 'victims']);
    }

    private function event(Request $request, int $code, bool $manage): stdClass
    {
        $event = $this->victims->event($code);
        abort_if($event === null, 404);
        abort_unless($manage ? $this->victims->canManage($request->user(), $event) : $this->victims->canView($request->user(), $event), 403);

        return $event;
    }

    /** @return array{0: stdClass, 1: stdClass} */
    private function victim(Request $request, int $id, bool $manage): array
    {
        $victim = $this->victims->victim($id);
        abort_if($victim === null || ! $victim->E_CODE, 404);
        $event = $this->victims->event((int) $victim->E_CODE);
        abort_if($event === null, 404);
        $cav = (int) $victim->CAV_ID > 0 ? $this->victims->cav((int) $event->E_CODE, (int) $victim->CAV_ID) : null;
        abort_unless($manage ? $this->victims->canManage($request->user(), $event, $cav) : ($this->victims->canView($request->user(), $event) || $this->victims->canManage($request->user(), $event, $cav)), 403);

        return [$event, $victim];
    }
}
