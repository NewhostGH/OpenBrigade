# Environnements

Les trois environnements dans lesquels une installation d'OpenBrigade s'exécute, en quoi leur configuration
diffère et où se trouvent les secrets. Pour les déployer : [release-runbook.md](release-runbook.md).

## Les trois environnements

| Environnement  | Objectif                                     | Point de départ | `APP_ENV`     | Profil Compose |
| -------------- | -------------------------------------------- | --------------- | ------------- | -------------- |
| **local**      | Développement sur un ordinateur portable     | `.env.example`  | `development` | `dev`          |
| **préproduction** | Recette (UAT) de la prochaine version     | `.env.example`  | `staging`     | `full`         |
| **production** | L'instance en service                        | `.env.example`  | `production`  | `full`         |

`APP_ENV` détermine aussi la construction Docker : `development` installe les paquets Composer
de développement, toute autre valeur construit une image de production.

## Ce qui diffère

La préproduction **reproduit la production** : même image, même profil Compose, mêmes versions de PHP et de
MariaDB, mêmes paramètres, et le même tag déployé avant la production.
Seules les clés ci-dessous changent.

| Clé                                   | local                   | préproduction        | production                                            |
| ------------------------------------- | ----------------------- | -------------------- | ----------------------------------------------------- |
| `APP_DEBUG`                           | `true`                  | `false`              | `false`                                               |
| `APP_URL`                             | `http://localhost:8080` | hôte de préproduction (HTTPS) | hôte public (HTTPS)                          |
| `LOG_LEVEL`                           | `debug`                 | `info`               | `info`                                                |
| `SESSION_SECURE_COOKIE`               | `false`                 | `true`               | `true`                                                |
| `MAIL_HOST` / `MAIL_PORT`             | `mailpit` / `1025`      | un SMTP bac à sable  | Relais SMTP de production                             |
| `OB_BACKUP_OFFSITE_DISK`              | vide                    | vide                 | `s3` ([backup-and-restore.md](backup-and-restore.md)) |
| `OB_RELEASE_EXPECTED_VERSION`         | vide                    | tag en test          | tag en cours de déploiement                           |
| `APP_KEY`, `DB_*`, every `*_PASSWORD` | valeurs de développement | **valeurs propres** | **valeurs propres**                                   |

La passerelle SMS se règle dans l'interface (Administration ▸ Notifications,
[sms.md](sms.md)) : laissez-la sur « log » en local et en préproduction. Le suivi des erreurs signale
`APP_ENV` comme environnement.

La préproduction ne doit jamais envoyer de vrais e-mails ni de vrais SMS : des membres recevraient des messages issus
d'activités de test.

## Variables

Toutes les variables lues par OpenBrigade. `.env.example` les liste avec des commentaires ; une
variable omise prend la valeur par défaut ci-dessous. Les ports, `OB_DB_ROOT_PASSWORD` et
les variables `OB_GLITCHTIP_*` ne sont lus que par `docker-compose.yml`. Tout le reste
(fuseau horaire, expéditeur des e-mails, passerelle SMS, annuaires LDAP, DSN du suivi des erreurs,
rétention des sauvegardes, sources de cartes) se règle dans l'interface, sous Administration.

