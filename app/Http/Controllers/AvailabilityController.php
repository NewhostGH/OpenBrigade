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

use App\Services\AvailabilityMonthService;
use App\Services\PdfService;
use App\Services\PlanningSheetPdfService;
use App\Services\SectionScopeService;
use App\Services\WorkAvailabilityService;
use App\Support\TeamView;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Disponibilités: "who is available when". A people × days grid for one week
 * (navigable): each cell shows the period(s) a person declared themselves
 * available (from `disponibilite`). The number of periods per 24h honours the
 * `dispo_periodes` setting. Managers (permission 56) see the people in their
 * section scope; everyone else sees only themselves.
 */
class AvailabilityController extends Controller
{
    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly AvailabilityMonthService $months,
        private readonly WorkAvailabilityService $coherence,
    ) {}

    public function index(Request $request): View
    {
        return view('availability.index', $this->board($request));
    }

    /** The week as a PDF (text drawn server-side, not the page). */
    public function print(Request $request, PlanningSheetPdfService $sheet, PdfService $pdf): Response
    {
        $board = $this->board($request);

        return $pdf->download($sheet->availability($board), 'disponibilites-'.$board['first']->format('Y-m-d'), inline: true);
    }

    /**
     * Shared board data: the day columns, scoped personnel and per-person /
     * per-day availability periods.
     *
     * @return array<string,mixed>
     */
    private function board(Request $request): array
    {
        $canSee = (bool) auth()->user()->hasPermission(56);
        $team = TeamView::team($request, $canSee);

        // The team sees one navigable week (Monday-Sunday); one's own view is the whole month.
        $week = 0;
        $month = 0;
        if ($team) {
            $week = (int) $request->integer('week', 0);
            $first = now()->startOfWeek(Carbon::MONDAY)->addWeeks($week);
            $end = $first->copy()->endOfWeek(Carbon::SUNDAY);
        } else {
            $month = (int) $request->integer('month', 0);
            $first = now()->startOfMonth()->addMonths($month);
            $end = $first->copy()->endOfMonth();
        }

        $personnel = ($team ? $this->visiblePersonnel($request) : TeamView::self($request))->values();
        $pids = $personnel->pluck('P_ID')->map(fn ($id) => (int) $id)->all();

        $slots = $this->months->forPeople($pids, $first, $end);

        return [
            'personnel' => $personnel,
            ...$slots,
            'first' => $first,
            'end' => $end,
            'week' => $week,
            'prevWeek' => $week - 1,
            'nextWeek' => $week + 1,
            'monthMode' => ! $team,
            'month' => $month,
            'prevMonth' => $month - 1,
            'nextMonth' => $month + 1,
            'canSeeOthers' => $canSee,
            'team' => $team,
            'sectionId' => $this->scope->sectionFilter($request),
        ];
    }

    /**
     * Declare / withdraw the availability of the signed-in user, or of a member they are
     * responsible for, for one day and period (toggles the `disponibilite` row), today onward.
     */
    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'period' => ['required', 'integer', 'exists:disponibilite_periode,DP_ID'],
            'person' => ['nullable', 'integer'],
        ]);

        // One's own slots, or those of a member one is responsible for (permission 10 in their section).
        $pid = (int) ($validated['person'] ?? 0) ?: (int) auth()->user()->P_ID;
        if ($pid !== (int) auth()->user()->P_ID) {
            $section = DB::table('pompier')->where('P_ID', $pid)->value('P_SECTION');
            abort_if($section === null, 404);
            abort_unless(auth()->user()->hasPermissionInSection(10, (int) $section), 403);
        }
        $period = (int) $validated['period'];
        $keys = ['P_ID' => $pid, 'D_DATE' => $validated['date'], 'PERIOD_ID' => $period];

        $exists = DB::table('disponibilite')->where($keys)->exists();
        if ($exists) {
            DB::table('disponibilite')->where($keys)->delete();

            return response()->json(['available' => false]);
        }

        // Can't declare available for a slot you're absent, resting or working.
        $blocked = $this->coherence->blockedMap([$pid], $validated['date'], $validated['date']);
        if (! empty($blocked[$pid][$validated['date']][$period])) {
            return response()->json(['available' => false, 'blocked' => true], 422);
        }

        DB::table('disponibilite')->insert($keys);

        return response()->json(['available' => true]);
    }

    /**
     * Personnel the viewer may see: their section scope if they hold permission
     * 56 ("Voir le personnel"), otherwise just themselves.
     */
    private function visiblePersonnel(Request $request): Collection
    {
        $user = auth()->user();

        if (! $user->hasPermission(56)) {
            return collect([(object) [
                'P_ID' => (int) $user->P_ID,
                'P_NOM' => $user->P_NOM,
                'P_PRENOM' => $user->P_PRENOM,
                'P_SECTION' => $user->P_SECTION,
            ]]);
        }

        $query = DB::table('pompier as p')
            ->where('p.P_OLD_MEMBER', 0)
            ->whereNull('p.P_FIN')
            ->orderBy('p.P_NOM')
            ->orderBy('p.P_PRENOM')
            ->select('p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_SECTION');

        $this->scope->apply($query, 'p.P_SECTION', $this->scope->sectionFilter($request));

        return $query->get();
    }
}
