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
@extends('layout.app')

@section('title', __('dashboard.index.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-pagebar :items="[['label' => __('dashboard.index.title')]]">
    <button id="ob-dash-edit-toggle" class="btn btn-sm btn-light ob-btn-edit-mode" type="button" aria-pressed="false"
            data-label-edit="{{ __('dashboard.index.btn_customize') }}" data-label-done="{{ __('dashboard.index.btn_done') }}">
        <i class="fas fa-sliders-h me-1" aria-hidden="true"></i>{{ __('dashboard.index.btn_customize') }}
    </button>
</x-ob-pagebar>

<div class="ob-dash-wrap">

    {{-- ── Stats KPI bar ─────────────────────────────────────────────────── --}}
    <div id="ob-dash-stats-wrap" @class(['d-none' => ! ($showStats ?? true)])>
        @include('dashboard.widgets.stats')
    </div>

    {{-- ── Alert banners ────────────────────────────────────────────────── --}}
    <x-ob-info-banner :banner="$loginBanner ?? null" class="mb-3" />
    @if ($passwordExpiry)
        <div class="ob-dash-alert {{ $passwordExpiry['expired'] ? 'ob-dash-alert-danger' : 'ob-dash-alert-warning' }}">
            <i class="fas fa-key"></i>
            @if ($passwordExpiry['expired'])
                {{ __('dashboard.index.password_expired') }} <strong>{{ __('dashboard.index.password_expired_tag') }}</strong>.
            @else
                {{ __('dashboard.index.password_expiry_soon') }} <strong>{{ __('dashboard.index.password_days', ['count' => $passwordExpiry['days']]) }}</strong>
                {{ __('dashboard.index.password_on', ['date' => $passwordExpiry['expiry']]) }}
            @endif
            <a href="{{ route('personnel.preferences', [auth()->id(), 'tab' => 'security']) }}" class="ms-2">{{ __('dashboard.index.password_change_now') }}</a>
        </div>
    @endif

    @if ($photoNag ?? false)
        <div class="ob-dash-alert ob-dash-alert-warning">
            <i class="fas fa-camera"></i>
            {{ __('dashboard.index.photo_required') }}
            ·
            <a href="{{ route('personnel.show', [auth()->user()->P_ID, 'modal' => 'edit']) }}">
                {{ __('dashboard.index.photo_add_now') }}
            </a>
        </div>
    @endif

    @if (!empty($competenceAlerts))
        <div class="ob-dash-alert ob-dash-alert-warning">
            <i class="fas fa-certificate"></i>
            {{ __('dashboard.index.competence_expiry') }}
            @foreach ($competenceAlerts as $c)
                <strong>{{ $c->TYPE }}</strong> {{ __('dashboard.index.competence_days', ['count' => $c->NB]) }}
                ({{ $c->Q_EXPIRATION }})@if (!$loop->last), @endif
            @endforeach
            ·
            <a href="{{ route('personnel.qualifications', auth()->user()->P_ID) }}">
                {{ __('dashboard.index.competence_see') }}
            </a>
        </div>
    @endif

    {{-- ── 3-column widget grid ──────────────────────────────────────────── --}}
    <div class="ob-dash-columns"
         id="ob-dash-columns"
         data-save-url="{{ route('dashboard.layout.save') }}">

        @foreach([1, 2, 3] as $col)
        <div class="ob-dash-column" data-col="{{ $col }}">

            {{-- Drop hint: only visible in edit mode when the column has no visible widgets --}}
            <div class="ob-col-drop-hint" aria-hidden="true">
                <i class="fas fa-plus-circle"></i> {{ __('dashboard.index.drop_hint') }}
            </div>

            @foreach($widgetsByColumn[$col] as $widget)
                <div class="ob-widget-wrapper{{ $widget['visible'] ? '' : ' ob-widget-hidden' }}"
                     data-widget="{{ $widget['key'] }}"
                     data-label="{{ $widget['label'] }}"
                     draggable="true">
                    @include('dashboard.widgets.' . $widget['key'])
                </div>
            @endforeach
        </div>
        @endforeach

    </div>

    {{-- ── Hidden widgets tray (edit mode only) ────────────────────────── --}}
    <div id="ob-hidden-tray" class="ob-hidden-tray" style="display:none">
        <div class="ob-hidden-tray-header">
            <i class="fas fa-eye-slash"></i> {{ __('dashboard.index.hidden_tray_title') }}
        </div>
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="ob-dash-stats-toggle" @checked($showStats ?? true)>
            <label class="form-check-label" for="ob-dash-stats-toggle">{{ __('dashboard.index.show_stats') }}</label>
        </div>
        <div class="d-flex align-items-center gap-2 mb-3">
            <label class="form-label mb-0" for="ob-dash-activities-count">{{ __('dashboard.index.activities_count') }}</label>
            <select class="form-select form-select-sm w-auto" id="ob-dash-activities-count">
                @foreach (\App\Services\PreferenceService::ACTIVITIES_COUNTS as $count)
                    <option value="{{ $count }}" @selected($activitiesCount === $count)>{{ __('dashboard.index.count_levels.'.$count) }}</option>
                @endforeach
            </select>
        </div>
        <div id="ob-hidden-tray-items" class="ob-hidden-tray-items">
            @forelse($hiddenWidgets as $w)
                <div class="ob-hidden-widget-pill" data-widget="{{ $w['key'] }}">
                    <span class="ob-hidden-widget-name">{{ $w['label'] }}</span>
                    <button class="ob-add-back-btn" type="button" title="{{ __('dashboard.index.btn_show_widget') }}">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            @empty
                <span id="ob-tray-empty" class="ob-hidden-tray-empty">{{ __('dashboard.index.tray_all_visible') }}</span>
            @endforelse
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-dashboard.js') }}"></script>
@endpush
