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

use App\Services\OnCallService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

/**
 * Garde ▸ Astreintes: add / edit / delete an on-call period (#120, legacy
 * astreinte_edit.php / astreinte_save.php). Permission 26.
 */
class OnCallController extends Controller
{
    public function __construct(private readonly OnCallService $onCall) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->onCall->save(null, $data, $request->user());

        return $this->back($data)->with('success', __('duty.on_call_saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $entry = $this->find($request, $id);

        return view('duty.on-call-form', $this->formData($entry, $this->onCall->sections($request->user())) + ['defaults' => []]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $entry = $this->find($request, $id);
        $data = $this->validated($request);
        $this->onCall->save($entry, $data, $request->user());

        return $this->back($data)->with('success', __('duty.on_call_saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $entry = $this->find($request, $id);
        $this->onCall->delete($entry);

        return $this->back(['AS_DEBUT' => (string) $entry->AS_DEBUT])->with('success', __('duty.on_call_deleted'));
    }

    private function find(Request $request, int $id): stdClass
    {
        $entry = $this->onCall->entry($id);
        abort_if($entry === null, 404);
        abort_unless($this->onCall->canEdit($request->user(), $entry), 403);

        return $entry;
    }

    /** @param  Collection<int, stdClass>  $sections @return array<string, mixed> */
    private function formData(?stdClass $entry, Collection $sections): array
    {
        $roles = $this->onCall->roles();
        if ($entry !== null && ! $roles->has($entry->GP_ID)) {
            $roles = $roles->put($entry->GP_ID, $this->onCall->roleLabel((int) $entry->GP_ID)); // eBrigade group
        }

        return ['entry' => $entry, 'sections' => $sections, 'roles' => $roles, 'people' => $this->onCall->people()];
    }

    /** @return array{S_ID: int, GP_ID: int, P_ID: int, AS_DEBUT: string, AS_FIN: string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'S_ID' => ['required', 'integer', Rule::in($this->onCall->sections($request->user())->pluck('S_ID')->all())],
            'GP_ID' => ['required', 'integer'],
            'P_ID' => ['required', 'integer', Rule::exists('pompier', 'P_ID')],
            'AS_DEBUT' => ['required', 'date'],
            'AS_FIN' => ['required', 'date', 'after:AS_DEBUT'],
        ], [
            'GP_ID.required' => __('duty.on_call_role_required'),
            'P_ID.required' => __('duty.on_call_person_required'),
            'AS_FIN.after' => __('duty.on_call_end_after'),
        ]);

        return [
            'S_ID' => (int) $data['S_ID'], 'GP_ID' => (int) $data['GP_ID'], 'P_ID' => (int) $data['P_ID'],
            'AS_DEBUT' => Carbon::parse($data['AS_DEBUT'])->format('Y-m-d H:i:s'), 'AS_FIN' => Carbon::parse($data['AS_FIN'])->format('Y-m-d H:i:s'),
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function back(array $data): RedirectResponse
    {
        $d = Carbon::parse((string) $data['AS_DEBUT']);

        return redirect()->route('duty.on-call', ['month' => $d->month, 'year' => $d->year]);
    }
}
