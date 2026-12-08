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
{{-- Tag picker: inserts ##tag## at the cursor of the last focused editor or field. --}}
<x-ob-card :title="__('notification.tags_title')" icon="tags" class="mb-3">
    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">{{ __('notification.tags_hint') }}</p>
    <div class="d-flex flex-wrap gap-1 mb-2" style="max-height:220px; overflow:auto;">
        @foreach ($tags as $tag)
            <button type="button" class="btn btn-sm btn-outline-secondary py-0" data-ob-tag="##{{ $tag }}##" title="##{{ $tag }}##"
                    style="font-size:var(--font-size-xs);">{{ (__('notification.tag')[$tag] ?? $tag) }}</button>
        @endforeach
    </div>
    @if (! empty($lists))
        <div class="fw-semibold mb-1" style="font-size:var(--font-size-xs);">{{ __('notification.tags_lists') }}</div>
        <div class="d-flex flex-wrap gap-1 mb-2">
            @foreach ($lists as $list)
                @php($rowTags = \App\Support\Notifications\NotificationCatalogue::LISTS[$list] ?? [])
                <button type="button" class="btn btn-sm btn-outline-primary py-0" style="font-size:var(--font-size-xs);"
                        data-ob-tag="##FOREACH {{ $list }}## {{ collect($rowTags)->map(fn ($t) => '##'.$t.'##')->implode(' ') }} ##ENDFOREACH {{ $list }}##"
                        title="{{ collect($rowTags)->map(fn ($t) => (__('notification.tag')[$t] ?? $t))->implode(', ') }}">
                    <i class="fas fa-redo-alt me-1"></i>{{ __('notification.list.'.$list) }}
                </button>
            @endforeach
        </div>
    @endif
    <p class="text-muted mb-0" style="font-size:var(--font-size-xs);"><i class="fas fa-info-circle me-1"></i>{{ __('notification.tags_condition_hint') }}</p>
</x-ob-card>
