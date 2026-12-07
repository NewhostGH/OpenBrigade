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
use App\Services\Auth\AuthService;
use App\Services\Auth\LdapAuthService;

/*
 * With LDAP / AD on, a directory that knows the account decides alone: its old local password no
 * longer opens it. The local password serves accounts no directory knows (a local administrator)
 * and the case where no directory answers.
 */

function directoryAnswers(?string $answer): void
{
    $ldap = Mockery::mock(LdapAuthService::class);
    $ldap->allows('isEnabled')->andReturn($answer !== null);
    $ldap->allows('authenticate')->andReturn($answer ?? LdapAuthService::UNKNOWN);
    app()->instance(LdapAuthService::class, $ldap);
}

function localUser(): User
{
    return (new User)->forceFill(['P_ID' => 1, 'P_CODE' => 'jdupont', 'P_MDP' => password_hash('local-secret', PASSWORD_BCRYPT)]);
}

test('without a directory the local password decides', function () {
    directoryAnswers(null);
    $auth = app(AuthService::class);

    expect($auth->checkPassword(localUser(), 'jdupont', 'local-secret'))->toBe('local')
        ->and($auth->checkPassword(localUser(), 'jdupont', 'wrong'))->toBeNull();
});

test('a directory that accepts the password lets the member in', function () {
    directoryAnswers(LdapAuthService::ACCEPTED);

    expect(app(AuthService::class)->checkPassword(localUser(), 'jdupont', 'ad-secret'))->toBe('directory');
});

test('a directory that knows the account and refuses it is final, even with the old local password', function () {
    directoryAnswers(LdapAuthService::DENIED);

    expect(app(AuthService::class)->checkPassword(localUser(), 'jdupont', 'local-secret'))->toBeNull();
});

test('an account no directory knows, or no directory answering, falls back on the local password', function () {
    directoryAnswers(LdapAuthService::UNKNOWN);
    $auth = app(AuthService::class);

    expect($auth->checkPassword(localUser(), 'admin', 'local-secret'))->toBe('local')
        ->and($auth->checkPassword(localUser(), 'admin', 'wrong'))->toBeNull();
});
