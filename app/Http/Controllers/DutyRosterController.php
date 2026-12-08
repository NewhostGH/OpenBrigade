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

use App\Services\DutyAutoFillService;
use App\Services\DutyRosterService;
use App\Services\SectionScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Garde ▸ Tableau de garde (legacy tableau_garde.php, tableau_garde_create.php,
 * tableau_garde_status.php). Viewing: permission 61; creating, publishing,
 * hiding and deleting: permission 5 in the duty type's section.
 */
class DutyRosterController extends Controller
{
    public function __construct(
        private readonly DutyRosterService $roster,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request): View
    {
        $types = $this->types();
        $typeId = (int) ($request->query('type') ?? ($types->firstWhere('EQ_DEFAULT', 1)->EQ_ID ?? $types->first()->EQ_ID ?? 0));
        $type = $types->firstWhere('EQ_ID', $typeId);
        $month = $this->month($request);

        $status = $type !== null ? $this->roster->status($typeId, $month->year, $month->month) : null;
        $canManage = $type !== null && $request->user()->hasPermissionInSection(5, (int) $type->S_ID);
        $visible = $status === DutyRosterService::PUBLISHED || ($status !== null && $canManage);

        return view('duty.roster', [
            'types' => $types,
            'type' => $type,
            'month' => $month,
            'status' => $status,
            'canManage' => $canManage,
            'canFill' => $type !== null && $status !== null && $request->user()->hasPermissionInSection(6, (int) $type->S_ID),
            'rows' => $visible ? $this->roster->grid($typeId, $month->year, $month->month) : [],
            'hiddenForMe' => $status === DutyRosterService::HIDDEN && ! $canManage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'integer'],
            'month' => ['required', 'date_format:Y-m'],
            'all_days' => ['boolean'],
            'days' => ['array'],
            'days.*' => ['integer', 'between:1,31'],
        ]);
        $type = $this->managedType($request, (int) $data['type']);
        $month = CarbonImmutable::parse($data['month'].'-01')->startOfMonth();
        $days = $request->boolean('all_days') ? null : array_values(array_map('intval', $data['days'] ?? []));
        if ($days === []) {
            return back()->with('error', __('duty.roster_no_day'));
        }

        $created = $this->roster->create((int) $type->EQ_ID, $month->year, $month->month, $days,
            $request->boolean('vehicles'), $request->boolean('salaried'), $request->user());

        return $this->back($type, $month)->with($created > 0 ? 'success' : 'error',
            $created > 0 ? trans_choice('duty.roster_created', $created, ['count' => $created]) : __('duty.roster_exists'));
    }

    public function publish(Request $request): RedirectResponse
    {
        [$type, $month] = $this->target($request);
        $sent = $this->roster->setPublished((int) $type->EQ_ID, $month->year, $month->month, true, $request->boolean('mail'), $request->user());

        $message = __('duty.roster_published');
        if ($request->boolean('mail')) {
            $message .= ' '.trans_choice('duty.roster_mailed', $sent, ['count' => $sent]);
        }

        return $this->back($type, $month)->with('success', $message);
    }

    /** "Remplir" (legacy auto_garde.php): fill the open slots from availabilities. Permission 6. */
    public function fill(Request $request, DutyAutoFillService $autofill): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'integer'], 'month' => ['required', 'date_format:Y-m']]);
        $type = $this->types()->firstWhere('EQ_ID', (int) $data['type']);
        abort_if($type === null, 404);
        abort_unless($request->user()->hasPermissionInSection(6, (int) $type->S_ID), 403);
        $month = CarbonImmutable::parse($data['month'].'-01')->startOfMonth();

        $result = $autofill->fill((int) $type->EQ_ID, $month->year, $month->month, $request->user());
        $message = trans_choice('duty.roster_filled', $result['assigned'], ['count' => $result['assigned']]);
        if ($result['missing'] > 0) {
            $message .= ' '.trans_choice('duty.roster_fill_missing', $result['missing'], ['count' => $result['missing']]);
        }

        return $this->back($type, $month)->with($result['missing'] > 0 ? 'warning' : 'success', $message);
    }

    public function hide(Request $request): RedirectResponse
    {
        [$type, $month] = $this->target($request);
        $this->roster->setPublished((int) $type->EQ_ID, $month->year, $month->month, false, false, $request->user());

        return $this->back($type, $month)->with('success', __('duty.roster_hidden_done'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        [$type, $month] = $this->target($request);
        $count = $this->roster->delete((int) $type->EQ_ID, $month->year, $month->month);

        return $this->back($type, $month)->with('success', trans_choice('duty.roster_deleted', $count, ['count' => $count]));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return Collection<int, \stdClass> duty types of the sections the member can see */
    private function types(): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('type_garde as t')->leftJoin('section as s', 's.S_ID', '=', 't.S_ID')
            ->when($visible !== null, fn ($q) => $q->whereIn('t.S_ID', $visible))
            ->orderBy('s.S_CODE')->orderBy('t.EQ_ORDER')->orderBy('t.EQ_NOM')
            ->get(['t.*', 's.S_CODE']);
    }

    private function month(Request $request): CarbonImmutable
    {
        $raw = (string) $request->query('month', '');

        return preg_match('/^\d{4}-\d{2}$/', $raw) === 1
            ? CarbonImmutable::parse($raw.'-01')->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();
    }

    private function managedType(Request $request, int $typeId): \stdClass
    {
        $type = $this->types()->firstWhere('EQ_ID', $typeId);
        abort_if($type === null, 404);
        abort_unless($request->user()->hasPermissionInSection(5, (int) $type->S_ID), 403);

        return $type;
    }

    /** @return array{0: \stdClass, 1: CarbonImmutable} */
    private function target(Request $request): array
    {
        $data = $request->validate(['type' => ['required', 'integer'], 'month' => ['required', 'date_format:Y-m']]);

        return [$this->managedType($request, (int) $data['type']), CarbonImmutable::parse($data['month'].'-01')->startOfMonth()];
    }

    private function back(\stdClass $type, CarbonImmutable $month): RedirectResponse
    {
        return redirect()->route('duty.roster', ['type' => $type->EQ_ID, 'month' => $month->format('Y-m')]);
    }
}
