{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{-- Volunteer passport (legacy livret), drawn on the section letterhead by PersonnelExportService::logbook(). --}}
@php
    $c = \App\Services\PdfService::COLOURS;
    $P = fn (string $key) => __('personnel.passport.'.$key);
    $name = trim($nom.' '.$prenom);
    $head = 'background-color:'.$c['ink'].';color:'.$c['white'].';font-weight:bold;';
    $section = function (string $title) use ($c) {
        return '<p style="font-size:11pt;font-weight:bold;color:'.$c['ink'].';border-bottom:0.5px solid '.$c['ink'].';">'.e($title).'</p>';
    };
    // A table: [label, width %, align] columns, rows of cells, optional totals row.
    $table = function (array $cols, iterable $rows, ?array $totals = null) use ($c, $head) {
        $cell = fn ($value, array $col, string $extra = '') => '<td style="width:'.$col[1].'%;text-align:'.($col[2] ?? 'left').';'.$extra.'">'.e((string) ($value ?? '')).'</td>';
        $html = '<table cellpadding="2" style="width:100%;font-size:8pt;"><thead><tr style="'.$head.'">';
        foreach ($cols as $col) {
            $html .= '<th style="width:'.$col[1].'%;text-align:'.($col[2] ?? 'left').';">'.e($col[0]).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        $i = 0;
        foreach ($rows as $row) {
            $html .= '<tr style="'.($i++ % 2 === 1 ? 'background-color:'.$c['band'].';' : '').'">';
            foreach (array_values($row) as $k => $value) {
                $html .= $cell($value, $cols[$k]);
            }
            $html .= '</tr>';
        }
        if ($totals !== null) {
            $html .= '<tr style="font-weight:bold;">';
            foreach ($totals as $k => $value) {
                $html .= $cell($value, $cols[$k], 'border-top:0.5px solid '.$c['rule'].';');
            }
            $html .= '</tr>';
        }

        return $html.'</tbody></table><br>';
    };
    $hours = fn ($a) => (float) $a->EP_DUREE > 0 ? $a->EP_DUREE : $a->EH_DUREE;
@endphp
<p style="font-size:7pt;color:{{ $c['muted'] }};text-align:right;">{{ $P('header') }} {{ $name }} · {{ $P('printed') }} {{ now()->format('d/m/Y') }}</p>
<table cellpadding="6" style="width:100%;"><tr>
    <td style="width:20%;">&nbsp;</td>
    <td style="width:60%;text-align:center;font-size:18pt;font-weight:bold;border:1px solid {{ $c['text'] }};">{{ $P('title') }}</td>
    <td style="width:20%;">&nbsp;</td>
</tr></table>
<br>
<table cellpadding="2" style="width:100%;font-size:10pt;"><tr>
    <td style="width:24%;">
        @if ($photo)
            <img src="data:{{ mime_content_type($photo) ?: 'image/jpeg' }};base64,{{ base64_encode((string) file_get_contents($photo)) }}" width="90">
        @endif
    </td>
    <td style="width:76%;">
        <table cellpadding="2" style="width:100%;">
            <tr><td style="width:40%;font-size:12pt;font-weight:bold;">{{ $P('identity') }}</td>
                <td style="width:60%;font-size:12pt;font-weight:bold;color:{{ $c['ink'] }};">{{ trim($civilite.' '.$name) }}</td></tr>
            @foreach ([
                [$P('birth_date'), $birthdate], [$P('birth_place'), $birthplace], [$P('address'), $address], ['', $zip_city],
                [$P('phone'), $phone], [$P('email'), $email], [$P('department'), $departement], [$P('antenna'), $antenne],
                [$P('joined'), $date_engagement],
            ] as [$label, $value])
                @continue($label === '' && ! $value)
                <tr><td style="width:40%;">{{ $label }}</td><td style="width:60%;">{{ $value }}</td></tr>
            @endforeach
        </table>
    </td>
</tr></table>
<br>
@if (count($medals))
    {!! $section($P('decorations')) !!}
    {!! $table([[$P('medal'), 38], [$P('date'), 15, 'center'], [$P('clasp'), 25, 'center'], [$P('awarded_to'), 22, 'center']],
        collect($medals)->map(fn ($m) => [$m->TA_DESCRIPTION, $m->A_DEBUT, $m->A_COMMENT, $m->S_DESCRIPTION])) !!}
@endif
@if (count($indiv_medals))
    {!! $section($P('medals')) !!}
    {!! $table([[$P('medal'), 70], [$P('presented'), 30, 'center']], collect($indiv_medals)->map(fn ($m) => [$m->DESCRIPTION, $name])) !!}
@endif
@if (count($diplomes))
    {!! $section($P('diplomas')) !!}
    {!! $table([[$P('code'), 10], [$P('qualification'), 28], [$P('date'), 12, 'center'], [$P('diploma_no'), 17, 'center'], [$P('issued_by'), 21], [$P('place'), 12]],
        collect($diplomes)->map(fn ($d) => [$d->TYPE, $d->DESCRIPTION, $d->PF_DATE, $d->PF_DIPLOME, $d->PF_RESPONSABLE, $d->PF_LIEU])) !!}
@endif
@if (count($qualifications))
    {!! $section($P('skills').' '.now()->format('d/m/Y')) !!}
    {!! $table([[$P('category'), 28], [$P('type'), 15, 'center'], [$P('description'), 42], [$P('expiry'), 15, 'center']],
        collect($qualifications)->map(fn ($q) => [$q->EQ_NOM, $q->TYPE, $q->DESCRIPTION, $q->Q_EXPIRATION ?: $P('unlimited')])) !!}
@endif
@if (count($formations))
    {!! $section($P('trainings')) !!}
    {!! $table([[$P('date'), 11], [$P('type'), 17], [$P('for'), 10], [$P('description'), 28], [$P('place'), 18], [$P('hours'), 8, 'right'], [$P('role'), 8]],
        collect($formations)->map(fn ($a) => [$a->datedeb, $a->TE_LIBELLE, $a->TF_CODE, $a->E_LIBELLE, $a->E_LIEU, $hours($a), $a->TP_LIBELLE])) !!}
@endif
@foreach (['rescues' => $secours, 'operations' => $operations] as $key => $activities)
    @if (count($activities))
        {!! $section($P($key)) !!}
        {!! $table([[$P('date'), 11], [$P('activity'), 18], [$P('description'), 32], [$P('place'), 23], [$P('hours'), 8, 'right'], [$P('role'), 8]],
            collect($activities)->map(fn ($a) => [$a->datedeb, $a->TE_LIBELLE, $a->E_LIBELLE, $a->E_LIEU, $hours($a), $a->TP_LIBELLE])) !!}
    @endif
@endforeach
@if (count($summary_5y['categories']))
    @php
        $years = range((int) date('Y') - 4, (int) date('Y'));
        $cellHours = fn ($code, $y) => (float) ($summary_5y['data'][$code][$y] ?? 0);
    @endphp
    {!! $section($P('five_years')) !!}
    {!! $table(
        array_merge([[$P('activity'), 45]], array_map(fn ($y) => [(string) $y, 11, 'right'], $years)),
        collect($summary_5y['categories'])->map(fn ($cat) => array_merge([$cat['label']], array_map(fn ($y) => $cellHours($cat['code'], $y), $years))),
        array_merge([$P('total')], array_map(fn ($y) => collect($summary_5y['categories'])->sum(fn ($cat) => $cellHours($cat['code'], $y)).' h', $years)),
    ) !!}
@endif
