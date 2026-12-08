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
`php artisan ob:maintenance on --message="..."` / `php artisan ob:maintenance off`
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
`https://telemetry.openbrigade.fr` (overridable via `OB_TELEMETRY_URL`).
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

## Legacy utilities

- `update_app.php` (in-app self-update): deferred to the RELEASE epic
  (in-app update / maintenance flow).
- `decrypt.php`, `debug_data.php`: dropped, debug helpers with no place in
  the new app (the latter was an XSS hazard).
- `buildsql.php`: obsolete, no stored SQL functions in the Laravel schema.

## Applying an update

1. Deploy the new code (see [release-runbook.md](release-runbook.md)) and switch **Mode
   maintenance** on.
2. Administration ▸ Maintenance shows the code version next to the installed one and the
   pending migrations. **Appliquer les migrations** runs them (`php artisan migrate --force`),
   after a backup unless *Faire une sauvegarde avant* is unticked; if the backup fails, nothing
   is changed. Caches are cleared afterwards. Permission 14.
3. Switch the maintenance mode off.
