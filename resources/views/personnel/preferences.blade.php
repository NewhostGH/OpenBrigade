@extends('layout.app')

@section('title', __('personnel.prefs_title') . ' | ' . $personnel->P_PRENOM . ' ' . mb_strtoupper($personnel->P_NOM) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.title'), 'url' => route('personnel.index')],
    ['label' => mb_strtoupper($personnel->P_NOM) . ' ' . $personnel->P_PRENOM, 'url' => route('personnel.show', $personnel)],
    ['label' => __('personnel.prefs_title')],
]"/>

<div class="mx-3 mt-3">

    {{-- One URL per tab (UI plan D1.3); Sécurité only on one's own preferences. --}}
    <ul class="nav nav-tabs mb-3">
        @foreach (array_filter(['appearance' => 'palette', 'notifications' => 'bell', 'security' => $isSelf ? 'shield-alt' : null]) as $key => $icon)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif
                   href="{{ route('personnel.preferences', [$personnel, 'tab' => $key]) }}">
                    <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i>{{ __('personnel.prefs_tab_'.$key) }}
                </a>
            </li>
        @endforeach
    </ul>

    @if ($tab === 'security')
        @include('account._security')
    @else
    <form method="POST" action="{{ route('personnel.preferences.update', $personnel) }}">
        @csrf @method('PATCH')
        <input type="hidden" name="tab" value="{{ $tab }}">

        <x-ob-card :title="auth()->id() === $personnel->P_ID
                ? __('personnel.prefs_title')
                : __('personnel.prefs_title_other', ['name' => $personnel->P_PRENOM . ' ' . mb_strtoupper($personnel->P_NOM)])"
                   icon="sliders-h">
            <x-slot:actions>
                <a href="{{ route('personnel.show', $personnel) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('common.back') }}
                </a>
            </x-slot:actions>

            <x-ob-form-errors />

            @if ($tab === 'appearance')
                @if ($isSelf)
                <div class="mb-3">
                    <span class="form-label d-block">{{ __('personnel.prefs_theme') }}</span>
                    <x-ob-theme-slider class="ob-prefs-theme" />
                    <div class="form-text">{{ __('personnel.prefs_theme_hint') }}</div>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="prefRail" data-rail-switch @checked($values[\App\Services\PreferenceService::SIDEBAR_RAIL] === '1')>
                    <label class="form-check-label" for="prefRail">{{ __('personnel.prefs_rail') }}</label>
                </div>
                @endif

                @feature('multi_site')
                <div class="mb-3">
                    <label class="form-label" for="favoriteSection">{{ __('personnel.prefs_favorite_section') }}</label>
                    <select class="form-select form-select-sm" id="favoriteSection" name="favorite_section">
                        <option value="">{{ __('personnel.prefs_favorite_none') }}</option>
                        @foreach ($favoriteOptions as $opt)
                            <option value="{{ $opt['id'] }}" @selected((string) old('favorite_section', $favorite) === (string) $opt['id'])>
                                {{ str_repeat('· ', $opt['depth']) }}{{ $opt['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('personnel.prefs_favorite_hint') }}</div>
                </div>
                @endfeature

                <div class="mb-3">
                    <label class="form-label" for="sectionOrder">{{ __('personnel.prefs_section_order') }}</label>
                    <select class="form-select form-select-sm" id="sectionOrder" name="section_order">
                        @foreach (\App\Services\PreferenceService::SECTION_ORDERS as $order)
                            <option value="{{ $order }}" @selected(old('section_order', $values[\App\Services\PreferenceService::SECTION_ORDER]) === $order)>
                                {{ __('personnel.prefs_order_'.$order) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="listPerPage">{{ __('personnel.prefs_list_per_page') }}</label>
                    <select class="form-select form-select-sm" id="listPerPage" name="list_per_page">
                        <option value="">{{ __('personnel.prefs_list_per_page_last') }}</option>
                        @foreach (\App\Services\PreferenceService::LIST_PER_PAGES as $n)
                            <option value="{{ $n }}" @selected(old('list_per_page', $values[\App\Services\PreferenceService::LIST_PER_PAGE]) === $n)>
                                {{ __('components.per_page_option', ['n' => $n]) }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('personnel.prefs_list_per_page_hint') }}</div>
                </div>

                <div class="mb-1">
                    <span class="form-label d-block">{{ __('personnel.prefs_timezone') }}</span>
                    <span class="text-muted" style="font-size:var(--font-size-sm);">{{ $timezone }}</span>
                    <div class="form-text">{{ __('personnel.prefs_timezone_hint') }}</div>
                </div>

            @else
                <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('personnel.prefs_notifications_hint') }}</p>

                @forelse ($notificationTypes as $type)
                    @if ($type['allowed'])
                        <input type="hidden" name="offered[]" value="{{ $type['id'] }}">
                    @endif
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="notif{{ $type['id'] }}" name="subscribed[]" value="{{ $type['id'] }}"
                               @checked($type['subscribed'] && $type['allowed']) @disabled(! $type['allowed'])>
                        <label class="form-check-label" for="notif{{ $type['id'] }}" title="{{ $type['description'] }}">
                            {{ $type['label'] }}
                            @unless ($type['allowed'])
                                <span class="text-muted" style="font-size:var(--font-size-xs);">({{ __('personnel.prefs_notification_no_right') }})</span>
                            @endunless
                        </label>
                    </div>
                @empty
                    <p class="text-muted mb-0">{{ __('common.no_results') }}</p>
                @endforelse
            @endif

            <div class="text-end mt-3">
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                </button>
            </div>
        </x-ob-card>
    </form>
    @endif
</div>

@endsection
