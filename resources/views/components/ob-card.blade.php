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
{{--
    ob-card: Standard content card (ob-widget-card) with an optional header.

    Props
    ─────
    title       string   Header title (omit for a header-less card).
    icon        string   Font Awesome solid icon name, without "fa-" (e.g. 'users').
    body-class  string   Classes of the body wrapper. Default 'ob-widget-card-body';
                         use 'table-responsive' for a card holding a bare table.

    Slots
    ─────
    actions     Buttons / links shown on the right of the header.
    (default)   Card body.

    Example
    ───────
    <x-ob-card :title="__('foo.list')" icon="list" body-class="table-responsive">
        <x-slot:actions><a href="…" class="btn btn-sm btn-light">…</a></x-slot:actions>
        <table class="table table-sm mb-0">…</table>
    </x-ob-card>
--}}

@props([
    'title' => null,
    'icon' => null,
    'bodyClass' => 'ob-widget-card-body',
])

<div {{ $attributes->class(['ob-widget-card']) }}>
    @if ($title !== null || isset($actions))
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title">
                @if ($icon)
                    <i class="fas fa-{{ $icon }}" aria-hidden="true"></i>
                @endif
                {{ $title }}
            </div>
            @isset($actions)
                <div class="ob-widget-card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>
</div>
