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
{{-- Tag picker: inserts ##tag## at the cursor of the editor (ob-notification-editor.js). $tags: [names, lists], default the convention's. --}}
@php
    [$tagNames, $tagLists] = $tags ?? app(\App\Services\ConventionService::class)->tagNames();
    // Tag names hold dots (section.nom): read the label array, not a dotted translation key.
    $tagLabels = (array) __('convention.tag');
    $listLabels = (array) __('convention.list');
@endphp
<x-ob-card :title="__('convention.tags_title')" icon="tags" class="mb-3">
    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">{{ __('convention.tags_hint') }}</p>
    <div class="d-flex flex-wrap gap-1 mb-2" style="max-height:260px; overflow:auto;">
        @foreach ($tagNames as $tag)
            <button type="button" class="btn btn-sm btn-outline-secondary py-0" data-ob-tag="##{{ $tag }}##" title="##{{ $tag }}##"
                    style="font-size:var(--font-size-xs);">{{ $tagLabels[$tag] ?? $tag }}</button>
        @endforeach
    </div>
    @if ($tagLists !== [])
    <div class="fw-semibold mb-1" style="font-size:var(--font-size-xs);">{{ __('convention.tags_lists') }}</div>
    <div class="d-flex flex-wrap gap-1 mb-2">
        @foreach ($tagLists as $list => $rowTags)
            <button type="button" class="btn btn-sm btn-outline-primary py-0" style="font-size:var(--font-size-xs);"
                    data-ob-tag="##FOREACH {{ $list }}####{{ $rowTags[0] }}##, ##ENDFOREACH {{ $list }}##">
                <i class="fas fa-redo-alt me-1"></i>{{ $listLabels[$list] ?? $list }}
            </button>
        @endforeach
    </div>
    @endif
    <p class="text-muted mb-1" style="font-size:var(--font-size-xs);"><i class="fas fa-info-circle me-1"></i>{{ __('convention.tags_condition_hint') }}</p>
    <p class="text-muted mb-0" style="font-size:var(--font-size-xs);"><i class="fas fa-file-alt me-1"></i>{{ __('convention.page_break_hint') }}</p>
</x-ob-card>
