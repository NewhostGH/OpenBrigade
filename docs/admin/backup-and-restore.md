# Backup and restore (admin guide)

Manual and scheduled snapshots of the **database and uploads tree**, written
to a storage disk with an optional **off-site mirror**, download, restore,
retention, and a periodic **restore drill**. UI: **Administration ▸ Maintenance ▸ Sauvegarde**
(`/admin/maintenance?tab=backup`, permission 14). Engine:
[`App\Services\BackupService`](../../app/Services/BackupService.php).

---

## Where backups are stored

Backups are written through a Laravel filesystem disk (`config/backup.php`):

| Setting          | Set by                                    | Default                     | Meaning                                          |
| ---------------- | ----------------------------------------- | --------------------------- | ------------------------------------------------ |
| `disk`           | `OB_BACKUP_DISK` in `.env`                | `local`                     | Filesystem disk backups are written to           |
| `offsite_disk`   | `OB_BACKUP_OFFSITE_DISK` in `.env`        | *(none)*                    | Second disk each backup is copied to (e.g. `s3`) |
| retention        | Administration ▸ Maintenance ▸ Sauvegarde | `30`                        | Backups kept; older ones are pruned              |
| `path`           | `config/backup.php`                       | `backups`                   | Directory on that disk                           |
| `include_files`  | `config/backup.php`                       | `true`                      | Bundle all stored files into the archive         |
| `drill_database` | `config/backup.php`                       | `openbrigade_restore_drill` | Scratch DB the weekly restore drill uses         |

With defaults, backups land in `storage/app/private/backups/` (via the `local` disk,
which roots at `storage/app/private`).

### Archive format

- **`include_files = true`** (default): a **`.zip`** with `database.sql` plus
  the stored-files tree (`config('backup.files_path')`, default `storage/app`)
  under their real paths, so extracting at the project root restores both.
  Bundled: `storage/app/private/profile_pictures` (profile photos),
  `storage/app/photos` (album photos), `storage/app/private/documents`
  (document library), `storage/app/private/attachments` (files attached to members, vehicles,
  equipment and activities), `storage/app/private/messages` (board attachments),
  `storage/app/private/sections` (section assets, RIB),
  `storage/app/private/charte` (charter), `storage/app/public/theme`
  (theme/logo). The backups directory itself is excluded.
- **`include_files = false`**: a plain **`.sql`** dump (DB only, legacy).

Database restore auto-detects `.zip` vs `.sql`; files restore by extracting the
archive over the project root (see Restore).

---

## Manual backup

**UI:** Administration ▸ Maintenance ▸ Sauvegarde → **Créer une sauvegarde**. Runs `mysqldump`
(path via `config('database.mysqldump_path')`, default `mysqldump`), then
prunes to the retention limit. Backups can be **downloaded** and **deleted**
from the same page.

**CLI:** `php artisan ob:backup:run` does the same (run before every deploy by the
[release runbook](release-runbook.md)).

---

## Automatic (scheduled) backups

1. **Settings** (`ob_backup_settings`, edited in the UI): `auto_enabled`, frequency
   (hourly / daily / weekly / monthly), time of day, `start_date`, retention.
2. **Scheduler**: `routes/console.php` schedules `ob:backup:run-scheduled`
   `->everyMinute()`; `BackupRunScheduled` checks whether it's due.

The Laravel scheduler must be running. Docker ships a **`scheduler`** service
(every profile that runs the app, `php artisan schedule:work`; the app container runs none), no host cron
needed. Outside Docker, add a cron entry:

```cron
* * * * * cd /path/to/openbrigade && php artisan schedule:run >> /dev/null 2>&1
```

You can trigger the due-check manually at any time:

```bash
php artisan ob:backup:run-scheduled
```

### Off-site mirror

Set `OB_BACKUP_OFFSITE_DISK` to a configured disk (typically `s3`) and each
backup is copied there immediately (fill the `AWS_*` block in `.env`). A copy
failure is logged as a warning and never voids the local backup.

### Restore drill

The scheduler runs `ob:backup:restore-drill`
weekly (Mondays 04:00): restores the **latest** backup into a scratch database
(`drill_database`), asserts it loads, then drops it (never touching the live
database). Logged to the observability log. Run it on demand:

```bash
php artisan ob:backup:restore-drill
```

> **DB privileges:** the drill needs the application DB user to hold
> `CREATE`/`DROP` on the scratch database. Docker grants it when the database
> volume is first created (`docker/db-init/`); on a manual install, grant it once:
>
> ```sql
> GRANT ALL PRIVILEGES ON `openbrigade_restore_drill`.* TO 'openbrigade'@'%';
> FLUSH PRIVILEGES;
> ```
>
> Without it, the drill fails and logs the error; the backups themselves are not
> affected.

---

## Restore

> **Restoring overwrites the current database.** Take a fresh backup first and
> confirm the file.

**UI:** Administration ▸ Maintenance ▸ Sauvegarde → choose a file → **Restaurer** (confirmation
modal). Restores the **database only** from the archive (auto-detects `.zip`
vs `.sql`; for a `.zip`, extracts and replays the embedded `database.sql`). To
recover stored files (photos, documents, RIB…) from a `.zip`, extract it over
the project root so `storage/app/…` paths land back in place.

To restore a downloaded backup manually:

```bash
# DB only (.sql)
mysql -u <user> -p <database> < backup_file.sql

# From a .zip (DB + files)
unzip backup_file.zip database.sql -d /tmp && mysql -u <user> -p <database> < /tmp/database.sql
unzip -o backup_file.zip 'storage/*' -d /path/to/openbrigade   # restores the files in place

# Docker (DB)
docker compose exec -T db mysql -u <user> -p<password> <database> < backup_file.sql
```

After a manual restore, clear caches and verify login:

```bash
php artisan optimize:clear
```

---

## Operational notes

- Keep backups **off the app server** for disaster recovery: set
  `OB_BACKUP_OFFSITE_DISK=s3` so every backup is mirrored automatically.
- The **restore drill** tests a restore for you weekly, but review its log and
  still rehearse a full recovery periodically; an untested backup is not a backup.
- Backups contain personal data (and, with files bundled, member photos and
  documents); protect them per your data-retention obligations.

---

## See also

- [database-migration.md](database-migration.md): schema, migrations, parity validation
- [installation.md](installation.md): deployment and `.env`
- [../dev/architecture.md](../dev/architecture.md): `storage/` and `config/` layout
