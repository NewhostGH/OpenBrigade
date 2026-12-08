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

use App\Models\LdapDomain;
use App\Services\Auth\LdapAuthService;
use LdapRecord\Connection;

/*
 * Against the Samba AD domain controller of the test stack (docker-compose.yml, profile « ldap »;
 * docs/security/ldap.md « Testing against Active Directory »). Skipped where it does not run.
 * The test creates its own directory account and removes it.
 */

const SAMBA_HOST = 'samba-ad';
const SAMBA_USER = 'ob.ldap.test';
const SAMBA_PASSWORD = 'Ad-Secret-9!';
const SAMBA_DN = 'CN='.SAMBA_USER.',CN=Users,DC=openbrigade,DC=test';

/** @return array<string, mixed> */
function sambaDomainAttributes(string $method): array
{
    return [
        'name' => 'Samba AD', 'enabled' => true, 'priority' => 1, 'host' => SAMBA_HOST, 'port' => 636,
        'base_dn' => 'DC=openbrigade,DC=test', 'username' => 'Administrator@openbrigade.test',
        'password' => getenv('OB_SAMBA_ADMIN_PASSWORD') ?: 'Dev-Only-Adm1n!', 'timeout' => 5,
        'use_tls' => true, 'use_starttls' => false, 'auth_method' => $method,
        'upn_suffix' => $method === 'upn' ? '@openbrigade.test' : null, 'restrict_to_ou' => false,
        'user_filter' => '(&(objectClass=user)(|(sAMAccountName={login})(userPrincipalName={login})))',
    ];
}

function sambaDomain(string $method): LdapDomain
{
    return LdapDomain::create(sambaDomainAttributes($method));
}

function sambaReachable(): bool
{
    $socket = @fsockopen(SAMBA_HOST, 636, $errno, $error, 1);
    if ($socket === false) {
        return false;
    }
    fclose($socket);

    return true;
}

/** Bound as the domain administrator. */
function sambaAdmin(): Connection
{
    $conn = new Connection((new LdapDomain)->forceFill(sambaDomainAttributes('bind'))->toConnectionConfig());
    $conn->connect();

    return $conn;
}

beforeEach(function (): void {
    if (! sambaReachable()) {
        $this->markTestSkipped('No Samba AD on '.SAMBA_HOST.':636.');
    }
    // The test stack's domain controller has a self-signed certificate.
    putenv('LDAPTLS_REQCERT=never');

    (require database_path('migrations/6.0.0/2026_06_13_150000_create_ldap_domains.php'))->up();
    (require database_path('migrations/6.0.0/2026_06_13_160000_add_role_to_ldap_ou_rules.php'))->up();

    $conn = sambaAdmin();
    $ldap = $conn->getLdapConnection();
    if ($conn->query()->in(SAMBA_DN)->read()->first() === null) {
        $ldap->add(SAMBA_DN, ['objectClass' => ['top', 'person', 'organizationalPerson', 'user'], 'sAMAccountName' => SAMBA_USER,
            'userPrincipalName' => SAMBA_USER.'@openbrigade.test']);
    }
    $ldap->modifyBatch(SAMBA_DN, [
        ['attrib' => 'unicodePwd', 'modtype' => LDAP_MODIFY_BATCH_REPLACE, 'values' => [mb_convert_encoding('"'.SAMBA_PASSWORD.'"', 'UTF-16LE')]],
        ['attrib' => 'userAccountControl', 'modtype' => LDAP_MODIFY_BATCH_REPLACE, 'values' => ['512']],
    ]);
});

afterEach(function (): void {
    if (sambaReachable()) {
        sambaAdmin()->getLdapConnection()->delete(SAMBA_DN);
    }
});

test('Active Directory accepts, denies, or does not know a login', function (string $method) {
    sambaDomain($method);
    $ldap = app(LdapAuthService::class);

    expect($ldap->authenticate(SAMBA_USER, SAMBA_PASSWORD))->toBe(LdapAuthService::ACCEPTED)
        ->and($ldap->authenticate(SAMBA_USER, 'wrong'))->toBe(LdapAuthService::DENIED)
        ->and($ldap->authenticate(SAMBA_USER, ''))->toBe(LdapAuthService::DENIED)
        ->and($ldap->authenticate('nobody.here', 'whatever'))->toBe(LdapAuthService::UNKNOWN);
})->with(['bind', 'upn']);

test('an unreachable directory knows nobody', function () {
    sambaDomain('bind')->update(['host' => 'samba-down.invalid']);

    expect(app(LdapAuthService::class)->authenticate(SAMBA_USER, SAMBA_PASSWORD))->toBe(LdapAuthService::UNKNOWN);
});
