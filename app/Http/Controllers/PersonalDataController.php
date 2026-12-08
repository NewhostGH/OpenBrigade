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

use App\Services\PersonalDataService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** GDPR (#7): personal data export and anonymisation of former members. */
class PersonalDataController extends Controller
{
    public function __construct(private readonly PersonalDataService $data) {}

    /** Mon compte ▸ Télécharger mes données. */
    public function mine(Request $request): JsonResponse
    {
        return $this->download((int) $request->user()->P_ID);
    }

    /** A member's data, for their access request (permission 2 in their section). */
    public function member(Request $request, int $id): JsonResponse
    {
        $member = DB::table('pompier')->where('P_ID', $id)->first();
        abort_if($member === null, 404);
        abort_unless($request->user()->hasPermissionInSection(2, (int) $member->P_SECTION), 403);

        return $this->download($id);
    }

    public function anonymise(Request $request, int $id): RedirectResponse
    {
        $member = DB::table('pompier')->where('P_ID', $id)->first();
        abort_if($member === null, 404);
        abort_unless($this->data->canAnonymise($request->user(), $member), 403);
        $this->data->anonymise($id, $request->user());

        return redirect()->route('personnel.show', $id)->with('success', __('gdpr.anonymised'));
    }

    private function download(int $pid): JsonResponse
    {
        Audit::activity('personnel.data_exported', ['person' => $pid, 'by' => (int) auth()->id()]);

        return response()->json($this->data->export($pid), 200, [
            'Content-Disposition' => 'attachment; filename="donnees-personnelles-'.$pid.'-'.now()->format('Ymd').'.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
