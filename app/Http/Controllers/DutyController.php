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
use App\Services\DutyBoardService;
use App\Services\ListSearch\Lists\OnCallList;
use App\Services\OnCallService;
use App\Services\PdfService;
use App\Services\PrintPdfService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DutyController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(
        private readonly SectionScopeService $sectionScope,
        private readonly DutyBoardService $boards,
        private readonly OnCallService $onCallService,
    ) {}

    /**
     * Garde du jour: today's crew boards (vehicle seats, astreinte band) for
     * the sections in view, as one dossier page without the board tabs.
     */
    public function today(Request $request): View
    {
        return $this->dayBoard($request, CarbonImmutable::today(), true);
    }

    /** Tableau de garde ▸ Journée: the same boards for any date (?date=). */
    public function day(Request $request): View
    {
        $date = rescue(fn () => CarbonImmutable::parse((string) $request->query('date', 'today'))->startOfDay(), CarbonImmutable::today(), false);

        return $this->dayBoard($request, $date, false);
    }

    private function dayBoard(Request $request, CarbonImmutable $date, bool $today): View
    {
        $boards = $this->boards->day($date, $request->user(), $this->rosterSections($request));
        // The shift running now opens first (night after 20:00, before 08:00 the previous night's).
        $now = CarbonImmutable::now();
        $open = collect($boards)->search(fn ($b) => $now->between($b['start'], $b['end']));

        return view('duty.day', [
            'date' => $date,
            'today' => $today,
            'boards' => $boards,
            'open' => $open === false ? 0 : $open,
            'roles' => $this->onCallService->roles(),
            'absent' => $this->absentees($date, $this->rosterSections($request)),
        ]);
    }

    /**
     * Tableau de garde ▸ Semaine: a whiteboard of the seven days, one column
     * per shift, the members on each (no seats) and the astreintes; members
     * come from the tray beside it.
     */
    public function index(Request $request): View
    {
        $weekOffset = (int) $request->integer('week', 0);
        $monday = CarbonImmutable::now()->startOfWeek()->addWeeks($weekOffset);

        return view('duty.index', [
            'monday' => $monday,
            'weekOffset' => $weekOffset,
            'board' => $this->boards->week($monday, $request->user(), $this->rosterSections($request)),
        ] + $this->trayData($request));
    }

    /**
     * Members for the whiteboard tray, the astreinte roles and the section a
     * new astreinte goes to (the section filter, else the member's own).
     *
     * @return array{tray: Collection<int, \stdClass>, roles: Collection<int|string, string>, onCallSection: int, canOnCall: bool}
     */
    private function trayData(Request $request): array
    {
        $filter = $this->sectionScope->sectionFilter($request);
        $section = $filter !== null && $filter > 0 ? $filter : (int) $request->user()->P_SECTION;

        return [
            'tray' => $this->onCallService->people(),
            'roles' => $this->onCallService->roles(),
            'onCallSection' => $section,
            'canOnCall' => $request->user()->hasPermissionInSection(26, $section),
        ];
    }

    /**
     * Members of the sections away on $date (validated or pending absence).
     *
     * @param  list<int>|null  $sections
     * @return list<array{id: int, name: string, reason: string}>
     */
    private function absentees(CarbonImmutable $date, ?array $sections): array
    {
        return DB::table('indisponibilite as i')->join('pompier as p', 'p.P_ID', '=', 'i.P_ID')
            ->leftJoin('type_indisponibilite as t', 't.TI_CODE', '=', 'i.TI_CODE')
            ->whereDate('i.I_DEBUT', '<=', $date->toDateString())->whereDate('i.I_FIN', '>=', $date->toDateString())
            ->whereIn('i.I_STATUS', ['VAL', 'ATT'])
            ->when($sections !== null, fn ($q) => $q->whereIn('p.P_SECTION', $sections))
            ->orderBy('p.P_NOM')->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 't.TI_LIBELLE'])
            ->unique('P_ID')
            ->map(fn ($r) => ['id' => (int) $r->P_ID, 'name' => mb_strtoupper((string) $r->P_NOM).' '.$r->P_PRENOM, 'reason' => (string) ($r->TI_LIBELLE ?? '')])
            ->values()->all();
    }

    /**
     * Sections whose rosters the duty pages show: the requested section filter
     * (with subsections), or every section the member can see.
     *
     * @return list<int>|null
     */
    private function rosterSections(Request $request): ?array
    {
        $filter = $this->sectionScope->sectionFilter($request);
        if ($filter !== null && $filter > 0) {
            return $this->sectionScope->descendantIds($filter);
        }

        return $this->sectionScope->visibleSectionIds();
    }

    /**
     * Astreintes management list: admin view for managing on-call slots.
     */
    public function onCall(Request $request, OnCallList $list): View
    {
        $this->formModal($request, edit: [fn (string $id) => app(OnCallController::class)->edit($request, (int) $id), ['permission:26']]);
        [$month, $year, $first] = $this->onCallPeriod($request);

        $slots = $this->listSearch($this->buildOnCallQuery($request), $list, $request, fn ($q) => $q->orderBy('a.AS_DEBUT'))
            ->paginate($this->perPage($request))->withQueryString();

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextYear = $month === 12 ? $year + 1 : $year;

        $board = $this->boards->month(CarbonImmutable::create($year, $month, 1), $request->user(), $this->rosterSections($request));

        return view('duty.on-call', compact(
            'slots', 'month', 'year', 'first', 'board',
            'prevMonth', 'prevYear', 'nextMonth', 'nextYear'
        ) + ['columns' => $this->shownColumns($list, $this->onCallColumns()), 'searchList' => $list, 'perPage' => $this->perPage($request)] + $this->trayData($request));
    }

    /**
     * Print-optimised on-call roster for the month (guard export → PDF via the
     * browser print dialog). Shares the section-scoped query with the list and
     * the XLS/CSV exports, but returns the full month unpaginated.
     */
    public function printOnCall(Request $request, PrintPdfService $print, PdfService $pdf): Response
    {
        [$month, $year, $first] = $this->onCallPeriod($request);

        $slots = $this->buildOnCallQuery($request)->orderBy('a.AS_DEBUT')->get();

        return $pdf->download($print->onCall($slots, $first), 'astreintes-'.$first->format('Y-m'), inline: true);
    }

    /**
     * Resolve and normalise the requested on-call month/year (wrapping at the
     * year boundary), returning [month, year, firstDayOfMonth].
     *
     * @return array{0:int,1:int,2:Carbon}
     */
    private function onCallPeriod(Request $request): array
    {
        $month = (int) $request->integer('month', now()->month);
        $year = (int) $request->integer('year', now()->year);

        if ($month < 1) {
            $month = 12;
            $year--;
        }
        if ($month > 12) {
            $month = 1;
            $year++;
        }

        return [$month, $year, Carbon::create($year, $month, 1)->startOfDay()];
    }

    /**
     * Section-scoped on-call (astreinte) slots for the requested month, shared
     * by the list and the exports. Pagination is applied by the caller.
     */
    private function buildOnCallQuery(Request $request): Builder
    {
        $filtSect = $this->sectionScope->sectionFilter($request);
        [, , $first] = $this->onCallPeriod($request);
        $last = $first->copy()->endOfMonth();

        $query = DB::table('astreinte as a')
            ->join('pompier as p', 'a.P_ID', '=', 'p.P_ID')
            ->leftJoin('ob_group as og', fn ($j) => $j->on('og.id', '=', 'a.GP_ID')->where('og.kind', 'role'))
            ->leftJoin('groupe as g', 'a.GP_ID', '=', 'g.GP_ID');

        $this->sectionScope->apply($query, 'a.S_ID', $filtSect);

        return $query->whereBetween('a.AS_DEBUT', [$first->toDateTimeString(), $last->toDateTimeString()])
            ->select(
                'a.AS_ID', 'a.AS_DEBUT', 'a.AS_FIN',
                'p.P_ID', 'p.P_NOM', 'p.P_PRENOM',
                'a.GP_ID', DB::raw('COALESCE(og.name, g.GP_DESCRIPTION) as GP_DESCRIPTION')
            );
    }

    /**
     * Stream the month's on-call roster as an XLSX download (guard export).
     */
    public function exportOnCallXls(Request $request, OnCallList $list)
    {
        return $this->exportOnCall($request, $list, 'xlsx');
    }

    /**
     * Stream the month's on-call roster as a CSV download.
     */
    public function exportOnCallCsv(Request $request, OnCallList $list)
    {
        return $this->exportOnCall($request, $list, 'csv');
    }

    /** The month's on-call roster as a PDF. */
    public function exportOnCallPdf(Request $request, OnCallList $list)
    {
        return $this->exportOnCall($request, $list, 'pdf');
    }

    private function exportOnCall(Request $request, OnCallList $list, string $format)
    {
        [$month, $year] = $this->onCallPeriod($request);

        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->onCallColumns());
        $items = $this->listSearch($this->buildOnCallQuery($request), $list, $request, fn ($q) => $q->orderBy('a.AS_DEBUT'))->get();
        $filename = 'Astreintes_'.sprintf('%04d-%02d', $year, $month);

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, 'Astreintes'),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Astreintes', 'freezeHeader' => true]),
        };
    }

    private function onCallColumns(): array
    {
        $name = fn ($s) => $s->P_PRENOM.' '.mb_strtoupper((string) $s->P_NOM);

        return [
            ['key' => 'debut', 'sortField' => 'debut', 'label' => __('duty.on_call_col_start'), 'type' => 'text',
                'value' => fn ($s) => Carbon::parse($s->AS_DEBUT)->locale(app()->getLocale())->isoFormat('ddd D MMM, HH:mm'),
                'exportValue' => fn ($s) => Carbon::parse($s->AS_DEBUT)->format('d/m/Y H:i')],
            ['key' => 'fin', 'sortField' => 'fin', 'label' => __('duty.on_call_col_end'), 'type' => 'text',
                'value' => fn ($s) => Carbon::parse($s->AS_FIN)->locale(app()->getLocale())->isoFormat('ddd D MMM, HH:mm'),
                'exportValue' => fn ($s) => Carbon::parse($s->AS_FIN)->format('d/m/Y H:i')],
            ['key' => 'personnel', 'sortField' => 'personnel', 'label' => __('duty.on_call_col_member'), 'type' => 'text',
                'value' => $name, 'exportValue' => $name],
            ['key' => 'role', 'sortField' => 'role', 'label' => __('duty.on_call_col_role'), 'type' => 'text',
                'value' => fn ($s) => $s->GP_DESCRIPTION ?? __('common.empty_value'), 'exportValue' => fn ($s) => $s->GP_DESCRIPTION ?? ''],
        ];
    }
}
