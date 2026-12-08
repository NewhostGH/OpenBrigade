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

namespace App\Services;

/**
 * The bilan annuel worksheets as a real PDF (selectable text, drawn by PdfService): headings,
 * key figures, charts as bars of block characters with their values, and ruled tables.
 */
class AnnualReportPdfService
{
    private const INK = '#2b3a67';

    private const BAR = 28;

    public function __construct(private readonly PdfService $pdf) {}

    /** @param list<array<string,mixed>> $blocks */
    public function render(string $title, string $subtitle, array $blocks): string
    {
        $html = '<h1 style="color:'.self::INK.'">'.e($title).'</h1><p style="color:#555555">'.e($subtitle).'</p>';
        $fig = 0;
        foreach ($blocks as $b) {
            $html .= match ($b['kind']) {
                'heading' => '<h2 style="color:'.self::INK.'">'.e($b['n']).' — '.e(mb_strtoupper($b['title'])).'</h2>',
                'kpis' => $this->kpis($b['items']),
                'chart' => $this->chart($b, ++$fig),
                'table' => $this->table($b),
                default => '',
            };
        }

        return $this->pdf->html($html, ['title' => $title, 'font_size' => 9]);
    }

    /** @param list<array{label:string,value:string,sub:string}> $items */
    private function kpis(array $items): string
    {
        $html = '<table border="1" cellpadding="3">';
        foreach (array_chunk($items, 4) as $row) {
            $html .= '<tr>';
            foreach ($row as $k) {
                $html .= '<td><span style="color:'.self::INK.';font-size:7pt">'.e(mb_strtoupper($k['label'])).'</span><br><b style="font-size:13pt">'.e($k['value']).'</b><br><span style="color:#666666;font-size:7pt">'.e($k['sub']).'</span></td>';
            }
            $html .= str_repeat('<td></td>', 4 - count($row)).'</tr>';
        }

        return $html.'</table><br>';
    }

    /** @param array<string,mixed> $b */
    private function chart(array $b, int $n): string
    {
        $caption = '<p><b>'.e(__('statistics.sheet_fig', ['n' => $n])).'</b> · '.e($b['title']).'</p>';
        $series = $b['series'];
        if (array_sum(array_map(fn ($s) => array_sum($s['data']), $series)) <= 0) {
            return $caption.'<p><i>'.e(__('statistics.sheet_no_data')).'</i></p>';
        }
        if (count($series) > 1) {
            $rows = [];
            foreach ($b['labels'] as $i => $label) {
                $rows[] = [$label, ...array_map(fn ($s) => $s['data'][$i] ?? 0, $series)];
            }

            return $caption.$this->table(['title' => '', 'head' => ['', ...array_column($series, 'name')], 'rows' => $rows, 'num' => range(1, count($series))]);
        }
        $max = max(1, ...array_map(fn ($s) => max(array_map('abs', $s['data']) ?: [0]), $series));
        $html = '<table cellpadding="2">';
        foreach ($b['labels'] as $i => $label) {
            foreach ($series as $s) {
                $v = (float) ($s['data'][$i] ?? 0);
                $bar = str_repeat('█', (int) round(abs($v) * self::BAR / $max));
                $html .= '<tr><td width="30%">'.e($label).'</td>'
                    .'<td width="58%"><span style="color:'.self::INK.'">'.$bar.'</span></td>'
                    .'<td width="12%" align="right">'.e(rtrim(rtrim(number_format($v, 1, ',', ' '), '0'), ',')).'</td></tr>';
            }
        }

        return $caption.$html.'</table>'.($b['note'] !== '' ? '<p style="color:#666666"><i>'.e($b['note']).'</i></p>' : '').'<br>';
    }

    /** @param array<string,mixed> $b */
    private function table(array $b): string
    {
        $num = $b['num'] ?? [];
        $cell = fn (int $i, mixed $v, string $tag = 'td') => '<'.$tag.(in_array($i, $num, true) ? ' align="right"' : '').'>'.e((string) $v).'</'.$tag.'>';
        $html = ($b['title'] !== '' ? '<p><b style="color:'.self::INK.'">'.e(mb_strtoupper($b['title'])).'</b></p>' : '').'<table border="1" cellpadding="2"><tr bgcolor="#e9edf7">';
        foreach ($b['head'] as $i => $h) {
            $html .= '<th'.(in_array($i, $num, true) ? ' align="right"' : '').'><b>'.e($h).'</b></th>';
        }
        $html .= '</tr>';
        foreach ($b['rows'] as $row) {
            $html .= '<tr>'.implode('', array_map(fn ($v, $i) => $cell($i, $v), $row, array_keys($row))).'</tr>';
        }
        if (! empty($b['total'])) {
            $html .= '<tr bgcolor="#f1f1f1">'.implode('', array_map(fn ($v, $i) => '<td'.(in_array($i, $num, true) ? ' align="right"' : '').'><b>'.e((string) $v).'</b></td>', $b['total'], array_keys($b['total']))).'</tr>';
        }

        return $html.'</table><br>';
    }
}
