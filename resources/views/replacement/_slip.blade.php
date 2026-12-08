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
{{-- The replacement request slip (ob-fiche.css): numbered boxes, answers typed on the lines, the
     substitute picked among name tags, a stamp to send. Used by Remplacements ▸ Nouvelle demande and,
     in a modal, by the activity desk (inModal, back = where to return after sending). Each choice of
     boxes 1-3 reloads the candidates (js/ob-replacement.js). --}}
<div class="ob-slip">
    <header class="ob-slip-head">
        <div>
            <div class="ob-fiche-kicker">{{ config('app.name') }} · {{ __('replacement.slip_kicker') }}</div>
            <h1 class="ob-fiche-title">{{ __('replacement.new') }}</h1>
        </div>
        <div class="ob-slip-date">
            <span class="ob-fiche-ref-label">{{ __('replacement.slip_date') }}</span>
            <span class="ob-slip-typed">{{ now()->format('d/m/Y') }}</span>
            @unless ($inModal ?? false)
                <a href="{{ route('replacement.index') }}" class="ob-fiche-link"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('common.back') }}</a>
            @endunless
        </div>
    </header>

    <div class="ob-slip-body">
        <x-ob-form-errors class="mb-3"/>

        {{-- Boxes 1 to 3: the activity, who and when (each choice reloads the candidates). --}}
        <form method="GET" action="{{ route('replacement.index') }}" class="ob-slip-grid" data-replacement-choose>
            <input type="hidden" name="modal" value="add">
            @if ($inModal ?? false)<input type="hidden" name="fragment" value="1">@endif
            <div class="ob-slip-box ob-slip-box-wide">
                <label class="ob-slip-label" for="event"><span class="ob-slip-num">1</span>{{ __('replacement.choose_activity') }}</label>
                <select class="form-select form-select-sm" id="event" name="event" data-replacement-reload>
                    <option value="">……………………</option>
                    @foreach ($events as $e)
                        <option value="{{ $e->E_CODE }}" @selected($event && (int) $event->E_CODE === (int) $e->E_CODE)>{{ \Carbon\Carbon::parse($e->EH_DATE_DEBUT)->format('d/m/Y') }} · {{ $e->E_LIBELLE }}</option>
                    @endforeach
                </select>
                <div class="ob-slip-hint">{{ $events->isEmpty() ? __('replacement.no_activity') : __('replacement.choose_activity_hint') }}</div>
            </div>

            @if ($event)
                <div class="ob-slip-box">
                    <{{ $manager ? 'label for=replacedPick' : 'span' }} class="ob-slip-label"><span class="ob-slip-num">2</span>{{ __('replacement.replaced') }}</{{ $manager ? 'label' : 'span' }}>
                    @if ($manager)
                        <select class="form-select form-select-sm" id="replacedPick" name="replaced" data-replacement-reload>
                            <option value="">……………………</option>
                            @foreach ($participants as $p)
                                <option value="{{ $p->P_ID }}" @selected($replaced === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                            @endforeach
                        </select>
                    @else
                        <div class="ob-slip-typed">{{ mb_strtoupper((string) auth()->user()->P_NOM) }} {{ auth()->user()->P_PRENOM }}</div>
                    @endif
                </div>

                <div class="ob-slip-box">
                    <{{ $shifts->count() > 1 ? 'label for=periodPick' : 'span' }} class="ob-slip-label"><span class="ob-slip-num">3</span>{{ __('replacement.period') }}</{{ $shifts->count() > 1 ? 'label' : 'span' }}>
                    @if ($shifts->count() > 1)
                        <select class="form-select form-select-sm" id="periodPick" name="period" data-replacement-reload>
                            <option value="0">{{ __('replacement.period_whole') }}</option>
                            @foreach ($shifts as $h)
                                <option value="{{ $h->EH_ID }}" @selected($period === (int) $h->EH_ID)>{{ app(\App\Services\ReplacementService::class)->shiftLabel($h) }}</option>
                            @endforeach
                        </select>
                    @else
                        <div class="ob-slip-typed">{{ $shifts->isNotEmpty() ? app(\App\Services\ReplacementService::class)->shiftLabel($shifts->first()) : __('replacement.period_whole') }}</div>
                    @endif
                </div>
            @endif
        </form>

        {{-- Box 4: the substitute, among name tags; then the stamp. --}}
        @if ($event && (! $manager || $replaced > 0))
            <form method="POST" action="{{ route('replacement.store') }}">
                @csrf
                <input type="hidden" name="event" value="{{ $event->E_CODE }}">
                <input type="hidden" name="replaced" value="{{ $replaced }}">
                <input type="hidden" name="period" value="{{ $period }}">
                @if ($back ?? null)<input type="hidden" name="back" value="{{ $back }}">@endif
                <fieldset class="ob-slip-box ob-slip-box-wide">
                    <legend class="ob-slip-label"><span class="ob-slip-num">4</span>{{ __('replacement.substitute') }}</legend>
                    <div class="ob-slip-hint mb-2">{{ __('replacement.substitute_hint') }}</div>
                    <div class="ob-slip-tags" role="radiogroup" aria-label="{{ __('replacement.substitute') }}">
                        <label class="ob-slip-tag ob-slip-tag-none">
                            <input type="radio" name="substitute" value="" @checked(! old('substitute'))>
                            <span>{{ __('replacement.substitute_none') }}</span>
                        </label>
                        @foreach ($candidates as $c)
                            <label class="ob-slip-tag">
                                <input type="radio" name="substitute" value="{{ $c->P_ID }}" @checked((int) old('substitute') === (int) $c->P_ID)>
                                <span><b>{{ mb_strtoupper($c->P_NOM) }}</b> {{ $c->P_PRENOM }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($candidates->isEmpty())
                        <div class="ob-slip-hint mt-2">{{ __('replacement.no_candidate') }}</div>
                    @endif
                </fieldset>

                <div class="ob-slip-foot">
                    @if ($manager)
                        <div class="form-check ob-slip-visa">
                            <input class="form-check-input" type="checkbox" id="approve" name="approve" value="1">
                            <label class="form-check-label" for="approve">{{ __('replacement.approve_now') }}</label>
                        </div>
                    @endif
                    <button type="submit" class="ob-fiche-stamp"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>{{ __('replacement.submit') }}</button>
                </div>
            </form>
        @endif
    </div>
</div>
