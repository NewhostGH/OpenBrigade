# Installation and deployment (admin guide)

Deploying OpenBrigade to a server (**Laravel 12 / PHP 8.4**, **MySQL/MariaDB**,
frontend built by **Vite**). Local dev setup:
[../dev/development.md](../dev/development.md).

---

## Requirements

| Dependency      | Version                                                                                          |
| --------------- | ------------------------------------------------------------------------------------------------ |
| PHP             | 8.4 (ext: `mbstring`, `xml`, `ctype`, `json`, `intl`, `pdo_mysql`, `zip`, `gd`; optional `ldap`) |
| Composer        | 2.x                                                                                              |
| Node.js         | 18+ (build-time only)                                                                            |
| MySQL / MariaDB | 5.7+ / 10.3+                                                                                     |
| Web server      | Nginx 1.24+ or Apache 2.4+ (document root → `public/`)                                           |

---

## Option A: Docker Compose

`docker-compose.yml` uses nested Compose **profiles**: `app` ⊂ `minimal`
(app + db) ⊂ `full` (+ clamav + GlitchTip) ⊂ `dev` (+ DBGate). Pass `--profile`
or set `COMPOSE_PROFILES` in `.env`; with no profile, nothing starts.

```bash
git clone https://github.com/NewHostGH/OpenBrigade.git
cd OpenBrigade
cp .env.example .env          # fill in every CHANGE_ME, APP_URL, mail
docker compose --profile full up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app sh -lc "npm ci && npm run build"
```

| Service                   | Default URL                                |
| ------------------------- | ------------------------------------------ |
| Application               | <http://localhost:8080> (`OB_APP_PORT`)    |
| Database                  | `localhost:3306` (`OB_DB_PORT_EXTERNAL`)   |
| DBGate (dev profile only) | <http://localhost:8888> (`OB_DBGATE_PORT`) |

Behind a reverse proxy: set `APP_URL`, terminate TLS at the proxy, and do
**not** expose the database/DBGate ports publicly.

---

## Option B: Manual deployment

```bash
git clone https://github.com/NewHostGH/OpenBrigade.git
cd OpenBrigade

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate

# configure DB credentials in .env, then:
php artisan migrate

npm ci
npm run build

# cache config/routes/views for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan storage:link        # expose storage/app/public uploads
```

Point the web server document root at `public/`. Ensure `storage/` and
`bootstrap/cache/` are writable by the web server user.

### Apache

Enable `mod_rewrite`; `public/.htaccess` handles front-controller routing.

### Nginx

```nginx
root /var/www/openbrigade/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ {
    fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
}
```

---

## Post-install checklist

- [ ] `php artisan migrate:status` shows the release migration applied.
- [ ] Coming from eBrigade: `php artisan ob:legacy:import` ended without lost rows ([database-migration.md](database-migration.md#moving-an-ebrigade-site-to-openbrigade)).
- [ ] Reset/seed an admin login (see [../dev/development.md](../dev/development.md) §3)
      and confirm login works.
- [ ] Mail is configured (`MAIL_*` in `.env`) and a test message sends.
- [ ] The Laravel scheduler runs (needed for automatic backups); add the cron entry
      from [backup-and-restore.md](backup-and-restore.md).
- [ ] A first database backup has been taken and a restore tested.
- [ ] Database/admin ports are not publicly exposed; TLS is enforced.

---

## Upgrading

Follow the [release runbook](release-runbook.md): maintenance mode, backup,
checkout, build, migrate, verify, and the rollback procedure.

---

## See also

- [release-runbook.md](release-runbook.md): upgrades, migration policy, rollback
- [environments.md](environments.md): local / staging / production, secrets
- [database-migration.md](database-migration.md): schema and parity validation
- [backup-and-restore.md](backup-and-restore.md): backups and the scheduler
- [../dev/development.md](../dev/development.md): environment, auth, seeding
