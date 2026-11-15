@extends('layout.app')

@section('title', __('gallery.title').' | '.config('app.name'))

@section('content')
<x-ob-pagebar :items="[['label' => __('gallery.title')]]">
    <button type="button" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('gallery.add') }}</button>
</x-ob-pagebar>

<div class="mx-3 mb-5 d-flex flex-column gap-4">
    <x-ob-note :title="__('gallery.note_title')"><p>{{ __('gallery.intro') }}</p></x-ob-note>

    <section>
        <h2 class="h6">{{ __('gallery.sheet') }} · {{ __('gallery.list_search') }}</h2>
        <x-ob-list-search :list="$searchList" :action="route('dev.gallery')"
            :export-xls-url="route('dev.gallery', ['export' => 'xls'])" :export-csv-url="route('dev.gallery', ['export' => 'csv'])">
            <x-ob-commandbar table-id="galleryTable" :total="3">
                <x-ob-table table-id="galleryTable" :show-select="true" select-id-field="id"
                    :columns="[
                        ['key' => 'name', 'label' => __('gallery.field_name'), 'value' => fn ($r) => $r->name],
                        ['key' => 'city', 'label' => __('gallery.field_city'), 'value' => fn ($r) => $r->city],
                        ['key' => 'state', 'label' => __('gallery.stamps'), 'type' => 'html', 'value' => fn ($r) => e($r->state)],
                        ['key' => 'phone', 'label' => __('gallery.field_phone'), 'value' => fn ($r) => '06 12 34 56 7'.$r->id],
                        ['key' => 'since', 'label' => __('gallery.field_since'), 'type' => 'date', 'value' => fn ($r) => '2024-0'.($r->id + 1).'-15'],
                        ['key' => 'active', 'label' => __('gallery.field_active'), 'type' => 'bool', 'value' => fn ($r) => $r->id !== 1],
                    ]"
                    :items="collect(__('gallery.table_rows'))->map(fn ($r, $i) => (object) ['id' => $i, 'name' => $r[0], 'city' => $r[1], 'state' => $r[2]])"/>
            </x-ob-commandbar>
        </x-ob-list-search>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.tabs') }}</h2>
        <ul class="nav nav-tabs" role="tablist">
            @foreach (['general', 'skills', 'history'] as $i => $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $i === 0 ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#g-{{ $tab }}" type="button" role="tab">{{ __('gallery.tab_'.$tab) }}</button>
                </li>
            @endforeach
        </ul>
        <div class="tab-content pt-3">
            @foreach (['general', 'skills', 'history'] as $i => $tab)
                <div class="tab-pane {{ $i === 0 ? 'show active' : '' }}" id="g-{{ $tab }}" role="tabpanel">
                    <x-ob-fieldset :legend="__('gallery.fieldset')" :help="__('gallery.fieldset_help')">
                        <div class="row g-2">
                            <div class="col-md-6"><label class="form-label" for="g-name-{{ $tab }}">{{ __('gallery.field_name') }}</label><input class="form-control" id="g-name-{{ $tab }}"></div>
                            <div class="col-md-6"><label class="form-label" for="g-city-{{ $tab }}">{{ __('gallery.field_city') }}</label><input class="form-control" id="g-city-{{ $tab }}"></div>
                        </div>
                    </x-ob-fieldset>
                </div>
            @endforeach
        </div>
    </section>

    <section class="d-flex flex-wrap gap-4 align-items-center">
        <h2 class="h6 w-100">{{ __('gallery.stamps') }} · {{ __('gallery.tapes') }}</h2>
        <x-ob-stamp>{{ __('gallery.stamp_closed') }}</x-ob-stamp>
        <x-ob-stamp tone="ok">{{ __('gallery.stamp_valid') }}</x-ob-stamp>
        <x-ob-stamp tone="ink">{{ __('gallery.stamp_draft') }}</x-ob-stamp>
        <div style="width: 12rem">
            <span class="ob-tape">{{ __('gallery.tab_general') }}</span>
            <span class="ob-tape ob-tape-formation">{{ __('gallery.tab_skills') }}</span>
            <span class="ob-tape ob-tape-dps">{{ __('gallery.dossier_kicker') }}</span>
            <span class="ob-tape ob-tape-manoeuvre">{{ __('gallery.tab_history') }}</span>
        </div>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.flaps') }} · {{ __('gallery.gauges') }}</h2>
        <div class="ob-flapboard mb-3">
            <div><x-ob-flap :value="1284" :label="__('gallery.flap_members')" id="galleryFlap"/><span class="ob-flap-label">{{ __('gallery.flap_members') }}</span></div>
            <div><x-ob-flap :value="312" :label="__('gallery.flap_hours')"/><span class="ob-flap-label">{{ __('gallery.flap_hours') }}</span></div>
        </div>
        <button type="button" class="btn btn-sm btn-light mb-3" onclick="const f = document.getElementById('galleryFlap'); f.dataset.value = String(Number(f.dataset.value) + 17)">{{ __('gallery.flap_change') }}</button>
        <div class="d-flex flex-wrap gap-4">
            <x-ob-gauge :value="72" text="72 %" :label="__('gallery.gauge_staffing')"/>
            <x-ob-gauge :value="35" text="35 %" :label="__('gallery.flap_hours')"/>
        </div>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.calendar') }}</h2>
        <div class="ob-wallcal">
            <div class="ob-cal-grid">
                @foreach (__('gallery.weekdays') as $d)
                    <div class="ob-cal-head">{{ $d }}</div>
                @endforeach
                @for ($day = 1; $day <= 14; $day++)
                    <div @class(['ob-cal-day', 'ob-weekend' => $day % 7 === 6 || $day % 7 === 0, 'ob-today' => $day === 9])>
                        <span class="ob-cal-num">{{ $day }}</span>
                        @if ($day === 3)<a class="ob-tape" href="#">{{ __('gallery.tab_general') }}</a>@endif
                        @if ($day === 9)<a class="ob-tape ob-tape-formation" href="#">{{ __('gallery.tab_skills') }}</a>@endif
                    </div>
                @endfor
            </div>
        </div>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.board') }}</h2>
        <x-ob-board :title="__('gallery.board')" :hint="__('gallery.board_hint')">
            <div class="d-grid gap-2" style="grid-template-columns: repeat(3, minmax(9rem, 1fr)); min-width: 30rem">
                <div><span class="ob-dot">{{ __('gallery.board_incomplete') }}</span><div class="ob-magnet mt-1">Martin</div></div>
                <div><span class="ob-dot ob-dot-ok">{{ __('gallery.board_armed') }}</span><div class="ob-magnet mt-1">Durand</div><div class="ob-magnet ob-magnet-trainee mt-1">Petit</div></div>
                <div><span class="small fw-bold">{{ __('gallery.board_available') }}</span><div class="ob-magnet ob-held mt-1">Roux</div></div>
            </div>
        </x-ob-board>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.cork') }}</h2>
        <x-ob-cork>
            <ul class="ob-org">
                <li>
                    <x-ob-index :title="__('gallery.org')[0]" :fold="true">{{ __('gallery.flap_members') }}</x-ob-index>
                    <ul>
                        <li><x-ob-index :title="__('gallery.org')[1]" tilt="-1deg">24</x-ob-index></li>
                        <li><x-ob-index :title="__('gallery.org')[2]" tilt="1deg">18</x-ob-index></li>
                    </ul>
                </li>
            </ul>
        </x-ob-cork>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.switches') }} · {{ __('gallery.dialogs') }}</h2>
        <div class="d-flex flex-wrap gap-4 align-items-center">
            <x-ob-switch name="gallery_switch_on" :label="__('gallery.switch_on')" :checked="true" />
            <x-ob-switch name="gallery_switch_off" :label="__('gallery.switch_off')" :hint="__('gallery.switch_hint')" />
            <x-ob-switch name="gallery_switch_locked" :label="__('gallery.switch_locked')" disabled />
            <button type="button" class="btn btn-sm btn-outline-secondary" data-gallery-dialog="alert" onclick="window.obDialog.alert(this.dataset.message)" data-message="{{ __('gallery.dialog_alert') }}">{{ __('gallery.dialog_alert_btn') }}</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-gallery-dialog="confirm" onclick="window.obDialog.confirm(this.dataset.message, { danger: true }).then((yes) => { this.dataset.answer = yes ? 'yes' : 'no'; })" data-message="{{ __('gallery.dialog_confirm') }}">{{ __('gallery.dialog_confirm_btn') }}</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-gallery-dialog="prompt" onclick="window.obDialog.prompt(this.dataset.message, 'PC').then((v) => { this.dataset.answer = v ?? ''; })" data-message="{{ __('gallery.dialog_prompt') }}">{{ __('gallery.dialog_prompt_btn') }}</button>
        </div>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.keyboard') }}</h2>
        <x-ob-keyboard :label="__('gallery.keyboard')" :show-rail="__('vehicle.key_rail_show')" :hide-rail="__('vehicle.key_rail_hide')" :rails="[
            ['key' => 'out', 'label' => __('vehicle.key_out'), 'tone' => 'warn', 'drop' => true, 'fold' => false, 'keys' => [
                ['id' => 1, 'model' => 0, 'label' => 'VSAV 1', 'sub' => 'AB-123-CD', 'url' => '#', 'by' => __('vehicle.key_by', ['who' => __('gallery.map_activity'), 'time' => '08:00']), 'byUrl' => '#', 'move' => null],
                ['id' => 2, 'model' => 1, 'label' => 'VL 2', 'sub' => '', 'url' => '#', 'by' => __('vehicle.key_by', ['who' => 'Paul DURAND', 'time' => '09:15']), 'move' => ['to' => 'in', 'label' => __('vehicle.key_return'), 'aria' => __('vehicle.key_return_of', ['name' => 'VL 2'])]],
            ]],
            ['key' => 'in', 'label' => __('vehicle.key_in'), 'tone' => 'ok', 'drop' => true, 'fold' => false, 'keys' => [
                ['id' => 3, 'model' => 2, 'label' => 'VTU 38', 'sub' => 'EF-456-GH', 'url' => '#', 'move' => ['to' => 'out', 'label' => __('vehicle.key_take'), 'aria' => __('vehicle.key_take_of', ['name' => 'VTU 38'])]],
                ['id' => 4, 'model' => 3, 'label' => 'VPSP 3', 'sub' => 'JK-789-LM', 'url' => '#', 'move' => ['to' => 'out', 'label' => __('vehicle.key_take'), 'aria' => __('vehicle.key_take_of', ['name' => 'VPSP 3'])]],
            ]],
        ]" />
        <p class="mt-3 mb-0"><x-ob-plate>AB-123-CD</x-ob-plate></p>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.wallmap') }}</h2>
        <x-ob-wallmap :label="__('gallery.wallmap')" :markers="[
            ['kind' => 'section', 'lat' => 44.9334, 'lng' => 4.8924, 'title' => __('gallery.map_section'), 'lines' => [__('gallery.flap_members').' : 24'], 'url' => '#'],
            ['kind' => 'activity', 'lat' => 44.9010, 'lng' => 4.8760, 'title' => __('gallery.map_activity'), 'lines' => ['14/11/2026'], 'url' => '#'],
            ['kind' => 'home', 'lat' => 44.9480, 'lng' => 4.9300, 'title' => 'MARTIN Julie', 'lines' => ['06 12 34 56 78'], 'url' => '#'],
            ['kind' => 'shared', 'lat' => 44.9200, 'lng' => 4.9100, 'title' => 'DURAND Paul', 'lines' => ['09:15'], 'url' => '#'],
        ]">
            <x-slot:bar>
                <select class="form-select" aria-label="{{ __('gallery.field_city') }}"><option>{{ __('gallery.map_section') }}</option></select>
                <span class="ob-geo-stat"><i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>4</span>
            </x-slot:bar>
        </x-ob-wallmap>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.tacmap') }}</h2>
        <x-ob-tacmap id="galleryTacmap" :label="__('gallery.tacmap')" :center="[44.9334, 4.8924]" :zoom="15" />
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.cabinet') }}</h2>
        <x-ob-cabinet :steel="true" store="obGalleryCab" :open="['a']" :label="__('gallery.cabinet')">
            @foreach (['a', 'b'] as $unit)
                <x-ob-cabinet-drawer :id="$unit" :label="__('gallery.drawer_'.$unit)" :count="2">
                    <div class="ob-cab-pane">
                        <ul class="ob-rfolders">
                            <li class="ob-rfolder is-blank"><span class="ob-rfolder-tab">{{ __('gallery.flap_members') }}</span><a class="ob-rfolder-open" href="#galleryDossier"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('gallery.folder_new') }}</a></li>
                            <li class="ob-rfolder is-current"><span class="ob-rfolder-tab">{{ __('gallery.flap_members') }} <i class="fas fa-star ms-1" aria-hidden="true"></i></span><a class="ob-rfolder-open" href="#galleryDossier">{{ __('gallery.folder_saved') }}</a></li>
                        </ul>
                    </div>
                </x-ob-cabinet-drawer>
            @endforeach
        </x-ob-cabinet>
        <section class="ob-rdossier" id="galleryDossier">
            <header class="ob-rdossier-head">
                <h3 class="ob-rdossier-tab">{{ __('gallery.folder_saved') }}</h3>
                <span class="ob-ls-out" role="group" aria-label="{{ __('reports.export') }}">
                    <a class="ob-ls-tab ob-ls-out-tab" href="#galleryDossier" title="{{ __('reports.export_pdf') }}" aria-label="{{ __('reports.export_pdf') }}"><i class="fas fa-file-pdf" aria-hidden="true"></i><span aria-hidden="true">PDF</span></a>
                </span>
            </header>
            <div class="ob-rdossier-sheet">
                <p class="mb-2">{{ __('gallery.intro') }}</p>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-attestation-pdf="{{ route('dev.gallery', ['document' => 1]) }}" data-error="{{ __('attestation.error') }}" data-gallery-document>
                    <i class="fas fa-file-pdf me-1 text-danger" aria-hidden="true"></i>{{ __('gallery.document_sample') }}
                </button>
            </div>
        </section>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.logbook') }}</h2>
        <x-ob-logbook :entries="[
            ['time' => '08:42', 'text' => __('gallery.log_1'), 'author' => 'Martin'],
            ['time' => '09:15', 'text' => __('gallery.log_2'), 'author' => 'Durand'],
        ]"/>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.drawer') }} · {{ __('gallery.dossier') }}</h2>
        <x-ob-drawer :local="true" active="a" :label="__('gallery.drawer_label')"
            :tabs="['a' => ['label' => __('gallery.tab_general')], 'b' => ['label' => __('gallery.tab_history')]]">
            <div data-folder-pane="a" class="row g-3">
                <div class="col-sm-6 col-lg-3"><a class="ob-doc" href="#"><i class="fas fa-paperclip ob-doc-clip" aria-hidden="true"></i><span class="ob-doc-name">{{ __('gallery.doc_name') }}</span><x-ob-stamp tone="ok">{{ __('gallery.stamp_valid') }}</x-ob-stamp></a></div>
            </div>
            <div data-folder-pane="b" hidden><p class="mb-0">{{ __('gallery.log_2') }}</p></div>
        </x-ob-drawer>
        <div class="ob-dossier mt-4">
            <div class="ob-dossier-cover">
                <div>
                    <div class="ob-dossier-kicker">{{ __('gallery.dossier_kicker') }}</div>
                    <div class="h5 m-0">{{ __('gallery.dossier_title') }}</div>
                </div>
                <div class="ob-steps ms-auto">
                    <span class="ob-step done">{{ __('gallery.step_draft') }}</span>
                    <span class="ob-step current">{{ __('gallery.step_open') }}</span>
                    <span class="ob-step">{{ __('gallery.step_done') }}</span>
                </div>
            </div>
        </div>
    </section>

    <section>
        <h2 class="h6">{{ __('gallery.graph') }}</h2>
        <div class="ob-graph p-3" style="height: 8rem"></div>
    </section>

    <section style="max-width: 20rem">
        <h2 class="h6">{{ __('gallery.theme_slider') }}</h2>
        <x-ob-theme-slider />
    </section>
</div>
@endsection

@push('scripts')
@vite(['resources/js/ob-geolocation.js', 'resources/js/ob-tacmap.js', 'resources/js/ob-pdf-attestation.js'])
@endpush
