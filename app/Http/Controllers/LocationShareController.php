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

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Services\LocationShareService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Locate a member on request (#122): the manager's ask (member file, ?modal=add-location-request), the
 * member's consent page reached from the message link, and the withdrawal from Mon compte.
 */
class LocationShareController extends Controller
{
    public function __construct(private readonly LocationShareService $locate) {}

    /** Membres ▸ Géolocalisation: the member is chosen in the dialog. */
    public function storeChosen(Request $request): RedirectResponse
    {
        $personnel = Personnel::find((int) $request->validate(['person_id' => ['required', 'integer']])['person_id']);
        abort_if($personnel === null, 404);

        return $this->store($request, $personnel);
    }

    /** Permission 41 in the member's section. */
    public function store(Request $request, Personnel $personnel): RedirectResponse
    {
        abort_unless($request->user()->hasPermissionInSection(41, (int) $personnel->P_SECTION), 403);
        $max = (int) config('locate.max_hours', 72);
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after:now'],
            'channel' => ['required', 'in:sms,email'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);
        if ($start->diffInHours($end) > $max) {
            return back()->withErrors(['ends_at' => __('locate.too_long', ['hours' => $max])])->withInput();
        }
        if (! ($data['channel'] === 'sms' ? $personnel->P_PHONE : $personnel->P_EMAIL)) {
            return back()->withErrors(['channel' => __('locate.no_contact')])->withInput();
        }

        $result = $this->locate->ask((int) $personnel->P_ID, (int) $request->user()->P_ID, $start, $end, $data['channel'], $data['reason'] ?? null);

        return back()->with($result['sent'] ? 'success' : 'error', __($result['sent'] ? 'locate.asked' : 'locate.not_sent'));
    }

    /** The member's page, reached from the message: accept or refuse, then the setup and the withdrawal. */
    public function show(string $token, QrCodeService $qr): View
    {
        $share = $this->locate->byToken($token);
        abort_if($share === null, 404);
        $asker = DB::table('pompier')->where('P_ID', $share->asked_by)->first(['P_PRENOM', 'P_NOM']);
        $setup = $share->state === 'accepted' ? $this->locate->setupLink($share) : null;

        return view('locate.show', [
            'share' => $share, 'token' => $token,
            'asker' => trim(($asker->P_PRENOM ?? '').' '.mb_strtoupper((string) ($asker->P_NOM ?? ''))),
            'setup' => $setup,
            'qr' => $setup !== null ? $qr->svgDataUri($setup) : null,
            'user' => $this->locate->deviceUser($share),
            'password' => $setup !== null ? $this->locate->devicePassword($share) : null,
            'endpoint' => route('owntracks'),
        ]);
    }

    public function answer(Request $request, string $token): RedirectResponse
    {
        $share = $this->locate->byToken($token);
        abort_if($share === null, 404);
        match ((string) $request->validate(['answer' => ['required', 'in:accept,refuse,withdraw']])['answer']) {
            'accept' => $this->locate->accept($share, $token),
            'refuse' => $this->locate->refuse($share),
            default => $this->locate->withdraw($share),
        };

        return redirect()->route('locate.show', $token);
    }

    /** Mon compte ▸ Position: the member withdraws an open request. */
    public function withdraw(Request $request, Personnel $personnel, int $share): RedirectResponse
    {
        abort_unless((int) $request->user()->P_ID === (int) $personnel->P_ID, 403);
        $row = DB::table('ob_location_request')->where('id', $share)->where('person_id', $personnel->P_ID)->first();
        abort_if($row === null, 404);
        $this->locate->withdraw($row);

        return back()->with('success', __('locate.withdrawn'));
    }
}
