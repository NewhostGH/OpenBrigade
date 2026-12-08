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
@php
    $hasTrainee = !empty($training['asTrainee']);
    $hasTrainer = !empty($training['asTrainer']);
    $formatMins = fn($mins) => sprintf('%02d:%02d', (int)($mins * 60 / 60), (int)(($mins * 60) % 60)); // i18n-ignore
@endphp
@if ($hasTrainee || $hasTrainer)
<x-ob-card icon="graduation-cap">
    <x-slot:title>{{ __('dashboard.training.title', ['year' => $training['year']]) }}</x-slot:title>
    <x-slot:actions>
        <a class="ob-widget-card-link"
           href="{{ route('personnel.qualifications', auth()->user()->P_ID) }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    @if ($hasTrainee)
        <p style="font-size:var(--font-size-xs);color:var(--ob-muted);margin-bottom:4px;">
            {{ __('dashboard.training.trainee_since', ['year' => $training['year']]) }}
        </p>
        @php $totalMins = 0; @endphp
        @foreach ($training['asTrainee'] as $row)
            @php $mins = (float)$row->TOTAL * 60; $totalMins += $mins; /* i18n-ignore */ @endphp
            <div class="ob-dash-training-row">
                <span class="ob-dash-training-code">{{ $row->PH_CODE ?: __('dashboard.training.other_code') }}</span>
                <span class="ob-dash-training-hours">
                    {{ sprintf('%02d:%02d', floor($mins/60), $mins%60) }} h
                </span>
            </div>
        @endforeach
        <div class="ob-dash-training-row" style="font-weight:600;">
            <span class="ob-dash-training-code">{{ __('dashboard.training.total') }}</span>
            <span>{{ sprintf('%02d:%02d', floor($totalMins/60), $totalMins%60) }} h</span>
        </div>
    @endif

    @if ($hasTrainer)
        <p style="font-size:var(--font-size-xs);color:var(--ob-muted);margin:10px 0 4px;">
            {{ __('dashboard.training.trainer_since', ['year' => $training['year']]) }}
        </p>
        @php $totalMins = 0; @endphp
        @foreach ($training['asTrainer'] as $row)
            @php $mins = (float)$row->TOTAL * 60; $totalMins += $mins; /* i18n-ignore */ @endphp
            <div class="ob-dash-training-row">
                <span class="ob-dash-training-code">{{ $row->PH_CODE ?: __('dashboard.training.other_code') }}</span>
                <span class="ob-dash-training-hours">
                    {{ sprintf('%02d:%02d', floor($mins/60), $mins%60) }} h
                </span>
            </div>
        @endforeach
        <div class="ob-dash-training-row" style="font-weight:600;">
            <span class="ob-dash-training-code">{{ __('dashboard.training.total_trainer') }}</span>
            <span>{{ sprintf('%02d:%02d', floor($totalMins/60), $totalMins%60) }} h</span>
        </div>
    @endif
</x-ob-card>
@endif
