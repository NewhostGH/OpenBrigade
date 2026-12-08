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

use App\Models\User;
use App\Services\VehicleSeatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Activité ▸ Équipages (legacy save_piquet.php / automaticPiquet.php): who
 * sits in each role of each engaged vehicle, per shift. Permission 6 (duty
 * management) or 15 (activity management) in the activity's section.
 */
class EventSeatController extends Controller
{
    public function __construct(private readonly VehicleSeatService $seats) {}

    /** Whether $user may seat people on activity $code. */
    public static function canSeat(User $user, int $sectionId): bool
    {
        return $user->hasPermissionInSection(6, $sectionId) || $user->hasPermissionInSection(15, $sectionId);
    }

    public function assign(Request $request, string $code): RedirectResponse
    {
        $this->authorizeSeat($request, (int) $code);
        $data = $request->validate([
            'EH_ID' => ['required', 'integer'],
            'V_ID' => ['required', 'integer'],
            'ROLE_ID' => ['required', 'integer'],
            'P_ID' => ['nullable', 'integer'],
        ]);
        $person = ! empty($data['P_ID']) ? (int) $data['P_ID'] : null;

        $ok = $this->seats->assign((int) $code, (int) $data['EH_ID'], (int) $data['V_ID'], (int) $data['ROLE_ID'], $person);

        return redirect()->route('event.show', [$code, 'tab' => 'crews'])
            ->with($ok ? 'success' : 'error', __($ok ? 'event.seats_saved' : 'event.seats_refused'));
    }

    public function auto(Request $request, string $code): RedirectResponse
    {
        $this->authorizeSeat($request, (int) $code);
        $result = $this->seats->autoAssign((int) $code);

        $message = trans_choice('event.seats_auto_done', $result['assigned'], ['count' => $result['assigned']]);
        if ($result['missing'] > 0) {
            $message .= ' '.trans_choice('event.seats_auto_missing', $result['missing'], ['count' => $result['missing']]);
        }

        return redirect()->route('event.show', [$code, 'tab' => 'crews'])
            ->with($result['missing'] > 0 ? 'warning' : 'success', $message);
    }

    private function authorizeSeat(Request $request, int $code): void
    {
        $section = DB::table('evenement')->where('E_CODE', $code)->value('S_ID');
        abort_if($section === null, 404);
        abort_unless(self::canSeat($request->user(), (int) $section), 403);
    }
}
