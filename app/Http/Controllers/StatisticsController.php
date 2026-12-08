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

use App\Services\AnnualReportPdfService;
use App\Services\AnnualReportService;
use App\Services\PdfService;
use App\Services\PreferenceService;
use App\Services\SectionScopeService;
use App\Services\StatisticsDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    // ── KPI dashboard ─────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        return view('statistics.index', $this->fetchStats($request));
    }

    // ── Bilan annuel: three worksheets (effectifs and means, activities, training) ──

    public function reportOverview(Request $request, AnnualReportService $report): View
    {
        $base = $this->reportBase($request);

        return $this->sheet('overview', $base, $report->effectifs($base['sections'], $base['year']));
    }

    public function reportActivities(Request $request, AnnualReportService $report): View
    {
        $base = $this->reportBase($request);

        return $this->sheet('activities', $base, $report->activites($base['sections'], $base['year']));
    }

    public function reportTraining(Request $request, AnnualReportService $report): View
    {
        $base = $this->reportBase($request);

        return $this->sheet('training', $base, $report->formations($base['sections'], $base['year']));
    }

    /** @param array<string,mixed> $base @param list<array<string,mixed>> $blocks */
    private function sheet(string $tab, array $base, array $blocks): View
    {
        return view('statistics.annual-report.sheet', $base + ['activeTab' => $tab, 'blocks' => $blocks]);
    }

    // ── Shared helpers ────────────────────────────────────────────────────────

    private function reportBase(Request $request): array
    {
        $scope = app(SectionScopeService::class);
        // No `section` parameter: the member's own section. Empty: every section they can see.
        $sectionId = $request->has('section') ? $scope->sectionFilter($request) : (int) auth()->user()->P_SECTION;
        $sections = $scope->resolveScope($sectionId) ?? DB::table('section')->pluck('S_ID')->map(fn ($id) => (int) $id)->all();
        $year = (int) $request->integer('year', now()->year);
        $years = range(now()->year, max(now()->year - 5, 2018));
        $section = $sectionId === null
            ? (object) ['S_CODE' => __('bilan.all_sections'), 'S_DESCRIPTION' => __('bilan.all_sections')]
            : DB::table('section')->where('S_ID', $sectionId)->first(['S_CODE', 'S_DESCRIPTION']);

        return compact('year', 'years', 'sectionId', 'sections', 'section');
    }

    /** The sheet as a real PDF (the same figures as the page). */
    public function reportPdf(Request $request, AnnualReportService $report, AnnualReportPdfService $pdf, string $sheet)
    {
        $base = $this->reportBase($request);
        $blocks = match ($sheet) {
            'activities' => $report->activites($base['sections'], $base['year']),
            'training' => $report->formations($base['sections'], $base['year']),
            default => $report->effectifs($base['sections'], $base['year']),
        };
        $title = __('statistics.annual_report_title').' '.$base['year'].' · '.__('statistics.tab_'.($sheet === 'activities' || $sheet === 'training' ? $sheet : 'overview'));
        $bytes = $pdf->render($title, (string) ($base['section']->S_DESCRIPTION ?? $base['section']->S_CODE ?? '').' · '.now()->format('d/m/Y'), $blocks);

        return app(PdfService::class)->download($bytes, 'bilan-'.$sheet.'-'.$base['year']);
    }

    private function fetchStats(Request $request): array
    {
        $sectionId = (int) auth()->user()->P_SECTION;
        $year = (int) $request->integer('year', now()->year);

        return app(StatisticsDashboardService::class)->forSection($sectionId, $year, app(PreferenceService::class)->activitiesCount((int) auth()->user()->P_ID))
            + ['years' => range(now()->year, max(now()->year - 5, 2018))];
    }
}
