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
{{-- The inside of one folder: its tools, its sheets, then its sub-folders as small drawers that slide open sideways
     (any number open at once, each can hold more). Vars: $node; inherited: $byFolder, $folderRights, $counts, $canEditAny. --}}
@php
    $f = $node['folder'];
    $id = (int) $f->DF_ID;
    $r = $folderRights[$id] ?? ['write' => false, 'delete' => false, 'share' => false];
@endphp
<div class="ob-cab-pane" data-cab-pane="{{ $id }}" data-cab-drop="{{ $id }}">
    @if ($r['share'] || $r['write'] || $r['delete'])
        <div class="ob-cab-ftools noprint">
            @if ($r['share'])
                <a href="{{ route('document.acl', ['folder', $id]) }}?window=1" title="{{ __('document.folder_share_title') }}" aria-label="{{ __('document.folder_share_title') }}" data-ob-opens="aclModal" data-ob-url="modal=share-folder&item={{ $id }}" data-acl-window><i class="fas fa-user-lock" aria-hidden="true"></i></a>
            @endif
            @if ($r['write'])
                <button type="button" title="{{ __('document.folder_rename_title') }}" aria-label="{{ __('document.folder_rename_title') }}" data-folder-edit data-id="{{ $id }}" data-name="{{ $f->DF_NAME }}"><i class="fas fa-pen" aria-hidden="true"></i></button>
            @endif
            @if ($r['delete'])
                <form method="POST" action="{{ route('document.folder.destroy', $id) }}" class="d-inline" data-confirm="{{ __('document.confirm_delete_folder') }}">
                    @csrf @method('DELETE')
                    <button type="submit" title="{{ __('document.folder_delete_title') }}" aria-label="{{ __('document.folder_delete_title') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                </form>
            @endif
        </div>
    @endif

    @if (! empty($byFolder[$id]) || $node['children'] === [])
        <div class="ob-cab-sheets">
            @forelse ($byFolder[$id] ?? [] as $sh)
                @include('document.partials.cab-sheet', ['sh' => $sh, 'showPath' => false])
            @empty
                <p class="ob-cab-empty">{{ __('document.empty_folder') }}</p>
            @endforelse
        </div>
    @endif

    @if ($node['children'] !== [])
        <div class="ob-cab-side">
            @foreach ($node['children'] as $child)
                @php $cid = (int) $child['folder']->DF_ID; @endphp
                <div class="ob-cab-sunit" data-cab-unit="{{ $cid }}">
                    @php $cr = $folderRights[$cid] ?? ['write' => false]; @endphp
                    <div class="ob-cab-sfront" role="button" tabindex="0" title="{{ $child['folder']->DF_NAME }}" data-cab-toggle="{{ $cid }}" data-cab-drop="{{ $cid }}" aria-expanded="false"
                        @if ($cr['write']) draggable="true" data-cab-folder="{{ $cid }}" data-move-url="{{ route('document.folder.move', $cid) }}" @endif>
                        @if (($counts[$cid] ?? 0) > 0)<span class="ob-cab-n">{{ $counts[$cid] }}</span>@else<span class="ob-cab-n ob-cab-n-empty" aria-hidden="true"></span>@endif
                        <span class="ob-cab-tag"><span class="ob-cab-tagtext">{{ $child['folder']->DF_NAME }}</span></span>
                        <span class="ob-cab-handle" aria-hidden="true"></span>
                    </div>
                    <div class="ob-cab-stray"><div class="ob-cab-stray-in">
                        @include('document.partials.cab-folder', ['node' => $child])
                    </div></div>
                </div>
            @endforeach
        </div>
    @endif
</div>
