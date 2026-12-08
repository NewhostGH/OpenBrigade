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
{{-- Configuration ▸ Localisation: map sources, per type main first then fallbacks (MapSourceController). --}}
<section class="ob-map-sources mt-4 pt-3 border-top" aria-labelledby="mapSourcesTitle">
    <h2 id="mapSourcesTitle" class="h6 mb-1"><i class="fas fa-map me-1" aria-hidden="true"></i>{{ __('admin.maps.title') }}</h2>
    <p class="text-muted mb-3" style="font-size:var(--font-size-sm);">{{ __('admin.maps.intro') }}</p>

    @foreach (array_keys(config('maps.types')) as $type)
        @php($list = $mapSources->get($type, collect()))
        <div class="ob-widget-card mb-3" data-map-type="{{ $type }}">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                <h3 class="h6 mb-0">{{ __('admin.maps.type_'.$type) }}</h3>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#msAdd_{{ $type }}" aria-expanded="false" aria-controls="msAdd_{{ $type }}">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('admin.maps.add') }}
                </button>
            </div>
            <div id="msAdd_{{ $type }}" class="collapse px-3 border-bottom" style="background:var(--ob-inset-bg);">
                @include('admin.partials.map-source-form', ['source' => null, 'type' => $type])
            </div>
            <ol class="list-unstyled mb-0">
                @forelse ($list as $source)
                    <li @class(['ob-map-source px-3 py-2', 'border-top' => ! $loop->first, 'text-muted' => ! $source->enabled]) data-map-source="{{ $source->id }}">
                        <div class="d-flex flex-wrap align-items-center column-gap-3 row-gap-1">
                            <span class="ob-map-source-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div class="flex-grow-1" style="min-width:min(14rem, 70%);flex-basis:0;">
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="fw-semibold me-1">{{ $source->name }}</span>
                                    <span class="badge text-bg-light border">{{ $loop->first ? __('admin.maps.main') : __('admin.maps.fallback', ['n' => $loop->index]) }}</span>
                                    @unless ($source->enabled)<span class="badge text-bg-secondary">{{ __('admin.maps.disabled') }}</span>@endunless
                                    @if ($source->cache)<span class="badge text-bg-light border"><i class="fas fa-hdd me-1" aria-hidden="true"></i>{{ __('admin.maps.cached') }}</span>@endif
                                    @if ($source->coverage)<span class="badge text-bg-light border"><i class="fas fa-crop-alt me-1" aria-hidden="true"></i>{{ __('admin.maps.limited') }}</span>@endif
                                </div>
                                <div class="small text-muted text-truncate font-monospace" title="{{ $source->url }}">{{ $source->url }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-auto">
                                @foreach (['up' => 'fa-arrow-up', 'down' => 'fa-arrow-down'] as $dir => $icon)
                                    <form method="POST" action="{{ route('admin.maps.move', $source) }}">
                                        @csrf
                                        <input type="hidden" name="dir" value="{{ $dir }}">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))
                                                title="{{ __('admin.maps.move_'.$dir) }}" aria-label="{{ __('admin.maps.move_'.$dir) }} {{ $source->name }}"><i class="fas {{ $icon }}" aria-hidden="true"></i></button>
                                    </form>
                                @endforeach
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#msEdit_{{ $source->id }}" aria-expanded="false" aria-controls="msEdit_{{ $source->id }}"
                                        title="{{ __('admin.maps.edit') }}" aria-label="{{ __('admin.maps.edit') }} {{ $source->name }}"><i class="fas fa-pen" aria-hidden="true"></i></button>
                                <x-ob-delete-button :action="route('admin.maps.destroy', $source)" :confirm="__('admin.maps.confirm_delete', ['name' => $source->name])" />
                            </div>
                        </div>
                        <div id="msEdit_{{ $source->id }}" class="collapse">
                            @include('admin.partials.map-source-form', ['source' => $source, 'type' => $type])
                        </div>
                    </li>
                @empty
                    <li class="px-3 py-2 text-muted small">{{ __('admin.maps.none') }}</li>
                @endforelse
            </ol>
        </div>
    @endforeach

    <div class="d-flex flex-wrap align-items-center gap-2" style="font-size:var(--font-size-sm);">
        <span><i class="fas fa-hdd me-1" aria-hidden="true"></i>{{ __('admin.maps.cache_size', ['files' => number_format($mapCache['files'], 0, ',', ' '), 'size' => \Illuminate\Support\Number::fileSize($mapCache['bytes'], 1)]) }}</span>
        <x-ob-delete-button :action="route('admin.maps.cache')" :confirm="__('admin.maps.confirm_clear')" :label="__('admin.maps.clear_cache')" />
    </div>
    <p class="text-muted small mt-2 mb-0">{{ __('admin.maps.prefetch_hint') }} <code>php artisan ob:maps:prefetch 4.85 44.90 4.95 44.96 --max=17</code></p> {{-- i18n-ignore: a shell command, not text --}}
</section>
