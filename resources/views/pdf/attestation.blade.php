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
{{--
    Attestations, receipts and activity documents (AttestationService::pdf()): one page per
    description, on the section letterhead. A page has a title and, optionally, a subtitle, info
    (label / value), intro, person, personDetail, lines (label / amount), paragraphs, a ruled
    table ({ headers, rows, widths?, rowHeight? }), placeDate, signatory and reference.
--}}
@php $c = \App\Services\PdfService::COLOURS; @endphp
@foreach ($pages as $i => $p)
    @if ($i > 0)<hr>@endif
    <p style="text-align:center;font-size:18pt;font-weight:bold;color:{{ $c['ink'] }};">{{ $p['title'] }}</p>
    @if (! empty($p['subtitle']))
        <p style="text-align:center;font-size:10pt;font-style:italic;color:{{ $c['muted'] }};">{{ $p['subtitle'] }}</p>
    @endif
    <br>
    @if (! empty($p['info']))
        <table cellpadding="1" style="width:100%;font-size:10pt;">
            @foreach ($p['info'] as [$label, $value])
                <tr><td style="width:30%;font-weight:bold;">{{ $label }}</td><td style="width:70%;">{!! nl2br(e($value)) !!}</td></tr>
            @endforeach
        </table>
        <br>
    @endif
    @if (! empty($p['intro']))
        <p style="font-size:11pt;">{!! nl2br(e($p['intro'])) !!}</p>
    @endif
    @if (! empty($p['person']))
        <p style="text-align:center;font-size:15pt;font-weight:bold;">{{ $p['person'] }}@if (! empty($p['personDetail']))<br><span style="font-size:10pt;font-weight:normal;color:{{ $c['muted'] }};">{{ $p['personDetail'] }}</span>@endif</p>
    @endif
    @if (! empty($p['lines']))
        <table cellpadding="4" style="width:100%;font-size:11pt;border-top:0.5px solid {{ $c['muted'] }};border-bottom:0.5px solid {{ $c['muted'] }};">
            @foreach ($p['lines'] as [$label, $amount])
                <tr><td style="width:75%;">{{ $label }}</td><td style="width:25%;text-align:right;font-weight:bold;">{{ $amount }}</td></tr>
            @endforeach
        </table>
        <br>
    @endif
    @foreach ($p['paragraphs'] ?? [] as $paragraph)
        <p style="font-size:11pt;">{!! nl2br(e($paragraph)) !!}</p>
    @endforeach
    @if (! empty($p['table']['headers']))
        @php
            $t = $p['table'];
            $n = count($t['headers']);
            $shares = isset($t['widths']) && count($t['widths']) === $n ? $t['widths'] : array_fill(0, $n, 1);
            $sum = array_sum($shares) ?: 1;
            $widths = array_map(fn ($w) => round(100 * $w / $sum, 2), $shares);
            $height = ! empty($t['rowHeight']) ? 'height:'.(int) $t['rowHeight'].'px;' : '';
        @endphp
        <table cellpadding="3" border="0.5" style="width:100%;font-size:9pt;">
            <thead>
                <tr style="font-weight:bold;background-color:{{ $c['band'] }};">
                    @foreach ($t['headers'] as $k => $header)
                        <th style="width:{{ $widths[$k] }}%;">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($t['rows'] ?? [] as $row)
                    <tr>
                        @foreach (array_values($row) as $k => $cell)
                            <td style="width:{{ $widths[$k] ?? 0 }}%;{{ $height }}">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <br>
    @endif
    @if (! empty($p['placeDate']))
        <br><p style="font-size:11pt;">{{ $p['placeDate'] }}</p>
    @endif
    @if (! empty($p['signatory']))
        <p style="text-align:right;font-size:10pt;font-weight:bold;">{!! implode('<br>', array_map('e', $p['signatory'])) !!}<br>##signature##</p>{{-- i18n-ignore: the letterhead's signature token --}}
    @endif
    @if (! empty($p['reference']))
        <p style="font-size:7pt;font-style:italic;color:{{ $c['muted'] }};">{{ $p['reference'] }}</p>
    @endif
@endforeach
