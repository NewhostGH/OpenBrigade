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
Title block + sheet tabs of the bilan worksheet.
Required variables: $year, $years, $section, $activeTab ('overview' | 'activities' | 'training')
--}}
@php
    $sheets = [
        'overview' => ['icon' => 'users', 'label' => __('statistics.tab_overview')],
        'activities' => ['icon' => 'fire', 'label' => __('statistics.tab_activities')],
        'training' => ['icon' => 'graduation-cap', 'label' => __('statistics.tab_training')],
    ];
@endphp
<div class="ob-sheet-title">
    <div class="ob-sheet-title-main">
        <span class="ob-sheet-kicker">{{ __('statistics.sheet_kicker') }}</span>
        <h1>{{ __('statistics.annual_report_title') }} {{ $year }}</h1>
    </div>
    <dl class="ob-sheet-cartouche">
        <div><dt>{{ __('statistics.sheet_section') }}</dt><dd>{{ $section->S_DESCRIPTION ?? $section->S_CODE ?? __('common.empty_value') }}</dd></div>
        <div><dt>{{ __('statistics.sheet_year') }}</dt><dd>{{ $year }}</dd></div>
        <div><dt>{{ __('statistics.sheet_drawn') }}</dt><dd>{{ now()->format('d/m/Y') }}</dd></div>
    </dl>
    <div class="ob-sheet-actions btn-print-hide">
        <a href="{{ route('statistics.annual-report.pdf', ['sheet' => $activeTab, 'year' => $year, 'section' => $sectionId ?? '']) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-file-pdf me-1" aria-hidden="true"></i>{{ __('statistics.btn_download_pdf') }}
        </a>
    </div>
</div>

<nav class="ob-sheet-tabs btn-print-hide" aria-label="{{ __('statistics.sheet_tabs') }}">
    @foreach ($sheets as $key => $sheet)
        <a href="{{ route('statistics.annual-report', ['tab' => $key, 'year' => $year, 'section' => $sectionId ?? '']) }}" @class(['ob-sheet-tab', 'is-active' => $activeTab === $key]) @if($activeTab === $key) aria-current="page" @endif>
            <span class="ob-sheet-tab-n">{{ $loop->iteration }}</span>
            <i class="fas fa-{{ $sheet['icon'] }}" aria-hidden="true"></i>{{ $sheet['label'] }}
        </a>
    @endforeach
</nav>
