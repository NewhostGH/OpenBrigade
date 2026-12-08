{{-- A member's own registration (legacy "S'inscrire" / "Se désinscrire"). Expects $self = ['registered', 'refusal', 'canUnregister', 'shifts', 'instructions']. --}}
@php $self ??= null; @endphp
@if ($self !== null && ($self['registered'] || in_array($self['refusal'], [null, 'section', 'photo', 'closed'], true)))
    <div id="section-self" class="ob-widget-card mb-3 noprint">
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title"><i class="fas fa-user-check"></i> {{ __('event.self_title') }}</div>
        </div>
        <div class="ob-widget-card-body p-3" style="font-size:var(--font-size-sm);">
            @if ($self['registered'])
                <p class="mb-2"><i class="fas fa-check-circle text-success me-1"></i>{{ __('event.self_registered_on') }}</p>
                @if ($self['canUnregister'])
                    <form method="POST" action="{{ route('event.registration.destroy', $event->E_CODE) }}" data-confirm="{{ __('event.self_unregister_confirm') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-user-minus me-1"></i>{{ __('event.self_unregister') }}</button>
                    </form>
                @endif
            @elseif ($self['refusal'] !== null)
                <p class="text-muted mb-0"><i class="fas fa-info-circle me-1"></i>{{ __('event.self_refused_' . $self['refusal']) }}</p>
            @else
                <form method="POST" action="{{ route('event.registration.store', $event->E_CODE) }}">
                    @csrf
                    @if (count($self['shifts']) > 1)
                        <fieldset class="mb-2">
                            <legend class="form-label form-label-sm fw-semibold" style="font-size:var(--font-size-sm);">{{ __('event.self_shifts') }}</legend>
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
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-user-plus me-1"></i>{{ __('event.self_register') }}</button>
                </form>
            @endif
        </div>
    </div>
@endif
