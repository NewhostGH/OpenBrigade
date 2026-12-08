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
{{-- Instructions and news pinned on the board (consignes, actualités). --}}
@foreach (['consignes' => ['duty.index', 'bullhorn'], 'actualites' => ['news.index', 'newspaper']] as $kind => [$route, $icon])
    @if (! empty($infos[$kind]))
        <x-ob-card :title="__('dashboard.infos.'.$kind.'_title')" :icon="$icon" class="ob-dash-cork" body-class="ob-dash-cork-body">
            @if (app(\App\Services\FeatureService::class)->routeEnabled($route))
                <x-slot:actions>
                    <a class="ob-widget-card-link" href="{{ route($route) }}" title="{{ __('dashboard.infos.'.$kind.'_title') }}" aria-label="{{ __('dashboard.infos.'.$kind.'_title') }}">
                        <i class="fas fa-external-link-alt" aria-hidden="true"></i>
                    </a>
                </x-slot:actions>
            @endif
            <div class="ob-noticeboard ob-noticeboard-stack">
                @foreach ($infos[$kind] as $msg)
                    <x-ob-note :title="$msg->M_OBJET" class="m-0">
                        <div class="small opacity-75 mb-1">{{ $msg->FORMDATE }}</div>
                        <div class="ob-dash-info-body">{!! \App\Support\Notifications\EmailHtmlSanitizer::clean($msg->M_TEXTE) !!}</div>
                    </x-ob-note>
                @endforeach
            </div>
        </x-ob-card>
    @endif
@endforeach

@if (empty($infos['consignes']) && empty($infos['actualites']))
    <x-ob-card :title="__('dashboard.infos.fallback_title')" icon="newspaper">
        <p class="ob-widget-empty">{{ __('dashboard.infos.empty') }}</p>
    </x-ob-card>
@endif
