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

use App\Services\QualificationService;
use App\Services\SectionScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Saisie par compétence" tab of the qualifications page: grant, change or
 * remove one competence for many members at once (legacy save_qualif2.php).
 */
class QualificationBulkController extends Controller
{
    public function __construct(
        private readonly QualificationService $qualifications,
        private readonly SectionScopeService $scope,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $postes = $this->qualifications->editablePostes($user);
        $psId = (int) $request->integer('competence');
        $poste = $postes->firstWhere('PS_ID', $psId) ? $this->qualifications->poste($psId) : null;
        $sectionId = $this->scope->sectionFilter($request);

        return view('personnel.qualifications-bulk', [
            'postes' => $postes,
            'poste' => $poste,
            'sectionId' => $sectionId,
            'sections' => $this->scope->options(),
            'rows' => $poste !== null ? $this->qualifications->bulkRows($user, $poste, $sectionId) : [],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'competence' => ['required', 'integer'],
            'section' => ['nullable', 'integer'],
            'rows' => ['array'],
            'rows.*.changed' => ['nullable', 'boolean'],
            'rows.*.val' => ['required', 'integer', 'in:0,1,2'],
            'rows.*.expiration' => ['nullable', 'date'],
        ]);
        $poste = $this->qualifications->poste((int) $validated['competence']);
        abort_if($poste === null || ! $request->user()->hasPermission((int) ($poste->F_ID ?? 4)), 403);

        $changes = [];
        foreach ($validated['rows'] ?? [] as $pid => $row) {
            if (! empty($row['changed'])) {
                $changes[(int) $pid] = ['val' => (int) $row['val'], 'expiration' => $row['expiration'] ?? null];
            }
        }
        $count = $this->qualifications->bulkSave($request->user(), $poste, $changes);

        return redirect()->route('personnel.qualifications', ['tab' => 'bulk'] + array_filter(['competence' => $poste->PS_ID, 'section' => $validated['section'] ?? null]))
            ->with('success', trans_choice('personnel.bulk_saved', $count, ['count' => $count]));
    }
}
