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
{{-- One map source, new ($source null) or existing; $type = plan|satellite|terrain|buildings. --}}
@php($key = $source?->id ?? 'new_'.$type)
<form method="POST" action="{{ $source ? route('admin.maps.update', $source) : route('admin.maps.store') }}" class="row g-2 mt-1 mb-2" data-map-form="{{ $key }}">
    @csrf
    @if ($source) @method('PATCH') @else <input type="hidden" name="type" value="{{ $type }}"> @endif
    <div class="col-md-4">
        <label class="form-label small mb-0" for="ms_name_{{ $key }}">{{ __('admin.maps.name') }}</label>
        <input id="ms_name_{{ $key }}" name="name" class="form-control form-control-sm" required maxlength="80" value="{{ $source?->name }}">
    </div>
    <div class="col-md-2">
        <label class="form-label small mb-0" for="ms_format_{{ $key }}">{{ __('admin.maps.format') }}</label>
        <select id="ms_format_{{ $key }}" name="format" class="form-select form-select-sm">
            @foreach (config('maps.types.'.$type) as $format)
                <option value="{{ $format }}" @selected($source?->format === $format)>{{ __('admin.maps.format_'.$format) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small mb-0" for="ms_zoom_{{ $key }}">{{ __('admin.maps.max_zoom') }}</label>
        <input id="ms_zoom_{{ $key }}" name="max_zoom" type="number" min="0" max="24" class="form-control form-control-sm" value="{{ $source?->max_zoom }}">
    </div>
    @if ($type === 'terrain')
        <div class="col-md-2">
            <label class="form-label small mb-0" for="ms_enc_{{ $key }}">{{ __('admin.maps.encoding') }}</label>
            <select id="ms_enc_{{ $key }}" name="encoding" class="form-select form-select-sm">
                @foreach (['terrarium', 'mapbox'] as $enc)<option value="{{ $enc }}" @selected($source?->encoding === $enc)>{{ $enc }}</option>@endforeach
            </select>
        </div>
    @endif
    <div class="col-12">
        <label class="form-label small mb-0" for="ms_url_{{ $key }}">{{ __('admin.maps.url') }}</label>
        <input id="ms_url_{{ $key }}" name="url" class="form-control form-control-sm font-monospace" required maxlength="500" value="{{ $source?->url }}" aria-describedby="ms_url_hint_{{ $key }}">
        <div id="ms_url_hint_{{ $key }}" class="form-text">{{ __('admin.maps.url_hint_'.$type) }}</div>
    </div>
    @if ($type === 'buildings')
        <div class="col-md-4">
            <label class="form-label small mb-0" for="ms_layer_{{ $key }}">{{ __('admin.maps.layer') }}</label>
            <input id="ms_layer_{{ $key }}" name="layer" class="form-control form-control-sm" required maxlength="64" value="{{ $source?->layer }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-0" for="ms_height_{{ $key }}">{{ __('admin.maps.height_field') }}</label>
            <input id="ms_height_{{ $key }}" name="height_field" class="form-control form-control-sm" required maxlength="64" value="{{ $source?->height_field }}">
        </div>
    @endif
    <div class="col-12">
        <label class="form-label small mb-0" for="ms_attr_{{ $key }}">{{ __('admin.maps.attribution') }}</label>
        <input id="ms_attr_{{ $key }}" name="attribution" class="form-control form-control-sm" maxlength="500" value="{{ $source?->attribution }}">
    </div>
    <div class="col-12">
        <label class="form-label small mb-0" for="ms_cov_{{ $key }}">{{ __('admin.maps.coverage') }}</label>
        <textarea id="ms_cov_{{ $key }}" name="coverage" rows="2" class="form-control form-control-sm font-monospace" aria-describedby="ms_cov_hint_{{ $key }}">{{ $source?->coverage }}</textarea>
        <div id="ms_cov_hint_{{ $key }}" class="form-text">{{ __('admin.maps.coverage_hint') }}</div>
    </div>
    <div class="col-12 d-flex flex-wrap gap-3">
        <x-ob-switch name="enabled" :id="'ms_on_'.$key" :label="__('admin.maps.enabled')" :checked="$source?->enabled ?? true" />
        <x-ob-switch name="cache" :id="'ms_cache_'.$key" :label="__('admin.maps.cache')" :hint="__('admin.maps.cache_hint')" :checked="$source?->cache ?? true" />
        <x-ob-switch name="prefetch" :id="'ms_pre_'.$key" :label="__('admin.maps.prefetch')" :hint="__('admin.maps.prefetch_switch_hint')" :checked="$source?->prefetch ?? true" />
    </div>
    <div class="col-12">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ $source ? __('common.save') : __('admin.maps.add') }}</button>
    </div>
</form>
