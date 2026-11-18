<?php

// project: OpenBrigade
// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FormModals;
use App\Services\DocumentModelService;
use App\Services\PdfService;
use App\Support\Documents\DocumentTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Administration ▸ Modèles de documents (#118): one editor for every printed document. A model per
 * document type and section (section 0 = the organisation); a section without its own uses its
 * parent's, then the organisation's, then the built-in one. The form opens as ?modal=edit&item=<type>.
 */
class DocumentTemplateController extends Controller
{
    use FormModals;

    public function __construct(private readonly DocumentModelService $models) {}

    /** The list of document types for a section (permission 14); with diplomas only (54), that tab. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission(14)) {
            abort_unless($user->hasPermission(54), 403);

            return redirect()->route('admin.diplomas');
        }
        $section = $this->section($request);
        $this->formModal($request, edit: [fn (string $type) => $this->form($type, $section), ['permission:14']]);

        $rows = [];
        foreach (DocumentTypes::all() as $type => $definition) {
            $model = $this->models->resolve($type, $section);
            $rows[] = (object) [
                'type' => $type, 'label' => $definition['label'], 'model' => $model,
                'own' => $model->id && (int) $model->section_id === $section,
                'from' => $model->id ? (int) $model->section_id : null,
            ];
        }

        return view('admin.document-templates.index', [
            'rows' => $rows, 'section' => $section,
            'sections' => DB::table('section')->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']),
            'sectionNames' => DB::table('section')->pluck('S_CODE', 'S_ID')->all(),
        ]);
    }

    /** The editor of a type for a section (in the modal of the list). */
    public function form(string $type, int $section): View
    {
        $definition = DocumentTypes::get($type);
        abort_if($definition === null, 404);
        $model = $this->models->resolve($type, $section);

        return view('admin.document-templates.form', [
            'type' => $type, 'definition' => $definition, 'model' => $model, 'section' => $section,
            'own' => $model->id && (int) $model->section_id === $section,
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        abort_if(DocumentTypes::get($type) === null, 404);
        $section = $this->section($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'page.format' => ['required', 'in:A4,A5,ID1'],
            'page.orientation' => ['required', 'in:P,L'],
            'page.margins.*' => ['required', 'numeric', 'between:0,100'],
            'header_html' => ['nullable', 'string', 'max:50000'],
            'body_html' => ['nullable', 'string', 'max:300000'],
            'footer_html' => ['nullable', 'string', 'max:50000'],
            'items' => ['nullable', 'string', 'max:100000'],
            'letterhead' => ['nullable', 'boolean'],
            'background' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
            'background_remove' => ['nullable', 'boolean'],
        ]);
        $id = $this->models->save($type, $section, [
            'name' => $data['name'],
            'page' => $data['page'],
            'header_html' => $data['header_html'] ?? '',
            'body_html' => $data['body_html'] ?? '',
            'footer_html' => $data['footer_html'] ?? '',
            'items' => (array) json_decode((string) ($data['items'] ?? '[]'), true),
            'letterhead' => $request->boolean('letterhead'),
        ], (int) $request->user()->P_ID);
        if ($request->hasFile('background')) {
            $this->models->storeBackground($id, $request->file('background'));
        } elseif ($request->boolean('background_remove')) {
            $this->models->deleteBackground($id);
        }

        return redirect()->route('admin.document-templates.index', ['section' => $section, 'modal' => 'edit', 'item' => $type])
            ->with('success', __('document_model.saved'));
    }

    /** The section's own model goes: it inherits again. */
    public function reset(Request $request, string $type): RedirectResponse
    {
        $section = $this->section($request);
        $model = $this->models->resolve($type, $section);
        if ($model->id && (int) $model->section_id === $section) {
            $this->models->delete((int) $model->id);
        }

        return redirect()->route('admin.document-templates.index', ['section' => $section])->with('success', __('document_model.reset_done'));
    }

    /** The model as PDF, tags left as they are (the editor's preview). */
    public function preview(Request $request, string $type): Response
    {
        abort_if(DocumentTypes::get($type) === null, 404);
        $section = $this->section($request);
        $model = $this->models->resolve($type, $section);

        return app(PdfService::class)->download($this->models->render($model, $section, [], [], $model->name), $type.'.pdf', true);
    }

    private function section(Request $request): int
    {
        $sid = (int) $request->query('section', (string) $request->input('section', '0'));

        return $sid > 0 && DB::table('section')->where('S_ID', $sid)->exists() ? $sid : 0;
    }
}
