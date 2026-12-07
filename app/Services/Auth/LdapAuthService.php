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

namespace App\Services\Auth;

use App\Models\LdapDomain;
use App\Models\ObUserAssignment;
use App\Models\User;
use App\Services\SectionScopeService;
use LdapRecord\Connection;
use LdapRecord\Container;
use LdapRecord\LdapRecordException;

/**
 * Delegates password verification to one or more LDAP directories.
 *
 * Domains are configured via the admin UI (ldap_domains table) and tried in
 * priority order.
 *
 * For each domain, two auth methods are supported:
 *   bind: search for the user DN via the service account, then bind as that
 *           user.  Requires a username / password on the domain record.
 *   upn : construct the bind DN as "{login}{upn_suffix}" and bind directly.
 *           Typical for Active Directory.
 *
 * After a successful bind the service:
 *   1. Checks OU rules (allow / deny / assign).
 *   2. Applies attribute mappings to the local pompier record.
 *
 * The answer is one of three: ACCEPTED (a directory took the password), DENIED (a directory
 * knows the account and refused the password, or its OU rules refuse the account) or UNKNOWN
 * (no directory knows the login, or none answered): only then does the login fall back on the
 * local password, so a local administrator still logs in, and a directory account never does with
 * an old local password.
 */
class LdapAuthService
{
    public const ACCEPTED = 'accepted';

    public const DENIED = 'denied';

    public const UNKNOWN = 'unknown';

    public function isEnabled(): bool
    {
        return LdapDomain::where('enabled', true)->exists();
    }

    /**
     * Authenticate credentials against configured LDAP domains.
     * ACCEPTED when a domain accepts the credentials (and its OU rules allow the account),
     * DENIED when a domain knows the account but refuses it, UNKNOWN otherwise.
     * Pass $user so that attribute maps and assignments can be applied.
     *
     * @return self::ACCEPTED|self::DENIED|self::UNKNOWN
     */
    public function authenticate(string $login, string $password, ?User $user = null): string
    {
        $domains = LdapDomain::where('enabled', true)->orderBy('priority')->get();
        $answer = self::UNKNOWN;

        foreach ($domains as $domain) {
            $result = $this->authenticateOnDomain($domain, $login, $password, $user);
            if ($result === self::ACCEPTED) {
                return self::ACCEPTED;
            }
            if ($result === self::DENIED) {
                $answer = self::DENIED;
            }
        }

        return $answer;
    }

