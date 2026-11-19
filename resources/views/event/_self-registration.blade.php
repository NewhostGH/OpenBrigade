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
{{-- A member's own registration (legacy "S'inscrire" / "Se désinscrire"), in the page bar.
     Expects $self = ['registered', 'refusal', 'canUnregister', 'shifts', 'instructions']. --}}
@php $self ??= null; @endphp
@if ($self !== null && ($self['registered'] || in_array($self['refusal'], [null, 'section', 'photo', 'closed'], true)))
    @if ($self['registered'])
        @if ($self['canUnregister'])
            <form method="POST" action="{{ route('event.registration.destroy', $event->E_CODE) }}" data-confirm="{{ __('event.self_unregister_confirm') }}" class="d-inline noprint">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('event.self_registered_on') }}"><i class="fas fa-user-minus me-1" aria-hidden="true"></i>{{ __('event.self_unregister') }}</button>
            </form>
        @else
            <span class="btn btn-sm btn-outline-success disabled" aria-disabled="true"><i class="fas fa-user-check me-1" aria-hidden="true"></i>{{ __('event.self_registered_short') }}</span>
        @endif
    @elseif ($self['refusal'] !== null)
        <span class="d-inline-block" tabindex="0" title="{{ __('event.self_refused_' . $self['refusal']) }}">
            <button type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-user-plus me-1" aria-hidden="true"></i>{{ __('event.self_register') }}</button>
        </span>
    @else
        @php $options = $eventOptions ?? collect(); $choose = count($self['shifts']) > 1 || $self['instructions'] !== '' || $options->isNotEmpty(); @endphp
        <div class="dropdown noprint">
            @if ($choose)
                <button type="button" class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" data-self-toggle>
                    <i class="fas fa-user-plus me-1" aria-hidden="true"></i>{{ __('event.self_register') }}
                </button>
            @endif
            <form method="POST" action="{{ route('event.registration.store', $event->E_CODE) }}" data-self-register
                  @if ($choose) class="dropdown-menu dropdown-menu-end p-3" style="min-width:340px; max-height:75vh; overflow-y:auto; font-size:var(--font-size-sm);" @else class="d-inline" @endif>
                @csrf
                @if (count($self['shifts']) > 1)
                    <fieldset class="mb-2">
                        <legend class="form-label fw-semibold" style="font-size:var(--font-size-sm);">{{ __('event.self_shifts') }}</legend>
                        @foreach ($self['shifts'] as $h)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="shifts[]" value="{{ $h->EH_ID }}" id="selfShift{{ $h->EH_ID }}" checked>
                                <label class="form-check-label" for="selfShift{{ $h->EH_ID }}">
                                    {{ \Carbon\Carbon::parse($h->EH_DATE_DEBUT)->locale('fr')->isoFormat('ddd D MMM') }} {{ substr((string) $h->EH_DEBUT, 0, 5) }} - {{ substr((string) $h->EH_FIN, 0, 5) }}
                                </label>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
                {{-- The activity's registration options, answered with the registration. --}}
                @if ($options->isNotEmpty())
                    <fieldset class="mb-2">
                        <legend class="form-label fw-semibold" style="font-size:var(--font-size-sm);">{{ __('event.self_options') }}</legend>
                        @foreach ($options as $opt)
                            <div class="mb-2">
                                <label class="form-label mb-0" for="self-opt-{{ $opt->EO_ID }}" style="font-size:var(--font-size-sm);">{{ $opt->EO_TITLE }}</label>
                                @if ($opt->EO_COMMENT)<div class="form-text mt-0 mb-1">{{ $opt->EO_COMMENT }}</div>@endif
                                @include('event._option-field', ['opt' => $opt, 'saved' => null, 'fid' => 'self-opt-'.$opt->EO_ID])
                            </div>
                        @endforeach
                    </fieldset>
                @endif
                @if ($self['instructions'] !== '')
                    <div class="alert alert-warning py-2 mb-2">
                        <strong>{{ __('event.self_instructions') }}</strong>
                        <div style="white-space:pre-line;">{{ $self['instructions'] }}</div>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="instructions" value="1" id="selfInstructions" required>
                        <label class="form-check-label" for="selfInstructions">{{ __('event.self_instructions_accept') }}</label>
                    </div>
                @endif
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-user-plus me-1" aria-hidden="true"></i>{{ $choose ? __('event.self_register_confirm') : __('event.self_register') }}</button>
            </form>
        </div>
    @endif
@endif
