# Environments

The three environments an OpenBrigade install runs in, how their configuration
differs, and where secrets live. Deploying to them: [release-runbook.md](release-runbook.md).

## The three environments

| Environment    | Purpose                                      | Start from     | `APP_ENV`     | Compose profile |
| -------------- | -------------------------------------------- | -------------- | ------------- | --------------- |
| **local**      | Development on a laptop                      | `.env.example` | `development` | `dev`           |
| **staging**    | Acceptance testing (UAT) of the next release | `.env.example` | `staging`     | `full`          |
| **production** | The live instance                            | `.env.example` | `production`  | `full`          |

`APP_ENV` also picks the Docker build: `development` installs Composer dev
packages, any other value builds a production image.

## What differs

Staging **mirrors production**: same image, same Compose profile, same PHP and
MariaDB versions, same settings, and the same tag deployed before production.
Only the keys below change.

| Key                                   | local                   | staging              | production                                            |
| ------------------------------------- | ----------------------- | -------------------- | ----------------------------------------------------- |
| `APP_DEBUG`                           | `true`                  | `false`              | `false`                                               |
| `APP_URL`                             | `http://localhost:8080` | staging host (HTTPS) | public host (HTTPS)                                   |
| `LOG_LEVEL`                           | `debug`                 | `info`               | `info`                                                |
| `SESSION_SECURE_COOKIE`               | `false`                 | `true`               | `true`                                                |
| `MAIL_HOST` / `MAIL_PORT`             | `mailpit` / `1025`      | a sandbox SMTP       | Production SMTP relay                                 |
| `OB_BACKUP_OFFSITE_DISK`              | empty                   | empty                | `s3` ([backup-and-restore.md](backup-and-restore.md)) |
| `OB_RELEASE_EXPECTED_VERSION`         | empty                   | tag being tested     | tag being deployed                                    |
| `APP_KEY`, `DB_*`, every `*_PASSWORD` | dev values              | **own values**       | **own values**                                        |

The SMS gateway is set in the interface (Administration ▸ Notifications,
[sms.md](sms.md)): keep it on « log » in local and staging. Error tracking reports
`APP_ENV` as its environment.

Staging must never send real mail or SMS: members would receive messages from
test activities.

## Variables

Every variable OpenBrigade reads. `.env.example` lists them with comments; a
variable left out takes the default below. The ports, `OB_DB_ROOT_PASSWORD` and
the `OB_GLITCHTIP_*` ones are read by `docker-compose.yml` only. Everything else
(time zone, mail sender, SMS gateway, LDAP directories, error-tracking DSN,
backup retention, map sources) is set in the interface, under Administration.

