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

use App\Services\EventOptionService;
use App\Services\SelfRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use stdClass;

/** A member registers himself to an activity, or unregisters (legacy evenement_inscription.php). */
class SelfRegistrationController extends Controller
{
    public function __construct(private readonly SelfRegistrationService $registrations) {}

    public function store(Request $request, int $code): RedirectResponse
    {
        $event = $this->event($code);
        $v = $request->validate(['shifts' => ['array'], 'shifts.*' => ['integer']]);
        if (trim((string) ($event->E_CONSIGNES ?? '')) !== '' && ! $request->boolean('instructions')) {
            return back()->with('error', __('event.self_instructions_required'));
        }
        $count = $this->registrations->register($request->user(), $event, array_map('intval', $v['shifts'] ?? []));
        // The registration options answered in the same form.
        app(EventOptionService::class)->saveChoices($code, (int) $request->user()->P_ID, $request->all());

        return redirect()->route('event.show', $code)->with('success', trans_choice('event.self_registered', $count, ['count' => $count]));
    }

    public function destroy(Request $request, int $code): RedirectResponse
    {
        $this->registrations->unregister($request->user(), $this->event($code));

        return redirect()->route('event.show', $code)->with('success', __('event.self_unregistered'));
    }

    private function event(int $code): stdClass
    {
        $event = $this->registrations->event($code);
        abort_if($event === null, 404);

        return $event;
    }
}
