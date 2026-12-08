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

@section('title', __('duty.roster_title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('duty.breadcrumb_duty')],
    ['label' => __('duty.roster_title')],
]"/>

@include('duty._tabs')

@php
    $monthKey = $month->format('Y-m');
    $target = ['type' => $type->EQ_ID ?? 0, 'month' => $monthKey];
@endphp

<div class="mx-3 mt-3">
    <x-ob-card :title="__('duty.roster_title')" icon="th">
        <x-slot:actions>
            <div class="d-flex gap-2 align-items-center">
                @if ($status === \App\Services\DutyRosterService::HIDDEN)
                    <span class="ob-badge ob-badge-archive" title="{{ __('duty.roster_status_hidden_hint') }}"><i class="fas fa-eye-slash me-1"></i>{{ __('duty.roster_status_hidden') }}</span>
                @elseif ($status === \App\Services\DutyRosterService::PUBLISHED)
                    <span class="ob-badge ob-badge-actif"><i class="fas fa-eye me-1"></i>{{ __('duty.roster_status_published') }}</span>
                @endif
                @if ($canFill ?? false)
                    <form method="POST" action="{{ route('duty.roster.fill') }}" data-confirm="{{ __('duty.roster_fill_confirm') }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $target['type'] }}"><input type="hidden" name="month" value="{{ $monthKey }}">
                        <button type="submit" class="btn btn-sm btn-primary" title="{{ __('duty.roster_fill_hint') }}"><i class="fas fa-magic me-1"></i>{{ __('duty.roster_fill') }}</button>
                    </form>
                @endif
                @if ($canManage && $status !== null)
                    @if ($status === \App\Services\DutyRosterService::HIDDEN)
                        <form method="POST" action="{{ route('duty.roster.publish') }}" class="d-flex align-items-center gap-2">
                            @csrf
                            <input type="hidden" name="type" value="{{ $target['type'] }}"><input type="hidden" name="month" value="{{ $monthKey }}">
                            <div class="form-check mb-0" style="font-size:var(--font-size-sm);">
                                <input class="form-check-input" type="checkbox" name="mail" value="1" id="rosterMail" checked>
                                <label class="form-check-label" for="rosterMail">{{ __('duty.roster_publish_mail') }}</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-eye me-1"></i>{{ __('duty.roster_publish') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('duty.roster.hide') }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $target['type'] }}"><input type="hidden" name="month" value="{{ $monthKey }}">
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye-slash me-1"></i>{{ __('duty.roster_hide') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('duty.roster.destroy') }}" data-confirm="{{ __('duty.roster_delete_confirm') }}">
                        @csrf @method('DELETE')
                        <input type="hidden" name="type" value="{{ $target['type'] }}"><input type="hidden" name="month" value="{{ $monthKey }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('duty.roster_delete') }}</button>
                    </form>
                @endif
            </div>
        </x-slot:actions>

        @if ($types->isEmpty())
            <p class="text-muted mb-0">{{ __('duty.roster_no_type') }}
                @if (auth()->user()->hasPermission(5))
                    <a href="{{ route('duty.types.index') }}">{{ __('duty.roster_types_link') }}</a>
                @endif
            </p>
        @else
            <form method="GET" action="{{ route('duty.roster') }}" class="row g-2 align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="rosterType">{{ __('duty.roster_type') }}</label>
                    <select class="form-select form-select-sm" id="rosterType" name="type" onchange="this.form.submit()">
                        @foreach ($types as $t)
                            <option value="{{ $t->EQ_ID }}" @selected($type && (int) $t->EQ_ID === (int) $type->EQ_ID)>{{ $t->S_CODE ? $t->S_CODE.' · ' : '' }}{{ $t->EQ_NOM }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label" for="rosterMonth">{{ __('duty.roster_month') }}</label>
                    <div class="d-flex gap-1">
                        <a class="btn btn-sm btn-light" href="{{ route('duty.roster', ['type' => $target['type'], 'month' => $month->subMonth()->format('Y-m')]) }}" aria-label="{{ __('duty.roster_prev_month') }}"><i class="fas fa-chevron-left"></i></a>
                        <input type="month" class="form-control form-control-sm" id="rosterMonth" name="month" value="{{ $monthKey }}" onchange="this.form.submit()">
                        <a class="btn btn-sm btn-light" href="{{ route('duty.roster', ['type' => $target['type'], 'month' => $month->addMonth()->format('Y-m')]) }}" aria-label="{{ __('duty.roster_next_month') }}"><i class="fas fa-chevron-right"></i></a>
                    </div>
                </div>
            </form>

            @if ($status === null)
                <p class="text-muted">{{ __('duty.roster_not_created') }}</p>
                @if ($canManage)
                    <form method="POST" action="{{ route('duty.roster.store') }}" class="border rounded p-3" style="max-width:720px;">
                        @csrf
                        <input type="hidden" name="type" value="{{ $target['type'] }}"><input type="hidden" name="month" value="{{ $monthKey }}">
                        <h6>{{ __('duty.roster_create_title') }} · {{ $type->EQ_NOM }} · {{ ucfirst($month->translatedFormat('F Y')) }}</h6>
                        <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('duty.roster_create_hint') }}</p>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="all_days" value="1" id="rosterAll" checked
                                   onchange="document.getElementById('rosterDays').classList.toggle('d-none', this.checked)">
                            <label class="form-check-label" for="rosterAll">{{ __('duty.roster_all_days') }}</label>
                        </div>
                        <fieldset id="rosterDays" class="d-none mb-2">
                            <legend class="form-label" style="font-size:var(--font-size-sm);">{{ __('duty.roster_days') }}</legend>
                            <div class="d-flex flex-wrap gap-1">
                                @for ($d = $month; $d->month === $month->month; $d = $d->addDay())
                                    <input type="checkbox" class="btn-check" name="days[]" value="{{ $d->day }}" id="day{{ $d->day }}" autocomplete="off">
                                    <label class="btn btn-sm {{ $d->isWeekend() ? 'btn-outline-primary' : 'btn-outline-secondary' }}" for="day{{ $d->day }}" style="min-width:3.2rem;">
                                        {{ $d->translatedFormat('D') }} {{ $d->day }}
                                    </label>
                                @endfor
                            </div>
                        </fieldset>
                        @if ($type->EQ_VEHICULES)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="vehicles" value="1" id="rosterVehicles" checked>
                                <label class="form-check-label" for="rosterVehicles" style="font-size:var(--font-size-sm);">{{ __('duty.roster_vehicles') }}</label>
                            </div>
                        @endif
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="salaried" value="1" id="rosterSalaried" @checked($type->EQ_SPP)>
                            <label class="form-check-label" for="rosterSalaried" style="font-size:var(--font-size-sm);">{{ __('duty.roster_salaried') }}</label>
                        </div>
                        <div class="text-end mt-2">
                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('duty.roster_create') }}</button>
                        </div>
                    </form>
                @endif
            @elseif ($hiddenForMe)
                <p class="text-muted mb-0">{{ __('duty.roster_not_published') }}</p>
            @else
                @php
                    $shifts = array_values(array_filter([$type->EQ_JOUR ? 1 : null, $type->EQ_NUIT ? 2 : null]));
                    $rotation = (int) ($type->EQ_REGIME_TRAVAIL ?? 0) > 0;
                @endphp
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th style="width:9rem;">{{ __('duty.roster_col_date') }}</th>
                                @foreach ($shifts as $shift)
                                    <th>
                                        <i class="fas fa-{{ $shift === 2 ? 'moon' : 'sun' }} me-1 text-muted"></i>{{ __($shift === 2 ? 'duty.roster_night' : 'duty.roster_day') }}
                                    </th>
                                @endforeach
                                <th class="text-end" style="width:3rem;"></th>
                            </tr>
                        </thead>
                        <tbody style="font-size:var(--font-size-sm);">
                            @foreach ($rows as $row)
                                <tr @if ($row['date']->isWeekend()) style="background:var(--ob-header-solid);" @endif>
                                    <td class="text-nowrap fw-semibold">{{ ucfirst($row['date']->translatedFormat('D j M')) }}</td>
                                    @foreach ($shifts as $shift)
                                        @php($cell = $row['shifts'][$shift] ?? null)
                                        <td>
                                            @if ($cell)
                                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                                    <span class="ob-badge {{ $cell['required'] > 0 && $cell['filled'] < $cell['required'] ? 'ob-badge-bloqued' : 'ob-badge-actif' }}"
                                                          @if ($cell['required'] > 0 && $cell['filled'] < $cell['required']) title="{{ __('duty.roster_understaffed') }}" @endif>
                                                        {{ __('duty.roster_staffing', ['filled' => $cell['filled'], 'required' => $cell['required'] ?: '-']) }}
                                                    </span>
                                                    @if ($rotation && $cell['section'] !== '')
                                                        <span class="ob-badge ob-badge-int" title="{{ __('duty.roster_section_on_duty') }}">{{ $cell['section'] }}</span>
                                                    @endif
                                                    @forelse ($cell['people'] as $p)
                                                        <a href="{{ route('personnel.show', $p['id']) }}" class="text-decoration-none">{{ $p['name'] }}</a>@if ($p['salaried'])<span class="text-muted" style="font-size:var(--font-size-xs);">&nbsp;({{ __('duty.roster_salaried_badge') }})</span>@endif{{ $loop->last ? '' : ',' }}
                                                    @empty
                                                        <span class="text-muted">{{ __('duty.roster_empty_shift') }}</span>
                                                    @endforelse
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end">
                                        <a href="{{ route('event.show', $row['code']) }}" class="btn btn-xs btn-light py-0 px-1" title="{{ __('duty.roster_open') }}"><i class="fas fa-external-link-alt"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </x-ob-card>
</div>
@endsection
