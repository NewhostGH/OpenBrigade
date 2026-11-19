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

use App\Services\ActivityStatisticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/** Paramétrage ▸ Types d'activité ▸ Statistiques (#123, legacy upd_type_evenement.php, delete_statistique.php). */
class EventTypeStatisticsController extends Controller
{
    public function __construct(private readonly ActivityStatisticsService $statistics) {}

    public function edit(string $code): View
    {
        $type = $this->type($code);

        return view('admin.references.event-type-statistics', [
            'type' => $type,
            'fields' => $this->statistics->fields($code),
            'usage' => $this->statistics->usage($code),
            'sources' => ActivityStatisticsService::AUTO_SOURCES,
        ]);
    }

    public function store(string $code): RedirectResponse
    {
        $this->type($code);
        $this->statistics->addField($code);

        return redirect()->route('admin.references.event-type.statistics', $code)->with('success', __('admin.references.event_type.stats_added'));
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        $this->type($code);
        $validated = $request->validate([
            'fields' => ['array'],
            'fields.*.label' => ['required', 'string', 'max:40'],
            'fields.*.auto1' => ['nullable', 'string', 'in:'.implode(',', ActivityStatisticsService::AUTO_SOURCES)],
            'fields.*.auto2' => ['nullable', 'string', 'in:'.implode(',', ActivityStatisticsService::AUTO_SOURCES)],
        ]);
        $this->statistics->updateFields($code, $validated['fields'] ?? []);

        return redirect()->route('admin.references.event-type.statistics', $code)->with('success', __('admin.references.event_type.stats_saved'));
    }

    public function destroy(string $code): RedirectResponse
    {
        $this->type($code);
        $this->statistics->deleteLastField($code);

        return redirect()->route('admin.references.event-type.statistics', $code)->with('success', __('admin.references.event_type.stats_deleted'));
    }

    private function type(string $code): stdClass
    {
        $type = DB::table('type_evenement')->where('TE_CODE', $code)->first();
        abort_if($type === null, 404);

        return $type;
    }
}