| Variable                         | Défaut                  | Rôle                                                                                     |
| -------------------------------- | ----------------------- | ---------------------------------------------------------------------------------------- |
| `APP_NAME`                       | `OpenBrigade`           | Nom dans les titres de page, les e-mails et le cookie de session                         |
| `APP_ENV`                        | `production`            | `development`, `staging` ou `production` ; détermine aussi la construction Docker        |
| `APP_KEY`                        | aucun (obligatoire)     | Clé de chiffrement : `php artisan key:generate`                                          |
| `APP_DEBUG`                      | `false`                 | Détails des erreurs dans les pages ; jamais `true` en production                         |
| `APP_URL`                        | `http://localhost`      | Adresse du site, utilisée dans les e-mails et les liens                                  |
| `COMPOSE_PROFILES`               | aucun (obligatoire)     | Services à démarrer : `app`, `minimal`, `full` ou `dev`, plus `ldap` pour un Samba AD de test |
| `OB_APP_PORT`                    | `8080`                  | Port de l'application sur l'hôte                                                         |
| `DB_CONNECTION`                  | `mariadb`               | Pilote de la base de données (les tests utilisent `sqlite`)                              |
| `DB_HOST`                        | `127.0.0.1`             | Hôte de la base de données (`db` dans Docker, défini par compose)                        |
| `DB_PORT`                        | `3306`                  | Port de la base de données                                                               |
| `DB_DATABASE`                    | `openbrigade`           | Nom de la base de données                                                                |
| `DB_USERNAME`                    | `openbrigade`           | Utilisateur de la base de données                                                        |
| `DB_PASSWORD`                    | vide                    | Mot de passe de la base de données                                                       |
| `OB_DB_ROOT_PASSWORD`            | `CHANGE_ME_ROOT`        | Mot de passe root de MariaDB (conteneur db)                                              |
| `OB_DB_PORT_EXTERNAL`            | `3306`                  | Port de MariaDB sur l'hôte                                                               |
| `QUEUE_CONNECTION`               | `sync`                  | `redis` avec le worker de file d'attente, `sync` sans                                    |
| `CACHE_STORE`                    | `file`                  | `file`, `redis` ou `database`                                                            |
| `SESSION_DRIVER`                 | `database`              | Où les sessions sont conservées (les tests utilisent `array`)                            |
| `SESSION_LIFETIME`               | `120`                   | Minutes d'inactivité avant l'expiration d'une session, tant qu'il n'est pas défini dans Administration ▸ Sécurité ▸ Sessions |
| `SESSION_SECURE_COOKIE`          | non défini              | `true` lorsque le site est servi en HTTPS                                                |
| `REDIS_HOST`                     | `127.0.0.1`             | Hôte Redis (`redis` dans Docker)                                                         |
| `REDIS_PASSWORD`                 | aucun                   | Mot de passe Redis                                                                       |
| `REDIS_PORT`                     | `6379`                  | Port Redis                                                                               |
| `MAIL_MAILER`                    | `log`                   | `smtp`, ou `log` pour écrire les e-mails dans le journal                                 |
| `MAIL_HOST`                      | `127.0.0.1`             | Serveur SMTP au premier démarrage (puis Administration ▸ Notifications)                  |
| `MAIL_PORT`                      | `2525`                  | Port SMTP au premier démarrage                                                           |
| `MAIL_USERNAME`                  | aucun                   | Utilisateur SMTP au premier démarrage                                                    |
| `MAIL_PASSWORD`                  | aucun                   | Mot de passe SMTP au premier démarrage                                                   |
| `LOG_LEVEL`                      | `debug`                 | Niveau le plus bas écrit dans les journaux                                               |
| `SECURITY_UPLOAD_SCAN`           | `false`                 | Analyse ClamAV des fichiers téléversés ; `docker-compose.yml` le met à `1`               |
| `PHP_FPM_MAX_CHILDREN`           | `20`                    | Workers PHP-FPM de l'image Docker                                                        |
| `OB_BACKUP_DISK`                 | `local`                 | Disque sur lequel les sauvegardes sont écrites                                           |
| `OB_BACKUP_OFFSITE_DISK`         | vide                    | `s3` pour copier chaque sauvegarde hors site                                             |
| `AWS_ACCESS_KEY_ID`              | aucun                   | Clé d'accès S3                                                                           |
| `AWS_SECRET_ACCESS_KEY`          | aucun                   | Clé secrète S3                                                                           |
| `AWS_DEFAULT_REGION`             | aucun                   | Région S3                                                                                |
| `AWS_BUCKET`                     | aucun                   | Bucket S3                                                                                |
| `AWS_ENDPOINT`                   | aucun                   | Point d'accès compatible S3 (MinIO, Garage, OVH…) ; vide pour Amazon S3                  |
| `OB_RELEASE_EXPECTED_VERSION`    | vide                    | Version attendue par `ob:release:verify` ([release-verification.md](release-verification.md)) |
| `OB_RELEASE_WEBHOOK_URL`         | vide                    | Adresse où `ob:release:verify` envoie son rapport en POST                                |
| `OB_GLITCHTIP_PORT`              | `8000`                  | Port de GlitchTip sur l'hôte                                                             |
| `OB_GLITCHTIP_DOMAIN`            | `http://localhost:8000` | Adresse de GlitchTip                                                                     |
| `OB_GLITCHTIP_SECRET_KEY`        | `CHANGE_ME…`            | Clé secrète de GlitchTip                                                                 |
| `OB_GLITCHTIP_DB_PASSWORD`       | `CHANGE_ME_GT`          | Mot de passe de la base de données de GlitchTip                                          |
| `OB_GLITCHTIP_OPEN_REGISTRATION` | `true`                  | `false` une fois votre compte GlitchTip créé                                             |
| `OB_MAILPIT_PORT`                | `8025`                  | Port de Mailpit sur l'hôte (profil `dev`)                                                |
| `OB_DBGATE_PORT`                 | `8888`                  | Port de DbGate sur l'hôte (profil `dev`)                                                 |
| `OB_SAMBA_ADMIN_PASSWORD`        | une valeur par défaut réservée au développement | Mot de passe administrateur du Samba AD de test (profil `ldap`, jamais en production) |

