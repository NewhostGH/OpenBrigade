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

use App\Services\PdfService;
use App\Services\PlanningSheetPdfService;
use App\Services\ReposSuggestionService;
use App\Services\SectionScopeService;
use App\Services\WorkAvailabilityService;
use App\Support\Audit;
use App\Support\TeamView;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Repos (régime de travail mixte): a monthly personnel × days grid where each
 * cell offers a "Jour" and a "Nuit" half-day rest toggle. Rest periods are
 * stored as `indisponibilite` rows with TI_CODE = 'RT' (auto-validated) and, via
 * {@see WorkAvailabilityService}, clear the person's overlapping availability.
 *
 * Managers (permission 10) see everyone in their section scope; everyone else
 * sees only their own row. A configurable engine can pre-fill suggested rest
 * from gardes, worked hours and a monthly minimum ({@see ReposSuggestionService}).
 */
class ReposController extends Controller
{
    private const TYPE = 'RT';

    private const PERIOD_DAY = 2;   // I_TYPE_PERIODE for the daytime half

    private const PERIOD_NIGHT = 3; // I_TYPE_PERIODE for the night half

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly WorkAvailabilityService $coherence,
        private readonly ReposSuggestionService $suggestions,
    ) {}

    public function index(Request $request): View
    {
        return view('repos.index', $this->board($request));
    }

    /** Replace the RT rest rows of every editable person for the month. */
    /** The month as a PDF (text drawn server-side, not the page). */
    public function pdf(Request $request, PlanningSheetPdfService $sheet, PdfService $pdf): Response
    {
        $board = $this->board($request);

        return $pdf->download($sheet->repos($board), 'repos-'.$board['first']->format('Y-m'), inline: true);
    }

    public function save(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer'],
            'persons' => ['required', 'array'],
            'persons.*' => ['integer'],
            'jour' => ['nullable', 'array'],
            'nuit' => ['nullable', 'array'],
        ]);

        $first = now()->startOfMonth()->addMonths((int) $validated['month']);
        $last = $first->copy()->endOfMonth();
        $editableIds = $this->visiblePersonnel($request)
            ->filter(fn ($p) => $this->mayEdit($p))
            ->pluck('P_ID')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($validated, $first, $last, $editableIds): void {
            foreach ($validated['persons'] as $pid) {
                $pid = (int) $pid;
                if (! in_array($pid, $editableIds, true)) {
                    continue;
                }

                $existing = DB::table('indisponibilite')
                    ->where('P_ID', $pid)
                    ->where('TI_CODE', self::TYPE)
                    ->whereBetween('I_DEBUT', [$first->toDateString(), $last->toDateString()]);
                $before = $existing->clone()->get(['I_DEBUT', 'I_TYPE_PERIODE'])
                    ->map(fn ($r) => Carbon::parse($r->I_DEBUT)->toDateString().'|'.(int) $r->I_TYPE_PERIODE)->all();
                $existing->delete();

                $rows = [];
                foreach ($this->cleanDates($validated['jour'][$pid] ?? [], $first, $last) as $date) {
                    $rows[] = $this->restRow($pid, $date, self::PERIOD_DAY);
                }
                foreach ($this->cleanDates($validated['nuit'][$pid] ?? [], $first, $last) as $date) {
                    $rows[] = $this->restRow($pid, $date, self::PERIOD_NIGHT);
                }

                if (! empty($rows)) {
                    DB::table('indisponibilite')->insert($rows);
                    foreach ($rows as $row) {
                        $this->coherence->syncAbsence((object) $row);
                    }
                }

                $after = array_map(fn ($r) => $r['I_DEBUT'].'|'.$r['I_TYPE_PERIODE'], $rows);
                $this->coherence->syncDutyRest($pid, array_values(array_diff($after, $before)), array_values(array_diff($before, $after)));
            }
        });
        Audit::activity('repos.saved', ['month' => $first->format('Y-m'), 'persons' => count($validated['persons'])]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('repos.index', ['month' => (int) $validated['month']])
            ->with('success', __('repos.saved'));
    }

    /**
     * Shared board data: scoped personnel, the day columns and each person's
     * Jour/Nuit rest per day (with the optional suggestion overlay).
     *
     * @return array<string,mixed>
     */
    private function board(Request $request): array
    {
        $month = (int) $request->integer('month', 0);
        $first = now()->startOfMonth()->addMonths($month);
        $last = $first->copy()->endOfMonth();

        $canSee = (bool) auth()->user()->hasPermission(10);
        $team = TeamView::team($request, $canSee);
        $personnel = ($team ? $this->visiblePersonnel($request) : TeamView::self($request))->values();
        $pids = $personnel->pluck('P_ID')->map(fn ($id) => (int) $id)->all();

        // Existing RT rest per person/day.
        $rest = [];
        if (! empty($pids)) {
            foreach (DB::table('indisponibilite')
                ->whereIn('P_ID', $pids)
                ->where('TI_CODE', self::TYPE)
                ->whereBetween('I_DEBUT', [$first->toDateString(), $last->toDateString()])
                ->get(['P_ID', 'I_DEBUT', 'I_TYPE_PERIODE']) as $r) {
                $key = Carbon::parse($r->I_DEBUT)->format('Y-m-d');
                $half = (int) $r->I_TYPE_PERIODE === self::PERIOD_NIGHT ? 'nuit' : 'jour';
                $rest[(int) $r->P_ID][$key][$half] = true;
            }
        }

        $days = $this->buildDays($first, $last);

        $suggesting = $request->boolean('suggest') && $this->suggestions->enabled();

        // Build one row per person: name, editability and per-day cells.
        $rows = $personnel->map(function ($p) use ($rest, $days, $suggesting, $first, $last) {
            $pid = (int) $p->P_ID;
            $editable = $this->mayEdit($p);
            $suggested = ($suggesting && $editable)
                ? $this->suggestions->suggest($pid, $first, $last)
                : [];

            $cells = [];
            foreach ($days as $day) {
                $key = $day['key'];
                $jour = $rest[$pid][$key]['jour'] ?? false;
                $nuit = $rest[$pid][$key]['nuit'] ?? false;
                $sJour = ! $jour && ($suggested[$key]['jour'] ?? false);
                $sNuit = ! $nuit && ($suggested[$key]['nuit'] ?? false);
                $cells[$key] = [
                    'jour' => $jour || $sJour,
                    'nuit' => $nuit || $sNuit,
                    'jourSuggested' => $sJour,
                    'nuitSuggested' => $sNuit,
                ];
            }

            return (object) [
                'P_ID' => $pid,
                'name' => mb_strtoupper($p->P_NOM).' '.$p->P_PRENOM,
                'editable' => $editable,
                'cells' => $cells,
            ];
        });

        return [
            'rows' => $rows,
            'days' => $days,
            'first' => $first,
            'month' => $month,
            'prevMonth' => $month - 1,
            'nextMonth' => $month + 1,
            'canEditAny' => $rows->contains(fn ($r) => $r->editable),
            'sectionId' => $this->scope->sectionFilter($request),
            'canSeeOthers' => $canSee,
            'team' => $team,
            'autoEnabled' => $this->suggestions->enabled(),
            'suggesting' => $suggesting,
        ];
    }

    /** Personnel the viewer may see: section scope with permission 10, else self. */
    private function visiblePersonnel(Request $request): Collection
    {
        $user = auth()->user();

        if (! $user->hasPermission(10)) {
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

    private function mayEdit(object $person): bool
    {
        $user = auth()->user();

        return (int) $person->P_ID === (int) $user->P_ID
            || $user->hasPermissionInSection(10, $person->P_SECTION !== null ? (int) $person->P_SECTION : null);
    }

    /**
     * Calendar cells for the month.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDays(Carbon $first, Carbon $last): array
    {
        $days = [];
        for ($d = $first->copy(); $d->lte($last); $d->addDay()) {
            $days[] = [
                'key' => $d->format('Y-m-d'),
                'day' => (int) $d->day,
                'weekday' => ucfirst($d->locale(app()->getLocale())->isoFormat('dd')),
                'isWeekend' => $d->isWeekend(),
                'isToday' => $d->isToday(),
            ];
        }

        return $days;
    }

    /**
     * @param  array<int, string>  $dates
     * @return array<int, string>
     */
    private function cleanDates(array $dates, Carbon $first, Carbon $last): array
    {
        $out = [];
        foreach ($dates as $d) {
            $date = Carbon::parse($d);
            if ($date->betweenIncluded($first, $last)) {
                $out[$date->toDateString()] = true;
            }
        }

        return array_keys($out);
    }

    /** @return array<string,mixed> */
    private function restRow(int $personId, string $date, int $period): array
    {
        $night = $period === self::PERIOD_NIGHT;

        return [
            'P_ID' => $personId,
            'TI_CODE' => self::TYPE,
            'I_STATUS' => 'VAL',
            'I_DEBUT' => $date,
            'I_FIN' => $date,
            'I_COMMENT' => $night ? __('messages.repos.demi_repos_nuit') : __('messages.repos.demi_repos_jour'),
            'IH_DEBUT' => $night ? '20:00:00' : '08:00:00',
            'IH_FIN' => $night ? '08:00:00' : '12:00:00',
            'I_JOUR_COMPLET' => 2,
            'I_TYPE_PERIODE' => $period,
            'I_ACCEPT' => now(),
            'I_STATUS_BY' => (int) auth()->user()->P_ID,
        ];
    }
}
