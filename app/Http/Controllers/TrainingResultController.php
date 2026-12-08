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

use App\Services\CompetenceHierarchyService;
use App\Services\DiplomaService;
use App\Services\TrainingResultService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/**
 * Activité ▸ Résultats de formation (#119, legacy evenement_display.php tab 5
 * and evenement_diplome.php).
 */
class TrainingResultController extends Controller
{
    public function __construct(private readonly TrainingResultService $results) {}

    public function show(Request $request, int $code, DiplomaService $diplomas): View
    {
        $event = $this->event($request, $code);
        $training = $this->results->training($event);
        abort_if($training === null, 404);

        return view('event.results', [
            'event' => $event,
            'training' => $training,
            'trainees' => $this->results->trainees($event),
            'editable' => $this->results->canEdit($request->user(), $event),
            'numbered' => $this->results->numbered($event, $training),
            'expirable' => (int) $training->PS_EXPIRABLE === 1,
            'prolongation' => $this->results->prolongationMode((int) $training->PS_ID),
            'printModes' => $diplomas->canPrint($request->user(), $event) ? $diplomas->modes($event) : [],
        ]);
    }

    public function update(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($request, $code);
        abort_unless($this->results->canEdit($request->user(), $event), 403);
        $data = $request->validate([
            'passed' => ['nullable', 'array'],
            'passed.*' => ['integer'],
            'number' => ['nullable', 'array'],
            'number.*' => ['nullable', 'string', 'max:25'],
            'expiry' => ['nullable', 'array'],
            'expiry.*' => ['nullable', 'date'],
            'comment' => ['nullable', 'string', 'max:100'],
        ]);
        $passed = array_map('intval', $data['passed'] ?? []);
        $rows = [];
        foreach (array_unique(array_merge($passed, array_map('intval', array_keys($data['number'] ?? [])))) as $pid) {
            $rows[$pid] = [
                'passed' => in_array($pid, $passed, true),
                'number' => $data['number'][$pid] ?? null,
                'expiry' => $data['expiry'][$pid] ?? null,
            ];
        }
        $prolong = $this->results->prolongationMode((int) $event->PS_ID) === CompetenceHierarchyService::MODE_MANDATORY || $request->boolean('prolong');
        $count = $this->results->save($event, $rows, $data['comment'] ?? null, $prolong, $request->user());

        return redirect()->route('event.results', $code)->with('success', trans_choice('training.saved', $count, ['count' => $count]));
    }

    private function event(Request $request, int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null || ! $this->results->applies($event), 404);
        abort_unless($this->results->canView($request->user(), $event), 403);

        return $event;
    }
}
