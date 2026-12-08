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

@section('title', __('timesheet.title') . ' | ' . config('app.name'))

@section('content')

<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('timesheet.breadcrumb')]]">
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('timesheet.title') }}">
        <a href="{{ route('timesheet.index', ['person' => $personId, 'week' => $prevWeek]) }}"
           class="btn btn-light" title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
        <a href="{{ route('timesheet.index', ['person' => $personId]) }}" class="btn btn-light ob-pagebar-date"
           title="{{ __('timesheet.this_week') }}">{{ ucfirst($first->locale('fr')->isoFormat('D MMM')) }} - {{ ucfirst($end->locale('fr')->isoFormat('D MMM YYYY')) }}</a>
        <a href="{{ route('timesheet.index', ['person' => $personId, 'week' => $nextWeek]) }}"
           class="btn btn-light" title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    </div>
    @if ($canSeeOthers && $hasOwn)<x-ob-team-switch :team="$team" />@endif
    @if($personId && $overview === null)
        <a href="{{ route('timesheet.print', ['person' => $personId, 'week' => $week]) }}" target="_blank"
           class="btn btn-sm btn-light" title="{{ __('timesheet.export_pdf_title') }}">
            <i class="fas fa-file-pdf me-1" aria-hidden="true"></i> PDF
        </a>
    @endif
</x-ob-pagebar>
</div>

