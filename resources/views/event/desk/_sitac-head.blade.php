{{-- Title bar of the SITAC window: the map's base, names and icons, full screen (js/ob-desk.js drives the map in the frame). --}}
<div class="ob-tacmap-remote" data-tacmap-remote>
    <div class="ob-tacmap-bases" role="radiogroup" aria-label="{{ __('components.tacmap_base') }}">
        @foreach (['plan' => 'fa-map', 'satellite' => 'fa-satellite', 'relief' => 'fa-mountain'] as $name => $icon)
            <button type="button" class="ob-tacmap-base" role="radio" aria-checked="{{ $name === config('maps.default_base') ? 'true' : 'false' }}" data-remote-base="{{ $name }}">
                <i class="fas {{ $icon }}" aria-hidden="true"></i> {{ __('components.tacmap_'.$name) }}
            </button>
        @endforeach
    </div>
    <div class="ob-tacmap-bases" role="group" aria-label="{{ __('components.tacmap_show') }}">
        <button type="button" class="ob-tacmap-base" aria-pressed="true" data-remote-toggle="labels"><i class="fas fa-font" aria-hidden="true"></i> {{ __('components.tacmap_labels') }}</button>
        <button type="button" class="ob-tacmap-base" aria-pressed="true" data-remote-toggle="icons"><i class="fas fa-icons" aria-hidden="true"></i> {{ __('components.tacmap_icons') }}</button>
    </div>
    <button type="button" class="ob-tacmap-base ob-tacmap-full" data-remote-print title="{{ __('sitac.print') }}" aria-label="{{ __('sitac.print') }}"><i class="fas fa-print" aria-hidden="true"></i></button>
    <button type="button" class="ob-tacmap-base ob-tacmap-full" data-remote-fullscreen aria-pressed="false" title="{{ __('sitac.fullscreen') }}" aria-label="{{ __('sitac.fullscreen') }}"><i class="fas fa-expand" aria-hidden="true"></i></button>
</div>
