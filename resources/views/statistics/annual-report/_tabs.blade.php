{{--
Title block + sheet tabs of the bilan worksheet.
Required variables: $year, $years, $section, $activeTab ('generalites' | 'activites' | 'formations')
--}}
@php
    $sheets = [
        'generalites' => ['route' => 'statistics.annual-report.overview', 'icon' => 'users', 'label' => __('statistics.tab_generalites')],
        'activites' => ['route' => 'statistics.annual-report.activities', 'icon' => 'fire', 'label' => __('statistics.tab_activites')],
        'formations' => ['route' => 'statistics.annual-report.training', 'icon' => 'graduation-cap', 'label' => __('statistics.tab_formations')],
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
