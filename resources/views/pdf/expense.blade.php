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
{{-- Expense claim, drawn on the section letterhead by DocumentModelService::onLetterhead(). --}}
@php
    $c = \App\Services\PdfService::COLOURS;
    $money = fn ($n) => number_format((float) $n, 2, ',', ' ').' €';
@endphp
<table cellpadding="0" style="width:100%;">
    <tr>
        <td style="width:70%;font-size:15pt;font-weight:bold;color:{{ $c['ink'] }};">{{ $title }} {{ $number }}</td>
        <td style="width:30%;text-align:right;font-size:9pt;font-weight:bold;color:{{ $c['muted'] }};">{{ $status }}</td>
    </tr>
</table>
@if ($motif)
    <p style="font-size:10pt;font-weight:bold;">{{ $motif }}</p>
@endif
<table cellpadding="2" style="width:100%;font-size:9pt;">
    @foreach ($rows as [$label, $value])
        <tr>
            <td style="width:22%;font-weight:bold;color:{{ $c['muted'] }};">{{ $label }}</td>
            <td style="width:78%;">{!! nl2br(e($value)) !!}</td>
        </tr>
    @endforeach
</table>
<br>
<table cellpadding="3" style="width:100%;font-size:8pt;">
    <thead>
        <tr style="background-color:{{ $c['ink'] }};color:{{ $c['white'] }};font-weight:bold;">
            <th style="width:13%;">{{ $labels['date'] }}</th>
            <th style="width:17%;">{{ $labels['place'] }}</th>
            <th style="width:20%;">{{ $labels['type'] }}</th>
            <th style="width:28%;">{{ $labels['description'] }}</th>
            <th style="width:9%;text-align:right;">{{ $labels['qty'] }}</th>
            <th style="width:13%;text-align:right;">{{ $labels['amount'] }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lines as $i => $line)
            <tr style="{{ $i % 2 === 1 ? 'background-color:'.$c['band'].';' : '' }}">
                <td style="width:13%;">{{ $line['date'] }}</td>
                <td style="width:17%;">{{ $line['place'] }}</td>
                <td style="width:20%;">{{ $line['type'] }}</td>
                <td style="width:28%;">{{ $line['description'] }}</td>
                <td style="width:9%;text-align:right;">{{ $line['qty'] }}</td>
                <td style="width:13%;text-align:right;">{{ $money($line['amount']) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="5" style="text-align:right;font-size:10pt;font-weight:bold;border-top:0.5px solid {{ $c['rule'] }};">{{ $labels['total'] }}</td>
            <td style="text-align:right;font-size:10pt;font-weight:bold;border-top:0.5px solid {{ $c['rule'] }};">{{ $money($total) }}</td>
        </tr>
    </tbody>
</table>
<br><br>
@php $share = round(100 / max(1, count($steps)), 2); @endphp
<table cellpadding="4" style="width:100%;font-size:7pt;" border="0.5">
    <tr style="background-color:{{ $c['band'] }};font-weight:bold;font-size:8pt;">
        @foreach ($steps as [$label])
            <td style="width:{{ $share }}%;">{{ $label }}</td>
        @endforeach
    </tr>
    <tr>
        @foreach ($steps as [, $done])
            <td style="width:{{ $share }}%;height:70px;color:{{ $c['muted'] }};">{{ $done }}@if ($done)<br><br><br><br><i style="color:{{ $c['rule'] }};font-size:6pt;">{{ $labels['signature'] }}</i>@endif</td>
        @endforeach
    </tr>
</table>
