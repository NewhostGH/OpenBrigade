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
{{-- Quote, invoice, reminder or paid invoice of an activity, drawn on the section letterhead. --}}
@php
    $c = \App\Services\PdfService::COLOURS;
    $L = $labels;
    $money = fn ($n) => number_format((float) $n, 2, ',', ' ').' €';
@endphp
<table cellpadding="0" style="width:100%;">
    <tr>
        <td style="width:55%;">
            <span style="font-size:11pt;font-weight:bold;color:{{ $c['ink'] }};">{{ $issuer['name'] }}</span><br>
            <span style="font-size:8pt;color:{{ $c['muted'] }};">{!! implode('<br>', array_map('e', $issuer['lines'])) !!}</span>
        </td>
        <td style="width:45%;text-align:right;">
            <span style="font-size:16pt;font-weight:bold;color:{{ $c['ink'] }};">{{ $title }}</span><br>
            @if ($number)<b style="font-size:9pt;">{{ $L['number'] }} {{ $number }}</b><br>@endif
            <span style="font-size:9pt;">{{ $L['date'] }} : {{ $date }}</span>
        </td>
    </tr>
</table>
<br>
<table cellpadding="4" style="width:100%;">
    <tr>
        <td style="width:50%;">&nbsp;</td>
        <td style="width:50%;background-color:{{ $c['band'] }};font-size:9pt;">
            <span style="font-size:7pt;font-weight:bold;color:{{ $c['muted'] }};">{{ $L['client'] }}</span><br>
            @foreach ($client as $i => $line)
                @if ($i === 0)<b>{{ $line }}</b>@else{{ $line }}@endif<br>
            @endforeach
        </td>
    </tr>
</table>
<br>
@if ($reminder)
    <p style="font-size:10pt;font-weight:bold;color:{{ $c['ink'] }};">{{ str_replace([':number', ':date'], [$reminder['number'], $reminder['invoiceDate']], $L['reminder']) }}</p>
    @if ($reminder['comment'])<p style="font-size:9pt;">{!! nl2br(e($reminder['comment'])) !!}</p>@endif
@endif
@if ($intro)<p style="font-size:9pt;">{!! nl2br(e($intro)) !!}</p>@endif
<p style="font-size:9pt;"><b>{{ $L['activity'] }} : {{ $activity['label'] }}</b>
    @if ($activity['place'])<br><span style="font-size:8pt;color:{{ $c['muted'] }};">{{ $L['place'] }} : {{ $activity['place'] }}</span>@endif
    @if ($activity['dates'])<br><span style="font-size:8pt;color:{{ $c['muted'] }};">{{ $L['dates'] }} : {{ $activity['dates'] }}</span>@endif
</p>
<table cellpadding="3" style="width:100%;font-size:9pt;">
    <thead>
        <tr style="background-color:{{ $c['ink'] }};color:{{ $c['white'] }};font-weight:bold;font-size:8pt;">
            <th style="width:42%;">{{ $L['label'] }}</th>
            <th style="width:10%;text-align:right;">{{ $L['qty'] }}</th>
            <th style="width:14%;text-align:right;">{{ $L['price'] }}</th>
            <th style="width:10%;text-align:right;">{{ $L['discount'] }}</th>
            <th style="width:9%;text-align:right;">{{ $L['vat'] }}</th>
            <th style="width:15%;text-align:right;">{{ $L['total'] }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lines as $i => $line)
            <tr style="{{ $i % 2 === 1 ? 'background-color:'.$c['band'].';' : '' }}">
                <td style="width:42%;">{{ $line['label'] }}</td>
                <td style="width:10%;text-align:right;">{{ $line['qty'] }}</td>
                <td style="width:14%;text-align:right;">{{ $money($line['price']) }}</td>
                <td style="width:10%;text-align:right;">{{ $line['discount'] ? $line['discount'].' %' : '' }}</td>
                <td style="width:9%;text-align:right;">{{ $line['vat'] ? $line['vat'].' %' : '' }}</td>
                <td style="width:15%;text-align:right;">{{ $money($line['total']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@php
    $rows = [[$L['total_ht'], $totals['ht'], false], [$L['total_vat'], $totals['tva'], false], [$L['total_ttc'], $totals['ttc'], true]];
    if ($totals['deposit'] > 0) {
        $rows[] = [$L['deposit'], -$totals['deposit'], false];
        $rows[] = [$L['due'], $paid ? 0 : $totals['due'], true];
    }
@endphp
<table cellpadding="2" style="width:100%;font-size:9pt;border-top:0.5px solid {{ $c['rule'] }};">
    @foreach ($rows as [$label, $value, $strong])
        <tr style="{{ $strong ? 'font-weight:bold;' : '' }}">
            <td style="width:70%;text-align:right;">{{ $label }}</td>
            <td style="width:30%;text-align:right;">{{ $money($value) }}</td>
        </tr>
    @endforeach
    @if ($vatMention)
        <tr><td colspan="2" style="text-align:right;font-size:7pt;font-style:italic;color:{{ $c['muted'] }};">{{ $vatMention }}</td></tr>
    @endif
</table>
@if ($paid)
    <br>
    <table cellpadding="5" style="width:100%;">
        <tr>
            <td style="width:55%;">&nbsp;</td>
            <td style="width:45%;text-align:center;font-size:13pt;font-weight:bold;color:{{ $c['ok'] }};border:1.5px solid {{ $c['ok'] }};">{{ str_replace(':date', $paid, $L['paid']) }}</td>
        </tr>
    </table>
@endif
@if ($comment)<p style="font-size:8pt;color:{{ $c['muted'] }};">{{ $L['comment'] }} : {!! nl2br(e($comment)) !!}</p>@endif
@if ($closing)<p style="font-size:9pt;">{!! nl2br(e($closing)) !!}</p>@endif
