# Installation and deployment (admin guide)

Three ways to install OpenBrigade on a server, from the simplest:

| Way | For | Upgrades |
| --- | --- | --- |
| [A. Docker](#a-docker-recommended) (recommended) | any Linux host with Docker | `docker compose pull && docker compose up -d` |
| [B. Package](#b-package-deb-or-rpm) (`.deb`, `.rpm`) | Debian 13, Ubuntu with PHP 8.4, Fedora, RHEL with Remi's PHP 8.4 | `apt install ./openbrigade_….deb` / `dnf install ./openbrigade-….rpm` |
| [C. Manual](#c-manual-copy-behind-nginx-or-apache) | any host with PHP 8.4 | copy the new archive, migrate |

Each release on GitHub (<https://github.com/NewhostGH/OpenBrigade/releases>) carries the image
tag, `compose.yml`, `env.example`, the packages and the archive. Development setup:
[../dev/development.md](../dev/development.md). Coming from eBrigade: install, then
[database-migration.md](database-migration.md#moving-an-ebrigade-site-to-openbrigade).

---

## Requirements

| Dependency | Version |
| --- | --- |
| PHP (B, C) | 8.4, with `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `iconv`, `intl`, `ldap`, `mbstring`, `openssl`, `pdo_mysql`, `simplexml`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`, and `opcache` |
| Database | MariaDB 10.6+ or MySQL 8.0+, with the client tools (`mysqldump`, `mysql`) for backups |
| Redis (optional) | 6+, for the queue (`QUEUE_CONNECTION=redis`); `QUEUE_CONNECTION=database` works without |
| Web server (B, C) | Nginx 1.24+ or Apache 2.4+, document root `public/` |
| Memory | 1 GB for the application and its database; ClamAV upload scanning needs 2 GB more |

---

## A. Docker (recommended)

The release image `ghcr.io/newhostgh/openbrigade:<version>` holds the application, PHP-FPM and
Nginx. `compose.yml` runs it with its queue worker, its scheduler, MariaDB and Redis.

```bash
mkdir openbrigade && cd openbrigade
curl -LO https://github.com/NewhostGH/OpenBrigade/releases/latest/download/compose.yml
curl -L -o .env https://github.com/NewhostGH/OpenBrigade/releases/latest/download/env.example
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
```

A pre-release (`6.0.0-rc.1`) is never `latest`: download it with `releases/download/v<version>/`
instead of `releases/latest/download/`.

In `.env`, set:

- `APP_URL`: the address members type (`https://openbrigade.example.org`);
- `DB_PASSWORD` and `OB_DB_ROOT_PASSWORD`: two long random passwords;
- `OB_VERSION`: the release to run, already that of the downloaded `env.example`: an upgrade
  is a decision;
- `COMPOSE_PROFILES`: empty, or `clamav` to scan uploads (then also `OB_UPLOAD_SCAN=1`).

```bash
docker compose up -d
docker compose logs -f app     # first start: migrations, then « ready to handle connections »
```

The application answers on port 8080 (`OB_APP_PORT`). Put it behind a reverse proxy that holds
the TLS certificate (Caddy, Nginx, Traefik): `SESSION_SECURE_COOKIE=true` needs HTTPS, so
logging in over plain HTTP fails. Then follow the [post-install checklist](#post-install-checklist).

Data lives in Docker volumes: `storage` (uploads, logs, backups), `plugins`, `db_data` and
`redis_data`. Back them up with [backup-and-restore.md](backup-and-restore.md).

**Upgrade:** set the new `OB_VERSION` in `.env`, then

```bash
docker compose pull && docker compose up -d   # the app container migrates on start
```

Artisan commands: `docker compose exec app php artisan <command>` (for example
`ob:version:show`).

The repository's own `docker-compose.yml` is the development stack (sources bind-mounted,
Mailpit, DBGate, GlitchTip, Samba AD): see [../dev/development.md](../dev/development.md).

---

## B. Package (.deb or .rpm)

The packages install the application and wire it to the system's PHP-FPM; the database, Redis
and the web server are the host's.

| Path | What |
| --- | --- |
| `/usr/share/openbrigade` | the application (read-only) |
| `/etc/openbrigade/openbrigade.env` | its settings (the `.env`), kept on upgrade |
| `/var/lib/openbrigade/storage`, `/var/lib/openbrigade/plugins` | uploads, logs, backups, plugins |
| `/var/cache/openbrigade` | compiled caches |
| `/usr/bin/openbrigade` | `php artisan`, run as the `openbrigade` user |
| `openbrigade-queue`, `openbrigade-scheduler` | systemd services |
| PHP-FPM pool `openbrigade` | socket `/run/openbrigade/php-fpm.sock` |

**Debian 13 / Ubuntu** (Ubuntu 24.04 ships PHP 8.3: add `ppa:ondrej/php` first):

```bash
apt install mariadb-server redis-server nginx
apt install ./openbrigade_6.0.0.rc.1_all.deb
```

**Fedora / RHEL** (RHEL 9: enable Remi's `php:remi-8.4` module first):

```bash
dnf install mariadb-server valkey nginx
dnf install ./openbrigade-6.0.0.rc.1-1.noarch.rpm
systemctl enable --now mariadb valkey php-fpm
```

Then:

1. Create the database:
   ```bash
   mysql -e "CREATE DATABASE openbrigade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER 'openbrigade'@'localhost' IDENTIFIED BY 'a-long-random-password';
     GRANT ALL ON openbrigade.* TO 'openbrigade'@'localhost';"
   ```
2. In `/etc/openbrigade/openbrigade.env`, set `APP_URL` and `DB_PASSWORD` (the application key
   is generated at install). Without Redis, set `QUEUE_CONNECTION=database`.
3. Create the tables and start the services:
   ```bash
   openbrigade migrate --force
   systemctl enable --now openbrigade-queue openbrigade-scheduler
   ```
4. Serve it: copy `/usr/share/doc/openbrigade/examples/nginx.conf` (or `apache.conf`) into the
   web server's configuration, set the name and certificate, and reload. The web server's user
   joins the `openbrigade` group at install: restart the web server once so it takes effect.

**Upgrade:** install the new package, then `openbrigade migrate --force`. The package restarts
PHP-FPM, the worker and the scheduler, and clears the compiled caches.

**Removal** keeps `/etc/openbrigade` and `/var/lib/openbrigade`; delete them by hand, with the
database, to wipe the site.

---

## C. Manual (copy behind Nginx or Apache)

The release archive `openbrigade-v<version>.tar.gz` is the application with its production
dependencies and built assets: no Composer or Node.js on the server.

```bash
mkdir -p /var/www/openbrigade
tar -xzf openbrigade-v6.0.0-rc.1.tar.gz -C /var/www/openbrigade
cd /var/www/openbrigade
cp .env.example .env              # APP_URL, DB_HOST=127.0.0.1, DB_PASSWORD, REDIS_HOST=127.0.0.1
php artisan key:generate
php artisan migrate --force
php artisan storage:link
mkdir -p plugins                  # marketplace plugins (Administration ▸ Plugins)
chown -R www-data:www-data storage bootstrap/cache plugins   # the PHP-FPM user (apache on RHEL)
```

Without the archive, from a checkout: `composer install --no-dev --optimize-autoloader`, then
`npm ci && npm run build` (Node.js 22) before the steps above.

Run the scheduler and the queue worker (as the PHP-FPM user):

```cron
* * * * * cd /var/www/openbrigade && php artisan schedule:run >> /dev/null 2>&1
```

and `php artisan queue:work` under systemd or Supervisor (see
`deploy/package/files/openbrigade-queue.service` for a unit to adapt).

### Nginx

```nginx
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    http2 on;
    server_name openbrigade.example.org;
    ssl_certificate     /etc/letsencrypt/live/openbrigade.example.org/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/openbrigade.example.org/privkey.pem;

    root /var/www/openbrigade/public;
    index index.php;
    client_max_body_size 32M;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }
    location ~ \.php$ { return 404; }
    location ~ /\. { deny all; }
}
```

### Apache

Enable `mod_rewrite` and `mod_proxy_fcgi`; `public/.htaccess` routes every request to
`index.php`.

```apache
<VirtualHost *:443>
    ServerName openbrigade.example.org
    DocumentRoot /var/www/openbrigade/public
    SSLEngine on
    SSLCertificateFile    /etc/letsencrypt/live/openbrigade.example.org/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/openbrigade.example.org/privkey.pem
    <Directory /var/www/openbrigade/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.4-fpm.sock|fcgi://localhost"
    </FilesMatch>
</VirtualHost>
```

PHP settings: `memory_limit = 512M`, `upload_max_filesize = 32M`, `post_max_size = 32M`,
`max_execution_time = 120`.

**Upgrade:** follow the [release runbook](release-runbook.md): maintenance mode, backup, new
files, `php artisan migrate --force`, `php artisan optimize:clear`, verify.

---

## Post-install checklist

- [ ] `ob:version:show` reads the same version for the code and the database.
- [ ] `/health` answers `ok` (or `degraded` only for the optional ClamAV and mail checks), once
      the first queue heartbeat has run (below).
- [ ] Coming from eBrigade: `ob:legacy:import` ended without lost rows ([database-migration.md](database-migration.md#moving-an-ebrigade-site-to-openbrigade)).
- [ ] The first administrator can log in: the first migration prints the login `superadmin` and
      a one-time password (Docker: `docker compose logs app`; package and manual: the output of
      `migrate --force`). It must be changed at once, then the setup wizard opens.
- [ ] Mail is configured (Administration ▸ Notifications, or the `MAIL_*` lines of `.env`):
      Administration ▸ Sécurité ▸ Réseau tests the SMTP server, Administration ▸ Monitoring ▸
      Santé shows « Messagerie (email) ».
- [ ] The scheduler and the queue worker run: within five minutes of the first start,
      Administration ▸ Monitoring ▸ Santé shows « File d'attente » up (the scheduler queues a
      heartbeat every five minutes, the worker runs it; until then `/health` reads `down`).
- [ ] A first backup has been taken and a restore tested ([backup-and-restore.md](backup-and-restore.md)).
- [ ] The database is not reachable from outside; TLS is enforced.

---

## See also

- [release-runbook.md](release-runbook.md): upgrades, migration policy, rollback
- [environments.md](environments.md): local / staging / production, secrets
- [database-migration.md](database-migration.md): moving from eBrigade
- [backup-and-restore.md](backup-and-restore.md): backups and the scheduler
- [../security/ldap.md](../security/ldap.md): logging in with LDAP or Active Directory
