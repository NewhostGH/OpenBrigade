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
use App\Models\DocumentType;
use App\Services\DocumentService;
use App\Services\ListSearch\Lists\DocumentTypeList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Document type & security configuration: manage `type_document` (category,
 * required feature to view, syndicate flag) for the library. Permission 47.
 * The per-document security levels (`document_security`) are shown read-only as
 * reference data.
 */
class DocumentTypeController extends Controller
{
    use UsesListSearch;

    public function __construct(private readonly DocumentService $documents) {}

    public function index(Request $request, DocumentTypeList $list): View
    {
        $features = $this->documents->features();
        $all = $this->columns($features->pluck('F_LIBELLE', 'F_ID')->all());

        return view('document.types', [
            'types' => $this->documents->manageableTypes(
                fn ($q) => $this->listSearch($q, $list, $request, fn ($q) => $q->orderBy('TD_LIBELLE'))),
            'features' => $features,
            'searchList' => $list,
            'columns' => $this->shownColumns($list, $all),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'code' => ['required', 'string', 'max:5', 'unique:type_document,TD_CODE'],
            'libelle' => ['required', 'string', 'max:50'],
            'security' => ['nullable', 'integer'],
            'syndicate' => ['nullable', 'boolean'],
        ]);

        DocumentType::create([
            'TD_CODE' => strtoupper($v['code']),
            'TD_LIBELLE' => $v['libelle'],
            'TD_SECURITY' => (int) ($v['security'] ?? 0),
            'TD_SYNDICATE' => (int) ($v['syndicate'] ?? 0),
        ]);

        return redirect()->route('admin.references.document-type')->with('success', __('messages.document_type.type_cree'));
    }

    public function update(Request $request, DocumentType $type): RedirectResponse
    {
        $v = $request->validate([
            'libelle' => ['required', 'string', 'max:50'],
            'security' => ['nullable', 'integer'],
            'syndicate' => ['nullable', 'boolean'],
        ]);

        $type->update([
            'TD_LIBELLE' => $v['libelle'],
            'TD_SECURITY' => (int) ($v['security'] ?? 0),
            'TD_SYNDICATE' => (int) ($v['syndicate'] ?? 0),
        ]);

        return redirect()->route('admin.references.document-type')->with('success', __('messages.document_type.type_mis_jour'));
    }

    public function destroy(DocumentType $type): RedirectResponse
    {
        if ($this->documents->typeInUse($type->TD_CODE)) {
            return redirect()->route('admin.references.document-type')
                ->with('error', __('messages.document_type.type_utilise_par_documents_ou'));
        }

        $type->delete();

        return redirect()->route('admin.references.document-type')->with('success', __('messages.document_type.type_supprime'));
    }

    /**
     * @param  array<int|string,string>  $featureLabels  F_ID => label
     */
    private function columns(array $featureLabels): array
    {
        return [
            ['key' => 'code', 'sortField' => 'code', 'label' => __('document.types_col_code'), 'type' => 'text',
                'value' => fn ($t) => $t->TD_CODE],
            ['key' => 'libelle', 'sortField' => 'libelle', 'label' => __('document.types_col_label'), 'type' => 'text',
                'value' => fn ($t) => $t->TD_LIBELLE],
            ['key' => 'security', 'sortField' => 'security', 'label' => __('document.types_col_security'), 'type' => 'text',
                'value' => fn ($t) => (int) $t->TD_SECURITY === 0 ? __('document.type_security_public') : ($featureLabels[(int) $t->TD_SECURITY] ?? 'F_ID '.$t->TD_SECURITY)],
            ['key' => 'syndicate', 'sortField' => 'syndicate', 'label' => __('document.types_col_syndicate'), 'type' => 'badge',
                'value' => fn ($t) => (int) $t->TD_SYNDICATE === 1 ? 'oui' : 'non',
                'badgeMap' => ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']]],
        ];
    }
}
