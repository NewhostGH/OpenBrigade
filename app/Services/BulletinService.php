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

namespace App\Services;

use App\Support\Typography;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Bulletin de renseignement (#127, legacy pdf_bulletin.php): the operational
 * summary of a section and its sub-sections over a period, as titled tables
 * rendered by PdfService. Operational types are those that record victims
 * (type_evenement.TE_VICTIMES).
 */
class BulletinService
{
    /** An operation is « importante » from this many victims (legacy). */
    public const MANY_VICTIMS = 10;

    public function __construct(private readonly PdfService $pdf) {}

    /**
     * @param  list<int>|null  $sectionIds  null = every section
     * @return list<array{title: string, headers: list<string>, rows: list<list<string|int>>, empty?: string}>
     */
    public function blocks(?array $sectionIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $types = DB::table('type_evenement')->where('TE_VICTIMES', 1)->pluck('TE_CODE')->all();
        $blocks = [];

        // Operational activities by type.
        $byType = $this->events($sectionIds, $from, $to, true)->whereIn('e.TE_CODE', $types)
            ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->groupBy('e.TE_CODE', 'te.TE_LIBELLE')->orderByDesc('nb')
            ->get([DB::raw('COALESCE(te.TE_LIBELLE, e.TE_CODE) as label'), DB::raw('COUNT(DISTINCT e.E_CODE) as nb')]);
        $blocks[] = [
            'title' => __('bulletin.activities'),
            'headers' => [__('bulletin.col_type'), __('bulletin.col_count')],
            'rows' => $byType->map(fn ($r) => [(string) $r->label, (int) $r->nb])->all(),
            'empty' => __('bulletin.no_activity'),
        ];

        // Reinforcement columns: the columns, their reinforcements and the people engaged.
        $columns = $this->events($sectionIds, $from, $to, true)->where('e.E_COLONNE_RENFORT', 1)->distinct()->pluck('e.E_CODE')->all();
        if ($columns !== []) {
            $children = DB::table('evenement')->whereIn('E_PARENT', $columns)->where('E_CANCELED', 0)->pluck('E_CODE')->all();
            $people = DB::table('evenement_participation')->whereIn('E_CODE', [...$columns, ...$children])
                ->where(fn ($q) => $q->where('EP_ABSENT', 0)->orWhereNull('EP_ABSENT'))->distinct()->count('P_ID');
            $blocks[] = [
                'title' => __('bulletin.columns'),
                'headers' => [__('bulletin.col_figure'), __('bulletin.col_count')],
                'rows' => [
                    [__('bulletin.columns_count'), count($columns)],
                    [__('bulletin.columns_reinforcements'), count($children)],
                    [__('bulletin.columns_people'), $people],
                ],
            ];
        }

        // Figures recorded on the activities (Bilan), summed by label.
        $figures = $this->events($sectionIds, $from, $to, false)->whereIn('e.TE_CODE', $types)
            ->join('bilan_evenement as be', 'be.E_CODE', '=', 'e.E_CODE')
            ->join('type_bilan as tb', fn ($j) => $j->on('tb.TE_CODE', '=', 'e.TE_CODE')->on('tb.TB_NUM', '=', 'be.TB_NUM'))
            ->groupBy('tb.TB_LIBELLE')->orderBy('tb.TB_LIBELLE')
            ->get(['tb.TB_LIBELLE as label', DB::raw('SUM(be.BE_VALUE) as total')])
            ->filter(fn ($r) => (int) $r->total > 0);
        $blocks[] = [
            'title' => __('bulletin.statistics'),
            'headers' => [__('bulletin.col_figure'), __('bulletin.col_count')],
            'rows' => $figures->map(fn ($r) => [ucfirst((string) $r->label), (int) $r->total])->values()->all(),
            'empty' => __('bulletin.no_statistics'),
        ];

        // Interventions flagged important in the activity logs.
        $logs = DB::table('evenement_log as el')->join('evenement as e', 'e.E_CODE', '=', 'el.E_CODE')
            ->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')
            ->where('el.EL_IMPORTANT', 1)->where('el.TEL_CODE', 'I')->whereIn('e.TE_CODE', $types)
            ->when($sectionIds !== null, fn ($q) => $q->whereIn('e.S_ID', $sectionIds))
            ->where('el.EL_DEBUT', '<=', $to->endOfDay())
            ->where(fn ($q) => $q->where('el.EL_FIN', '>=', $from->startOfDay())
                ->orWhere(fn ($q) => $q->whereNull('el.EL_FIN')->where('el.EL_DEBUT', '>=', $from->subDay()->startOfDay())))
            ->orderByDesc('el.EL_DEBUT')
            ->get(['el.EL_ID', 'el.EL_DEBUT', 'el.EL_TITLE', 's.S_CODE', 'e.E_LIEU']);
        if ($logs->isNotEmpty()) {
            $victims = DB::table('victime')->whereIn('EL_ID', $logs->pluck('EL_ID'))
                ->groupBy('EL_ID')->get(['EL_ID', DB::raw('MAX(VI_DECEDE) as dead'), DB::raw('MAX(VI_DETRESSE_VITALE) as distress')])->keyBy('EL_ID');
            $blocks[] = [
                'title' => __('bulletin.notable'),
                'headers' => [__('bulletin.col_when'), __('bulletin.col_section'), __('bulletin.col_place'), __('bulletin.col_nature')],
                'rows' => $logs->map(function ($l) use ($victims): array {
                    $v = $victims[$l->EL_ID] ?? null;
                    $prefix = (int) ($v->dead ?? 0) === 1 ? __('bulletin.dead').Typography::dash() : ((int) ($v->distress ?? 0) === 1 ? __('bulletin.distress').Typography::dash() : '');

                    return [CarbonImmutable::parse($l->EL_DEBUT)->format('d/m/Y H:i'), (string) $l->S_CODE, (string) $l->E_LIEU, $prefix.$l->EL_TITLE];
                })->all(),
            ];
        }

        // Operations with many victims.
        $big = $this->events($sectionIds, $from, $to, false)
            ->join('evenement_log as el', 'el.E_CODE', '=', 'e.E_CODE')->join('victime as vi', 'vi.EL_ID', '=', 'el.EL_ID')
            ->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')
            ->groupBy('e.E_CODE', 'e.E_LIBELLE', 's.S_CODE', 'eh.EH_DATE_DEBUT')
            ->havingRaw('COUNT(DISTINCT vi.VI_ID) >= ?', [self::MANY_VICTIMS])->orderByDesc('nb')
            ->get(['e.E_LIBELLE', 's.S_CODE', 'eh.EH_DATE_DEBUT', DB::raw('COUNT(DISTINCT vi.VI_ID) as nb')]);
        if ($big->isNotEmpty()) {
            $blocks[] = [
                'title' => __('bulletin.big', ['n' => self::MANY_VICTIMS]),
                'headers' => [__('bulletin.col_date'), __('bulletin.col_section'), __('bulletin.col_title'), __('bulletin.col_victims')],
                'rows' => $big->map(fn ($r) => [CarbonImmutable::parse($r->EH_DATE_DEBUT)->format('d/m/Y'), (string) $r->S_CODE, (string) $r->E_LIBELLE, (int) $r->nb])->all(),
            ];
        }

        // DPS by size category.
        $dps = $this->events($sectionIds, $from, $to, true)->where('e.TE_CODE', 'DPS')
            ->leftJoin('type_agrement_valeur as tav', 'tav.TAV_ID', '=', 'e.TAV_ID')
            ->groupBy('e.TAV_ID', 'tav.TA_SHORT')->orderBy('e.TAV_ID')
            ->get(['tav.TA_SHORT as label', DB::raw('COUNT(DISTINCT e.E_CODE) as nb')]);
        if ($dps->isNotEmpty()) {
            $blocks[] = [
                'title' => __('bulletin.dps'),
                'headers' => [__('bulletin.col_category'), __('bulletin.col_count')],
                'rows' => $dps->map(fn ($r) => [in_array((string) $r->label, ['', '-'], true) ? __('bulletin.dps_undefined') : (string) $r->label, (int) $r->nb])->all(),
            ];
        }

        return $blocks;
    }

    /** The bulletin as PDF bytes. $printedBy: « imprimé par … » line under the title. */
    public function pdf(?array $sectionIds, string $sectionName, CarbonImmutable $from, CarbonImmutable $to, string $printedBy = ''): string
    {
        $period = $from->isSameDay($to)
            ? __('bulletin.for_day', ['date' => $from->format('d/m/Y')])
            : __('bulletin.for_period', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]);
        $title = trim(__('bulletin.title').' '.$sectionName);

        $ink = '#2b3a67';
        $html = '<h1 style="font-size:15pt;color:'.$ink.'">'.e($title).'</h1>'
            .'<p style="color:#5b6478">'.e($period).($printedBy !== '' ? ' · '.e($printedBy) : '').'</p>';
        foreach ($this->blocks($sectionIds, $from, $to) as $block) {
            $html .= '<h2 style="font-size:11pt;color:'.$ink.'">'.e($block['title']).'</h2>';
            if ($block['rows'] === []) {
                $html .= '<p>'.e($block['empty'] ?? '').'</p>';

                continue;
            }
            $html .= '<table border="1" cellpadding="3" style="border-collapse:collapse;width:100%"><thead><tr>';
            foreach ($block['headers'] as $h) {
                $html .= '<th style="font-weight:bold;color:'.$ink.'">'.e($h).'</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($block['rows'] as $row) {
                $html .= '<tr>'.implode('', array_map(fn ($c) => '<td>'.e((string) $c).'</td>', $row)).'</tr>';
            }
            $html .= '</tbody></table>';
        }

        return $this->pdf->html($html, ['title' => $title]);
    }

    /**
     * Activities not cancelled whose first shift overlaps the period;
     * $main: main activities only (no reinforcement of another one).
     */
    private function events(?array $sectionIds, CarbonImmutable $from, CarbonImmutable $to, bool $main): Builder
    {
        return DB::table('evenement as e')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'e.E_CODE')->where('eh.EH_ID', 1))
            ->where('e.E_CANCELED', 0)
            ->where('eh.EH_DATE_DEBUT', '<=', $to->toDateString())
            ->where('eh.EH_DATE_FIN', '>=', $from->toDateString())
            ->when($sectionIds !== null, fn ($q) => $q->whereIn('e.S_ID', $sectionIds))
            ->when($main, fn ($q) => $q->where(fn ($q) => $q->whereNull('e.E_PARENT')->orWhere('e.E_PARENT', 0)));
    }
}
