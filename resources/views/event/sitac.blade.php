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

@section('title', __('sitac.title') . ' : ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')

{{-- In a frame (the activity desk), the window's title bar says where we are: no page bar. --}}
@unless (request()->boolean('embed'))
    <x-ob-breadcrumb :items="[
        ['label' => __('event.title'), 'url' => route('event.index')],
        ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
        ['label' => __('sitac.title')],
    ]"/>
@endunless

{{--
    SITAC (#55, H11-H12): an army planning map. The map fills an olive canvas map case under
    a clipped acetate sheet; the tools are floating panels that fold away (state per user in
    localStorage): the stencil of the graphic chart, the selected element, the engaged means and
    the frozen situations. On the desk, the base switch and full screen sit in the window's title
    bar (event/desk/_sitac-head); on this page, on the case's top rail.
--}}
<div class="ob-sitac-board" data-sitac
     data-board="{{ route('event.sitac.board', $event->E_CODE) }}" data-action="{{ route('event.sitac.action', $event->E_CODE) }}"
     data-features="{{ route('event.sitac.features.store', $event->E_CODE) }}"
     data-snapshots="{{ route('event.sitac.snapshots', $event->E_CODE) }}" data-print-url="{{ route('event.sitac.print', $event->E_CODE) }}"
     data-edit="{{ $canEdit ? 1 : 0 }}" data-code="{{ $event->E_CODE }}"
     data-i18n="{{ json_encode(__('sitac')) }}">
    <x-ob-tacmap id="sitacMap" class="ob-sitac-map" :label="__('sitac.title')" :center="config('brigade.geo.center', [46.6, 2.4])" :zoom="(int) config('brigade.geo.zoom', 6)">
        <x-slot:bar>
            <button type="button" class="ob-tacmap-base ob-tacmap-full ms-auto" data-print title="{{ __('sitac.print') }}" aria-label="{{ __('sitac.print') }}"><i class="fas fa-print" aria-hidden="true"></i></button>
            <button type="button" class="ob-tacmap-base ob-tacmap-full" data-fullscreen aria-pressed="false" title="{{ __('sitac.fullscreen') }}" aria-label="{{ __('sitac.fullscreen') }}"><i class="fas fa-expand" aria-hidden="true"></i></button>
        </x-slot:bar>
    </x-ob-tacmap>

    @if ($canEdit)
        {{-- While drawing: finish or cancel, on the map itself (the stencil may be folded). --}}
        <div class="ob-sitac-drawbar">
            <button type="button" class="btn btn-sm btn-primary" data-finish hidden><i class="fas fa-check me-1" aria-hidden="true"></i>{{ __('sitac.finish') }}</button>
            <button type="button" class="btn btn-sm ob-sitac-tool" data-tool-cancel hidden><i class="fas fa-times me-1" aria-hidden="true"></i>{{ __('sitac.cancel') }}</button>
        </div>
    @endif
    {{-- Phones: recentre on the drawing, under the back arrow (the stencil's own button is not there). --}}
    <button type="button" class="ob-sitac-recenter" data-center title="{{ __('sitac.center') }}"><i class="fas fa-crosshairs" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.center') }}</span></button>
    {{-- Phones: the map covers the screen, this arrow goes back to the activity (on the desk: puts the window back). --}}
    <a class="ob-sitac-back" href="{{ route('event.show', $event->E_CODE) }}" target="_top" data-back title="{{ __('sitac.back') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.back') }}</span></a>
    <p class="ob-sitac-hint" data-hint role="status">{{ $canEdit ? __('sitac.help_edit') : __('sitac.help_view') }}</p>

    {{-- Phones: one button opens the summary sheet (the right-hand dock). --}}
    <button type="button" class="ob-sitac-summary-btn" data-summary aria-expanded="false" aria-controls="sitacSummary"><i class="fas fa-list-ul me-1" aria-hidden="true"></i>{{ __('sitac.summary') }}</button>

    <div class="ob-sitac-dock ob-sitac-dock-left">
        @if ($canEdit)
            <section class="ob-sitac-panel ob-sitac-stencil" data-panel="stencil" aria-labelledby="sitacStencilTitle">
                <header class="ob-sitac-panel-head">
                    <button type="button" class="ob-sitac-panel-toggle" data-panel-toggle aria-expanded="true" aria-controls="sitacStencilBody">
                        <i class="fas fa-ruler-combined me-1" aria-hidden="true"></i><span id="sitacStencilTitle">{{ __('sitac.stencil') }}</span>
                    </button>
                </header>
                <div class="ob-sitac-panel-body" id="sitacStencilBody">
                    <div class="d-flex flex-wrap gap-1 mb-2" role="toolbar" aria-label="{{ __('sitac.tools') }}">
                        <div class="btn-group btn-group-sm" role="radiogroup" aria-label="{{ __('sitac.mode') }}">
                            <button type="button" class="btn ob-sitac-tool" role="radio" aria-checked="true" data-mode="map" title="{{ __('sitac.mode_map_hint') }}"><i class="fas fa-hand-paper" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.mode_map') }}</span></button>
                            <button type="button" class="btn ob-sitac-tool" role="radio" aria-checked="false" data-mode="objects" title="{{ __('sitac.mode_objects_hint') }}"><i class="fas fa-arrows-alt" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.mode_objects') }}</span></button>
                        </div>
                        <button type="button" class="btn btn-sm ob-sitac-tool" data-undo disabled title="{{ __('sitac.undo') }} (Ctrl+Z)"><i class="fas fa-undo" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.undo') }}</span></button>
                        <button type="button" class="btn btn-sm ob-sitac-tool ms-auto" data-center title="{{ __('sitac.center') }}"><i class="fas fa-crosshairs" aria-hidden="true"></i><span class="visually-hidden">{{ __('sitac.center') }}</span></button>
                    </div>
                    <input type="search" class="form-control form-control-sm mb-2" data-stencil-search placeholder="{{ __('sitac.stencil_search') }}" aria-label="{{ __('sitac.stencil_search') }}">
                    <div class="ob-sitac-catalog" data-catalog></div>
                </div>
            </section>
        @endif
    </div>

    <div class="ob-sitac-dock ob-sitac-dock-right" id="sitacSummary">
        {{-- Phones: the map's names and icons switches sit at the top of the summary. --}}
        <section class="ob-sitac-panel ob-sitac-summary-show" aria-labelledby="sitacShowTitle">
            <div class="ob-sitac-panel-body">
                <div class="small fw-bold mb-1" id="sitacShowTitle">{{ __('sitac.summary_show') }}</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm ob-sitac-tool flex-fill" data-summary-toggle="labels" aria-pressed="true"><i class="fas fa-font me-1" aria-hidden="true"></i>{{ __('components.tacmap_labels') }}</button>
                    <button type="button" class="btn btn-sm ob-sitac-tool flex-fill" data-summary-toggle="icons" aria-pressed="true"><i class="fas fa-icons me-1" aria-hidden="true"></i>{{ __('components.tacmap_icons') }}</button>
                </div>
            </div>
        </section>
        @if ($canEdit)
            <section class="ob-sitac-panel ob-sitac-selection" data-panel="selection" aria-labelledby="sitacSelTitle" hidden data-selection-panel>
                <header class="ob-sitac-panel-head">
                    <button type="button" class="ob-sitac-panel-toggle" data-panel-toggle aria-expanded="true" aria-controls="sitacSelBody">
                        <i class="fas fa-tag me-1" aria-hidden="true"></i><span id="sitacSelTitle" data-selection-kind>{{ __('sitac.selected') }}</span>
                    </button>
                </header>
                <form class="ob-sitac-panel-body d-grid gap-2" id="sitacSelBody" data-selection onsubmit="return false"></form>
            </section>
        @endif
        <section class="ob-sitac-panel" data-panel="live" aria-labelledby="sitacLiveTitle">
            <header class="ob-sitac-panel-head">
                <button type="button" class="ob-sitac-panel-toggle" data-panel-toggle aria-expanded="true" aria-controls="sitacLiveBody">
                    <i class="fas fa-users me-1" aria-hidden="true"></i><span id="sitacLiveTitle">{{ __('sitac.live') }}</span>
                </button>
            </header>
            <div class="ob-sitac-panel-body" id="sitacLiveBody">
                <h3 class="ob-sitac-panel-sub">{{ __('sitac.teams') }}</h3>
                <ul class="list-unstyled mb-2" data-list="teams"></ul>
                <h3 class="ob-sitac-panel-sub">{{ __('sitac.interventions') }}</h3>
                <ul class="list-unstyled mb-2" data-list="interventions"></ul>
                <h3 class="ob-sitac-panel-sub">{{ __('sitac.cavs') }}</h3>
                <ul class="list-unstyled mb-0" data-list="cavs"></ul>
            </div>
        </section>
        <section class="ob-sitac-panel" data-panel="snapshots" aria-labelledby="sitacSnapTitle">
            <header class="ob-sitac-panel-head">
                <button type="button" class="ob-sitac-panel-toggle" data-panel-toggle aria-expanded="true" aria-controls="sitacSnapBody">
                    <i class="fas fa-camera me-1" aria-hidden="true"></i><span id="sitacSnapTitle">{{ __('sitac.snapshots') }}</span>
                </button>
            </header>
            <div class="ob-sitac-panel-body" id="sitacSnapBody">
                @if ($canEdit)
                    <button type="button" class="btn btn-sm ob-sitac-tool w-100 mb-2" data-snapshot><i class="fas fa-camera me-1" aria-hidden="true"></i>{{ __('sitac.snapshot_take') }}</button>
                @endif
                {{-- Timeline: step through the frozen situations, read-only. --}}
                <div class="ob-sitac-replay" data-replay hidden>
                    <input type="range" class="form-range" min="0" max="0" step="1" value="0" data-replay-range aria-label="{{ __('sitac.replay_step') }}">
                    <button type="button" class="btn btn-sm ob-sitac-tool" data-replay-play aria-pressed="false"><i class="fas fa-play me-1" aria-hidden="true"></i>{{ __('sitac.replay_play') }}</button>
                    <button type="button" class="btn btn-sm ob-sitac-tool" data-replay-live hidden><i class="fas fa-satellite-dish me-1" aria-hidden="true"></i>{{ __('sitac.replay_live') }}</button>
                </div>
                <ul class="list-unstyled mb-0 small" data-list="snapshots"></ul>
            </div>
        </section>
    </div>
</div>

@endsection

@push('scripts')
@vite(['resources/js/ob-tacmap.js', 'resources/js/ob-sitac.js'])
@endpush
