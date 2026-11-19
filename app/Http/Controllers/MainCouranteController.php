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

use App\Services\MainCouranteService;
use App\Services\SectionScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Opérations ▸ Main courante: the log of the day of one section (UI plan item
 * 3). The page shows the day chosen (?date=) for the section of the context
 * pill (else the member's own); the first entry opens the day's MC activity.
 * Writing and closing need permission 15 in that section. « Toutes les
 * journées » lists the day logs that hold entries.
 */
class MainCouranteController extends Controller
{
    public function __construct(
        private readonly MainCouranteService $logs,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request): View
    {
        $date = $this->date($request);
        $section = $this->section($request);
        $day = $this->logs->day($section, $date);
        $entries = $day ? $this->logs->entries((int) $day->E_CODE) : [];

        return view('main-courante.index', [
            'date' => $date,
            'section' => DB::table('section')->where('S_ID', $section)->first(['S_ID', 'S_CODE', 'S_DESCRIPTION']),
            'day' => $day,
            'entries' => $entries,
            'counts' => $this->logs->counts($entries),
            'activities' => $this->logs->activities($section, $date),
            'canWrite' => $request->user()->hasPermissionInSection(15, $section) && ! ($day && (int) $day->E_CLOSED === 1),
            'canClose' => $day !== null && $request->user()->hasPermissionInSection(15, $section),
        ]);
    }

    public function history(Request $request): View
    {
        $query = DB::table('evenement as e')->join('section as s', 's.S_ID', '=', 'e.S_ID')
            ->leftJoinSub(DB::table('evenement_horaire')->groupBy('E_CODE')->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as d1')), 'h', 'h.E_CODE', '=', 'e.E_CODE')
            ->joinSub(DB::table('evenement_log')->groupBy('E_CODE')->select('E_CODE', DB::raw("SUM(CASE WHEN TEL_CODE = 'I' THEN 1 ELSE 0 END) as interventions"), DB::raw('COUNT(*) as entries')), 'l', 'l.E_CODE', '=', 'e.E_CODE')
            ->where('e.TE_CODE', 'MC')->where('e.E_CANCELED', 0);
        $this->scope->apply($query, 'e.S_ID', $this->scope->sectionFilter($request));
        $logs = $query->orderByDesc('h.d1')->orderByDesc('e.E_CODE')
            ->paginate(30, ['e.E_CODE', 'e.S_ID', 'e.E_LIBELLE', 'e.E_CLOSED', 's.S_CODE', 'h.d1', 'l.interventions', 'l.entries'])->withQueryString();

        return view('main-courante.history', ['logs' => $logs]);
    }

    public function store(Request $request): RedirectResponse
    {
        $date = $this->date($request);
        $section = $this->section($request);
        abort_unless($request->user()->hasPermissionInSection(15, $section), 403);
        $day = $this->logs->day($section, $date);
        abort_if($day !== null && (int) $day->E_CLOSED === 1, 403);

        $data = $request->validate([
            'TEL_CODE' => ['required', 'string', 'exists:type_evenement_log,TEL_CODE'],
            'time' => ['required', 'date_format:H:i'],
            'EL_TITLE' => ['required', 'string', 'max:50'],
            'EL_COMMENTAIRE' => ['nullable', 'string', 'max:3000'],
            'EL_IMPORTANT' => ['nullable', 'boolean'],
            'link' => ['nullable', 'integer', Rule::in(array_column($this->logs->activities($section, $date), 'code'))],
        ]);
        $this->logs->write($section, $date, [
            'TEL_CODE' => $data['TEL_CODE'], 'time' => $data['time'], 'EL_TITLE' => $data['EL_TITLE'],
            'EL_COMMENTAIRE' => $data['EL_COMMENTAIRE'] ?? null, 'EL_IMPORTANT' => (bool) ($data['EL_IMPORTANT'] ?? false),
            'link' => isset($data['link']) ? (int) $data['link'] : null,
        ], $request->user());

        return redirect()->route('logbook.index', $this->params($request, $date, $section))->with('success', __('main_courante.written'));
    }

    public function close(Request $request): RedirectResponse
    {
        $date = $this->date($request);
        $section = $this->section($request);
        abort_unless($request->user()->hasPermissionInSection(15, $section), 403);
        $day = $this->logs->day($section, $date);
        abort_if($day === null, 404);
        $closed = $request->boolean('closed', true);
        $this->logs->close((int) $day->E_CODE, $closed);

        return redirect()->route('logbook.index', $this->params($request, $date, $section))
            ->with('success', __($closed ? 'main_courante.day_closed' : 'main_courante.day_reopened'));
    }

    private function date(Request $request): CarbonImmutable
    {
        return rescue(fn () => CarbonImmutable::parse((string) $request->input('date', 'today'))->startOfDay(), CarbonImmutable::today(), false);
    }

    /** The section of the context pill, else the member's own; it must be visible. */
    private function section(Request $request): int
    {
        $asked = (int) $request->input('section', 0);
        $filter = $this->scope->sectionFilter($request);
        $section = $asked > 0 ? $asked : ($filter !== null && $filter > 0 ? $filter : (int) $request->user()->P_SECTION);
        $visible = $this->scope->visibleSectionIds();
        abort_unless($visible === null || in_array($section, $visible, true), 403);

        return $section;
    }

    /** @return array<string, string|int> */
    private function params(Request $request, CarbonImmutable $date, int $section): array
    {
        return ['date' => $date->toDateString()] + ($request->filled('section') ? ['section' => $section] : []);
    }
}
