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

use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * The printable documents (timesheet, calendar, monthly on-call report, event report) as real
 * PDFs drawn server-side by PdfService: selectable text, never a capture of the page.
 */
class PrintPdfService
{
    private const INK = '#2b3a67';

    public function __construct(private readonly PdfService $pdf) {}

    /**
     * @param  array<string,mixed>  $board  TimesheetController::board()
     */
    public function timesheet(array $board): string
    {
        $dash = __('common.empty_value');
        $rows = [];
        foreach ($board['days'] as $d) {
            $rows[] = [
                $d['label'],
                $d['debut1'] ?: $dash, $d['fin1'] ?: $dash, $d['debut2'] ?: $dash, $d['fin2'] ?: $dash,
                $d['overtime'] === '0:00' ? $dash : $d['overtime'],
                $d['total'],
                (string) ($d['absence'] ?? ''),
                (string) $d['comment'],
            ];
        }
        $person = $board['person'];
        $week = Typography::range(ucfirst($board['first']->locale(app()->getLocale())->isoFormat('D MMM')), ucfirst($board['end']->locale(app()->getLocale())->isoFormat('D MMM YYYY')));

        return $this->pdf->table(
            __('timesheet.print_heading').' · '.mb_strtoupper($person->P_NOM).' '.$person->P_PRENOM,
            [
                __('timesheet.col_day'),
                __('timesheet.pdf_morning').' '.mb_strtolower(__('timesheet.col_start')), __('timesheet.pdf_morning').' '.mb_strtolower(__('timesheet.col_end')),
                __('timesheet.pdf_afternoon').' '.mb_strtolower(__('timesheet.col_start')), __('timesheet.pdf_afternoon').' '.mb_strtolower(__('timesheet.col_end')),
                __('timesheet.pdf_overtime'), __('timesheet.col_total'), __('timesheet.col_absence'), __('timesheet.col_comment'),
            ],
            $rows,
            [__('timesheet.week_total'), '', '', '', '', '', $board['weekTotal'], '', ''],
            [
                'lead_mm' => 36,
                'subtitle' => $week.' · '.$board['statusLabel'].' · '.__('timesheet.month_total').' '.$board['monthTotal'].' · '.__('timesheet.year_total').' '.$board['yearTotal'].' · '.__('timesheet.pdf_legend'),
                'landscape' => true,
                'align' => ['l', 'c', 'c', 'c', 'c', 'c', 'c', 'l', 'l'],
            ],
        );
    }

    /**
     * @param  Collection<int, mixed>  $people  arrays of name, events, absences
     */
    public function calendar(Collection $people, Carbon $first): string
    {
        $dash = __('common.empty_value');
        $title = __('planning.print_heading').' · '.ucfirst($first->locale(app()->getLocale())->isoFormat('MMMM YYYY'));
        $html = $this->head($title);

        foreach ($people as $person) {
            $html .= '<h2 style="font-size:12pt;color:'.self::INK.'">'.e($person['name']).'</h2>';

            $html .= $this->heading(__('planning.print_section_events').' ('.$person['events']->count().')');
            if ($person['events']->isEmpty()) {
                $html .= '<p>'.e(__('planning.print_events_empty')).'</p>';
            } else {
                $html .= $this->htmlTable(
                    [__('planning.print_col_date'), __('planning.print_col_time'), __('planning.print_col_activity'), __('planning.print_col_type'), __('planning.print_col_status')],
                    $person['events']->map(fn ($e) => [
                        Carbon::parse($e->event_date)->locale(app()->getLocale())->isoFormat('ddd D MMM'),
                        $e->event_time && $e->event_time !== '00:00' ? $e->event_time : $dash,
                        $e->E_LIBELLE ?: $e->E_CODE,
                        $e->TE_LIBELLE ?? $dash,
                        $e->E_CLOSED ? __('planning.status_closed') : __('planning.status_open'),
                    ])->all(),
                );
            }

            $html .= $this->heading(__('planning.print_section_absences').' ('.$person['absences']->count().')');
            if ($person['absences']->isEmpty()) {
                $html .= '<p>'.e(__('planning.print_absences_empty')).'</p>';
            } else {
                $html .= $this->htmlTable(
                    [__('planning.print_col_period'), __('planning.print_col_type'), __('planning.print_col_status'), __('planning.print_col_comment')],
                    $person['absences']->map(function ($a) use ($dash): array {
                        $period = Carbon::parse($a->I_DEBUT)->locale(app()->getLocale())->isoFormat('D MMM');
                        if ($a->I_FIN && $a->I_FIN !== $a->I_DEBUT) {
                            $period .= ' → '.Carbon::parse($a->I_FIN)->locale(app()->getLocale())->isoFormat('D MMM');
                        }

                        return [$period, $a->TI_LIBELLE ?: __('planning.absence_default'), $a->I_ACCEPT ? __('planning.status_accepted') : __('planning.pending'), $a->I_COMMENT ?: $dash];
                    })->all(),
                );
            }
        }

        return $this->pdf->html($html, ['title' => $title]);
    }

    /**
     * @param  Collection<int, mixed>  $slots  monthly on-call (permanence) slots
     */
    public function onCall(Collection $slots, Carbon $first): string
    {
        $dash = __('common.empty_value');
        $title = __('duty.print_heading').' · '.ucfirst($first->locale(app()->getLocale())->isoFormat('MMMM YYYY'));

        return $this->pdf->table(
            $title,
            [__('duty.print_col_debut'), __('duty.print_col_fin'), __('duty.print_col_personnel'), __('duty.print_col_role')],
            $slots->map(fn ($s) => [
                Carbon::parse($s->AS_DEBUT)->locale(app()->getLocale())->isoFormat('ddd D MMM, HH:mm'),
                Carbon::parse($s->AS_FIN)->locale(app()->getLocale())->isoFormat('ddd D MMM, HH:mm'),
                $s->P_PRENOM.' '.mb_strtoupper($s->P_NOM),
                $s->GP_DESCRIPTION ?: $dash,
            ])->all(),
            null,
            ['subtitle' => __('duty.print_count', ['count' => $slots->count()])],
        );
    }

