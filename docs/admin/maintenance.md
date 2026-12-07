# Maintenance

Administration ▸ Maintenance (permission 14) groups the system information,
migration status and the maintenance-related settings.

## Maintenance mode

Toggle **Mode maintenance** (configuration row 37) to restrict the app to
administrators. While enabled:

- users **without** permission 14 get the standard 503 page carrying the
  **Texte de maintenance** (row 41; legacy `<br>` markup is flattened to
  plain text) and can still log out;
- **administrators** (permission 14 or super admin) keep full access: use
  this to perform the maintenance and switch the mode back off;
- **guests** keep the whole login flow, with a maintenance notice shown on
  the login page, so an administrator can always sign in.

Replaces Laravel's `php artisan down`: administrable from the UI, survives
deployments, never locks the admin out. Enforced by
`App\Http\Middleware\MaintenanceMode` (web group); `/health` and `/up` stay
outside the gate so uptime probes keep reporting during maintenance.

From a shell (deploys, see [release-runbook.md](release-runbook.md)):
`php artisan ob:maintenance:set on --message="..."` / `php artisan ob:maintenance:set off`
set the same two rows.

## Login banner

Administration ▸ Sécurité ▸ **Bandeau de connexion** (permission 14) announces
a planned outage, a new procedure or a reminder. Replaces legacy
`specific_info.php`.

| Setting              | Row | Effect                                                              |
| -------------------- | --- | ------------------------------------------------------------------- |
| Afficher le bandeau  | 155 | On the login page and the dashboard                                 |
| Texte                | 156 | Plain text, line breaks kept, 2000 characters                       |
| Niveau               | 157 | `info` (blue) or `warning` (amber)                                  |
| Début / fin          | 158, 159 | Optional dates, inclusive; empty means no limit                |
| Lecture obligatoire  | 69 (`info_connexion`) | After login, members land on `/account/notice` until they click « J'ai lu ce message » |

Acknowledgement is per version: `pompier.P_ACCEPT_DATE2` is compared with row
160 (`login_banner_updated_at`), which changes when the text changes or when
« Demander une nouvelle lecture » is ticked. The member profile shows the date
as « Bandeau de connexion lu ». Enforced by
`App\Http\Middleware\RequireLoginBannerAcknowledgement`, after the charter gate.

## Database optimization

The **Optimisation automatique de la base de données** toggle (row 14)
gates `ob:db:optimize`, a weekly `OPTIMIZE TABLE` pass over every table
(Sundays 04:30, per-table failure isolation, summary in the audit trail).
The **Optimiser la base de données** button runs it immediately
(`--force`, bypassing the toggle). Tables are briefly locked, so prefer
off-peak hours.

## Actions

The **Actions** card offers one-click, audited operations:

| Button                       | Effect                                                        |
| ---------------------------- | ------------------------------------------------------------- |
| Vider les caches             | `cache:clear` + `config:clear` + `route:clear` + `view:clear` |
| Optimiser la base de données | `ob:db:optimize --force` (summary shown in the flash)         |
| Purger les journaux          | `ob:logs:prune` (honors the configured retention)             |
| Envoyer maintenant (Télémétrie) | `ob:telemetry:ping`, only when the opt-in is on            |

## Telemetry

The **Aider à améliorer OpenBrigade** opt-in (row 80, Options tab) enables
a weekly anonymous ping (`ob:telemetry:ping`, Mondays 03:30) to
`https://telemetry.openbrigade.fr`.
The payload is strictly limited to: a non-reversible instance hash
(sha256 of the app key, truncated), the app / PHP / Laravel versions, the
organization type id and the active-member count rounded to the nearest
ten. No names, emails, hostnames or IPs, unlike the legacy
`push_monitoring_info()` it replaces. An unreachable endpoint is silently
ignored.

The **Télémétrie** card of the Maintenance page shows the opt-in, the
destination, the last send (date and whether it was accepted) and the exact
JSON that leaves. "Envoyer maintenant" sends it at once (the legacy
"Envoyer feedback", `push_monitor.php`).

## Artisan commands

Every OpenBrigade command is `ob:<area>:<verb>`; its class is `app/Console/Commands/<Area><Verb>.php`.
Run `php artisan <command> --help` for its options. Scheduled ones run from `routes/console.php`.

| Command                    | What it does                                                                 | Schedule              |
| -------------------------- | ---------------------------------------------------------------------------- | --------------------- |
| `ob:backup:run`            | Back up now (database, plus files when enabled)                              |                       |
| `ob:backup:run-scheduled`  | Back up when the automatic-backup schedule is due                            | every minute          |
| `ob:backup:restore-drill`  | Restore the latest backup into a scratch database to prove it works          | Mondays 04:00, if on  |
| `ob:db:optimize`           | Optimize every table (when « optimisation automatique » is on)               | Sundays 04:30         |
| `ob:gdpr:purge`            | Anonymise former members and victims past their retention period             | 1st of month 03:20    |
| `ob:geo:geocode`           | Geocode activities, sections and members (OpenStreetMap Nominatim)           |                       |
| `ob:legacy:import`         | Move an eBrigade 5.5 site ([database-migration.md](database-migration.md))   |                       |
| `ob:logs:prune`            | Delete log entries past the retention window                                 | daily 03:10           |
| `ob:main-courante:group`   | Group main courante entries into one day log per section and day             |                       |
| `ob:maintenance:set`       | Turn maintenance mode on or off                                              |                       |
| `ob:maps:prefetch`         | Download the map tiles of an area into the cache                             |                       |
| `ob:positions:purge`       | Delete shared positions older than 24 hours, expire location requests        | hourly                |
| `ob:postal-codes:import`   | Import postal codes (GeoNames) for the postcode → city autocomplete          |                       |
| `ob:release:verify`        | Post-deploy smoke checks ([release-verification.md](release-verification.md)) |                       |
| `ob:reminders:activities`  | Day-before participation reminders, missing-statistics reminders             | daily 18:00           |
| `ob:reminders:expiry`      | Warn members of qualifications expiring soon                                 | daily 07:00           |
| `ob:telemetry:ping`        | Anonymous weekly telemetry ping (opt-in)                                     | Mondays 03:30         |
| `ob:urls:lint`             | Check routes and links against the URL conventions (development)             |                       |
| `ob:user:reset-password`   | Reset a user's password ([passwords.md](passwords.md))                       |                       |
| `ob:version:set`           | Write a new version to VERSION, CHANGELOG.md and the release migration ([versioning.md](../dev/versioning.md#cutting-a-release)) | |
| `ob:version:show`          | Show the code, installed and changelog versions                              |                       |
| `ob:views:lint`            | Compile every Blade view and syntax-check it (development)                   |                       |

## Applying an update

1. Deploy the new code (see [release-runbook.md](release-runbook.md)) and switch **Mode
   maintenance** on.
2. Administration ▸ Maintenance shows the code version next to the installed one and the
   pending migrations. **Appliquer les migrations** runs them (`php artisan migrate --force`),
   after a backup unless *Faire une sauvegarde avant* is unticked; if the backup fails, nothing
   is changed. Caches are cleared afterwards. Permission 14.
3. Switch the maintenance mode off.
