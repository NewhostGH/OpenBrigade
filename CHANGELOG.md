# Changelog

All notable changes to **OpenBrigade** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

The version stamped here is the **code** version: the single source of truth is
the [`VERSION`](VERSION) file at the repository root (surfaced as
`config('brigade.version')`). The **installed** version (what a running instance
has actually been migrated to) is stored in the database (`configuration` row
`version`) and stamped by a release migration; see
[`docs/dev/versioning.md`](docs/dev/versioning.md) for how the two relate and how
to cut a release.

## [Unreleased]

_Nothing yet._

## [6.0.0-rc.1] - 2026-12-08

From eBrigade 5.5 to OpenBrigade 6.0.0: every screen of eBrigade is rebuilt on Laravel 13 and
PHP 8.4, with a new interface, and an eBrigade 5.5 site moves over in one command
(`php artisan ob:legacy:import`). The data keeps its eBrigade tables, so nothing is lost on the
way.

### Added

- **Moving from eBrigade.** `ob:legacy:import <dump> --files=<folder>` loads an eBrigade 5.5
  database and its files, upgrades them in place and prints a before / after row count of every
  table. eBrigade's `/index.php` and `/login.php` bookmarks open the login page.
- **Interface.** Two themes, Transition (day) and Nuit, chosen per member or following the device.
  Pages are drawn as the objects they stand for: the activity desk, the member file, the duty
  board, the vehicle card, the expense ticket, the log of the day. A side menu with pinned
  shortcuts and a search, pages opened in windows over the desk, and a phone layout for every
  screen. Every page, tab and dialog has its own address.
- **English.** The whole interface in English as well as French: the browser's language by
  default, or the one chosen in *Mes préférences ▸ Apparence*.
- **Documentation** in English and French on the
  [wiki](https://github.com/NewhostGH/OpenBrigade/wiki), published from `docs/` and `docs/fr/` by
  `scripts/wiki.py`; a French README (`README.fr.md`).
- **Lists.** One search bar for every list: criteria, columns, saved searches, mass actions, and
  Excel, CSV and PDF exports of what is shown.
- **Activities.** The activity desk: programme, sign-ups, crews and positions, vehicles, equipment
  and consumables, reinforcements, replacements, the activity's log, victims and reception
  centres, documents, options and billing. The SITAC tactical map, with the symbols of the French
  operational chart, frozen situations replayed on a timeline and A3 printing. First-aid cover
  sizing on the RNMSC grid. Training results and diplomas. Conventions, quotes and invoices with
  VAT per line.
- **Planning.** Personal and team calendar, availability, absences with their approval, rest
  days, weekly timesheets for employees, replacement requests, duty rosters by day, week and month
  with on-call periods, filled by dragging members onto shifts.
- **Members.** Member file with tabs, competences with expiry and renewal stamps, badges and
  member cards (PDF, ten to an A4 sheet), dues with SEPA direct-debit files, expense claims and
  their approval, letters to new members.
- **Documents.** One editor for every printed document (letterhead, conventions, letters,
  diplomas, badges), with a model per section inherited down the tree. Every PDF (attestations,
  activity documents, expense claims, quotes and invoices, the volunteer passport) is drawn on the
  server on the section's letterhead; the built-in letterhead is an OpenBrigade page.
- **Maps.** Map sources per type (plan, satellite, relief, 3D buildings) from OpenStreetMap and
  IGN, with fallbacks and a caching tile proxy (`ob:maps:prefetch` prepares an area). Geocoding
  with Nominatim and a postal-code autocomplete. A member located on request through OwnTracks,
  with their consent, for a limited time; positions are kept 24 hours.
- **Communication.** Messages and alerts by e-mail and SMS, a chat, the news and instructions
  board, the SMS history, and the notification engine: each notification has an editable template
  and its recipients. SMS through SMSGateway.me, smsmode, Clickatell, SMSEagle or any HTTP gateway.
- **Statistics.** A dashboard of the year, the annual report as PDF, the financial report, figures
  recorded per activity type, and a report builder.
- **Administration.** Every feature can be switched off, and then never shows. Rights by access
  groups, organisational roles, per-section ceilings and individual overrides. A setup wizard for a
  new site. Monitoring (logs, health, connected users), maintenance mode and login banner,
  migrations applied from the browser, plugins from registries, and an import/export API
  (`/api/v1`, tokens per use).
- **Security.** Named password policies, two-factor authentication (TOTP) with recovery codes,
  LDAP and Active Directory with several directories, OU rules and attribute maps, security
  headers and a content security policy, rate limiting, upload checks and ClamAV scanning, an
  audit of who opened a member's file, and the GDPR tools (data export, anonymisation, retention
  purge).
- **Operations.** Docker Compose profiles (`app`, `minimal`, `full`, `dev`, and `ldap`, a Samba
  Active Directory to try directory logins) with Redis queues, a scheduler, ClamAV and GlitchTip
  error tracking. Backups of the database and every stored file,
  copied off-site to S3, with a weekly restore drill. `ob:release:verify` checks a deploy.
- **Installation.** Three ways to install a release (`docs/admin/installation.md`): the Docker
  image `ghcr.io/newhostgh/openbrigade` with its `compose.yml` (recommended), `.deb` and `.rpm`
  packages for Debian, Ubuntu, Fedora and RHEL with their systemd services, or the archive behind
  Nginx or Apache.
- **Versioning.** The `VERSION` file, this changelog, `ob:version:show`, and one migration per
  release (`database/migrations/<version>/`).

### Changed

- Passwords are hashed with bcrypt; eBrigade's MD5 hashes are upgraded at the next login.
- Settings the interface owns (mail server, SMS gateway, LDAP directories, error tracking, backup
  retention, map sources, time zone) are set there; `.env` keeps only what the server needs to
  boot (see `docs/admin/environments.md`).
- Maps use OpenStreetMap and IGN instead of Google Maps.
- Animals (« Animaux ») is a plugin from the official registry instead of a built-in feature.
- Dependencies: Laravel 13, PhpSpreadsheet 5, sabre/vobject 5, Pest 5, Vite 8, MapLibre GL 6,
  Font Awesome 7 and jQuery 4.

### Removed

- eBrigade's own PHP pages: every screen is native. Other eBrigade addresses answer 404.
- The old flags and traces of eBrigade's SITAC.
- The SMS credit display: check the balance on the provider's site.
- WhatsApp groups (eBrigade's « Envoi de messages WhatsApp aux membres » switch, the group of a
  section or an activity and their dashboard links) are not ported. The group identifiers already
  entered stay in the database (`section.S_WHATSAPP`, `evenement.E_WHATSAPP`); a member's own
  WhatsApp contact stays among their contact identifiers.
- Not ported yet: the victim / intervention sheet and the PSE assessment PDF, the intervention and
  victim figures of the activity report, the per-trainee training invoice, the SST national
  template sheets, a global print stylesheet, and the PHP extensions on the maintenance page. The
  federation-specific letters and exports are not ported.

### Security

- The last super-administrator who can still log in cannot be removed, ended or merged away.
- A member's competences change only with the competence's own permission in the member's section,
  or by the member when the competence allows it.
- With LDAP or Active Directory on, a directory that knows the account decides alone: a refused
  directory password no longer falls back on the member's old local password. The local password
  serves only accounts no directory knows, or when no directory answers. The login screen keeps
  one login field; the directories are tried in priority order.

[Unreleased]: https://github.com/NewhostGH/OpenBrigade/compare/v6.0.0-rc.1...HEAD
[6.0.0-rc.1]: https://github.com/NewhostGH/OpenBrigade/releases/tag/v6.0.0-rc.1
