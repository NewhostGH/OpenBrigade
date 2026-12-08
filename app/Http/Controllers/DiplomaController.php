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

use App\Exceptions\UploadRejectedException;
use App\Models\User;
use App\Services\DiplomaService;
use App\Services\SectionScopeService;
use App\Services\TrainingResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Diplomas (#8): Paramétrage ▸ Diplômes (legacy diplome_edit.php, permission
 * 54) and printing from a training activity (legacy pdf_diplome.php).
 */
class DiplomaController extends Controller
{
    public function __construct(
        private readonly DiplomaService $diplomas,
        private readonly SectionScopeService $scope,
    ) {}

    // ── Layout editor ────────────────────────────────────────────────────────

    public function edit(Request $request): View
    {
        $user = $request->user();
        $competences = $this->diplomas->competences();
        $competence = $competences->firstWhere('PS_ID', (int) $request->query('ps')) ?? $competences->first();
        $levels = $this->levels($user, $competence);
        $section = (int) $request->query('section', array_key_first($levels) ?? 0);
        abort_unless($competence === null || isset($levels[$section]), 403);

        return view('admin.diplomas.edit', [
            'competences' => $competences,
            'competence' => $competence,
            'levels' => $levels,
            'section' => $section,
            'layout' => $competence !== null ? $this->diplomas->layout((int) $competence->PS_ID, $section) : [],
            'ownLayout' => $competence !== null && $this->diplomas->hasLayout((int) $competence->PS_ID, $section),
            'background' => $competence !== null && $this->diplomas->backgroundPath((int) $competence->PS_ID) !== null
                ? route('admin.diplomas.background', ['qualification' => $competence->PS_ID, 'v' => time()]) : null,
        ]);
    }

    public function update(Request $request, int $qualification): RedirectResponse
    {
        $user = $request->user();
        $competence = $this->competence($qualification);
        $section = (int) $request->input('section', 0);
        abort_unless(isset($this->levels($user, $competence)[$section]), 403);
        $data = $request->validate([
            'fields' => ['required', 'array', 'size:'.DiplomaService::FIELDS],
            'fields.*.active' => ['nullable', 'boolean'],
            'fields.*.content' => ['required', 'integer', 'in:'.implode(',', DiplomaService::CONTENTS)],
            'fields.*.size' => ['required', 'integer', 'min:0', 'max:'.(count(DiplomaService::SIZES) - 1)],
            'fields.*.style' => ['required', 'integer', 'min:0', 'max:3'],
            'fields.*.font' => ['required', 'integer', 'min:0', 'max:2'],
            'fields.*.x' => ['required', 'numeric', 'min:0', 'max:297'],
            'fields.*.y' => ['required', 'numeric', 'min:0', 'max:210'],
            'fields.*.text' => ['nullable', 'string', 'max:50'],
        ]);
        $this->diplomas->saveLayout($qualification, $section, $data['fields']);
        if ($section === 0) {
            $this->diplomas->saveFlags($qualification, [
                'PS_PRINTABLE' => $request->boolean('PS_PRINTABLE'), 'PS_NUMERO' => $request->boolean('PS_NUMERO'),
                'PS_PRINT_IMAGE' => $request->boolean('PS_PRINT_IMAGE'),
            ]);
        }

        return redirect()->route('admin.diplomas', ['ps' => $qualification, 'section' => $section])->with('success', __('diploma.saved'));
    }

    public function reset(Request $request, int $qualification): RedirectResponse
    {
        $section = (int) $request->input('section', 0);
        abort_unless($section > 0 && isset($this->levels($request->user(), $this->competence($qualification))[$section]), 403);
        $this->diplomas->resetLayout($qualification, $section);

        return redirect()->route('admin.diplomas', ['ps' => $qualification, 'section' => $section])->with('success', __('diploma.reset_done'));
    }

    public function backgroundStore(Request $request, int $qualification): RedirectResponse
    {
        $this->competence($qualification);
        abort_unless($request->user()->hasPermissionInSection(54, 0), 403);
        $request->validate(['background' => ['required', 'file']]);
        try {
            $this->diplomas->storeBackground($qualification, $request->file('background'));
        } catch (UploadRejectedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.diplomas', ['ps' => $qualification])->with('success', __('diploma.background_saved'));
    }

    public function backgroundDestroy(Request $request, int $qualification): RedirectResponse
    {
        abort_unless($request->user()->hasPermissionInSection(54, 0), 403);
        $this->diplomas->deleteBackground($qualification);

        return redirect()->route('admin.diplomas', ['ps' => $qualification])->with('success', __('diploma.background_deleted'));
    }

    /** The background image (also drawn on printed diplomas, hence permission 0). */
    public function background(int $qualification): BinaryFileResponse
    {
        $path = $this->diplomas->backgroundPath($qualification);
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=300']);
    }

    // ── Printing ─────────────────────────────────────────────────────────────

    /** Diplomas of a training activity (legacy pdf_diplome.php modes 1 to 4). */
    public function print(Request $request, int $code, string $mode): JsonResponse
    {
        $event = $this->event($code);
        abort_unless(in_array($mode, $this->diplomas->modes($event), true), 404);
        abort_unless($this->diplomas->canPrint($request->user(), $event), 403);

        return response()->json($this->diplomas->printData($event, $mode, null, $request->user()));
    }

    /** A member's duplicata (preview mode): their own, or with the print permission. */
    public function duplicata(Request $request, int $personnel, int $code): JsonResponse
    {
        $event = $this->event($code);
        $user = $request->user();
        abort_unless(in_array('preview', $this->diplomas->modes($event), true) || in_array('full', $this->diplomas->modes($event), true), 404);
        abort_unless($personnel === (int) $user->P_ID || $this->diplomas->canPrint($user, $event), 403);

        return response()->json($this->diplomas->printData($event, 'preview', $personnel, $user));
    }

    private function event(int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null || ! app(TrainingResultService::class)->applies($event), 404);

        return $event;
    }

    private function competence(int $ps): stdClass
    {
        $competence = $this->diplomas->competences()->firstWhere('PS_ID', $ps);
        abort_if($competence === null, 404);

        return $competence;
    }

    /**
     * Levels the user may edit: national (permission 54 at the root), and the
     * sections where they hold 54, for a competence that is not national.
     *
     * @return array<int, string>
     */
    private function levels(User $user, ?stdClass $competence): array
    {
        $levels = [];
        if ($user->hasPermissionInSection(54, 0)) {
            $levels[0] = __('diploma.national');
        }
        if ($competence !== null && (int) $competence->PS_NATIONAL === 0) {
            $visible = $this->scope->visibleSectionIds();
            $sections = DB::table('section')->where('S_ID', '>', 0)->when($visible !== null, fn ($q) => $q->whereIn('S_ID', $visible))
                ->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']);
            foreach ($sections as $s) {
                if ($user->hasPermissionInSection(54, (int) $s->S_ID)) {
                    $levels[(int) $s->S_ID] = trim($s->S_CODE.' - '.$s->S_DESCRIPTION, ' -');
                }
            }
        }

        return $levels;
    }
}
