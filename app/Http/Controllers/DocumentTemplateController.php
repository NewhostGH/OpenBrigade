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
use App\Models\User;
use App\Services\DiplomaService;
use App\Services\DocumentModelService;
use App\Services\PdfService;
use App\Support\Documents\DocumentTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/**
 * Administration ▸ Modèles de documents (#118): one editor for every printed document. A model per
 * document type and section; a section without its own uses its parent's, up to the root section
 * (section 0, the organisation), then the built-in one. The form opens as ?modal=edit&item=<type>.
 */
class DocumentTemplateController extends Controller
{
    use FormModals;

    public function __construct(private readonly DocumentModelService $models) {}

    /** The list of document types for a section (permission 14); with diplomas only (54), that tab. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission(14) || $user->hasPermission(54), 403);
        $section = $this->section($request);
        $this->formModal($request, edit: [fn (string $type) => $this->form($type, $section), []]);

        $rows = [];
        foreach (DocumentTypes::all() as $type => $definition) {
            if (! $this->may($user, $type, $definition, $section)) {
                continue;
            }
            $model = $this->models->resolve($type, $section);
            $rows[] = (object) [
                'type' => $type, 'label' => $definition['label'], 'model' => $model,
                'own' => $model->id && (int) $model->section_id === $section,
                'from' => $model->id ? (int) $model->section_id : null,
            ];
        }

        return view('admin.document-templates.index', [
            'rows' => $rows, 'section' => $section,
            'sections' => $this->sectionTree(),
            'sectionNames' => DB::table('section')->pluck('S_CODE', 'S_ID')->all(),
        ]);
    }

    /** The editor of a type for a section (in the modal of the list). */
    public function form(string $type, int $section): View
    {
        $definition = $this->allowed(request()->user(), $type, $section);
        $model = $this->models->resolve($type, $section);

        return view('admin.document-templates.form', [
            'type' => $type, 'definition' => $definition, 'model' => $model, 'section' => $section,
            'own' => $model->id && (int) $model->section_id === $section,
            'competence' => $this->competence($type),
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        $section = $this->section($request);
        $this->allowed($request->user(), $type, $section);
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
        // A diploma's print settings belong to its competence, set at the national level.
        $competence = $this->competence($type);
        if ($competence !== null && $section === 0) {
            app(DiplomaService::class)->saveFlags((int) $competence->PS_ID, [
                'PS_PRINTABLE' => $request->boolean('PS_PRINTABLE'), 'PS_NUMERO' => $request->boolean('PS_NUMERO'),
                'PS_PRINT_IMAGE' => $request->boolean('PS_PRINT_IMAGE'),
            ]);
        }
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
        $this->allowed($request->user(), $type, $section);
        $model = $this->models->resolve($type, $section);
        if ($model->id && (int) $model->section_id === $section) {
            $this->models->delete((int) $model->id);
        }

        return redirect()->route('admin.document-templates.index', ['section' => $section])->with('success', __('document_model.reset_done'));
    }

    /** The model as PDF, tags left as they are (the editor's preview). */
    public function preview(Request $request, string $type): Response
    {
        $section = $this->section($request);
        $this->allowed($request->user(), $type, $section);
        $model = $this->models->resolve($type, $section);

        return app(PdfService::class)->download($this->models->render($model, $section, [], [], $model->name), $type.'.pdf', true);
    }

    /**
     * A type's permission at a level (14, diplomas 54) in the section; a national competence's
     * diploma is set at the organisation level only.
     *
     * @param  array{permission: int}  $definition
     */
    private function may(User $user, string $type, array $definition, int $section): bool
    {
        $competence = $this->competence($type);
        if ($competence !== null && (int) $competence->PS_NATIONAL === 1 && $section !== 0) {
            return false;
        }

        return $definition['permission'] === 14 ? $user->hasPermission(14) : $user->hasPermissionInSection($definition['permission'], $section);
    }

    /** @return array{label: string, page: array<string, mixed>, tags: list<string>, letterhead: bool, default: ?string, permission: int, items?: list<array<string, mixed>>} */
    private function allowed(User $user, string $type, int $section): array
    {
        $definition = DocumentTypes::get($type);
        abort_if($definition === null, 404);
        abort_unless($this->may($user, $type, $definition, $section), 403);

        return $definition;
    }

    /** The competence of a diploma type, else null. */
    private function competence(string $type): ?stdClass
    {
        return str_starts_with($type, DocumentTypes::DIPLOMA)
            ? app(DiplomaService::class)->competences()->firstWhere('PS_ID', (int) substr($type, strlen(DocumentTypes::DIPLOMA)))
            : null;
    }

    /** @return list<stdClass> the sections in tree order from the root (section 0), each with its depth */
    private function sectionTree(): array
    {
        $all = DB::table('section')->orderBy('S_ORDER')->orderBy('S_CODE')
            ->get(['S_ID', 'S_PARENT', 'S_CODE', 'S_DESCRIPTION'])->keyBy('S_ID');
        $children = $all->groupBy('S_PARENT');
        $out = [];
        $seen = [];
        $walk = function (stdClass $s, int $depth) use (&$walk, &$out, &$seen, $children): void {
            if (isset($seen[(int) $s->S_ID])) {
                return;
            }
            $seen[(int) $s->S_ID] = true;
            $s->depth = $depth;
            $out[] = $s;
            foreach ($children->get((int) $s->S_ID, []) as $child) {
                $walk($child, $depth + 1);
            }
        };
        // The root section (0) first, then any section whose parent is missing.
        $roots = $all->filter(fn ($s) => (int) $s->S_ID === 0 || ! $all->has((int) $s->S_PARENT))
            ->sortBy(fn ($s) => (int) $s->S_ID === 0 ? 0 : 1);
        foreach ($roots as $root) {
            $walk($root, 0);
        }

        return $out;
    }

    private function section(Request $request): int
    {
        $sid = (int) $request->query('section', (string) $request->input('section', '0'));

        return $sid > 0 && DB::table('section')->where('S_ID', $sid)->exists() ? $sid : 0;
    }
}
