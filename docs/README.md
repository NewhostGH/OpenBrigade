# OpenBrigade documentation

Each topic below is owned by exactly one file (**single source of truth**). AI
coding agents start at [AGENTS.md](../AGENTS.md) (repository root) for the
short rules and doc-maintenance checklist, which points here for details.

Every page has a French version in [`fr/`](fr/README.md) (same path). The two are published
together on the [wiki](https://github.com/NewhostGH/OpenBrigade/wiki) by `scripts/wiki.py`: edit
the files here, in both languages, then publish (see [versioning.md](dev/versioning.md)).

## Developer docs (`dev/`)

| Doc                                        | Owns                                                                                                                      |
| ------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------- |
| [conventions.md](dev/conventions.md)       | **How code is written**: SSOT rules, models, Blade, CSS/JS naming, exports, eBrigade URLs, UI component patterns          |
| [architecture.md](dev/architecture.md)     | **Where things live**: project file structure, layer responsibilities                                                     |
| [development.md](dev/development.md)       | **How to run it**: setup (Docker or manual), database,            authentication, seeding, frontend assets, quality tooling |
| [versioning.md](dev/versioning.md)         | **How releases are versioned**: SemVer policy, the `CHANGELOG.md` workflow, `ob:version:show`, and cutting a tagged release    |
| [brand-identity.md](dev/brand-identity.md) | **How the product looks and sounds**: tone, French/English copy, symbols, colors, icons, images                           |
| [plugins.md](dev/plugins.md)               | **How to build a plugin**: manifest, service provider, tests, publishing to a registry                                    |

## Admin docs (`admin/`)

| Doc                                                      | Owns                                                                           |
| -------------------------------------------------------- | ------------------------------------------------------------------------------ |
| [installation.md](admin/installation.md)                 | Deploying OpenBrigade (Docker / manual)                                        |
| [release-runbook.md](admin/release-runbook.md)           | Deploy steps, DB-migration policy, rollback, CD pipeline                       |
| [environments.md](admin/environments.md)                 | Local / staging / production configuration, secrets management                 |
| [database-migration.md](admin/database-migration.md)     | Schema ownership, migrations, legacy parity validation                         |
| [backup-and-restore.md](admin/backup-and-restore.md)     | DB + uploads backups, off-site mirror, scheduler, restore & restore drill      |
| [sms.md](admin/sms.md)                                   | Provider-agnostic SMS layer, SMSGateway.me setup, adding a provider            |
| [notifications.md](admin/notifications.md)               | E-mail notifications: templates and tags, recipients, layout, mail queue      |
| [document-templates.md](admin/document-templates.md)     | One editor for printed documents (models per section, PDF), conventions, diplomas |
| [geolocation.md](admin/geolocation.md)                   | Map sources + map proxy cache, `ob:maps:prefetch`, Nominatim geocoding, `ob:geo:geocode`, postal codes |
| [gdpr.md](admin/gdpr.md)                                 | Processing register, data export, anonymisation, retention purge (`ob:gdpr:purge`) |
| [observability.md](admin/observability.md)               | Structured logging, error tracking, `/health` endpoint, performance monitoring |
| [passwords.md](admin/passwords.md)                       | Self-service password reset, and the admin procedures (Artisan, Tinker)        |
| [api.md](admin/api.md)                                   | Import/export webservices (`/api/v1`): tokens, endpoints, errors, inventory    |
| [maintenance.md](admin/maintenance.md)                   | Maintenance mode, login banner, DB optimization, telemetry, Artisan commands |
| [plugins.md](admin/plugins.md)                           | Plugin marketplace: registries, install, enable/disable, uninstall             |
| [release-verification.md](admin/release-verification.md) | `ob:release:verify` post-deploy smoke checks                                   |

## Security docs (`security/`)

| Doc                                                   | Owns                                                                           |
| ----------------------------------------------------- | ------------------------------------------------------------------------------ |
| [password-policies.md](security/password-policies.md) | Named password policies, per-group assignment, NCSC/ANSSI guidance             |
| [totp.md](security/totp.md)                           | TOTP two-factor authentication: enrolment, login flow, recovery codes          |
| [ldap.md](security/ldap.md)                           | LDAP/AD authentication delegation, configuration, dev emulation with Docker    |
| [hardening.md](security/hardening.md)                 | Defense-in-depth controls: security headers, rate limiting, upload safety, CSP |

## Legal (`legal/`)

| Doc                                    | Owns                             |
| -------------------------------------- | -------------------------------- |
| [license-fr.txt](legal/license-fr.txt) | GNU GPL v2 license (French text) |
| [ebrigade-5.3.2-readme.txt](legal/ebrigade-5.3.2-readme.txt) | eBrigade credits and release notes (OpenBrigade derives from it) |
| [logo.md](legal/logo.md) | Logo and favicon licence (CC BY-SA 4.0) and the artwork they are built from |

## Contributing

Contribution process (branches, commits, PRs): [.github/CONTRIBUTING.md](../.github/CONTRIBUTING.md).

> `user/` is reserved for future end-user documentation.
