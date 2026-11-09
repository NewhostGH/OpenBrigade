@extends('layout.app')

@section('title', 'Documents | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[['label' => __('document.title')]]">
    @if ($canEditAny)
        <button type="button" class="btn btn-sm btn-outline-secondary" data-cab-edit aria-pressed="false" data-label="{{ __('document.edit_mode') }}" data-done="{{ __('document.edit_done') }}">
            <i class="fas fa-square-check me-1" aria-hidden="true"></i><span>{{ __('document.edit_mode') }}</span>
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#folderCreateModal">
            <i class="fas fa-folder-plus me-1" aria-hidden="true"></i> {{ __('document.new_folder') }}
        </button>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#docUploadModal">
            <i class="fas fa-upload me-1" aria-hidden="true"></i> {{ __('document.add_doc') }}
        </button>
    @endif
</x-ob-breadcrumb>

<div class="mx-3 ob-cabinet">
    <x-ob-list-search :list="$searchList" :action="route('document.index')" :keep="['section']" :columns-tab="false"
        :export-xls-url="route('document.export', ['format' => 'xlsx'])" :export-csv-url="route('document.export', ['format' => 'csv'])" :export-pdf-url="route('document.export', ['format' => 'pdf'])">
    <x-ob-commandbar table-id="docTable" :total="$documents->total()" :total-label="__('document.item_label')">
        {{-- The cabinet: a wooden frame, one drawer per root folder. Pressing a front slides the drawer open
             (several at once); sub-folders are small drawers that open sideways. --}}
        <div class="ob-cab" data-ob-cab data-open="{{ json_encode($openIds) }}" data-current="{{ $folderId }}">
            @if ($filtering)
                <section class="ob-cab-unit is-open" data-cab-fixed>
                    <div class="ob-cab-tray"><div class="ob-cab-tray-in"><div class="ob-cab-pane">
                        <div class="ob-cab-sheets">
                            @foreach ($matchingFolders as $mf)
                                <a class="ob-cab-hit" href="{{ route('document.index', ['folder' => $mf->DF_ID]) }}"><i class="fas fa-folder" aria-hidden="true"></i>{{ $folderPaths[$mf->DF_ID] }}</a>
                            @endforeach
                            @forelse ($results as $sh)
                                @include('document.partials.cab-sheet', ['sh' => $sh, 'showPath' => true])
                            @empty
                                @if ($matchingFolders->isEmpty())<p class="ob-cab-empty">{{ __('document.no_result') }}</p>@endif
                            @endforelse
                        </div>
                    </div></div></div>
                    <div class="ob-cab-front" aria-hidden="true">
                        <span class="ob-cab-tag">{{ __('document.results') }}<span class="ob-cab-n">{{ count($results) }}</span></span>
                        <span class="ob-cab-handle"></span>
                    </div>
                </section>
            @else
                @foreach ($tree as $node)
                    @php $rid = (int) $node['folder']->DF_ID; @endphp
                    <section class="ob-cab-unit" data-cab-unit="{{ $rid }}">
                        <div class="ob-cab-tray"><div class="ob-cab-tray-in">
                            @include('document.partials.cab-folder', ['node' => $node])
                        </div></div>
                        <div class="ob-cab-front" role="button" tabindex="0" data-cab-toggle="{{ $rid }}" data-cab-drop="{{ $rid }}" aria-expanded="false"
                            @if ($folderRights[$rid]['write'] ?? false) draggable="true" data-cab-folder="{{ $rid }}" data-move-url="{{ route('document.folder.move', $rid) }}" @endif>
                            <span class="ob-cab-tag">{{ $node['folder']->DF_NAME }}@if (($counts[$rid] ?? 0) > 0)<span class="ob-cab-n">{{ $counts[$rid] }}</span>@endif</span>
                            <span class="ob-cab-handle" aria-hidden="true"></span>
                        </div>
                    </section>
                @endforeach
                @if (! empty($byFolder[0]) || $canManage)
                    <section class="ob-cab-unit" data-cab-unit="0">
                        <div class="ob-cab-tray"><div class="ob-cab-tray-in">
                            <div class="ob-cab-pane" data-cab-pane="0" data-cab-drop="0">
                                <div class="ob-cab-sheets">
                                    @forelse ($byFolder[0] ?? [] as $sh)
                                        @include('document.partials.cab-sheet', ['sh' => $sh, 'showPath' => false])
                                    @empty
                                        <p class="ob-cab-empty">{{ __('document.empty_folder') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        </div></div>
                        <div class="ob-cab-front" role="button" tabindex="0" data-cab-toggle="0" data-cab-drop="0" aria-expanded="false">
                            <span class="ob-cab-tag">{{ __('document.loose') }}@if (count($byFolder[0] ?? []) > 0)<span class="ob-cab-n">{{ count($byFolder[0]) }}</span>@endif</span>
                            <span class="ob-cab-handle" aria-hidden="true"></span>
                        </div>
                    </section>
                @endif
                @if ($tree === [] && empty($byFolder[0]) && ! $canManage)
                    <p class="ob-cab-empty">{{ __('document.empty_folder') }}</p>
                @endif
            @endif
        </div>
        @if ($documents->total() > $documents->count())
            <p class="ob-cab-note">{{ __('document.limit_note', ['n' => $documents->count()]) }}</p>
        @endif
        <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'docTable'])</x-slot:actions>
    </x-ob-commandbar>
    </x-ob-list-search>
</div>

@if ($canManage || $canEditAny)
    {{-- Create folder --}}
    <div class="modal fade" id="folderCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('document.folder.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="section_id" value="{{ $sectionId }}">
                <input type="hidden" name="parent_id" value="{{ $folderId }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-folder-plus me-2"></i>{{ __('document.modal_create_folder_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="folderCreateName">{{ __('document.folder_name_label') }}</label>
                    <input type="text" id="folderCreateName" name="name" class="form-control" maxlength="50" required autofocus>
                    @if ($folderId > 0)
                        <p class="text-muted mt-2 mb-0" style="font-size:var(--font-size-xs);">
                            {{ __('document.folder_inherit_note') }}
                        </p>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.create') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Upload document(s) --}}
    <div class="modal fade" id="docUploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('document.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="section_id" value="{{ $sectionId }}">
                <input type="hidden" name="folder_id" value="{{ $folderId }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-upload me-2"></i>{{ __('document.modal_upload_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="docUploadFiles">{{ __('document.upload_files_label') }}</label>
                        <input type="file" id="docUploadFiles" name="userfile[]" class="form-control" multiple required>
                        <div class="form-text">
                            {{ __('document.upload_hint', ['exts' => implode(', ', config('documents.supported_extensions')), 'max' => config('documents.max_size_mb')]) }}
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="docUploadType">{{ __('document.upload_type_label') }}</label>
                        <select id="docUploadType" name="type" class="form-select" required>
                            @foreach ($types as $t)
                                <option value="{{ $t->TD_CODE }}">{{ $t->TD_LIBELLE }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ __('document.upload_visibility_note') }}</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('document.btn_send') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit document (action + fields filled by JS from the clicked row) --}}
    <div class="modal fade" id="docEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="docEditForm">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-pen me-2"></i>{{ __('document.modal_edit_doc_title') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="docEditName">{{ __('document.doc_name_label') }}</label>
                            <input type="text" id="docEditName" name="name" class="form-control" maxlength="120" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="docEditType">{{ __('document.doc_type_label') }}</label>
                            <select id="docEditType" name="type" class="form-select" required>
                                @foreach ($types as $t)
                                    <option value="{{ $t->TD_CODE }}">{{ $t->TD_LIBELLE }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="submit" form="docDeleteForm" class="btn btn-sm btn-outline-danger"
                                data-confirm="{{ __('document.confirm_delete_doc') }}">
                            <i class="fas fa-trash me-1"></i>{{ __('document.btn_delete_doc') }}
                        </button>
                        <span>
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                        </span>
                    </div>
                </form>
                <form method="POST" id="docDeleteForm" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>

    {{-- Rename folder (action + name filled by JS from the clicked button) --}}
    <div class="modal fade" id="folderEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="folderEditForm" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-pen me-2"></i>{{ __('document.modal_rename_folder_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="folderEditName">{{ __('document.folder_name_label') }}</label>
                    <input type="text" id="folderEditName" name="name" class="form-control" maxlength="50" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ACL ("Partager") modal: content loaded into the iframe on demand. --}}
<div class="modal fade" id="aclModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-user-lock me-2"></i>{{ __('document.modal_acl_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="aclFrame" src="" style="width:100%;height:580px;border:none;" title="{{ __('document.modal_acl_title') }}"></iframe>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editModalEl = document.getElementById('folderEditModal');
    var editForm = document.getElementById('folderEditForm');
    var editName = document.getElementById('folderEditName');
    var base = "{{ url('/documents/folders') }}";

    document.querySelectorAll('[data-folder-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            editForm.setAttribute('action', base + '/' + btn.dataset.id);
            editName.value = btn.dataset.name;
            bootstrap.Modal.getOrCreateInstance(editModalEl).show();
        });
    });

    // Document edit modal: fill the form action + fields from the clicked row.
    var docEditModalEl = document.getElementById('docEditModal');
    var docEditForm = document.getElementById('docEditForm');
    var docDeleteForm = document.getElementById('docDeleteForm');
    var docBase = "{{ url('/documents') }}";

    document.querySelectorAll('[data-doc-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            docEditForm.setAttribute('action', docBase + '/' + btn.dataset.id);
            docDeleteForm.setAttribute('action', docBase + '/' + btn.dataset.id);
            docEditForm.querySelector('#docEditName').value = btn.dataset.name || '';
            docEditForm.querySelector('#docEditType').value = btn.dataset.type || '';
            bootstrap.Modal.getOrCreateInstance(docEditModalEl).show();
        });
    });

    // New folder / upload go to the folder the explorer is on.
    var fx = document.querySelector('[data-ob-cab]');
    ['folderCreateModal', 'docUploadModal'].forEach(function (id) {
        var m = document.getElementById(id);
        if (!m || !fx) { return; }
        m.addEventListener('show.bs.modal', function () {
            var f = m.querySelector('input[name="parent_id"], input[name="folder_id"]');
            if (f) { f.value = m.dataset.fxTarget || fx.dataset.current || '0'; }
        });
    });

    // Open the "Partager" (ACL) page in an inline modal iframe.
    var aclModalEl = document.getElementById('aclModal');
    var aclFrame = document.getElementById('aclFrame');
    document.querySelectorAll('[data-acl-window]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            aclFrame.src = link.getAttribute('href');
            bootstrap.Modal.getOrCreateInstance(aclModalEl).show();
        });
    });
    aclModalEl.addEventListener('hidden.bs.modal', function () { aclFrame.src = ''; });
    window.addEventListener('message', function (e) {
        if (e.data === 'acl:close') { bootstrap.Modal.getInstance(aclModalEl)?.hide(); }
    });

});
</script>
@endpush
