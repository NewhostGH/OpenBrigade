# LDAP / Active Directory authentication

OpenBrigade can delegate password verification to one or more LDAP
directories (OpenLDAP, Active Directory, FreeIPA, etc.) via
`directorytree/ldaprecord-laravel`.

Local user accounts in `pompier` are still required: LDAP only replaces the
password check. Group assignments, permissions and all other profile data
stay in the OpenBrigade database.

---

## How it works

1. User submits username and password on the login page.
2. `AuthService` looks up the local `pompier` account.
3. `LdapAuthService` tries each enabled domain (`ldap_domains` table, priority
   order): **bind** (default) binds with the service account, searches for
   the user's DN, then binds as that user; **UPN** (AD shortcut) constructs
   the bind DN as `{login}{upn_suffix}` and binds directly.
4. A successful bind means the password is correct; the rest of the login
   flow (lockout checks, TOTP, session creation) continues as normal.

Each directory answers one of three things (`LdapAuthService::authenticate()`):

| Answer | When | Login |
| --- | --- | --- |
| accepted | a domain binds the user and its OU rules allow the account | in |
| denied | a domain knows the account but refuses the password, or its OU rules deny the account | refused, **whatever the local password** |
| unknown | no domain knows the login (the search finds nothing), or no domain answers | the local password (`pompier.P_MDP`) decides |

In `upn` mode Active Directory refuses an unknown account and a wrong password alike (« data
52e »): after a refused bind the service account looks the login up. Without a service account,
only « data 525 » (user not found) counts as unknown, so give UPN domains a service account if
local-only accounts must keep logging in.

So a directory account never logs in with an old OpenBrigade password, and accounts that live
only in OpenBrigade (a local administrator, an external trainer) keep their local password. If
every directory is unreachable, the local passwords work: keep the local hashes of directory
accounts blank or unknown when that is not acceptable.

With no enabled domain, LDAP is off and the local password hashes are used.

---

## The login screen

One « Identifiant » field and one password, as in eBrigade; **no directory choice and no option
for one**. Members do not know which directory holds them, and the answer already comes from the
account: the domains are tried in priority order and the first that knows the login decides. A
member's login (`P_CODE`) or e-mail must match the directory's search filter (`sAMAccountName`,
`userPrincipalName`, `uid` or `mail`). Two directories that both know the same login are told
apart by priority, or by OU rules (`deny` on one side).

---

## Configuring domains (admin UI)

**Administration → Sécurité → Authentification** manages LDAP domains: add,
edit, delete, test connection, configure attribute maps and OU rules. Stored
in `ldap_domains` (model `App\Models\LdapDomain`), tried in ascending
`priority` order.

Each domain has: `name`, `enabled`, `priority`, `host`, `port`, `base_dn`,
`username`/`password` (service account), `timeout`, `use_tls`,
`use_starttls`, `auth_method` (`bind`/`upn`), `upn_suffix`, `user_filter`,
`restrict_to_ou`.

- **Attribute maps** (`App\Models\LdapAttributeMap`): copy an LDAP attribute
  onto a local `pompier` field after a successful bind, with an `overwrite`
  flag.
- **OU rules** (`App\Models\LdapOuRule`, priority order): `allow`/`deny` an OU
  (optionally with an extra LDAP filter), or `assign` a group/section to
  users found there.
- **Test connection**: `POST /admin/security/ldap/{id}/test` (route
  `admin.ldap.test`) attempts a service-account bind only, not end-user auth.

---

## Authentication methods

- **`bind`** (default, OpenLDAP/FreeIPA/generic): the service account
  (the domain's username and password) searches for the user's
  DN, then binds as that user. The filter must match exactly one entry per
  login; default tries `uid` and `mail`:
  `(&(objectClass=person)(|(uid={login})(mail={login})))`. For Active
  Directory:
  `(&(objectClass=user)(|(sAMAccountName={login})(userPrincipalName={login})))`
- **`upn`** (Active Directory, no search needed): builds the bind DN as
  `{login}{upn_suffix}`; service-account credentials are only used for the
  test-connection button. Example suffix: `@corp.example.com`.

---

## Encryption in transit

Production deployments **must** use TLS or STARTTLS. LDAP over plain TCP
exposes passwords in transit.

| Option   | Domain settings       | Notes                                            |
| -------- | --------------------- | ------------------------------------------------ |
| LDAPS    | TLS on, port 636      | Wraps the entire connection in TLS. Recommended. |
| STARTTLS | STARTTLS on, port 389 | Upgrades after connection. Check server support. |
| None     | both off              | Suitable only for local dev / localhost.         |

---

## Notes on local accounts

- Password hashes in `pompier.P_MDP` are consulted only for the accounts no
  directory knows (see the table above). Disabling LDAP falls back to the local
  hashes for everyone.
- Password history and expiry (`P_MDP_EXPIRY`) still come from the password
  policy, not from LDAP attributes.
- Changing a password from within OpenBrigade does **not** push the change to
  LDAP. Users must change passwords through the directory's own tooling.
- Failed-attempt counters (`P_PASSWORD_FAILURE`) and lockouts are tracked
  locally in `pompier`, regardless of directory policy.

---

## Testing against Active Directory

`docker-compose.yml` has a Samba AD domain controller in the `ldap` profile
(`COMPOSE_PROFILES=dev,ldap docker compose up -d`): realm `OPENBRIGADE.TEST`, NetBIOS domain
`OPENBRIGADE`, administrator password `OB_SAMBA_ADMIN_PASSWORD` (a dev-only default otherwise).
It needs `SYS_ADMIN` and keeps the AD ACLs in the `user.NTACL` extended attribute, so it also
runs on a Docker host that is itself an unprivileged LXC container. Never start it on a
production host.

Create a member's directory account (the login must be a member's `P_CODE`):

```bash
docker exec openbrigade_samba_ad samba-tool user create jdupont 'Ad-Secret-1!' \
  --given-name=Jean --surname=Dupont --mail-address=jean.dupont@openbrigade.test
```

Then add a domain in Administration → Sécurité → Authentification:

| Field | Value |
| --- | --- |
| Hôte / port | `samba-ad` / `636`, TLS on (LDAPS) |
| Base DN | `DC=openbrigade,DC=test` |
| Compte de service | `Administrator@openbrigade.test` and the administrator password |
| Méthode | `upn`, suffix `@openbrigade.test` (or `bind` with the filter below) |
| Filtre | `(&(objectClass=user)(\|(sAMAccountName={login})(userPrincipalName={login})))` |

`tests/Feature/LdapDirectoryTest.php` runs against this directory (it creates and removes its own
account) and skips itself where `samba-ad:636` does not answer.

The service carries two adjustments for a Docker host that is itself an unprivileged container
(LXC on Proxmox): the AD ACLs are kept in `user.NTACL` and account IDs start at 30000, inside the
65536 mapped IDs (above them, provisioning panics on a failed `chown`).

Active Directory refuses simple binds over plain LDAP (`ldap server require strong auth`), hence
LDAPS. Samba's certificate is self-signed: the test stack sets `LDAPTLS_REQCERT=never` on the app
container. In production, trust the directory's CA instead (mount it and set `LDAPTLS_CACERT`).

**Lighter alternative** (OpenLDAP, no AD specifics): the Bitnami image in a
`docker-compose.override.yml`, `bitnami/openldap` with `LDAP_ROOT=dc=local,dc=com`, users in
`ou=users,dc=local,dc=com`, filter `(&(objectClass=inetOrgPerson)(uid={login}))`, port `1389`,
no TLS.