    /**
     * Test connectivity for a specific domain (service-account bind only).
     * Returns null on success, error message on failure.
     */
    public function testDomain(LdapDomain $domain): ?string
    {
        try {
            $conn = $this->registerConnection($domain);
            $conn->connect();

            return null;
        } catch (LdapRecordException $e) {
            return $e->getMessage();
        } catch (\Throwable $e) {
            return 'Erreur inattendue : '.$e->getMessage();
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** @return self::ACCEPTED|self::DENIED|self::UNKNOWN */
    private function authenticateOnDomain(LdapDomain $domain, string $login, string $password, ?User $user): string
    {
        try {
            $conn = $this->registerConnection($domain);

            $userDn = $domain->auth_method === 'upn'
                ? $this->bindUpn($conn, $login, $password, $domain)
                : $this->bindSearch($conn, $login, $password, $domain);

            if ($userDn === self::DENIED || $userDn === self::UNKNOWN) {
                return $userDn;
            }

            if (! $this->passesOuRules($conn, $domain, $userDn, $login)) {
                return self::DENIED;
            }

            if ($user !== null) {
                $this->applyAttributeMaps($conn, $domain, $userDn, $user);
                $this->applyOuAssignments($conn, $domain, $userDn, $user);
            }

            return self::ACCEPTED;
        } catch (\Throwable $e) {
            logger()->warning('[LDAP] domain auth failed', [
                'domain' => $domain->name,
                'login' => $login,
                'error' => $e->getMessage(),
            ]);

            return self::UNKNOWN;
        }
    }

    /**
     * The user DN on success; DENIED (found, wrong password) or UNKNOWN (not in this directory).
     * Binds as the service account, searches for the user, then binds as the user.
     */
    private function bindSearch(Connection $conn, string $login, string $password, LdapDomain $domain): string
    {
        $userDn = $this->findUserDn($conn, $login, $domain);
        if ($userDn === null) {
            return self::UNKNOWN;
        }

        return $password !== '' && $conn->auth()->attempt($userDn, $password) ? $userDn : self::DENIED;
    }

    /**
     * Binds directly with "{login}{upn_suffix}": the user DN on success. A refused bind is DENIED
     * when the directory has the account and UNKNOWN when it does not: Active Directory answers
     * « data 52e » for both, so the service account looks the login up (without one, only « data
     * 525 », user not found, counts as UNKNOWN).
     */
    private function bindUpn(Connection $conn, string $login, string $password, LdapDomain $domain): string
    {
        $bindDn = $login.($domain->upn_suffix ?? '');
        if ($password !== '' && $conn->auth()->attempt($bindDn, $password)) {
            return $this->findUserDn($conn, $login, $domain) ?? $bindDn;
        }

        if (! empty($domain->username)) {
            $conn->auth()->bindAsConfiguredUser();

            return $this->findUserDn($conn, $login, $domain) !== null ? self::DENIED : self::UNKNOWN;
        }

        return str_contains((string) $conn->getLdapConnection()->getDiagnosticMessage(), 'data 525') ? self::UNKNOWN : self::DENIED;
    }

    private function findUserDn(Connection $conn, string $login, LdapDomain $domain): ?string
    {
        $filter = str_replace(
            '{login}',
            ldap_escape($login, '', LDAP_ESCAPE_FILTER),
            $domain->user_filter ?: '(&(objectClass=person)(|(uid={login})(mail={login})(userPrincipalName={login})))'
        );
        $dn = $conn->query()->rawFilter($filter)->setDn($domain->base_dn)->select(['dn'])->get()[0]['dn'] ?? null;

        return is_string($dn) && $dn !== '' ? $dn : null;
    }

    /**
     * Checks whether the user DN passes the domain's OU rules.
     * deny wins over allow; restrict_to_ou=true requires at least one allow match.
     */
    private function passesOuRules(Connection $conn, LdapDomain $domain, string $userDn, string $login): bool
    {
        $rules = $domain->ouRules;
        if ($rules->isEmpty()) {
            return true;
        }

        $matched = $rules->filter(fn ($r) => $this->dnMatchesOu($userDn, $r->ou_dn)
            && $this->matchesExtraFilter($conn, $domain, $userDn, $r->extra_filter));

        // Deny wins.
        if ($matched->where('action', 'deny')->isNotEmpty()) {
            logger()->info('[LDAP] user denied by OU rule', ['dn' => $userDn, 'domain' => $domain->name]);

            return false;
        }

        // If whitelist mode: must have at least one allow or assign match.
        if ($domain->restrict_to_ou) {
            return $matched->whereIn('action', ['allow', 'assign'])->isNotEmpty();
        }

        return true;
    }

    private function applyAttributeMaps(Connection $conn, LdapDomain $domain, string $userDn, User $user): void
    {
        $maps = $domain->attributeMaps;
        if ($maps->isEmpty()) {
            return;
        }

        $attrs = $maps->pluck('ldap_attr')->unique()->values()->toArray();

        try {
            $results = $conn->query()->setDn($userDn)->select($attrs)->get();
            if (empty($results)) {
                return;
            }

            $entry = $results[0];
            $changes = [];

            foreach ($maps as $map) {
                $raw = $entry[strtolower($map->ldap_attr)] ?? null;
                $value = is_array($raw) ? ($raw[0] ?? null) : $raw;

                if ($value === null || $value === '') {
                    continue;
                }

                $current = $user->{$map->local_field};
                if ($map->overwrite || $current === null || $current === '') {
                    $changes[$map->local_field] = $value;
                }
            }

            if (! empty($changes)) {
                $user->forceFill($changes)->save();
            }
        } catch (\Throwable $e) {
            logger()->warning('[LDAP] attribute mapping failed', ['dn' => $userDn, 'error' => $e->getMessage()]);
        }
    }

    private function applyOuAssignments(Connection $conn, LdapDomain $domain, string $userDn, User $user): void
    {
        $assignRules = $domain->ouRules
            ->where('action', 'assign')
            ->filter(fn ($r) => $this->dnMatchesOu($userDn, $r->ou_dn)
                && $this->matchesExtraFilter($conn, $domain, $userDn, $r->extra_filter));

        if ($assignRules->isEmpty()) {
            return;
        }

        $changes = [];
        foreach ($assignRules as $rule) {
            if ($rule->group_id !== null) {
                $changes['GP_ID'] = $rule->group_id;
            }
            if ($rule->section_id !== null) {
                $changes['P_SECTION'] = $rule->section_id;
            }
            if ($rule->role_id !== null) {
                ObUserAssignment::firstOrCreate([
                    'person_id' => $user->P_ID,
                    'group_id' => $rule->role_id,
                    'section_id' => $rule->section_id ?? SectionScopeService::ALL,
                ]);
            }
        }

        if (! empty($changes)) {
            $user->forceFill($changes)->save();
        }
    }

    private function dnMatchesOu(string $userDn, string $ouDn): bool
    {
        $dn = strtolower(trim($userDn));
        $ou = strtolower(trim($ouDn));

        return $dn === $ou
            || str_ends_with($dn, ','.$ou);
    }

    private function matchesExtraFilter(Connection $conn, LdapDomain $domain, string $userDn, ?string $filter): bool
    {
        if ($filter === null || $filter === '') {
            return true;
        }

        try {
            $results = $conn->query()->setDn($userDn)->rawFilter($filter)->select(['dn'])->get();

            return ! empty($results);
        } catch (\Throwable) {
            return true;
        }
    }

    private function registerConnection(LdapDomain $domain): Connection
    {
        // Rebuilt from the row each time: a domain edited since (same worker) is not served stale.
        $name = 'ob_domain_'.$domain->id;
        Container::addConnection(new Connection($domain->toConnectionConfig()), $name);

        return Container::getConnection($name);
    }
}
