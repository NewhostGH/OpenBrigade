@extends('layout.app')

@section('title', __('replacement.new') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('replacement.breadcrumb'), 'url' => route('replacement.index')],
    ['label' => __('replacement.new')],
]"/>

<div class="mx-3 mt-3" style="max-width:860px;">
    <x-ob-card :title="__('replacement.new')" icon="exchange-alt">
        <x-slot:actions>
            <a href="{{ route('replacement.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
        </x-slot:actions>
        <x-ob-form-errors class="mb-3"/>

        {{-- Step 1: the activity (and, for managers, who and when: reloads the candidates) --}}
        <form method="GET" action="{{ route('replacement.create') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-8">
                <label class="form-label" for="event">{{ __('replacement.choose_activity') }}</label>
                <select class="form-select form-select-sm" id="event" name="event" onchange="this.form.submit()">
                    <option value="">—</option>
                    @foreach ($events as $e)
                        <option value="{{ $e->E_CODE }}" @selected($event && (int) $event->E_CODE === (int) $e->E_CODE)>{{ \Carbon\Carbon::parse($e->EH_DATE_DEBUT)->format('d/m/Y') }} · {{ $e->E_LIBELLE }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ $events->isEmpty() ? __('replacement.no_activity') : __('replacement.choose_activity_hint') }}</div>
            </div>
            @if ($event && $manager)
                <div class="col-md-4">
                    <label class="form-label" for="replacedPick">{{ __('replacement.replaced') }}</label>
                    <select class="form-select form-select-sm" id="replacedPick" name="replaced" onchange="this.form.submit()">
                        <option value="">—</option>
                        @foreach ($participants as $p)
                            <option value="{{ $p->P_ID }}" @selected($replaced === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($event && $shifts->count() > 1)
                <div class="col-md-6">
                    <label class="form-label" for="periodPick">{{ __('replacement.period') }}</label>
                    <select class="form-select form-select-sm" id="periodPick" name="period" onchange="this.form.submit()">
                        <option value="0">{{ __('replacement.period_whole') }}</option>
                        @foreach ($shifts as $h)
                            <option value="{{ $h->EH_ID }}" @selected($period === (int) $h->EH_ID)>{{ app(\App\Services\ReplacementService::class)->shiftLabel($h) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </form>

        @if ($event && (! $manager || $replaced > 0))
            <form method="POST" action="{{ route('replacement.store') }}">
                @csrf
                <input type="hidden" name="event" value="{{ $event->E_CODE }}">
                <input type="hidden" name="replaced" value="{{ $replaced }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <div class="mb-3">
                    <label class="form-label" for="substitute">{{ __('replacement.substitute') }}</label>
                    <select class="form-select form-select-sm" id="substitute" name="substitute">
                        <option value="">{{ __('replacement.substitute_none') }}</option>
                        @foreach ($candidates as $c)
                            <option value="{{ $c->P_ID }}" @selected((int) old('substitute') === (int) $c->P_ID)>{{ mb_strtoupper($c->P_NOM) }} {{ $c->P_PRENOM }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('replacement.substitute_hint') }}</div>
                </div>
                @if ($manager)
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="approve" name="approve" value="1">
                        <label class="form-check-label" for="approve" style="font-size:var(--font-size-sm);">{{ __('replacement.approve_now') }}</label>
                    </div>
                @endif
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane me-1"></i>{{ __('replacement.submit') }}</button>
            </form>
        @endif
    </x-ob-card>
</div>
@endsection