    /**
     * @param  object  $event  Event model with type, chef and horaires loaded
     * @param  array<string,int>  $figures
     * @param  list<string>  $hide  sections left out: responsable, figures, vehicules, materiels, log
     */
    public function eventReport(object $event, Collection $vehicules, Collection $materiels, Collection $eventLog, array $figures, array $hide = []): string
    {
        $dash = __('common.empty_value');
        $type = $event->type;
        $name = $event->E_LIBELLE ?? $event->E_CODE;
        $show = fn (string $section): bool => ! in_array($section, $hide, true);

        $html = $this->head($name);
        $html .= '<p>'.e(($type->TE_LIBELLE ?? $event->TE_CODE).($event->E_LIEU ? ' · '.$event->E_LIEU : '')).'</p>';
        foreach ($event->horaires->sortBy('EH_DATE_DEBUT') as $h) {
            $line = Carbon::parse($h->EH_DATE_DEBUT)->locale(app()->getLocale())->isoFormat('ddd D MMM YYYY');
            if ($h->EH_DATE_FIN && $h->EH_DATE_FIN->toDateString() !== $h->EH_DATE_DEBUT->toDateString()) {
                $line .= ' → '.Carbon::parse($h->EH_DATE_FIN)->locale(app()->getLocale())->isoFormat('D MMM');
            }
            $html .= '<p>'.e($line).'</p>';
        }

        if ($show('responsable')) {
            $html .= $this->heading(__('event.report_section_responsable'));
            $html .= '<p>'.($event->chef
                ? '<b>'.e($event->chef->P_PRENOM.' '.mb_strtoupper($event->chef->P_NOM)).'</b>'.($event->E_TEL ? ' · '.e($event->E_TEL) : '')
                : e(__('event.report_no_responsable'))).'</p>';
        }

        if ($show('figures')) {
            $html .= $this->heading(__('event.report_section_figures'));
            $labels = [
                'participants' => __('event.report_fig_participants'), 'vehicules' => __('event.report_fig_vehicules'),
                'materiels' => __('event.report_fig_materiels'), 'messages' => __('event.report_fig_messages'),
                'interventions' => __('event.report_fig_interventions'),
            ];
            $html .= $this->htmlTable(array_values($labels), [array_map(fn ($k) => (string) $figures[$k], array_keys($labels))]);
        }

        if ($show('vehicules') && (($type->TE_VEHICULES ?? true) || $vehicules->isNotEmpty())) {
            $html .= $this->heading(__('event.report_section_vehicules'));
            $html .= $vehicules->isEmpty()
                ? '<p>'.e(__('event.vehicules_empty')).'</p>'
                : $this->htmlTable([__('event.th_indicatif'), __('event.th_immat'), __('event.th_km')], $vehicules->map(fn ($v) => [$v->V_INDICATIF ?: $dash, $v->V_IMMATRICULATION ?: $dash, (string) ($v->EV_KM ?? $dash)])->all());
        }

        if ($show('materiels') && (($type->TE_MATERIEL ?? true) || $materiels->isNotEmpty())) {
            $html .= $this->heading(__('event.report_section_materiels'));
            $html .= $materiels->isEmpty()
                ? '<p>'.e(__('event.materiels_empty')).'</p>'
                : $this->htmlTable([__('event.th_designation'), __('event.th_reference'), __('event.th_qty')], $materiels->map(fn ($m) => [$m->MA_MODELE, $m->MA_NUMERO_SERIE ?: $dash, (string) $m->EM_NB])->all());
        }

        if ($show('log')) {
            $html .= $this->heading(__('event.report_section_log').' ('.$eventLog->count().')');
            $html .= $eventLog->isEmpty()
                ? '<p>'.e(__('event.report_log_empty')).'</p>'
                : $this->htmlTable(
                    [__('event.report_log_date'), __('event.report_log_title')],
                    $eventLog->map(fn ($l) => [
                        ($l->TEL_CODE === 'I' ? __('event.report_log_intervention') : __('event.report_log_message')).' '.($l->EL_DEBUT ? Carbon::parse($l->EL_DEBUT)->format('d/m/Y H:i') : $dash),
                        trim(($l->EL_TITLE ?: ($l->TEL_DESCRIPTION ?? '')).($l->EL_COMMENTAIRE ? "\n".$l->EL_COMMENTAIRE : '')),
                    ])->all(),
                );
        }

        return $this->pdf->html($html, ['title' => $name.' · '.__('event.report_heading')]);
    }

    private function head(string $title): string
    {
        return '<h1 style="font-size:15pt;color:'.self::INK.'">'.e($title).'</h1>';
    }

    private function heading(string $text): string
    {
        return '<h3 style="font-size:10pt;color:'.self::INK.'">'.e($text).'</h3>';
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<scalar|null>>  $rows
     */
    private function htmlTable(array $headers, array $rows): string
    {
        $html = '<table border="1" cellpadding="3" style="border-collapse:collapse;width:100%"><thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th style="font-weight:bold;color:'.self::INK.'">'.e($h).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>'.implode('', array_map(fn ($c) => '<td>'.nl2br(e((string) $c)).'</td>', $row)).'</tr>';
        }

        return $html.'</tbody></table>';
    }
}
