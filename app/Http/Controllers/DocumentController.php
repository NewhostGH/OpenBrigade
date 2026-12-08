<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UsesListSearch;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use App\Models\DocumentFolder;
use App\Models\ObDocumentAcl;
use App\Services\DocumentService;
use App\Services\ListSearch\Lists\DocumentList;
use App\Services\ListSearch\ListSearchService;
use App\Services\PhotoService;
use App\Services\SectionScopeService;
use App\Services\TableExportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Section document library: browse folders and documents, download files.
 * All query/business logic lives in {@see DocumentService}; this controller
 * stays thin (CONVENTIONS §3). Upload/edit/folder management is permission 47.
 */
class DocumentController extends Controller
{
    use UsesListSearch;

    public function __construct(
        private readonly DocumentService $documents,
        private readonly SectionScopeService $sectionScope,
    ) {}

    public function index(Request $request, DocumentList $list, ListSearchService $search): View
    {
        $user = $request->user();
        $sectionId = $this->resolveSectionId($request);
        $folderId = (int) $request->integer('folder', 0);

        // The search (bar + criteria) turns the cabinet into one drawer of results.
        $filtering = $search->quick($request) !== '' || $search->criteria($list, $request) !== [];
        $quick = $search->quick($request);

        $folders = $this->documents->folders($sectionId);
        // The whole library in one go (the tree opens and folds in the browser).
        $documents = $this->documents->documents($user, $sectionId, null, 'ALL', $this->refine($request, $list), self::TREE_LIMIT);
        $rows = collect($documents->items());

        $folderRights = $folders->mapWithKeys(fn ($f) => [(int) $f->DF_ID => [
            'write' => $this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, (int) $f->DF_ID, ObDocumentAcl::RIGHT_WRITE, $sectionId),
            'delete' => $this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, (int) $f->DF_ID, ObDocumentAcl::RIGHT_DELETE, $sectionId),
            'share' => $this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, (int) $f->DF_ID, ObDocumentAcl::RIGHT_SHARE, $sectionId),
        ]])->all();
        // May the user add to the library root? ACL write on it, else the legacy permission (47).
        $canManage = $this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, 0, ObDocumentAcl::RIGHT_WRITE, $sectionId);

        $sheetOf = fn ($d) => ['doc' => $d, 'actions' => $this->rowActions($d, $sectionId)];
        $byFolder = $rows->groupBy(fn ($d) => (int) $d->DF_ID)
            ->map(fn ($g) => $g->sortBy(fn ($d) => mb_strtolower($d->D_NAME))->map($sheetOf)->values()->all())->all();

        $paths = [];
        $crumbsOf = [];
        foreach ($folders as $f) {
            $crumbsOf[(int) $f->DF_ID] = $this->documents->breadcrumb($folders, (int) $f->DF_ID);
            $paths[(int) $f->DF_ID] = implode(' › ', array_column($crumbsOf[(int) $f->DF_ID], 'name'));
        }
        // Documents in each folder and everything below it (the number on the name tag).
        $tree = $this->documents->folderTree($folders);
        $counts = [];
        $count = function (array $nodes) use (&$count, &$counts, $byFolder): int {
            $sum = 0;
            foreach ($nodes as $n) {
                $id = (int) $n['folder']->DF_ID;
                $counts[$id] = count($byFolder[$id] ?? []) + $count($n['children']);
                $sum += $counts[$id];
            }

            return $sum;
        };
        $count($tree);
        $matchingFolders = $quick !== '' && $search->criteria($list, $request) === []
            ? $folders->filter(fn ($f) => mb_stripos($f->DF_NAME, $quick) !== false)->values()
            : collect();

        return view('document.index', [
            'tree' => $tree,
            'counts' => $counts,
            'crumbsOf' => $crumbsOf,
            'openIds' => $this->documents->openFolderIds($folders, $folderId),
            'folderId' => $folderId,
            'folderPaths' => $paths,
            'byFolder' => $byFolder,
            'results' => $rows->map($sheetOf)->all(),
            'matchingFolders' => $matchingFolders,
            'filtering' => $filtering,
            'documents' => $documents,
            'types' => $this->documents->types(),
            'folders' => $folders,
            'sectionId' => $sectionId,
            'searchList' => $list,
            'canManage' => $canManage,
            'folderRights' => $folderRights,
            'canEditAny' => $canManage || $rows->contains(fn ($r) => (bool) ($r->can_write ?? false)) || collect($folderRights)->contains(fn ($r) => $r['write']),
        ]);
    }

    /** Most documents the explorer loads at once (the tree is folded in the browser, not paged). */
    private const TREE_LIMIT = 1000;

    /** Upload one or more files to the current section/folder (permission 47). */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $v = $request->validated();
        $sectionId = (int) $v['section_id'];
        $folderId = (int) ($v['folder_id'] ?? 0);
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($request->user(), ObDocumentAcl::TYPE_FOLDER, $folderId, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        foreach ($request->file('userfile') as $file) {
            $this->documents->storeUpload($sectionId, $folderId, $file, $v['type'], (int) $request->user()->P_ID);
        }

        return $this->backToFolder($sectionId, $folderId, 'success', __('messages.document.document_ajoute'));
    }

    /** Edit a document: change its type/security, optionally move it (permission 47). */
    public function update(Request $request, Document $document): RedirectResponse
    {
        abort_unless($this->isLibraryDocument($document), 404);
        $sectionId = (int) $document->S_ID;
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($request->user(), ObDocumentAcl::TYPE_DOCUMENT, (int) $document->D_ID, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'exists:type_document,TD_CODE'],
            'folder_id' => ['nullable', 'integer'],
        ]);
        // The edit form no longer moves a document (drag it onto a folder instead).
        $folderId = array_key_exists('folder_id', $v) ? (int) $v['folder_id'] : (int) $document->DF_ID;

        $this->documents->updateDocument($document, $v['name'], $v['type'], $folderId);

        return $this->backToFolder($sectionId, $folderId, 'success', __('messages.document.document_mis_jour'));
    }

    /** Delete a document and its file (permission 47). */
    /** Move a document to another folder (drag and drop in the cabinet). */
    public function move(Request $request, Document $document): JsonResponse
    {
        abort_unless($this->isLibraryDocument($document), 404);
        $sectionId = (int) $document->S_ID;
        $user = $request->user();
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($user, ObDocumentAcl::TYPE_DOCUMENT, (int) $document->D_ID, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        $target = (int) $request->validate(['folder_id' => ['required', 'integer', 'min:0']])['folder_id'];
        abort_if($target > 0 && ! DocumentFolder::where('DF_ID', $target)->where('S_ID', $sectionId)->exists(), 422);
        abort_unless($this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, $target, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        if ($target !== (int) $document->DF_ID) {
            if (Document::where('S_ID', $sectionId)->where('DF_ID', $target)->where('D_NAME', $document->D_NAME)->where('D_ID', '!=', $document->D_ID)->exists()) {
                return response()->json(['message' => __('document.move_exists', ['name' => $document->D_NAME])], 422);
            }
            $this->documents->updateDocument($document, (string) $document->D_NAME, (string) $document->TD_CODE, $target);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Document $document): RedirectResponse
    {
        abort_unless($this->isLibraryDocument($document), 404);
        $sectionId = (int) $document->S_ID;
        $folderId = (int) $document->DF_ID;
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize(request()->user(), ObDocumentAcl::TYPE_DOCUMENT, (int) $document->D_ID, ObDocumentAcl::RIGHT_DELETE, $sectionId), 403);

        $this->documents->deleteDocument($document);

        return $this->backToFolder($sectionId, $folderId, 'success', __('messages.document.document_supprime'));
    }

    /** Export the current folder's documents as XLSX or CSV (visible columns). */
    public function export(Request $request, string $format, DocumentList $list)
    {
        abort_unless(in_array($format, ['xlsx', 'csv', 'pdf'], true), 404);

        $sectionId = $this->resolveSectionId($request);
        $folderId = (int) $request->integer('folder', 0);
        $typeCode = $request->string('type', 'ALL')->toString() ?: 'ALL';

        $rows = $this->documents->documentsForExport($sectionId, $folderId, $typeCode,
            $this->refine($request, $list, fn ($q) => $q->orderBy('d.D_NAME')));

        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->columns($sectionId));
        $filename = 'Documents_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $rows, $filename),
            'pdf' => $service->toPdf($columns, $rows, $filename, __('messages.document.bibliotheque')),
            default => $service->toXlsx($columns, $rows, $filename, ['sheetTitle' => 'Documents']),
        };
    }

    /** Active section: the navbar-chosen one when allowed, else the home section. */
    private function resolveSectionId(Request $request): int
    {
        $requested = $this->sectionScope->sectionFilter($request);
        if ($requested !== null && $requested >= 0 && $this->sectionScope->canChoose($requested)) {
            return $requested;
        }

        return (int) ($this->sectionScope->defaultSectionId() ?? $request->user()->P_SECTION);
    }

    /** Create a folder in the current section/folder (permission 47). */
    public function folderStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'section_id' => ['required', 'integer'],
            'parent_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:50'],
        ]);

        $sectionId = (int) $v['section_id'];
        $parentId = (int) ($v['parent_id'] ?? 0);
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($request->user(), ObDocumentAcl::TYPE_FOLDER, $parentId, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        $name = $this->documents->sanitizeFolderName($v['name']);
        if ($name === '') {
            return $this->backToFolder($sectionId, $parentId, 'error', __('messages.document.nom_dossier_invalide'));
        }
        if ($this->documents->folderNameExists($sectionId, $parentId, $name)) {
            return $this->backToFolder($sectionId, $parentId, 'error', __('messages.document.dossier_porte_deja_nom_ici'));
        }

        $this->documents->createFolder($sectionId, $parentId, $name, (int) $request->user()->P_ID);

        return $this->backToFolder($sectionId, $parentId, 'success', __('messages.document.folder_created', ['name' => $name]));
    }

    /** Rename a folder (permission 47). */
    public function folderUpdate(Request $request, DocumentFolder $folder): RedirectResponse
    {
        $v = $request->validate(['name' => ['required', 'string', 'max:50']]);
        $sectionId = (int) $folder->S_ID;
        $parentId = (int) $folder->DF_PARENT;
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($request->user(), ObDocumentAcl::TYPE_FOLDER, (int) $folder->DF_ID, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        $name = $this->documents->sanitizeFolderName($v['name']);
        if ($name === '') {
            return $this->backToFolder($sectionId, $parentId, 'error', __('messages.document.nom_dossier_invalide'));
        }
        if ($this->documents->folderNameExists($sectionId, $parentId, $name, (int) $folder->DF_ID)) {
            return $this->backToFolder($sectionId, $parentId, 'error', __('messages.document.dossier_porte_deja_nom_ici'));
        }

        $this->documents->renameFolder($folder, $name);

        return $this->backToFolder($sectionId, $parentId, 'success', __('messages.document.dossier_renomme'));
    }

    /** Delete an empty folder (permission 47). */
    /** Move a folder under another one (0 = a root folder), by drag and drop in the cabinet. */
    public function folderMove(Request $request, DocumentFolder $folder): JsonResponse
    {
        $sectionId = (int) $folder->S_ID;
        $user = $request->user();
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, (int) $folder->DF_ID, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        $target = (int) $request->validate(['parent_id' => ['required', 'integer', 'min:0']])['parent_id'];
        abort_if($target > 0 && ! DocumentFolder::where('DF_ID', $target)->where('S_ID', $sectionId)->exists(), 422);
        abort_unless($this->documents->authorize($user, ObDocumentAcl::TYPE_FOLDER, $target, ObDocumentAcl::RIGHT_WRITE, $sectionId), 403);

        if ($target === (int) $folder->DF_PARENT) {
            return response()->json(['ok' => true]);
        }
        // A folder cannot go into itself or into one of its own sub-folders.
        $folders = $this->documents->folders($sectionId);
        if (in_array((int) $folder->DF_ID, array_column($this->documents->breadcrumb($folders, $target), 'id'), true)) {
            return response()->json(['message' => __('document.move_folder_inside')], 422);
        }
        if ($this->documents->folderNameExists($sectionId, $target, (string) $folder->DF_NAME, (int) $folder->DF_ID)) {
            return response()->json(['message' => __('document.move_folder_exists', ['name' => $folder->DF_NAME])], 422);
        }
        $folder->update(['DF_PARENT' => $target]);

        return response()->json(['ok' => true]);
    }

    public function folderDestroy(DocumentFolder $folder): RedirectResponse
    {
        $sectionId = (int) $folder->S_ID;
        $parentId = (int) $folder->DF_PARENT;
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->authorize(request()->user(), ObDocumentAcl::TYPE_FOLDER, (int) $folder->DF_ID, ObDocumentAcl::RIGHT_DELETE, $sectionId), 403);

        if (! $this->documents->folderIsEmpty($folder)) {
            return $this->backToFolder($sectionId, (int) $folder->DF_ID, 'error',
                __('messages.document.dossier_non_vide_videz_avant'));
        }

        $folder->delete();

        return $this->backToFolder($sectionId, $parentId, 'success', __('messages.document.dossier_supprime'));
    }

    private function backToFolder(int $sectionId, int $folderId, string $flash, string $message): RedirectResponse
    {
        return redirect()
            ->route('document.index', array_filter(['folder' => $folderId ?: null, 'section' => $sectionId]))
            ->with($flash, $message);
    }

    /** Stream a library document: permission, type/doc security and section checked. */
    public function download(Request $request, Document $document): BinaryFileResponse
    {
        $user = $request->user();
        $sectionId = (int) $document->S_ID;

        // Only library documents are served here (entity files use their own paths).
        abort_unless($this->isLibraryDocument($document), 404);
        abort_unless($this->sectionScope->allows($sectionId), 403);
        abort_unless($this->documents->canDownload($user, $document, $sectionId), 403);

        $path = $this->documents->existingFilePath($sectionId, (int) $document->DF_ID, $document->D_NAME);
        abort_unless($path !== null, 404);

        // PDFs open inline; everything else downloads as an attachment.
        $inline = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf';

        return response()->file($path, [
            'Content-Disposition' => ($inline ? 'inline' : 'attachment')
                .'; filename="'.basename($document->D_NAME).'"',
        ]);
    }

    /** A document not attached to any entity (event, person, vehicle…). */
    private function isLibraryDocument(Document $document): bool
    {
        return (int) $document->E_CODE === 0 && (int) $document->P_ID === 0
            && (int) $document->V_ID === 0 && (int) $document->M_ID === 0
            && (int) $document->NF_ID === 0 && (int) $document->VI_ID === 0
            && (int) $document->EL_ID === 0;
    }

    /** The list search (bar, criteria, sort) for the listing query. */
    private function refine(Request $request, DocumentList $list, ?callable $fallback = null): callable
    {
        return fn ($q) => $this->listSearch($q, $list, $request, $fallback ?? fn ($q) => $q->orderByDesc('d.D_CREATED_DATE'));
    }

    /**
     * Column definitions for the explorer table: rows are sub-folders
     * (is_folder = true) and documents together. Reused by the export.
     */
    private function columns(int $sectionId): array
    {
        $isFolder = fn ($d) => (bool) ($d->is_folder ?? false);
        $folderUrl = fn ($d) => route('document.index', ['folder' => $d->DF_ID, 'section' => $sectionId]);

        return [
            ['key' => 'icon', 'label' => '', 'type' => 'html', 'alwaysVisible' => true,
                'cardShow' => true, 'thWidth' => '34px', 'exportable' => false,
                'value' => fn ($d) => $isFolder($d)
                    ? '<i class="fas fa-folder" style="color:var(--ob-folder)"></i>'
                    : '<i class="fas '.$this->documents->fileIcon($d->D_NAME).'"></i>'],
            ['key' => 'name', 'sortField' => 'name', 'label' => __('document.col_name'), 'type' => 'html', 'alwaysVisible' => true, 'cardShow' => true,
                'value' => fn ($d) => $isFolder($d)
                    ? '<a href="'.e($folderUrl($d)).'" class="fw-semibold text-decoration-none">'.e($d->D_NAME).'</a>'
                    : ($d->can_view
                        ? '<a href="'.e(route('document.download', $d->D_ID)).'" class="text-decoration-none">'.e($d->D_NAME).'</a>'
                        : e($d->D_NAME)),
                'exportable' => true, 'exportValue' => fn ($d) => $d->D_NAME],
            ['key' => 'type', 'sortField' => 'type', 'label' => __('document.col_type'), 'type' => 'text',
                'value' => fn ($d) => $isFolder($d) ? __('document.col_folder') : ($d->TD_LIBELLE ?? $d->TD_CODE ?? __('common.empty_value')),
                'exportable' => true, 'exportValue' => fn ($d) => $isFolder($d) ? __('document.col_folder') : ($d->TD_LIBELLE ?? '')],
            ['key' => 'created_by', 'sortField' => 'created_by', 'label' => __('document.col_added_by'), 'type' => 'text',
                'value' => fn ($d) => $isFolder($d) ? __('common.empty_value') : ($d->created_by_name ?: __('common.empty_value')),
                'exportable' => true, 'exportValue' => fn ($d) => $isFolder($d) ? '' : ($d->created_by_name ?? '')],
            ['key' => 'date', 'sortField' => 'date', 'label' => __('document.col_date'), 'type' => 'date',
                'value' => fn ($d) => $isFolder($d) ? null : $d->D_CREATED_DATE,
                'exportable' => true, 'exportValue' => fn ($d) => (! $isFolder($d) && $d->D_CREATED_DATE) ? Carbon::parse($d->D_CREATED_DATE)->format('d/m/Y') : ''],
            ['key' => 'actions', 'label' => '', 'type' => 'html', 'alwaysVisible' => true, 'exportable' => false,
                'value' => fn ($d) => $this->rowActions($d, $sectionId)],
        ];
    }

    /** The action buttons for one explorer row (folder or document). */
    private function rowActions(object $d, int $sectionId): string
    {
        if ($d->is_folder ?? false) {
            $fid = (int) $d->DF_ID;
            $out = '<a href="'.e(route('document.index', ['folder' => $fid, 'section' => $sectionId])).'" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Ouvrir"><i class="fas fa-arrow-right fa-xs"></i></a>';
            if ($d->can_write ?? false) {
                $out .= ' <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Renommer" data-folder-edit data-id="'.$fid.'" data-name="'.e($d->D_NAME).'"><i class="fas fa-pen fa-xs"></i></button>';
            }
            if ($d->can_share ?? false) {
                $out .= ' '.$this->shareLink(ObDocumentAcl::TYPE_FOLDER, $fid);
            }
            if ($d->can_delete ?? false) {
                $out .= ' '.$this->deleteForm(route('document.folder.destroy', $fid), __('messages.document.supprimer_dossier_il_doit_etre'));
            }

            return $out;
        }

        $ext = strtolower(pathinfo($d->D_NAME, PATHINFO_EXTENSION));
        $isImage = in_array($ext, PhotoService::IMAGE_EXTENSIONS, true);
        $dlUrl = e(route('document.download', $d->D_ID));

        if ($d->can_view ?? false) {
            $out = '<a href="'.$dlUrl.'" class="btn btn-sm btn-outline-secondary py-0 px-1" title="'.e(__('common.download')).'"><i class="fas fa-download fa-xs"></i></a>';
            if ($isImage) {
                $out .= __('messages.document.button_type_button_class_btn')
                    .' data-lb-src="'.$dlUrl.'" data-lb-title="'.e($d->D_NAME).'">'
                    .'<i class="fas fa-eye fa-xs"></i></button>';
            }
        } else {
            $out = __('messages.document.span_class_text_muted_title');
        }
        if ($d->can_write ?? false) {
            $out .= ' <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Renommer / modifier"'
                .' data-doc-edit data-id="'.$d->D_ID.'" data-name="'.e($d->D_NAME).'" data-type="'.e($d->TD_CODE).'" data-folder="'.(int) $d->DF_ID.'">'
                .'<i class="fas fa-pen fa-xs"></i></button>';
        }
        if ($d->can_share ?? false) {
            $out .= ' '.$this->shareLink(ObDocumentAcl::TYPE_DOCUMENT, (int) $d->D_ID);
        }
        if ($d->can_delete ?? false) {
            $out .= ' '.$this->deleteForm(route('document.destroy', $d->D_ID), __('messages.document.supprimer_definitivement_document'));
        }

        return $out;
    }

    /** Share link that opens the ACL page in a popup window. */
    private function shareLink(string $type, int $id): string
    {
        return '<a href="'.e(route('document.acl', [$type, $id]).'?window=1').'" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Partager" data-acl-window><i class="fas fa-user-lock fa-xs"></i></a>';
    }

    /** Inline DELETE form (confirmed client-side via data-confirm). */
    private function deleteForm(string $action, string $confirm): string
    {
        return '<form method="POST" action="'.e($action).'" class="d-inline" data-confirm="'.e($confirm).'">'
            .csrf_field().method_field('DELETE')
            .'<button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="'.e(__('common.delete')).'"><i class="fas fa-trash fa-xs"></i></button></form>';
    }
}
