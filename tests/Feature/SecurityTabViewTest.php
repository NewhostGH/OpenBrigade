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

use App\Models\User;
use Illuminate\Support\ViewErrorBag;
use Mockery\MockInterface;

/*
 * Mes préférences ▸ Sécurité (UI plan D1.3): the partial renders on its own,
 * both parts (a stray @endsection once broke it at runtime only).
 */

function securityTabData(string $part): array
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 7, 'two_factor_secret' => 'encrypted']);
    $user->shouldReceive('hasEnabledTwoFactorAuthentication')->andReturn(false);

    return [
        'part' => $part, 'isExpired' => false, 'isFirstLogin' => false, 'require2fa' => false,
        'policy' => ['min_length' => 8, 'require_uppercase' => true, 'require_lowercase' => true,
            'require_digits' => true, 'require_special' => false, 'blocklist_check' => false, 'require_2fa' => false],
        'qrSvg' => '<svg></svg>', 'secret' => 'ABCDEF', 'recoveryCodes' => [], 'user' => $user, 'errors' => new ViewErrorBag,
    ];
}

test('the Sécurité tab renders its password part', function () {
    $html = view('account._security', securityTabData('password'))->render();

    expect($html)->toContain(route('account.password.update'))
        ->toContain('tab=security');
});

test('the Sécurité tab renders its 2FA part', function () {
    $html = view('account._security', securityTabData('2fa'))->render();

    expect($html)->toContain(route('totp.confirm'));
});
