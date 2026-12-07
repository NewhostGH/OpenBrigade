# Database and migrations (admin guide)

How the schema is built and upgraded, and how to move an eBrigade site to OpenBrigade. Dev
setup: [../dev/development.md](../dev/development.md).

---

## One migration per release

Each release has **one** migration, named after it:
`database/migrations/<date>_openbrigade_<x>_<y>_<z>.php`. Its steps live in
`database/migrations/<x>.<y>.<z>/` and run in file-name order. Laravel only sees the release
file, so `migrate:status` shows one line per release.

| Release | Migration                               | Steps                                 |
| ------- | --------------------------------------- | ------------------------------------- |
| 6.0.0   | `2026_11_19_000000_openbrigade_6_0_0`   | `database/migrations/6.0.0/` (83)     |

Rules:

- The release migration ends with `ReleaseVersion::stamp('<x.y.z>')`
  ([versioning.md](../dev/versioning.md)).
- While a release is in development, add a step file to its folder and rebuild your database
  (`php artisan migrate:fresh --seed`): a database that already ran the release migration does
  not see new steps.
- Once the release is tagged, its folder is frozen. Changes go into the next release's folder.
- A pre-release (`6.0.0-rc.1`) stamps its own version and leaves the folder open: the final
  release may still change its steps and stamps the final version (`ob:version:set` moves the
  stamp). A site that ran a
  pre-release is a test site, rebuilt (or imported again) for the next one, never upgraded.
- Steps never assume an empty database: they must also run on imported eBrigade data
  (`config('database.legacy_import')` is `true` during an import, for steps that only make sense
  on a new install, such as seeded catalogues).

### What 6.0.0 does

On an empty database, the first step builds the eBrigade 5.5 schema from
`database/migrations/legacy/reference.sql`. On an imported eBrigade 5.5 database it skips that
step and upgrades the data in place. An older eBrigade is refused: upgrade it to 5.5 with
eBrigade first.

The steps run in eBrigade's SQL mode (`NO_ENGINE_SUBSTITUTION`), so legacy rows convert as
they are. Then the release migration:

| Change                          | Effect on eBrigade data                                                                                      |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Character set                   | Every table becomes `utf8mb4`. Text is kept byte for byte, including built-in rows the eBrigade installer stored double-encoded (« accÃ¨s interdit »): fix those in the reference screens. |
| Zero dates                      | `0000-00-00` becomes `NULL` in nullable date columns. NOT NULL columns keep it.                                |
| Groups and rights               | The admin group becomes Admin, the public and external groups become Guest. Rights are rebuilt in `ob_*` tables. |
| Assignments, features, logs     | Copied to `ob_personnel_*`, `ob_feature` and `ob_log_entry`.                                                   |
| Letterheads, badges, diplomas   | Section letterheads, badge backgrounds and diploma layouts become document models (`ob_document_model`).       |
| Settings                        | New settings are added. The site name and URL take `APP_NAME` / `APP_URL`. The action-log retention (`days_log`) becomes `obs_db_retention_days`; a switched-off action log (`log_actions`) keeps only warnings of the `activity` canal. |
| `section_flat`                  | Removed (OpenBrigade walks the section tree).                                                                  |
| Grades                          | An imported site keeps its own grades. New installs get the grade ladders.                                      |

### Table naming

| Kind                              | Rule                         | Example                                            |
| --------------------------------- | ---------------------------- | -------------------------------------------------- |
| Legacy tables (from eBrigade 5.5) | Keep original eBrigade names | `pompier`, `configuration`, `personnel_cotisation` |
| Native OpenBrigade tables         | Prefixed `ob_`               | `ob_backup_settings`, `ob_user_shortcuts`          |

See [../dev/conventions.md](../dev/conventions.md) §2.

---

## Running migrations

```bash
php artisan migrate            # apply pending release migrations
php artisan migrate:status     # one line per release
php artisan migrate:fresh --seed   # DROP everything and rebuild (DESTRUCTIVE, dev only)
```

Docker runs `migrate` when the `app` container starts (`AUTO_RUN_MIGRATIONS=1`). By hand:
`docker compose exec app php artisan migrate`.

> Production never rolls back: restore the backup instead
> ([backup-and-restore.md](backup-and-restore.md)).

---

## Moving an eBrigade site to OpenBrigade

1. In eBrigade, upgrade to **5.5** if needed, then dump the database:
   `mysqldump --single-transaction ebrigade > ebrigade.sql`.
2. Copy the eBrigade folder that holds `user-data/` and `images/user-specific/` to the
   OpenBrigade server (only these two folders are read).
3. Point OpenBrigade's `.env` at a **new, empty** database.
4. Run the import:

   ```bash
   php artisan ob:legacy:import ebrigade.sql --files=/path/to/ebrigade
   ```

   It loads the dump, copies the files, runs the 6.0.0 migration and prints the row count of
   every table before and after. It stops with an error when a table lost rows; then drop the
   database, fix the cause and run it again. `--force` skips the confirmation.
5. Set a password for an administrator: `php artisan ob:user:reset-password <login>`.
6. Optional: group the main courante into day logs (one per section and day):
   `php artisan ob:main-courante:group --dry-run`, then without `--dry-run`. `--rollback`
   undoes it.

### Where the files go

| eBrigade                                         | OpenBrigade (`storage/app/…`)                           |
| ------------------------------------------------ | ------------------------------------------------------- |
| `user-data/files_personnel/<member>/`            | `private/attachments/personnel/<member>/`               |
| `user-data/files/<activity>/`, `files_interventions/<log>/` | `private/attachments/evenement/<activity>/`  |
| `user-data/files_vehicule/`, `files_materiel/`, `files_victime/` | `private/attachments/{vehicule,materiel,victime}/<id>/` |
| `user-data/files_note/<note>/`                   | `private/notes/<note>/`                                 |
| `user-data/files_section/<section>[/<folder>]/`  | `private/documents/<section>[/<folder>]/`               |
| `user-data/files_message/<message>/`             | `private/messages/<message>/`                           |
| `user-data/charte/`                              | `private/charte/`                                       |
| `user-data/diplomes/<code>.jpg`, `diplome.jpg`   | diploma model backgrounds                               |
| `images/user-specific/trombi/`                   | `private/profile_pictures/`                             |
| `images/user-specific/` letterhead, badge, signature | section document models, `private/sections/<id>/images/` |
| `images/user-specific/` grade icons              | `public/grades/` (icon path rewritten)                  |
| other files in `images/user-specific/`           | Documents library of the organisation, folder « Import eBrigade » |

Files a row names but the disk does not have are listed as « missing on disk ».

---

## See also

- [backup-and-restore.md](backup-and-restore.md): backups and restores
- [release-runbook.md](release-runbook.md): shipping a release
- [../dev/versioning.md](../dev/versioning.md): version numbers and the release migration
