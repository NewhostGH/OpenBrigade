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

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Services\PasswordPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Self-service password reset (guest-accessible).
 *
 * Flow:
 *   1. GET  /password/reset          : show the request form (matricule or email)
 *   2. POST /password/reset          : validate identity, store token in `demande`, send email
 *   3. GET  /password/reset/{token}  : confirm token, generate new temporary password, send it
 */
class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordPolicyService $policyService,
        private readonly NotificationService $notificationService,
    ) {}

    public function showRequestForm(): View
    {
        return view('auth.password-reset', ['mailDisabled' => ! $this->notificationService->isMailAllowed()]);
    }

    public function sendResetToken(Request $request): RedirectResponse|View
    {
        if (! $this->notificationService->isMailAllowed()) {
            return view('auth.password-reset', ['mailDisabled' => true]);
        }

        $recovery = trim((string) $request->input('recovery', ''));

        if ($recovery === '') {
            return back()->withErrors(['recovery' => __('auth_views.reset_req_missing')]);
        }

        $isEmail = filter_var($recovery, FILTER_VALIDATE_EMAIL) !== false;
        $field = $isEmail ? 'P_EMAIL' : 'P_CODE';

        $person = DB::table('pompier')
            ->where($field, $recovery)
            ->where('GP_ID', '>=', 0)
            ->where('GP_ID2', '>=', 0)
            ->whereNull('P_FIN')
            ->first(['P_ID', 'P_NOM', 'P_PRENOM', 'P_EMAIL']);

        if ($person === null) {
            // Return the same success message to avoid user enumeration.
            return view('auth.password-reset', ['submitted' => true]);
        }

        if (empty($person->P_EMAIL)) {
            return view('auth.password-reset', ['submitted' => true]);
        }

        $secret = $this->generateSecret();

        DB::table('demande')->where('P_ID', $person->P_ID)->where('D_TYPE', 'password')->delete();
        DB::table('demande')->insert([
            'P_ID' => $person->P_ID,
            'D_TYPE' => 'password',
            'D_SECRET' => $secret,
            'D_DATE' => now(),
        ]);

        $appName = (string) config('app.name');
        $this->notificationService->sendEmail(
            (string) $person->P_EMAIL,
            __('auth_views.reset_mail_subject', ['app' => $appName]),
            __('auth_views.reset_mail_body', [
                'first' => Str::ucfirst((string) $person->P_PRENOM), 'app' => $appName,
                'url' => route('password.reset', ['token' => $secret]),
            ]),
        );

        return view('auth.password-reset', ['submitted' => true]);
    }

    public function confirmToken(Request $request, string $token): View
    {
        $row = DB::table('demande as d')
            ->join('pompier as p', 'p.P_ID', '=', 'd.P_ID')
            ->where('d.D_TYPE', 'password')
            ->where('d.D_SECRET', $token)
            ->where('d.D_DATE', '>=', now()->subDay())
            ->whereNull('p.P_FIN')
            ->first(['d.P_ID', 'p.P_PRENOM', 'p.P_NOM', 'p.P_EMAIL']);

        if ($row === null) {
            return view('auth.password-reset-confirm', ['valid' => false, 'newPass' => null]);
        }

        $newPass = $this->policyService->generateTemporaryPassword();
        $hash = password_hash($newPass, PASSWORD_DEFAULT);

        DB::table('pompier')->where('P_ID', $row->P_ID)->update([
            'P_MDP' => $hash,
            'P_PASSWORD_FAILURE' => null,
            'P_MDP_EXPIRY' => now()->format('Y-m-d'),
        ]);

        DB::table('demande')->where('P_ID', $row->P_ID)->where('D_TYPE', 'password')->delete();

        if (! empty($row->P_EMAIL)) {
            $this->notificationService->sendEmail(
                (string) $row->P_EMAIL,
                __('auth_views.reset_new_mail_subject', ['app' => (string) config('app.name')]),
                __('auth_views.reset_new_mail_body', ['first' => Str::ucfirst((string) $row->P_PRENOM), 'password' => $newPass]),
            );
        }

        return view('auth.password-reset-confirm', ['valid' => true, 'newPass' => $newPass]);
    }

    private function generateSecret(): string
    {
        // demande.D_SECRET is varchar(30); 15 bytes → 30 hex chars
        return bin2hex(random_bytes(15));
    }
}
