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

@section('title', __('repos.title') . ' | ' . config('app.name'))

@section('content')

<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('repos.breadcrumb')]]">
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('repos.title') }}">
        <a href="{{ route('repos.index', ['month' => $prevMonth] + request()->only('section')) }}"
           class="btn btn-light" title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
        <a href="{{ route('repos.index', request()->only('section')) }}" class="btn btn-light ob-pagebar-date"
           title="{{ __('repos.this_month') }}">{{ ucfirst($first->locale('fr')->isoFormat('MMMM YYYY')) }}</a>
        <a href="{{ route('repos.index', ['month' => $nextMonth] + request()->only('section')) }}"
           class="btn btn-light" title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    </div>
    @if($team)
        @feature('multi_site')
            <form method="GET" action="{{ route('repos.index') }}" class="d-inline-block">
                <input type="hidden" name="month" value="{{ $month }}">
                <x-ob-section-select :selected="$sectionId" name="section" id="repos-section"
                    all-label="{{ __('repos.all_sections') }}" :auto-submit="true" />
            </form>
        @endfeature
    @endif
    @if ($canSeeOthers)<x-ob-team-switch :team="$team" />@endif
    <a href="{{ route('repos.pdf', ['month' => $month] + request()->only('section')) }}" target="_blank"
       class="btn btn-sm btn-light" title="{{ __('repos.export_pdf_title') }}">
        <i class="fas fa-file-pdf me-1" aria-hidden="true"></i> PDF
    </a>
    @if($canEditAny && $autoEnabled)
        <a href="{{ route('repos.index', ['month' => $month, 'suggest' => 1] + request()->only('section')) }}"
           class="btn btn-sm btn-light" title="{{ __('repos.suggest_hint') }}">
            <i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i> {{ __('repos.suggest') }}
        </a>
    @endif
</x-ob-pagebar>
</div>

@if($rows->isEmpty())
    <div class="mx-2 mx-sm-3 mt-3"><p class="ob-widget-empty p-3">{{ __('repos.no_staff') }}</p></div>
@else
<div class="mx-2 mx-sm-3 mt-3">
    @if($suggesting)
        <div class="alert alert-info py-2"><i class="fas fa-wand-magic-sparkles me-1"></i> {{ __('repos.suggest_banner') }}</div>
    @endif

    <form method="POST" action="{{ route('repos.save') }}" @unless($suggesting) data-repos-autosave data-error="{{ __('repos.save_failed') }}" @endunless>
        @csrf
        <input type="hidden" name="month" value="{{ $month }}">

        @unless ($team)
            @php $row = $rows->first(); @endphp
            @if ($row->editable)<input type="hidden" name="persons[]" value="{{ $row->P_ID }}">@endif
            <div class="ob-wallcal">
                @include('components.partials.ob-self-month', ['days' => $days, 'first' => $first, 'cellView' => 'repos._self-cell', 'data' => ['row' => $row]])
            </div>
        @else
        <div class="ob-sp-wrap ob-widget-card ob-ruled">
            <table class="ob-sp-table mb-0">
                <thead>
                    <tr>
                        <th class="ob-sp-name">{{ __('repos.col_personnel') }}</th>
                        @foreach($days as $day)
                            <th class="{{ $day['isWeekend'] ? 'ob-sp-weekend' : '' }} {{ $day['isToday'] ? 'ob-sp-today' : '' }}">
                                {{ $day['day'] }}<span class="ob-sp-wd">{{ $day['weekday'] }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @if($row->editable)<input type="hidden" name="persons[]" value="{{ $row->P_ID }}">@endif
                        <tr>
                            <td class="ob-sp-name">
                                {{ $row->name }}
                                @unless($row->editable)<i class="fas fa-lock fa-xs text-muted ms-1" title="{{ __('repos.readonly_hint') }}"></i>@endunless
                            </td>
                            @foreach($days as $day)
                                @php $c = $row->cells[$day['key']]; @endphp
                                <td class="ob-sp-cell {{ $day['isWeekend'] ? 'ob-sp-weekend' : '' }} {{ $day['isToday'] ? 'ob-sp-today' : '' }}">
                                    <div class="ob-repos-cell">
                                        @if($row->editable)
                                            <label class="ob-repos-toggle {{ $c['jourSuggested'] ? 'is-suggested' : '' }}" title="{{ __('repos.col_day_rest') }}">
                                                <input type="checkbox" name="jour[{{ $row->P_ID }}][]" value="{{ $day['key'] }}" aria-label="{{ __('repos.col_day_rest') }} · {{ $row->name }} · {{ $day['key'] }}" @checked($c['jour'])>
                                                <span><x-ob-period-icon code="J" /></span>
                                            </label>
                                            <label class="ob-repos-toggle ob-repos-toggle--night {{ $c['nuitSuggested'] ? 'is-suggested' : '' }}" title="{{ __('repos.col_night_rest') }}">
                                                <input type="checkbox" name="nuit[{{ $row->P_ID }}][]" value="{{ $day['key'] }}" aria-label="{{ __('repos.col_night_rest') }} · {{ $row->name }} · {{ $day['key'] }}" @checked($c['nuit'])>
                                                <span><x-ob-period-icon code="N" /></span>
                                            </label>
                                        @else
                                            @if($c['jour'])<span class="ob-repos-badge"><x-ob-period-icon code="J" /></span>@endif
                                            @if($c['nuit'])<span class="ob-repos-badge ob-repos-badge--night"><x-ob-period-icon code="N" /></span>@endif
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endunless

        @if($suggesting && $canEditAny)
            <div class="mt-3">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i> {{ __('repos.save') }}</button>
            </div>
        @endif
    </form>
</div>
@endif

@endsection

@push('scripts')
    @vite(['resources/js/ob-ruled.js', 'resources/js/ob-repos.js'])
@endpush
