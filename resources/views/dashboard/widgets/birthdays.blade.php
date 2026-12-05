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
@use('Illuminate\Support\Str')
@php /* i18n-ignore */ $hasBirthdays = collect($birthdays['days'])->contains(fn($d) => !empty($d['rows'])); @endphp
<x-ob-card :title="__('dashboard.birthdays.title')" icon="birthday-cake">
    {{-- Anniversaires --}}
    @if ($hasBirthdays)
        <p style="font-size:var(--font-size-xs);font-weight:600;color:var(--ob-muted);margin-bottom:6px;">
            <i class="fas fa-birthday-cake me-1"></i> {{ __('dashboard.birthdays.section_title') }}
        </p>
        @foreach ($birthdays['days'] as $day)
            @foreach ($day['rows'] as $p)
                <div class="ob-dash-birthday-row">
                    <img src="{{ $p->avatarSrc }}" class="ob-dash-birthday-avatar"
                         onerror="this.src='{{ asset('images/autre.png') }}'">
                    <div class="ob-dash-birthday-name">
                        {{ Str::ucfirst(mb_strtolower($p->P_PRENOM)) }} {{ mb_strtoupper($p->P_NOM) }}
                    </div>
                    <span class="ob-dash-day-label day-label-{{ $day['color'] }}">
                        {{ $day['label'] }}
                    </span>
                </div>
            @endforeach
        @endforeach
    @else
        <p class="ob-widget-empty">{{ __('dashboard.birthdays.none') }}</p>
    @endif

    {{-- WhatsApp groups --}}
    @if (!empty($sectionLinks['links']))
        <p style="font-size:var(--font-size-xs);font-weight:600;color:var(--ob-muted);margin:12px 0 6px;">
            <i class="fas fa-comment-dots me-1" style="color:var(--ob-whatsapp);" aria-hidden="true"></i> {{ __('dashboard.birthdays.whatsapp_title') }}
        </p>
        @foreach ($sectionLinks['links'] as $link)
            <div class="ob-dash-about-row" style="padding:5px 0;">
                <div class="ob-dash-about-icon" style="background:var(--ob-whatsapp-bg);color:var(--ob-whatsapp-dark);">
                    <i class="fas fa-comment-dots" aria-hidden="true"></i>
                </div>
                <span class="ob-dash-about-text">{{ $link['label'] }}</span>
                <a href="{{ $sectionLinks['whatsappBase'] }}/{{ $link['whatsapp'] }}"
                   target="_blank" rel="noopener" title="{{ __('dashboard.birthdays.whatsapp_join') }}">
                    <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
                </a>
            </div>
        @endforeach
    @endif
</x-ob-card>