## Données de préproduction

La recette demande des données réalistes, mais une copie de la production contient des données personnelles (RGPD) :

- Ne restaurez une sauvegarde de production en préproduction que sur un hôte avec un contrôle d'accès
  de niveau production, et seulement le temps de la campagne de test.
- Préférez des données de démonstration (`php artisan migrate --seed`) pour tout ce qui est montré en dehors
  de l'équipe centrale.
- Après avoir restauré une sauvegarde de production, remettez le serveur SMTP et la passerelle SMS
  à leurs valeurs de préproduction dans Administration ▸ Notifications (elles sont stockées
  dans la base de données, donc la restauration a ramené celles de la production), et désactivez les sauvegardes automatiques et le miroir externe
  dans Administration ▸ Maintenance ▸ Sauvegarde pour que la préproduction n'écrase jamais les archives de la production.

## Secrets

- Les secrets vivent **uniquement** dans le `.env` de l'environnement (ou dans l'environnement de l'hôte
  ou de l'orchestrateur), jamais dans git. `.env` est ignoré par git ; `.env.example` ne contient que
  des valeurs fictives (`CHANGE_ME`).
- Sur le serveur : `chmod 600 .env`, appartenant à l'utilisateur de déploiement ; le serveur web
  le lit par le conteneur ou PHP-FPM, pas en HTTP (`public/` est la racine
  du site).
- Chaque environnement a ses **propres** `APP_KEY`, mot de passe de base de données et jetons d'API.
  Copier l'`APP_KEY` de la production en préproduction permet à la préproduction de déchiffrer les sessions
  et les colonnes chiffrées de la production.
- **Ne changez jamais `APP_KEY` sur une instance en service** sans plan : cela invalide les
  sessions et rend illisibles les valeurs chiffrées avec elle.
- Les paramètres stockés dans la base de données (mot de passe SMTP, identifiants SMS, les
  [jetons d'API](api.md), le DSN du suivi des erreurs) font partie de la sauvegarde : traitez
  aussi les archives de sauvegarde comme des secrets.
- Quand une personne ayant accès au serveur part : changez le mot de passe de la base de données, les
  identifiants SMTP et SMS et les jetons d'API.
