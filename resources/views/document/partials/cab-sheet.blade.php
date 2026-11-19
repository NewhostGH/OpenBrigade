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
{{-- One document as a paper sheet in a drawer. Vars: $sh ['doc', 'actions'], $showPath; inherited: $folderPaths, $canEditAny. --}}
@php $d = $sh['doc']; @endphp
<div class="ob-cab-sheet">
    <div class="ob-doc" @if ($d->can_write) draggable="true" data-cab-doc="{{ $d->D_ID }}" data-move-url="{{ route('document.move', $d->D_ID) }}" @endif>
        <i class="fas fa-paperclip ob-doc-clip" aria-hidden="true"></i>
        @if ($d->can_view)
            <a class="ob-doc-name" href="{{ route('document.download', $d->D_ID) }}">{{ $d->D_NAME }}</a>
        @else
            <span class="ob-doc-name"><i class="fas fa-lock me-1" aria-hidden="true"></i>{{ $d->D_NAME }}</span>
        @endif
        <div class="ob-cab-meta">
            <span>{{ \Carbon\Carbon::parse($d->D_CREATED_DATE)->format('d/m/Y') }}@if ($d->created_by_name) · {{ $d->created_by_name }}@endif</span>
            @if ($showPath && ($folderPaths[(int) $d->DF_ID] ?? '') !== '')
                <a href="{{ route('document.index', ['folder' => $d->DF_ID]) }}"><i class="fas fa-folder" aria-hidden="true"></i> {{ $folderPaths[(int) $d->DF_ID] }}</a>
            @endif
        </div>
        <x-ob-stamp tone="ink">{{ $d->TD_LIBELLE ?? $d->TD_CODE ?? __('common.empty_value') }}</x-ob-stamp>
        <div class="ob-cab-sheet-foot noprint">
            @if ($canEditAny)
                <input type="checkbox" name="ids[]" value="{{ $d->D_ID }}" form="docTable_form" class="docTable-row-check form-check-input ob-cab-pick" aria-label="{{ __('components.select_row') }}">
            @endif
            <span class="ob-cab-sheet-actions">{!! $sh['actions'] !!}</span>
        </div>
    </div>
</div>
