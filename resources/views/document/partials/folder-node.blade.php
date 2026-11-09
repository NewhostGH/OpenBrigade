{{-- Filing-drawer node. Vars (inherited from index): $folderId, $sectionId, $openFolders,
     $canManage, $folderRights, $rows, $documents, $columns, $searchList, $perPage.
     Passed per include: $node (folder = null for the drawer itself), $depth.
     Open dossier = on the path to the current folder; its bar links to the parent (folds it),
     a closed bar links to the folder (opens it). --}}
@php
    $f = $node['folder'];
    $id = $f ? (int) $f->DF_ID : 0;
    $isRoot = $f === null;
    $isOpen = $isRoot || in_array($id, $openFolders, true);
    $isCurrent = $folderId === $id;
    $rights = $folderRights[$id] ?? ['write' => false, 'delete' => false, 'share' => false];
    $parentId = $f ? (int) $f->DF_PARENT : 0;
    $barUrl = $isRoot
        ? route('document.index', ['section' => $sectionId])
        : route('document.index', ['folder' => $isOpen ? $parentId : $id, 'section' => $sectionId]);
    $label = $isRoot ? __('document.root') : $f->DF_NAME;
@endphp
<section class="ob-dossier {{ $isOpen ? 'is-open' : '' }} {{ $isCurrent ? 'is-current' : '' }}" data-depth="{{ $depth }}">
    <div class="ob-dossier-bar">
        @if ($isRoot)
            <span class="ob-dossier-name"><i class="fas fa-box-archive fa-fw me-1" aria-hidden="true"></i>{{ $label }}</span>
        @else
            <a href="{{ $barUrl }}" class="ob-dossier-name" @if ($isOpen) aria-expanded="true" @else aria-expanded="false" @endif>
                <i class="fas fa-folder{{ $isOpen ? '-open' : '' }} fa-fw me-1" aria-hidden="true"></i>{{ $label }}
            </a>
        @endif

        @if (! $isRoot && ($rights['write'] || $rights['share'] || $rights['delete']))
            <span class="ob-dossier-actions">
                @if ($rights['share'])
                    <a href="{{ route('document.acl', ['folder', $id]) }}?window=1" class="btn btn-link btn-sm p-0" title="{{ __('document.folder_share_title') }}" aria-label="{{ __('document.folder_share_title') }}" data-acl-window>
                        <i class="fas fa-user-lock fa-xs" aria-hidden="true"></i>
                    </a>
                @endif
                @if ($rights['write'])
                    <button type="button" class="btn btn-link btn-sm p-0" title="{{ __('document.folder_rename_title') }}" aria-label="{{ __('document.folder_rename_title') }}"
                            data-folder-edit data-id="{{ $id }}" data-name="{{ $f->DF_NAME }}">
                        <i class="fas fa-pen fa-xs" aria-hidden="true"></i>
                    </button>
                @endif
                @if ($rights['delete'])
                    <form method="POST" action="{{ route('document.folder.destroy', $id) }}" class="d-inline" data-confirm="{{ __('document.confirm_delete_folder') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link btn-sm p-0 text-danger" title="{{ __('document.folder_delete_title') }}" aria-label="{{ __('document.folder_delete_title') }}">
                            <i class="fas fa-trash fa-xs" aria-hidden="true"></i>
                        </button>
                    </form>
                @endif
            </span>
        @endif
    </div>

    @if ($isOpen)
        <div class="ob-dossier-body" @if ($isCurrent && $canManage) data-doc-drop @endif>
            @foreach ($node['children'] as $child)
                @include('document.partials.folder-node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach

            @if ($isCurrent)
                <div class="ob-dossier-sheets">
                    <x-ob-commandbar table-id="docTable" :per-page="$perPage" :total="$documents->total()" :total-label="__('document.item_label')">
                        <x-ob-table :columns="$columns" :items="$rows" table-id="docTable" storage-key="docColsV3" :show-select="true" select-id-field="D_ID" :current-order="request('sort')"
                            empty-text="{{ __('document.empty_folder') }}"/>
                        <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'docTable'])</x-slot:actions>
                        <x-slot:pagination>{{ $documents->links() }}</x-slot:pagination>
                    </x-ob-commandbar>
                    @if ($canManage)
                        <p class="ob-dossier-drop text-muted mb-0"><i class="fas fa-file-arrow-up me-1" aria-hidden="true"></i>{{ __('document.drop_hint') }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif
</section>