@if($overview !== null)
<div class="mx-2 mx-sm-3 mt-3">
    <div class="ob-punchcard">
        <div class="ob-punchcard-head">
            <span>{{ __('timesheet.team_title') }}</span>
            <span>{{ ucfirst($first->locale('fr')->isoFormat('D MMM')) }} - {{ ucfirst($end->locale('fr')->isoFormat('D MMM YYYY')) }}</span>
            @if($overview->where('pending')->count())
                <span class="ob-ts-badge ob-ts-badge--pending ms-auto">{{ __('timesheet.team_pending', ['n' => $overview->where('pending')->count()]) }}</span>
            @endif
        </div>
        <div class="ob-punchcard-body">
            @if($overview->isEmpty())
                <p class="mb-0">{{ __('timesheet.no_staff') }}</p>
            @else
                <table class="ob-ts-table ob-ts-team">
                    <thead>
                        <tr>
                            <th class="ob-ts-day">{{ __('timesheet.team_person') }}</th>
                            <th>{{ __('timesheet.team_week') }}</th>
                            <th>{{ __('timesheet.team_status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overview as $row)
                            <tr>
                                <td class="ob-ts-day">{{ $row->name }}</td>
                                <td class="ob-ts-total">{{ $row->total }}</td>
                                <td><span class="ob-ts-badge {{ $row->statusClass }}">{{ $row->statusLabel }}</span></td>
                                <td class="ob-ts-open"><a href="{{ route('timesheet.index', ['person' => $row->P_ID, 'week' => $week]) }}" class="btn btn-sm btn-light">{{ __('timesheet.team_open') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@elseif(! $personId)
    <div class="mx-2 mx-sm-3 mt-3"><p class="ob-widget-empty p-3">{{ __('timesheet.no_staff') }}</p></div>
@else
<div class="mx-2 mx-sm-3 mt-3">
    <div class="ob-punchcard">
        <div class="ob-punchcard-head">
            @if($team)
                <a href="{{ route('timesheet.index', ['week' => $week]) }}" class="ob-ts-back" data-sketch-arrow
                   title="{{ __('timesheet.back_to_team') }}" aria-label="{{ __('timesheet.back_to_team') }}"></a>
            @endif
            <span>{{ mb_strtoupper($person->P_NOM) }} {{ $person->P_PRENOM }}</span>
            <span>{{ ucfirst($first->locale('fr')->isoFormat('D MMM')) }} - {{ ucfirst($end->locale('fr')->isoFormat('D MMM YYYY')) }}</span>
            <span class="ob-ts-badge {{ $statusClass }} ms-auto">{{ $statusLabel }}</span>
        </div>
        <div class="ob-punchcard-body">

            <form method="POST" action="{{ route('timesheet.save') }}">
                @csrf
                <input type="hidden" name="person" value="{{ $personId }}">
                <input type="hidden" name="week" value="{{ $week }}">

                <div class="ob-ts-wrap">
                    <table class="ob-ts-table" id="ts-grid">
                        <thead>
                            <tr>
                                <th rowspan="2" class="ob-ts-day">{{ __('timesheet.col_day') }}</th>
                                <th colspan="2">{{ __('timesheet.col_morning') }}</th>
                                <th colspan="2">{{ __('timesheet.col_afternoon') }}</th>
                                <th rowspan="2">{{ __('timesheet.col_overtime') }}</th>
                                <th rowspan="2">{{ __('timesheet.col_total') }}</th>
                                <th rowspan="2">{{ __('timesheet.col_absence') }}</th>
                                <th rowspan="2">{{ __('timesheet.col_comment') }}</th>
                            </tr>
                            <tr>
                                <th><i>{{ __('timesheet.col_start') }}</i></th>
                                <th><i>{{ __('timesheet.col_end') }}</i></th>
                                <th><i>{{ __('timesheet.col_start') }}</i></th>
                                <th><i>{{ __('timesheet.col_end') }}</i></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($days as $i => $day)
                                @php $cls = ($day['isToday'] ? 'ob-ts-today ' : ($day['isWeekend'] ? 'ob-ts-weekend ' : '')); @endphp
                                <tr class="{{ $cls }}" data-ts-row>
                                    <td class="ob-ts-day">{{ $day['label'] }}</td>
                                    <input type="hidden" name="days[{{ $i }}][date]" value="{{ $day['key'] }}">
                                    @foreach(['debut1', 'fin1', 'debut2', 'fin2'] as $field)
                                        <td>
                                            <input type="time" class="form-control form-control-sm ob-ts-input" data-ts-time
                                                   name="days[{{ $i }}][{{ $field }}]" value="{{ $day[$field] }}"
                                                   @disabled(! $editable)>
                                        </td>
                                    @endforeach
                                    <td>
                                        <input type="text" class="form-control form-control-sm ob-ts-input" data-ts-ot
                                               name="days[{{ $i }}][overtime]" value="{{ $day['overtime'] === '0:00' ? '' : $day['overtime'] }}"
                                               placeholder="0:00" pattern="[0-9]{1,2}:[0-5][0-9]" @disabled(! $editable)>
                                    </td>
                                    <td class="ob-ts-total" data-ts-total>{{ $day['total'] }}</td>
                                    <td class="ob-ts-absence">{{ $day['absence'] }}</td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm ob-ts-comment" maxlength="1000"
                                               name="days[{{ $i }}][comment]" value="{{ $day['comment'] }}"
                                               placeholder="{{ __('timesheet.comment_placeholder') }}" @disabled(! $editable)>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="ob-ts-totals">
                    <div>{{ __('timesheet.week_total') }} : <strong data-ts-week>{{ $weekTotal }}</strong></div>
                    <div>{{ __('timesheet.month_total') }} : <strong>{{ $monthTotal }}</strong></div>
                    <div>{{ __('timesheet.year_total') }} : <strong>{{ $yearTotal }}</strong></div>
                </div>

                <div class="d-flex align-items-center gap-2 mt-3 flex-wrap">
                    @if($editable)
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-save me-1"></i> {{ __('timesheet.save') }}
                        </button>
                    @else
                        <span class="text-muted" style="font-size:var(--font-size-sm)">
                            <i class="fas fa-lock me-1"></i> {{ __('timesheet.locked_hint') }}
                        </span>
                    @endif
                </div>
            </form>

            {{-- Workflow actions (separate forms) --}}
            <div class="d-flex align-items-center gap-2 mt-2 flex-wrap">
                @if($canSubmit)
                    <form method="POST" action="{{ route('timesheet.submit') }}">
                        @csrf
                        <input type="hidden" name="person" value="{{ $personId }}">
                        <input type="hidden" name="week" value="{{ $week }}">
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-paper-plane me-1"></i> {{ __('timesheet.submit_for_validation') }}
                        </button>
                    </form>
                @endif

                @if($canDecide)
                    <form method="POST" action="{{ route('timesheet.decide') }}" class="d-flex gap-2">
                        @csrf
                        <input type="hidden" name="person" value="{{ $personId }}">
                        <input type="hidden" name="week" value="{{ $week }}">
                        <button type="submit" name="decision" value="validate" class="btn btn-sm btn-success">
                            <i class="fas fa-check me-1"></i> {{ __('timesheet.validate') }}
                        </button>
                        <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-times me-1"></i> {{ __('timesheet.reject') }}
                        </button>
                    </form>
                @endif
            </div>

            @if($editable)
                <p class="text-muted mt-2 mb-0" style="font-size:var(--font-size-xs)">
                    <i class="fas fa-info-circle me-1"></i> {{ __('timesheet.editable_hint') }}
                </p>
            @endif
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
    @vite('resources/js/ob-timesheet.js')
@endpush
