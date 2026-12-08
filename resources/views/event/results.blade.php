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

@section('title', __('training.title') . ' | ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('training.title')],
]"/>

@php
    $locked = ! $editable ? 'disabled' : '';
    $defaultExpiry = now()->endOfYear()->toDateString();
@endphp

<div class="mx-3 mt-3">
    <form method="POST" action="{{ route('event.results.update', $event->E_CODE) }}" data-results-form data-default-expiry="{{ $defaultExpiry }}">
        @csrf @method('PUT')
        <x-ob-card :title="__('training.title').' · '.$event->E_LIBELLE" icon="user-graduate">
            <x-slot:actions>
                <div class="d-flex gap-2">
                    @if ($printModes !== [] && collect($trainees)->contains('passed', true))
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-certificate me-1"></i>{{ __('diploma.print') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @foreach ($printModes as $mode)
                                    <li>
                                        <a class="dropdown-item" title="{{ __('diploma.mode_hint.'.$mode) }}"
                                           href="{{ route('event.diplomas', [$event->E_CODE, $mode]) }}">{{ __('diploma.mode.'.$mode) }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <a href="{{ route('event.show', $event->E_CODE) }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                </div>
            </x-slot:actions>
            <x-ob-form-errors />

            <p style="font-size:var(--font-size-sm);">{{ __('training.intro', ['type' => ucfirst((string) $training->TF_LIBELLE), 'competence' => \App\Support\Typography::join($training->TYPE, $training->DESCRIPTION)]) }}</p>
            @if (! $editable)
                <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);">
                    <i class="fas fa-info-circle me-1"></i>{{ (int) $event->E_CLOSED !== 1 ? __('training.not_closed') : __('training.read_only') }}
                </div>
            @elseif ($event->TF_CODE === 'I')
                <p class="text-muted" style="font-size:var(--font-size-xs);"><i class="fas fa-certificate me-1"></i>{{ __('training.grants_hint') }}</p>
            @endif

            @if (empty($trainees))
                <p class="text-muted mb-0">{{ __('training.empty') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle" style="font-size:var(--font-size-sm);">
                        <thead>
                            <tr>
                                <th style="width:70px;">{{ __('training.col_passed') }}</th>
                                <th>{{ __('training.col_trainee') }}</th>
                                @if ($numbered)<th style="width:190px;">{{ __('training.col_number') }}</th>@endif
                                @if ($expirable)<th style="width:170px;">{{ __('training.col_expiry') }}</th>@endif
                                <th>{{ __('training.col_competence') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trainees as $t)
                                <tr data-trainee>
                                    <td>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" name="passed[]" value="{{ $t['id'] }}" id="passed{{ $t['id'] }}"
                                                   @checked(old('passed') ? in_array($t['id'], array_map('intval', old('passed', [])), true) : $t['passed']) {{ $locked }} data-passed
                                                   aria-label="{{ __('training.col_passed') }} : {{ $t['name'] }}">
                                        </div>
                                    </td>
                                    <td>
                                        <label for="passed{{ $t['id'] }}" class="fw-semibold mb-0">{{ $t['name'] }}</label>
                                        <span class="text-muted ms-1" style="font-size:var(--font-size-xs);">{{ $t['section'] }}</span>
                                        @if ($t['external'])<span class="ob-badge ob-badge-int ms-1">{{ __('training.external') }}</span>@endif
                                        @if ($t['minor'])<span class="ob-badge ob-badge-bloqued ms-1">{{ __('training.minor') }}</span>@endif
                                        @if ($t['partial'])<i class="fas fa-clock text-warning ms-1" title="{{ __('training.partial') }}"></i>@endif
                                    </td>
                                    @if ($numbered)
                                        <td>
                                            <input type="text" class="form-control form-control-sm" name="number[{{ $t['id'] }}]" maxlength="25" value="{{ old('number.'.$t['id'], $t['number']) }}" {{ $locked }}
                                                   aria-label="{{ __('training.col_number') }} : {{ $t['name'] }}">
                                        </td>
                                    @endif
                                    @if ($expirable)
                                        <td>
                                            <input type="date" class="form-control form-control-sm" name="expiry[{{ $t['id'] }}]" value="{{ old('expiry.'.$t['id'], $t['expiry']) }}" {{ $locked }} data-expiry
                                                   aria-label="{{ __('training.col_expiry') }} : {{ $t['name'] }}">
                                        </td>
                                    @endif
                                    <td style="font-size:var(--font-size-xs);">
                                        @if ($t['competence'] === null)
                                            <span class="text-muted">{{ __('training.competence_none') }}</span>
                                        @elseif ($t['competence']['expired'])
                                            <span class="text-danger">{{ __('training.competence_expired', ['date' => $t['competence']['expiry']]) }}</span>
                                        @else
                                            <span class="text-success">{{ $t['competence']['expiry'] ? __('training.competence_until', ['date' => $t['competence']['expiry']]) : __('training.competence_valid') }}</span>
                                        @endif
                                        @if ($t['competence'] !== null && ! $t['competence']['main'])<span class="text-muted">({{ __('training.competence_secondary') }})</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mb-3" style="max-width:520px;">
                    <label class="form-label" for="comment">{{ __('training.comment') }}</label>
                    <input type="text" class="form-control form-control-sm" id="comment" name="comment" maxlength="100" value="{{ old('comment', $event->F_COMMENT) }}" {{ $locked }}>
                </div>
                @if ($expirable && $prolongation === \App\Services\CompetenceHierarchyService::MODE_OPTIONAL)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="prolong" name="prolong" value="1" {{ $locked }}>
                        <label class="form-check-label" for="prolong" style="font-size:var(--font-size-sm);">{{ __('training.prolong') }}</label>
                    </div>
                @elseif ($expirable && $prolongation === \App\Services\CompetenceHierarchyService::MODE_MANDATORY)
                    <p class="text-muted" style="font-size:var(--font-size-xs);"><i class="fas fa-sitemap me-1"></i>{{ __('training.prolong_mandatory') }}</p>
                @endif
                @if ($editable)
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('training.save') }}</button>
                @endif
            @endif
        </x-ob-card>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Legacy change_date_exp: a passed trainee gets 31/12 of the year as validity by default.
    (function () {
        var form = document.querySelector('[data-results-form]');
        if (!form) { return; }
        form.addEventListener('change', function (e) {
            if (!e.target.matches('[data-passed]') || !e.target.checked) { return; }
            var expiry = e.target.closest('[data-trainee]').querySelector('[data-expiry]');
            if (expiry && expiry.value === '') { expiry.value = form.dataset.defaultExpiry; }
        });
    })();
</script>
@endpush
