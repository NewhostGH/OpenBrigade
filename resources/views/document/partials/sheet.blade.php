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
{{-- One document as a paper sheet. Vars: $d (row), $actions (button html), $byType, $folderNames,
     $sectionId, $canManage, $canEditAny; the tick box joins the bulk form docTable_form. --}}
<div class="ob-cab-sheet">
    <div class="ob-doc">
        <i class="fas fa-paperclip ob-doc-clip" aria-hidden="true"></i>
        @if ($d->can_view)
            <a class="ob-doc-name" href="{{ route('document.download', $d->D_ID) }}">{{ $d->D_NAME }}</a>
        @else
            <span class="ob-doc-name">{{ $d->D_NAME }}</span>
        @endif
        <div class="ob-cab-meta">
            @if ($byType)
                <a href="{{ route('document.index', ['folder' => $d->DF_ID, 'section' => $sectionId]) }}"><i class="fas fa-folder" aria-hidden="true"></i> {{ $folderNames[$d->DF_ID] ?? __('document.root') }}</a>
            @else
                <span>{{ $d->TD_LIBELLE ?? $d->TD_CODE }}</span>
            @endif
            <span>{{ \Carbon\Carbon::parse($d->D_CREATED_DATE)->format('d/m/Y') }}</span>
        </div>
        <div class="ob-cab-sheet-foot noprint">
            @if ($canEditAny || $canManage)
                <input type="checkbox" name="ids[]" value="{{ $d->D_ID }}" form="docTable_form" class="docTable-row-check form-check-input" aria-label="{{ __('components.select_row') }}">
            @endif
            <span class="ob-cab-sheet-actions">{!! $actions !!}</span>
        </div>
    </div>
</div>