| Variable                         | Default                 | Used for                                                                                 |
| -------------------------------- | ----------------------- | ---------------------------------------------------------------------------------------- |
| `APP_NAME`                       | `OpenBrigade`           | Name in page titles, mails and the session cookie                                        |
| `APP_ENV`                        | `production`            | `development`, `staging` or `production`; also picks the Docker build                    |
| `APP_KEY`                        | none (required)         | Encryption key: `php artisan key:generate`                                               |
| `APP_DEBUG`                      | `false`                 | Error details in pages; never `true` in production                                       |
| `APP_URL`                        | `http://localhost`      | Address of the site, used in mails and links                                             |
| `COMPOSE_PROFILES`               | none (required)         | Services to start: `app`, `minimal`, `full` or `dev`, plus `ldap` for a test Samba AD   |
| `OB_APP_PORT`                    | `8080`                  | Port of the application on the host                                                      |
| `DB_CONNECTION`                  | `mariadb`               | Database driver (the tests use `sqlite`)                                                 |
| `DB_HOST`                        | `127.0.0.1`             | Database host (`db` in Docker, set by compose)                                           |
| `DB_PORT`                        | `3306`                  | Database port                                                                            |
| `DB_DATABASE`                    | `openbrigade`           | Database name                                                                            |
| `DB_USERNAME`                    | `openbrigade`           | Database user                                                                            |
| `DB_PASSWORD`                    | empty                   | Database password                                                                        |
| `OB_DB_ROOT_PASSWORD`            | `CHANGE_ME_ROOT`        | MariaDB root password (db container)                                                     |
| `OB_DB_PORT_EXTERNAL`            | `3306`                  | Port of MariaDB on the host                                                              |
| `QUEUE_CONNECTION`               | `sync`                  | `redis` with the queue worker, `sync` without                                            |
| `CACHE_STORE`                    | `file`                  | `file`, `redis` or `database`                                                            |
| `SESSION_DRIVER`                 | `database`              | Where sessions are kept (the tests use `array`)                                          |
| `SESSION_LIFETIME`               | `120`                   | Minutes of inactivity before a session expires, until set in Administration ▸ Sécurité ▸ Sessions |
| `SESSION_SECURE_COOKIE`          | not set                 | `true` when the site is served over HTTPS                                                |
| `REDIS_HOST`                     | `127.0.0.1`             | Redis host (`redis` in Docker)                                                           |
| `REDIS_PASSWORD`                 | none                    | Redis password                                                                           |
| `REDIS_PORT`                     | `6379`                  | Redis port                                                                               |
| `MAIL_MAILER`                    | `log`                   | `smtp`, or `log` to write mails to the log                                               |
| `MAIL_HOST`                      | `127.0.0.1`             | SMTP server at first boot (then Administration ▸ Notifications)                          |
| `MAIL_PORT`                      | `2525`                  | SMTP port at first boot                                                                  |
| `MAIL_USERNAME`                  | none                    | SMTP user at first boot                                                                  |
| `MAIL_PASSWORD`                  | none                    | SMTP password at first boot                                                              |
| `LOG_LEVEL`                      | `debug`                 | Lowest level written to the logs                                                         |
| `SECURITY_UPLOAD_SCAN`           | `false`                 | ClamAV scan of uploads; `docker-compose.yml` sets it to `1`                              |
| `PHP_FPM_MAX_CHILDREN`           | `20`                    | PHP-FPM workers of the Docker image                                                      |
| `OB_BACKUP_DISK`                 | `local`                 | Disk the backups are written to                                                          |
| `OB_BACKUP_OFFSITE_DISK`         | empty                   | `s3` to copy every backup off-site                                                       |
| `AWS_ACCESS_KEY_ID`              | none                    | S3 access key                                                                            |
| `AWS_SECRET_ACCESS_KEY`          | none                    | S3 secret key                                                                            |
| `AWS_DEFAULT_REGION`             | none                    | S3 region                                                                                |
| `AWS_BUCKET`                     | none                    | S3 bucket                                                                                |
| `AWS_ENDPOINT`                   | none                    | S3-compatible endpoint (MinIO, Garage, OVH…); empty for Amazon S3                        |
| `OB_RELEASE_EXPECTED_VERSION`    | empty                   | Version `ob:release:verify` expects ([release-verification.md](release-verification.md)) |
| `OB_RELEASE_WEBHOOK_URL`         | empty                   | Where `ob:release:verify` POSTs its report                                               |
| `OB_GLITCHTIP_PORT`              | `8000`                  | Port of GlitchTip on the host                                                            |
| `OB_GLITCHTIP_DOMAIN`            | `http://localhost:8000` | Address of GlitchTip                                                                     |
| `OB_GLITCHTIP_SECRET_KEY`        | `CHANGE_ME…`            | GlitchTip secret key                                                                     |
| `OB_GLITCHTIP_DB_PASSWORD`       | `CHANGE_ME_GT`          | GlitchTip database password                                                              |
| `OB_GLITCHTIP_OPEN_REGISTRATION` | `true`                  | `false` once your GlitchTip account exists                                               |
| `OB_MAILPIT_PORT`                | `8025`                  | Port of Mailpit on the host (profile `dev`)                                              |
| `OB_DBGATE_PORT`                 | `8888`                  | Port of DbGate on the host (profile `dev`)                                               |
| `OB_SAMBA_ADMIN_PASSWORD`        | a dev-only default      | Administrator password of the test Samba AD (profile `ldap`, never in production)        |

## Staging data

UAT needs realistic data, but a production copy holds personal data (RGPD):

- Restore a production backup into staging only on a host with production-level
  access control, and only for the time of the test campaign.
- Prefer seeded data (`php artisan migrate --seed`) for anything shown outside
  the core team.
- After restoring a production backup, set the SMTP server and the SMS gateway
  back to their staging values in Administration ▸ Notifications (they are stored
  in the database, so the restore brought production's), and turn off automatic backups and the off-site mirror
  in Administration ▸ Maintenance ▸ Sauvegarde so staging never overwrites production's archives.

## Secrets

- Secrets live **only** in the environment's `.env` (or the host/orchestrator
  environment), never in git. `.env` is git-ignored; `.env.example` holds
  placeholders only (`CHANGE_ME`).
- On the server: `chmod 600 .env`, owned by the deploy user; the web server
  reads it through the container or PHP-FPM, not over HTTP (`public/` is the
  document root).
- Each environment has its **own** `APP_KEY`, database password and API tokens.
  Copying production's `APP_KEY` to staging lets staging decrypt production
  sessions and encrypted columns.
- **Never rotate `APP_KEY` on a live instance** without a plan: it invalidates
  sessions and makes values encrypted with it unreadable.
- Settings stored in the database (SMTP password, SMS credentials, the
  [API tokens](api.md), the error-tracking DSN) are part of the backup: treat
  backup archives as secrets too.
- When someone with server access leaves: rotate the database password, the
  SMTP/SMS credentials and the API tokens.
