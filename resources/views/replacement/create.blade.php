@extends('layout.app')

@section('title', __('replacement.new') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('replacement.breadcrumb'), 'url' => route('replacement.index')],
    ['label' => __('replacement.new')],
]"/>

{{-- A carbon-copy request slip (ob-fiche.css): numbered boxes, answers typed
     on the lines, the substitute picked among name tags, a stamp to send. --}}
<div class="mx-2 mx-sm-3 mt-3 mb-4">
<div class="ob-slip">
    <header class="ob-slip-head">
        <div>
            <div class="ob-fiche-kicker">{{ config('app.name') }} · {{ __('replacement.slip_kicker') }}</div>
            <h1 class="ob-fiche-title">{{ __('replacement.new') }}</h1>
        </div>
        <div class="ob-slip-date">
            <span class="ob-fiche-ref-label">{{ __('replacement.slip_date') }}</span>
            <span class="ob-slip-typed">{{ now()->format('d/m/Y') }}</span>
            <a href="{{ route('replacement.index') }}" class="ob-fiche-link"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('common.back') }}</a>
        </div>
    </header>

    <div class="ob-slip-body">
        <x-ob-form-errors class="mb-3"/>

        {{-- Boxes 1 to 3: the activity, who and when (each choice reloads the candidates). --}}
        <form method="GET" action="{{ route('replacement.create') }}" class="ob-slip-grid">
            <div class="ob-slip-box ob-slip-box-wide">
                <label class="ob-slip-label" for="event"><span class="ob-slip-num">1</span>{{ __('replacement.choose_activity') }}</label>
                <select class="form-select form-select-sm" id="event" name="event" onchange="this.form.submit()">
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
                        <select class="form-select form-select-sm" id="replacedPick" name="replaced" onchange="this.form.submit()">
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
                        <select class="form-select form-select-sm" id="periodPick" name="period" onchange="this.form.submit()">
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
</div>
@endsection
