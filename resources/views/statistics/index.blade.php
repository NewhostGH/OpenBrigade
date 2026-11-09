@extends('layout.app')

@section('title', 'Statistiques | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('statistics.title')],
            ['label' => __('statistics.btn_dashboard'), 'url' => route('statistics.dashboard')],
        ]" />

    <div class="ob-toolbar mx-3 mt-3">
        <div class="ob-toolbar-title">
            <h1>{{ __('statistics.title') }} {{ $year }}</h1>
            <form method="GET" action="{{ route('statistics.dashboard') }}" class="ob-stats-year-form">
                <label class="text-muted" style="font-size:var(--font-size-sm)">{{ __('statistics.year_label') }}</label>
                <select name="year" aria-label="{{ __('common.year') }}" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="ob-toolbar-actions">
            <a href="{{ route('statistics.annual-report') }}?year={{ $year }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-file-pdf me-1"></i>{{ __('statistics.btn_annual_report') }}
            </a>
        </div>
    </div>

    <div class="mx-3 mt-3">

        {{-- ── KPI cards ──────────────────────────────────────────────────────── --}}
        <div class="ob-kpi-grid">
            <div class="ob-kpi-card ob-kpi-card--primary">
                <span class="ob-kpi-card__label">{{ __('statistics.kpi_events_label') }}</span>
                <span class="ob-kpi-card__value" data-sketch-number="{{ $totalEvents }}">{{ $totalEvents }}</span>
                <span class="ob-kpi-card__sub">{{ __('statistics.kpi_events_sub', ['year' => $year]) }}</span>
            </div>
            <div class="ob-kpi-card ob-kpi-card--success">
                <span class="ob-kpi-card__label">{{ __('statistics.kpi_participants_label') }}</span>
                <span class="ob-kpi-card__value" data-sketch-number="{{ $totalParticipants }}">{{ $totalParticipants }}</span>
                <span class="ob-kpi-card__sub">{{ __('statistics.kpi_participants_sub') }}</span>
            </div>
            <div class="ob-kpi-card ob-kpi-card--accent">
                <span class="ob-kpi-card__label">{{ __('statistics.kpi_hours_label') }}</span>
                <span class="ob-kpi-card__value" data-sketch-number="{{ (int) $totalHours }}">{{ number_format($totalHours, 0, ',', ' ') }}</span>
                <span class="ob-kpi-card__sub">{{ __('statistics.kpi_hours_sub') }}</span>
            </div>
            <div class="ob-kpi-card ob-kpi-card--info">
                <span class="ob-kpi-card__label">{{ __('statistics.kpi_members_label') }}</span>
                <span class="ob-kpi-card__value" data-sketch-number="{{ $totalMembers }}">{{ $totalMembers }}</span>
                <span class="ob-kpi-card__sub">{{ __('statistics.kpi_members_sub', ['new' => $newMembersThisYear, 'year' => $year]) }}</span>
            </div>
        </div>

        {{-- ── Charts row 1 ───────────────────────────────────────────────────── --}}
        <div class="row g-3">

            <div class="col-lg-6">
                <x-ob-card :title="__('statistics.chart_events_month')" icon="chart-bar">
                    <div id="chart-events-month" data-values="{{ json_encode(array_values($eventsData)) }}"></div>
                </x-ob-card>
            </div>

            <div class="col-lg-6">
                <x-ob-card :title="__('statistics.chart_participants_month')" icon="users">
                    <div id="chart-participants-month" data-values="{{ json_encode(array_values($participantData)) }}">
                    </div>
                </x-ob-card>
            </div>

            {{-- Events by type --}}
            <div class="col-lg-6">
                <x-ob-card :title="__('statistics.chart_events_type')" icon="chart-pie">
                    <div id="chart-events-type" data-values="{{ json_encode($eventsByType) }}"></div>
                </x-ob-card>
            </div>

            {{-- New members trend --}}
            <div class="col-lg-6">
                <x-ob-card :title="__('statistics.chart_new_members')" icon="user-plus">
                    @if(empty($newMembersByYear))
                        <span class="ob-widget-empty">{{ __('statistics.no_data') }}</span>
                    @else
                        <div id="chart-new-members" data-values="{{ json_encode($newMembersByYear) }}"></div>
                    @endif
                </x-ob-card>
            </div>

            {{-- Top participants --}}
            <div class="col-12">
                <x-ob-card :title="__('statistics.top_participants_title', ['year' => $year])" icon="trophy" body-class="ob-widget-card-body p-0">
                    @if($topParticipants->isEmpty())
                        <p class="ob-widget-empty p-3">{{ __('statistics.no_data') }}</p>
                    @else
                        <table class="table table-sm ob-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width:32px">{{ __('statistics.th_rank') }}</th>
                                    <th>{{ __('statistics.th_member') }}</th>
                                    <th>{{ __('statistics.th_events') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topParticipants as $rank => $p)
                                    <tr>
                                        <td class="text-muted" style="font-size:var(--font-size-xs)">{{ $rank + 1 }}</td>
                                        <td>
                                            <a href="{{ route('personnel.show', $p->P_ID) }}" class="text-decoration-none">
                                                {{ $p->P_PRENOM }} {{ strtoupper($p->P_NOM) }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div
                                                    style="background:var(--ob-primary-bg);opacity:0.6;height:8px;border-radius:2px;width:{{ min($p->nb_events * 8, 160) }}px">
                                                </div>
                                                <span
                                                    style="font-size:var(--font-size-xs);color:var(--ob-muted)">{{ $p->nb_events }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-ob-card>
            </div>

        </div>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/ob-statistics-index.js'])
@endpush