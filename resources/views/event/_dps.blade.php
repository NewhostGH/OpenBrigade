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
{{-- ── Section: Dimensionnement DPS (#54). Expects $dps = ['inputs', 'result', 'canEdit']. ── --}}
<div id="section-dps" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title"><i class="fas fa-calculator"></i> {{ __('dps.title') }}</div>
    </div>
    <div class="ob-widget-card-body p-3" style="font-size:var(--font-size-sm);">
        <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('dps.help') }}</p>
        <form method="POST" action="{{ route('event.dps.save', $event->E_CODE) }}" data-dps data-preview="{{ route('event.dps.preview', $event->E_CODE) }}">
            @csrf @method('PUT')
            <fieldset @disabled(! $dps['canEdit'])>
                <h3 class="h6 mt-2">{{ __('dps.actors') }}</h3>
                <div class="row g-2 mb-3">
                    <div class="col-md-8">
                        <label class="form-label form-label-sm" for="dpsActorsComment">{{ __('dps.actors_comment') }}</label>
                        <textarea id="dpsActorsComment" name="actors_comment" rows="2" maxlength="250" class="form-control form-control-sm">{{ $dps['inputs']['actors_comment'] }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label form-label-sm" for="dpsActors">{{ __('dps.actors_count') }}</label>
                        <input id="dpsActors" type="number" name="actors" min="0" max="9999" class="form-control form-control-sm" value="{{ $dps['inputs']['actors'] }}">
                        <div class="form-text">{{ __('dps.actors_hint') }}</div>
                    </div>
                </div>
                <h3 class="h6">{{ __('dps.public') }}</h3>
                <div class="mb-3" style="max-width:260px;">
                    <label class="form-label form-label-sm" for="dpsP1">{{ __('dps.p1') }}</label>
                    <input id="dpsP1" type="number" name="P1" min="0" max="9999999" required class="form-control form-control-sm" value="{{ $dps['inputs']['P1'] }}">
                </div>
                @foreach (['P2' => 'p2', 'E1' => 'e1', 'E2' => 'e2'] as $field => $key)
                    <fieldset class="mb-3">
                        <legend class="form-label form-label-sm fw-semibold" style="font-size:var(--font-size-sm);">{{ __('dps.' . $key) }}</legend>
                        @foreach (\App\Services\DpsSizingService::LEVELS as $level)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="{{ $field }}" value="{{ $level }}" id="dps{{ $field }}{{ $loop->index }}" @checked(abs($dps['inputs'][$field] - (float) $level) < 0.001)>
                                <label class="form-check-label" for="dps{{ $field }}{{ $loop->index }}"><strong>{{ str_replace('.', ',', $level) }}</strong> · {{ __('dps.' . $key . '_options')[$level] ?? $level }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                @endforeach
            </fieldset>

            <div class="border rounded p-3 mb-3" data-dps-result aria-live="polite">
                <h3 class="h6">{{ __('dps.result') }}</h3>
                <dl class="row mb-0">
                    <dt class="col-sm-6">{{ __('dps.ris') }}</dt><dd class="col-sm-6" data-k="RIS">{{ number_format($dps['result']['RIS'], 3, ',', ' ') }}</dd>
                    <dt class="col-sm-6">{{ __('dps.type') }}</dt><dd class="col-sm-6 fw-semibold" data-k="type">{{ $dps['result']['type'] }}</dd>
                    <dt class="col-sm-6">{{ __('dps.first_aiders') }}</dt><dd class="col-sm-6" data-k="first_aiders">{{ $dps['result']['first_aiders'] }}</dd>
                    <dt class="col-sm-6">{{ __('dps.staff') }}</dt><dd class="col-sm-6 fw-semibold" data-k="staff">{{ $dps['result']['staff'] }}</dd>
                </dl>
                <p class="mb-1 mt-2 text-muted" data-k="comment">{{ $dps['result']['comment'] }}</p>
                <p class="mb-0" data-k="split"
                   data-sectors="{{ __('dps.sectors') }}" data-posts="{{ __('dps.posts') }}" data-teams="{{ __('dps.teams') }}" data-pairs="{{ __('dps.pairs') }}">
                    {{ __('dps.split') }} :
                    {{ collect(['sectors', 'posts', 'teams', 'pairs'])->filter(fn ($k) => $dps['result'][$k] > 0)->map(fn ($k) => trans_choice('dps.' . $k, $dps['result'][$k], ['count' => $dps['result'][$k]]))->implode(', ') ?: __('common.empty_value') }}
                </p>
                @unless ($dps['inputs']['saved'])<p class="mb-0 mt-2 text-warning">{{ __('dps.not_saved') }}</p>@endunless
            </div>
            @if ($dps['canEdit'])
                <div class="text-end"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button></div>
            @endif
        </form>
    </div>
</div>

@push('scripts')
@vite('resources/js/ob-dps.js')
@endpush
