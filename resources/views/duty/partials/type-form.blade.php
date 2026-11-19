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
{{-- Shared form body for create/edit guard type modals --}}
@php
    $isEdit = $item !== null;
    $f = fn(string $k, $default = null) => old($k, $isEdit ? ($item->$k ?? $default) : $default);
@endphp

<div class="row g-3">

    {{-- Name + order --}}
    <div class="col-8">
        <label class="form-label form-label-sm">{{ __('duty.form_name') }} <span class="text-danger">*</span></label>
        <input type="text" name="EQ_NOM" value="{{ $f('EQ_NOM', '') }}"
               class="form-control form-control-sm" maxlength="60" required>
    </div>
    <div class="col-4">
        <label class="form-label form-label-sm">{{ __('duty.form_order') }}</label>
        <input type="number" name="EQ_ORDER" value="{{ $f('EQ_ORDER', $nextOrder) }}"
               class="form-control form-control-sm" min="1">
    </div>

    {{-- Location --}}
    <div class="col-6">
        <label class="form-label form-label-sm">{{ __('duty.form_location') }}</label>
        <input type="text" name="EQ_LIEU" value="{{ $f('EQ_LIEU', '') }}"
               class="form-control form-control-sm" maxlength="100" placeholder="{{ __('duty.form_location_ph') }}">
    </div>
    <div class="col-6">
        <label class="form-label form-label-sm">{{ __('duty.form_address') }}</label>
        <input type="text" name="EQ_ADDRESS" value="{{ $f('EQ_ADDRESS', '') }}"
               class="form-control form-control-sm" maxlength="255">
    </div>

    {{-- Day shift --}}
    <div class="col-12">
        <hr class="my-1">
        <div class="form-check form-check-inline mb-2">
            <input class="form-check-input" type="checkbox" name="EQ_JOUR" id="eq_jour_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                   value="1" {{ $f('EQ_JOUR', 0) ? 'checked' : '' }}>
            <label class="form-check-label" for="eq_jour_{{ $isEdit ? $item->EQ_ID : 'new' }}">
                <i class="fas fa-sun text-warning me-1"></i> {{ __('duty.active_day') }}
            </label>
        </div>
        <div class="row g-2">
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_start_day') }}</label>
                <input type="time" name="EQ_DEBUT1" value="{{ substr($f('EQ_DEBUT1', '07:30') ?? '07:30', 0, 5) }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_end_day') }}</label>
                <input type="time" name="EQ_FIN1" value="{{ substr($f('EQ_FIN1', '19:30') ?? '19:30', 0, 5) }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_persons_day') }}</label>
                <input type="number" name="EQ_PERSONNEL1" value="{{ $f('EQ_PERSONNEL1', 4) }}"
                       class="form-control form-control-sm" min="0" max="999">
            </div>
        </div>
    </div>

    {{-- Night shift --}}
    <div class="col-12">
        <hr class="my-1">
        <div class="form-check form-check-inline mb-2">
            <input class="form-check-input" type="checkbox" name="EQ_NUIT" id="eq_nuit_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                   value="1" {{ $f('EQ_NUIT', 0) ? 'checked' : '' }}>
            <label class="form-check-label" for="eq_nuit_{{ $isEdit ? $item->EQ_ID : 'new' }}">
                <i class="fas fa-moon text-primary me-1"></i> {{ __('duty.active_night') }}
            </label>
        </div>
        <div class="row g-2">
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_start_night') }}</label>
                <input type="time" name="EQ_DEBUT2" value="{{ substr($f('EQ_DEBUT2', '19:30') ?? '19:30', 0, 5) }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_end_night') }}</label>
                <input type="time" name="EQ_FIN2" value="{{ substr($f('EQ_FIN2', '07:30') ?? '07:30', 0, 5) }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-4">
                <label class="form-label form-label-sm">{{ __('duty.form_persons_night') }}</label>
                <input type="number" name="EQ_PERSONNEL2" value="{{ $f('EQ_PERSONNEL2', 4) }}"
                       class="form-control form-control-sm" min="0" max="999">
            </div>
        </div>
    </div>

    {{-- Required competences per shift (garde_competences) --}}
    @php($uid = $isEdit ? $item->EQ_ID : 'new')
    <div class="col-12">
        <hr class="my-1">
        <div class="fw-semibold mb-1" style="font-size:var(--font-size-sm);">{{ __('duty.form_competences') }}</div>
        <div class="form-text mt-0 mb-2">{{ __('duty.form_competences_hint') }}</div>
        <div class="row g-3">
            @foreach ([1 => 'duty.roster_day', 2 => 'duty.roster_night'] as $shift => $label)
                @php($existing = $isEdit ? ($item->competences[$shift] ?? collect())->values() : collect())
                <div class="col-md-6">
                    <div class="text-muted mb-1" style="font-size:var(--font-size-xs);"><i class="fas fa-{{ $shift === 2 ? 'moon' : 'sun' }} me-1"></i>{{ __($label) }}</div>
                    @for ($i = 0; $i < max(3, $existing->count() + 1); $i++)
                        @php($row = $existing[$i] ?? null)
                        <div class="d-flex gap-1 mb-1">
                            <select name="comp[{{ $shift }}][{{ $i }}][ps]" class="form-select form-select-sm" aria-label="{{ __('duty.form_competence') }}">
                                <option value="">{{ __('duty.form_competence_none') }}</option>
                                @foreach ($postes as $family => $list)
                                    <optgroup label="{{ $family }}">
                                        @foreach ($list as $p)
                                            <option value="{{ $p->PS_ID }}" @selected($row && (int) $row->PS_ID === (int) $p->PS_ID)>{{ $p->TYPE }} - {{ $p->DESCRIPTION }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <input type="number" name="comp[{{ $shift }}][{{ $i }}][nb]" value="{{ $row->NB ?? 1 }}" min="1" max="99"
                                   class="form-control form-control-sm" style="width:4.5rem;" aria-label="{{ __('duty.form_competence_nb') }}">
                        </div>
                    @endfor
                </div>
            @endforeach
        </div>
    </div>

    {{-- Rotation of the section on duty (legacy ASSURE_PAR / régime de travail) --}}
    <div class="col-12">
        <hr class="my-1">
        <div class="fw-semibold mb-1" style="font-size:var(--font-size-sm);">{{ __('duty.form_rotation') }}</div>
        <div class="form-text mt-0 mb-2">{{ __('duty.form_rotation_hint') }}</div>
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label form-label-sm" for="eq_reg_{{ $uid }}">{{ __('duty.form_rotation_teams') }}</label>
                <input type="number" name="EQ_REGIME_TRAVAIL" id="eq_reg_{{ $uid }}" value="{{ $f('EQ_REGIME_TRAVAIL', 0) }}" min="0" max="9" class="form-control form-control-sm">
            </div>
            @foreach (['ASSURE_PAR1' => 'duty.form_rotation_day', 'ASSURE_PAR2' => 'duty.form_rotation_night'] as $field => $label)
                <div class="col-md-3">
                    <label class="form-label form-label-sm" for="eq_{{ $field }}_{{ $uid }}">{{ __($label) }}</label>
                    <select name="{{ $field }}" id="eq_{{ $field }}_{{ $uid }}" class="form-select form-select-sm">
                        <option value="0">{{ __('duty.form_rotation_none') }}</option>
                        @foreach ($sections as $s)
                            <option value="{{ $s->S_ID }}" @selected((int) $f($field, 0) === (int) $s->S_ID)>{{ $s->S_CODE }} - {{ $s->S_DESCRIPTION }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-md-3">
                <label class="form-label form-label-sm" for="eq_date_{{ $uid }}">{{ __('duty.form_rotation_date') }}</label>
                <input type="date" name="ASSURE_PAR_DATE" id="eq_date_{{ $uid }}" value="{{ substr((string) $f('ASSURE_PAR_DATE', ''), 0, 10) }}" class="form-control form-control-sm">
            </div>
        </div>
    </div>

    {{-- Options --}}
    <div class="col-12">
        <hr class="my-1">
        <div class="d-flex gap-4 flex-wrap">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="EQ_SPP" id="eq_spp_{{ $uid }}" value="1" {{ $f('EQ_SPP', 0) ? 'checked' : '' }}>
                <label class="form-check-label" for="eq_spp_{{ $uid }}" style="font-size:var(--font-size-sm);">
                    <i class="fas fa-user-tie me-1"></i> {{ __('duty.form_salaried') }}
                </label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="EQ_VEHICULES"
                       id="eq_veh_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                       value="1" {{ $f('EQ_VEHICULES', 0) ? 'checked' : '' }}>
                <label class="form-check-label" for="eq_veh_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                       style="font-size:var(--font-size-sm);">
                    <i class="fas fa-truck me-1"></i> {{ __('duty.form_vehicles_default') }}
                </label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="EQ_DEFAULT"
                       id="eq_def_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                       value="1" {{ $f('EQ_DEFAULT', 0) ? 'checked' : '' }}>
                <label class="form-check-label" for="eq_def_{{ $isEdit ? $item->EQ_ID : 'new' }}"
                       style="font-size:var(--font-size-sm);">
                    <i class="fas fa-star me-1 text-warning"></i> {{ __('duty.form_is_default') }}
                </label>
            </div>
        </div>
    </div>

</div>
