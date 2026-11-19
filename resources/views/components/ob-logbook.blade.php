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
    ob-logbook: bound logbook, one ruled line per entry (main courante, history).

    Props
    ─────
    entries   iterable   Rows: time, text (escaped), optional title (bold, before the
                         text), link ['url', 'label'], stamp ['text', 'tone'], author,
                         important (red time).
    empty     string     Shown when there is no entry.
    Slots                head: a first line (date, owner, state); default: extra
                         content after the entries (e.g. the entry form).
--}}
@props(['entries' => [], 'empty' => null])

<div {{ $attributes->class(['ob-logbook']) }}>
    @isset($head)<div class="ob-log-row ob-log-head">{{ $head }}</div>@endisset
    @forelse ($entries as $entry)
        <div class="ob-log-row">
            <span class="ob-log-time {{ data_get($entry, 'important') ? 'ob-log-important' : '' }}">{{ data_get($entry, 'time') }}</span>
            <span class="ob-log-text">@if (data_get($entry, 'title'))<b>{{ data_get($entry, 'title') }}</b>@if (data_get($entry, 'text') || data_get($entry, 'link')) · @endif @endif{{ data_get($entry, 'text') }}@if (data_get($entry, 'link'))@if (data_get($entry, 'text')) · @endif<a href="{{ data_get($entry, 'link.url') }}">{{ data_get($entry, 'link.label') }}</a>@endif</span>
            <span class="ob-log-side">@if (data_get($entry, 'stamp'))<x-ob-stamp :tone="data_get($entry, 'stamp.tone', 'ink')">{{ data_get($entry, 'stamp.text') }}</x-ob-stamp>@endif<span class="text-muted small">{{ data_get($entry, 'author') }}</span></span>
        </div>
    @empty
        @if ($empty)
            <p class="ob-log-row mb-0"><span></span><span class="ob-log-text fst-italic">{{ $empty }}</span></p>
        @endif
    @endforelse
    {{ $slot }}
</div>
