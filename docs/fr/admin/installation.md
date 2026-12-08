# Installation et déploiement (guide d'administration)

Trois façons d'installer OpenBrigade sur un serveur, de la plus simple à la plus manuelle :

| Méthode | Pour | Mises à jour |
| --- | --- | --- |
| [A. Docker](#a-docker-recommandé) (recommandé) | tout hôte Linux avec Docker | `docker compose pull && docker compose up -d` |
| [B. Paquet](#b-paquet-deb-ou-rpm) (`.deb`, `.rpm`) | Debian 13, Ubuntu avec PHP 8.4, Fedora, RHEL avec PHP 8.4 de Remi | `apt install ./openbrigade_….deb` / `dnf install ./openbrigade-….rpm` |
| [C. Manuelle](#c-manuelle-copie-derrière-nginx-ou-apache) | tout hôte avec PHP 8.4 | copier la nouvelle archive, migrer |

Chaque version publiée sur GitHub (<https://github.com/NewhostGH/OpenBrigade/releases>) fournit le tag
de l'image, `compose.yml`, `env.example`, les paquets et l'archive. Installation de développement :
[../dev/development.md](../dev/development.md). Si vous venez d'eBrigade : installez, puis suivez
[database-migration.md](database-migration.md#migrer-un-site-ebrigade-vers-openbrigade).

---

## Prérequis

| Dépendance | Version |
| --- | --- |
| PHP (B, C) | 8.4, avec `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `iconv`, `intl`, `ldap`, `mbstring`, `openssl`, `pdo_mysql`, `simplexml`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`, et `opcache` |
| Base de données | MariaDB 10.6+ ou MySQL 8.0+, avec les outils clients (`mysqldump`, `mysql`) pour les sauvegardes |
| Redis (facultatif) | 6+, pour la file d'attente (`QUEUE_CONNECTION=redis`) ; `QUEUE_CONNECTION=database` fonctionne sans |
| Serveur web (B, C) | Nginx 1.24+ ou Apache 2.4+, racine du site `public/` |
| Mémoire | 1 Go pour l'application et sa base de données ; l'analyse antivirale ClamAV des fichiers téléversés demande 2 Go de plus |

---

## A. Docker (recommandé)

L'image publiée `ghcr.io/newhostgh/openbrigade:<version>` contient l'application, PHP-FPM et
Nginx. `compose.yml` la lance avec son worker de file d'attente, son planificateur, MariaDB et Redis.

```bash
mkdir openbrigade && cd openbrigade
curl -LO https://github.com/NewhostGH/OpenBrigade/releases/latest/download/compose.yml
curl -L -o .env https://github.com/NewhostGH/OpenBrigade/releases/latest/download/env.example
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
```

Une préversion (`6.0.0-rc.1`) n’est jamais `latest` : téléchargez-la par `releases/download/v<version>/`
au lieu de `releases/latest/download/`.

Dans `.env`, renseignez :

- `APP_URL` : l'adresse que saisissent les membres (`https://openbrigade.example.org`) ;
- `DB_PASSWORD` et `OB_DB_ROOT_PASSWORD` : deux mots de passe aléatoires et longs ;
- `OB_VERSION` : la version à exécuter, déjà celle du `env.example` téléchargé : une mise à jour
  est une décision ;
- `COMPOSE_PROFILES` : vide, ou `clamav` pour analyser les fichiers téléversés (ajoutez alors `OB_UPLOAD_SCAN=1`).

```bash
docker compose up -d
docker compose logs -f app     # first start: migrations, then « ready to handle connections »
```

L'application répond sur le port 8080 (`OB_APP_PORT`). Placez-la derrière un proxy inverse qui porte
le certificat TLS (Caddy, Nginx, Traefik) : `SESSION_SECURE_COOKIE=true` exige HTTPS, donc
la connexion en HTTP simple échoue. Suivez ensuite la [liste de contrôle après installation](#liste-de-contrôle-après-installation).

Les données vivent dans des volumes Docker : `storage` (fichiers téléversés, journaux, sauvegardes), `plugins`, `db_data` et
`redis_data`. Sauvegardez-les avec [backup-and-restore.md](backup-and-restore.md).

**Mise à jour :** définissez le nouveau `OB_VERSION` dans `.env`, puis

```bash
docker compose pull && docker compose up -d   # the app container migrates on start
```

Commandes Artisan : `docker compose exec app php artisan <command>` (par exemple
`ob:version:show`).

Le `docker-compose.yml` du dépôt est la pile de développement (sources montées,
Mailpit, DBGate, GlitchTip, Samba AD) : voir [../dev/development.md](../dev/development.md).

---

## B. Paquet (.deb ou .rpm)

Les paquets installent l'application et la raccordent au PHP-FPM du système ; la base de données, Redis
et le serveur web sont ceux de l'hôte.

| Chemin | Contenu |
| --- | --- |
| `/usr/share/openbrigade` | l'application (en lecture seule) |
| `/etc/openbrigade/openbrigade.env` | ses paramètres (le `.env`), conservés lors des mises à jour |
| `/var/lib/openbrigade/storage`, `/var/lib/openbrigade/plugins` | fichiers téléversés, journaux, sauvegardes, plugins |
| `/var/cache/openbrigade` | caches compilés |
| `/usr/bin/openbrigade` | `php artisan`, exécuté en tant qu'utilisateur `openbrigade` |
| `openbrigade-queue`, `openbrigade-scheduler` | services systemd |
| Pool PHP-FPM `openbrigade` | socket `/run/openbrigade/php-fpm.sock` |

**Debian 13 / Ubuntu** (Ubuntu 24.04 fournit PHP 8.3 : ajoutez d'abord `ppa:ondrej/php`) :

```bash
apt install mariadb-server redis-server nginx
apt install ./openbrigade_6.0.0.rc.1_all.deb
```

**Fedora / RHEL** (RHEL 9 : activez d'abord le module `php:remi-8.4` de Remi) :

```bash
dnf install mariadb-server valkey nginx
dnf install ./openbrigade-6.0.0.rc.1-1.noarch.rpm
systemctl enable --now mariadb valkey php-fpm
```

Ensuite :

1. Créez la base de données :
   ```bash
   mysql -e "CREATE DATABASE openbrigade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER 'openbrigade'@'localhost' IDENTIFIED BY 'a-long-random-password';
     GRANT ALL ON openbrigade.* TO 'openbrigade'@'localhost';"
   ```
2. Dans `/etc/openbrigade/openbrigade.env`, renseignez `APP_URL` et `DB_PASSWORD` (la clé de l'application
   est générée à l'installation). Sans Redis, définissez `QUEUE_CONNECTION=database`.
3. Créez les tables et démarrez les services :
   ```bash
   openbrigade migrate --force
   systemctl enable --now openbrigade-queue openbrigade-scheduler
   ```
4. Publiez le site : copiez `/usr/share/doc/openbrigade/examples/nginx.conf` (ou `apache.conf`) dans la
   configuration du serveur web, renseignez le nom et le certificat, puis rechargez. L'utilisateur du serveur web
   rejoint le groupe `openbrigade` à l'installation : redémarrez une fois le serveur web pour que cela prenne effet.

**Mise à jour :** installez le nouveau paquet, puis `openbrigade migrate --force`. Le paquet redémarre
PHP-FPM, le worker et le planificateur, et vide les caches compilés.

**La désinstallation** conserve `/etc/openbrigade` et `/var/lib/openbrigade` ; supprimez-les à la main, avec la
base de données, pour effacer le site.

---

## C. Manuelle (copie derrière Nginx ou Apache)

L'archive publiée `openbrigade-v<version>.tar.gz` contient l'application avec ses dépendances de production
et ses ressources compilées : ni Composer ni Node.js sur le serveur.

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

Sans l'archive, depuis un dépôt cloné : `composer install --no-dev --optimize-autoloader`, puis
`npm ci && npm run build` (Node.js 22) avant les étapes ci-dessus.

Lancez le planificateur et le worker de file d'attente (en tant qu'utilisateur PHP-FPM) :

```cron
* * * * * cd /var/www/openbrigade && php artisan schedule:run >> /dev/null 2>&1
```

et `php artisan queue:work` sous systemd ou Supervisor (voir
`deploy/package/files/openbrigade-queue.service` pour une unité à adapter).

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

Activez `mod_rewrite` et `mod_proxy_fcgi` ; `public/.htaccess` dirige toutes les requêtes vers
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

Paramètres PHP : `memory_limit = 512M`, `upload_max_filesize = 32M`, `post_max_size = 32M`,
`max_execution_time = 120`.

**Mise à jour :** suivez le [guide de publication](release-runbook.md) : mode maintenance, sauvegarde, nouveaux
fichiers, `php artisan migrate --force`, `php artisan optimize:clear`, vérification.

---

## Liste de contrôle après installation

- [ ] `ob:version:show` indique la même version pour le code et la base de données.
- [ ] `/health` répond `ok` (ou `degraded` uniquement pour les contrôles facultatifs ClamAV et e-mail), une fois
      le premier signal de vie de la file d'attente passé (voir plus bas).
- [ ] Si vous venez d'eBrigade : `ob:legacy:import` s'est terminé sans ligne perdue ([database-migration.md](database-migration.md#migrer-un-site-ebrigade-vers-openbrigade)).
- [ ] Le premier administrateur peut se connecter : la première migration affiche l'identifiant `superadmin` et
      un mot de passe à usage unique (Docker : `docker compose logs app` ; paquet et manuelle : la sortie de
      `migrate --force`). Changez-le immédiatement, puis l'assistant de configuration s'ouvre.
- [ ] Les e-mails sont configurés (Administration ▸ Notifications, ou les lignes `MAIL_*` du `.env`) :
      Administration ▸ Sécurité ▸ Réseau teste le serveur SMTP, Administration ▸ Monitoring ▸
      Santé affiche « Messagerie (email) ».
- [ ] Le planificateur et le worker de file d'attente tournent : dans les cinq minutes suivant le premier démarrage,
      Administration ▸ Monitoring ▸ Santé affiche « File d'attente » active (le planificateur met en file un
      signal de vie toutes les cinq minutes, le worker l'exécute ; d'ici là, `/health` indique `down`).
- [ ] Une première sauvegarde a été faite et une restauration testée ([backup-and-restore.md](backup-and-restore.md)).
- [ ] La base de données n'est pas joignable depuis l'extérieur ; TLS est imposé.

---

## Voir aussi

- [release-runbook.md](release-runbook.md) : mises à jour, politique de migration, retour arrière
- [environments.md](environments.md) : local / préproduction / production, secrets
- [database-migration.md](database-migration.md) : passer d'eBrigade à OpenBrigade
- [backup-and-restore.md](backup-and-restore.md) : sauvegardes et planificateur
- [../security/ldap.md](../security/ldap.md) : connexion avec LDAP ou Active Directory
