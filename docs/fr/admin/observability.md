# Observabilité (supervision)

Journalisation structurée, suivi des erreurs, point de contrôle de santé et suivi des
performances, administrables depuis **Administration ▸ Monitoring**
(`/admin/monitoring`, droit `49`), en trois onglets, plus « Connexions » (`?tab=connected-users`, droit `20`, qui est en ligne) :

| Onglet         | Affiche                                                                         |
| -------------- | -------------------------------------------------------------------------------- |
| **Journaux**   | Journal unifié `ob_log_entry`, tous les canaux, filtrable par canal et par niveau, contexte et trace dépliables, `x-ob-table` (colonnes, export, pagination). |
| **Santé**      | Sondes `/health` en direct et aperçu des requêtes lentes sur 24 h.             |
| **Paramètres** | Niveaux par canal, sorties, rétention, DSN Sentry et suivi des erreurs, performances. |

> L'ancien onglet **Activité** et le chemin d'écriture `log_history` sont retirés : l'activité
> métier est désormais le **canal `activity`** de `ob_log_entry` (repris par migration).

---

## Chaîne de journalisation

Elle repose sur la pile Monolog de Laravel. Le canal `stack` par défaut
(`config/logging.php`) alimente deux destinations :

- **Fichier** : un fichier quotidien tournant dans `storage/logs/` (`daily`), ou `single`.
- **Base de données** : le canal personnalisé `database`
  ([`App\Logging\DatabaseLogger`](../../../app/Logging/DatabaseLogger.php)) écrit
  dans la table unifiée **`ob_log_entry`** via
  [`DatabaseLogHandler`](../../../app/Logging/DatabaseLogHandler.php), enrichi par
  [`RequestContextProcessor`](../../../app/Logging/RequestContextProcessor.php)
  avec le pompier à l'origine de l'action et les métadonnées de la requête (IP, méthode, URL, user-agent).

`ob_log_entry` est la source unique des journaux structurés, du contexte d'activité et des
**traces d'erreur** capturées (classe, message, trace complète).

### Canaux et niveaux par canal

La journalisation est organisée en **canaux**, chacun avec son niveau minimal (par exemple
capturer tous les événements `activity` et `auth` tout en gardant `app` à `warning`) :

| Canal         | Niveau par défaut | Source                                                |
| ------------- | ----------------- | ----------------------------------------------------- |
| `activity`    | info              | Activité métier (`Audit::activity`, ex-log_history)   |
| `audit`       | info              | Requêtes HTTP modifiant l'état (`AuditRequests`)      |
| `auth`        | info              | Événements d'authentification et de session           |
| `security`    | info              | Fichiers téléversés refusés, refus d'accès, limitations de débit |
| `app`         | warning           | Journaux généraux de l'application                    |
| `error`       | error             | Exceptions non interceptées                           |
| `performance` | info              | Échantillons de requêtes lentes                       |

Le canal `database` accepte tous les enregistrements ; le seuil par canal est
appliqué dans [`DatabaseLogHandler`](../../../app/Logging/DatabaseLogHandler.php)
à partir des paramètres `obs_level_<canal>`. Le fichier reprend au moins le niveau
le **plus bas** des canaux. La réconciliation se fait **à l'exécution** dans
[`AppServiceProvider::configureObservability()`](../../../app/Providers/AppServiceProvider.php) :
un changement dans l'interface s'applique dès la requête suivante, sans déploiement ni
modification du `.env`. Si les paramètres sont illisibles (première installation, panne de
la base, tests), les valeurs par défaut livrées s'appliquent.

### Paramètres

Ils sont stockés en lignes `NAME`/`VALUE` dans l'ancienne table `configuration`, lus
par [`App\Services\LoggingSettingService`](../../../app/Services/LoggingSettingService.php)
(mis en cache pour la requête, avec repli sur des valeurs par défaut typées).

| Paramètre                 | Défaut    | Effet                                                      |
| ------------------------- | --------- | ---------------------------------------------------------- |
| `obs_level_<canal>`       | voir ci-dessus | Niveau minimal conservé dans `ob_log_entry` pour ce canal. |
| `obs_log_to_db`           | on        | Écrire dans `ob_log_entry`.                                |
| `obs_log_to_file`         | on        | Écrire dans `storage/logs`.                                |
| `obs_file_channel`        | `daily`   | `daily` (rotation) ou `single`.                            |
| `obs_file_retention_days` | 14        | Rétention des fichiers quotidiens.                         |
| `obs_db_retention_days`   | 90        | Purge les lignes de `ob_log_entry` plus anciennes (`0` = conserver sans limite). |
| `obs_sentry_dsn`          | ''        | DSN Sentry/GlitchTip (configuré dans l'interface, pas dans `.env`). |
| `obs_error_tracking`      | off       | Signaler les exceptions non interceptées à Sentry/GlitchTip. |
| `obs_perf_enabled`        | on        | Mesurer la durée des requêtes et le pic de mémoire.        |
| `obs_perf_slow_ms`        | 1000      | Journaliser dans le canal `performance` les requêtes plus lentes que cette valeur. |

### Piste d'activité et d'audit (`App\Support\Audit`)

Les événements d'activité, d'authentification et de sécurité passent par un seul
assistant qui range chaque événement dans un canal, en une ligne n'importe où dans le
code serveur :

```php
Audit::activity('password.changed', ['target' => $id]);  // canal "activity"
Audit::action('event.deleted', ['event_id' => $id]);     // canal "audit"
Audit::auth('login.failed', ['login' => $login], 'warning');
Audit::security('upload.rejected', ['reason' => $msg], 'warning');
```

Ils arrivent dans `ob_log_entry` ; le paramètre `obs_level_<canal>` de leur canal
décide s'ils sont conservés. L'acteur, l'IP et l'URL sont ajoutés automatiquement.
La couverture est large sans retoucher chaque contrôleur :

- Le middleware [`AuditRequests`](../../../app/Http/Middleware/AuditRequests.php)
  journalise **chaque requête modifiant l'état** (POST/PUT/PATCH/DELETE) en un seul
  endroit ; les lectures sont ignorées.
- Les événements d'authentification (`login.success`, `login.failed`, `logout`) sont
  journalisés dans `AuthController`.
- Les fichiers téléversés refusés sont audités au point d'affichage de
  `UploadRejectedException` (`bootstrap/app.php`).
- L'activité métier (`AccountController` etc.) utilise `Audit::activity()` sur le
  **canal `activity`**, en remplacement de l'ancienne insertion dans `log_history`.

### Rétention

`ob:logs:prune` (chaque jour à 03:10, `routes/console.php`) supprime les lignes de
`ob_log_entry` plus anciennes que `obs_db_retention_days` (reprise du `days_log` d'eBrigade à l'import).
Administration ▸ Sécurité ▸ Sessions renvoie ici pour le journal des actions. Pour la lancer à la main :

```bash
php artisan ob:logs:prune
```

---

## Suivi des erreurs : Sentry ou GlitchTip auto-hébergé

Les erreurs sont signalées par le SDK officiel `sentry/sentry-laravel`. Serveur :
**GlitchTip**, compatible avec l'API Sentry et auto-hébergé, livré dans
`docker-compose.yml` (profils `full` et `dev`).

Le signalement est **activé sur double option** : seulement si `obs_error_tracking` est actif
**et** qu'un DSN est renseigné. Le **DSN est un paramètre d'administration** (`obs_sentry_dsn`,
Monitoring ▸ Paramètres), pas du `.env`. Lorsque le suivi est désactivé,
`AppServiceProvider` laisse le DSN vide, de sorte que
[`Integration::handles()`](../../../bootstrap/app.php) ne fait rien, sans risque.

### Démarrer GlitchTip

```bash
# Set OB_GLITCHTIP_SECRET_KEY and OB_GLITCHTIP_DB_PASSWORD in .env first.
# GlitchTip ships with the "full" (and "dev") profile:
docker compose --profile full up -d
```

1. Ouvrez `http://localhost:8000` (ou `OB_GLITCHTIP_PORT`), créez un compte et
   une organisation et un projet.
2. Copiez le **DSN** du projet, **réécrivez l'hôte** pour le réseau Docker
   (voir ci-dessous), collez-le dans **DSN Sentry / GlitchTip** sous Journal
   d'activité → Paramètres, puis activez **Suivi des erreurs**.
3. (Recommandé) Définissez `OB_GLITCHTIP_OPEN_REGISTRATION=false` et redémarrez.

> **Hôte du DSN sur le réseau compose.** Le SDK PHP s'exécute dans le conteneur `app` :
> le `localhost:8000` affiché par GlitchTip est donc faux (dans `app`,
> `localhost` désigne le conteneur de l'application lui-même). Utilisez le nom du service et
> le port interne : `http://<key>@glitchtip-web:8080/1` (et non `localhost:8000` ;
> `glitchtip-web` écoute sur `8080` en interne, `8000:8080` ne vaut que pour l'hôte).
> Vérification : `docker compose exec app sh -lc "wget -qO- http://glitchtip-web:8080/_health/ && echo OK"`.
> C'est le sens inverse de la supervision de disponibilité, qui joint l'application
> *depuis* GlitchTip via `host.docker.internal:8080`.

Les événements portent `APP_ENV` comme environnement et la version installée comme
version. Le serveur GlitchTip lui-même lit les clés `OB_GLITCHTIP_*` du `.env`.

Configuration : [`config/sentry.php`](../../../config/sentry.php). Les erreurs de validation,
les échecs d'authentification et d'autorisation, les exceptions HTTP et les fichiers
téléversés refusés sont ignorés (rien à corriger). Les données personnelles sont désactivées par défaut.

> **DSN résolu dans `register()`, pas dans `boot()`** : le fournisseur Sentry démarre
> avant `AppServiceProvider` et décide immédiatement de capturer ou non les événements
> d'après `config('sentry.dsn')` à cet instant ; le DSN est donc appliqué dans
> `AppServiceProvider::register()` (`configureErrorTracking()`) ; `boot()` arrive
> trop tard et perd silencieusement tous les événements. Vérifiez avec `php artisan sentry:test`.

### Vérifier la chaîne (Diagnostic)

La carte **Diagnostic** de l'onglet **Santé** déclenche volontairement un incident pour
confirmer la chaîne de bout en bout :

- **Déclencher une exception** : exception non interceptée, vraie erreur 500, signalée à
  Sentry/GlitchTip (si activé) et journalisée dans le canal `error`.
- **Journaliser une erreur de test** : écrit une entrée dans le canal `error` (sans erreur 500).
- **Simuler une requête lente** : attend au-delà de `obs_perf_slow_ms` pour enregistrer une
  entrée `performance`.

---

## Contrôle de santé

`GET /health` renvoie un rapport JSON pour les sondes de disponibilité et les répartiteurs
de charge, sans authentification (il n'expose que la disponibilité, jamais de données). Il sonde la base de données,
le cache, l'écriture du stockage, l'espace disque libre, ClamAV (si l'analyse des fichiers téléversés
est activée), Redis, la file d'attente et le transport des e-mails, via
[`App\Services\HealthCheckService`](../../../app/Services/HealthCheckService.php).

La base de données, le cache, le stockage, le disque, Redis et la file d'attente sont **essentiels** : si l'un d'eux est `down`,
le rapport est `down`. ClamAV et le transport des e-mails sont **facultatifs** (`"optional": true` dans leur
entrée, « facultatif » dans Monitoring ▸ Santé) : l'application sert ses pages sans eux, donc
si l'un d'eux est `down`, le rapport est `degraded` au pire.

- **200** : état global `ok` ou `degraded`.
- **503** : une sonde essentielle est `down`.

```json
{
  "status": "ok",
  "version": "OpenBrigade 6.0",
  "checks": {
    "database": { "status": "ok", "latency_ms": 3 },
    "queue":    { "status": "ok", "pending": 0, "failed_24h": 0, "heartbeat_age_s": 42 },
    "mail":     { "status": "ok", "transport": "smtp", "failures_24h": 0 }
  }
}
```

### Sondes Redis, file d'attente et e-mail

- **redis** : ignorée, sauf si Redis porte la file d'attente, le cache ou les sessions. Sinon,
  un `PING` chronométré : > 100 ms → `degraded`, injoignable → `down`.
- **queue** : ignorée avec le pilote `sync`. Indique le nombre de tâches en attente
  (`Queue::size()` sur redis, nombre de lignes de `jobs` avec le pilote database) et
  les `failed_jobs` sur 24 h (> 0 → `degraded`). **L'activité du worker** repose sur un
  signal de vie : le planificateur lance `App\Jobs\QueueHeartbeatJob` toutes les
  5 minutes, et un worker écrit une clé de cache lorsqu'il le prend en charge. Un signal plus ancien que
  15 minutes, ou absent, donne `down` (chaîne planificateur → file d'attente → worker
  rompue). Après une première installation, l'état reste `down` jusqu'au premier signal.
- **mail** : les transports sans envoi réel `log` et `array` sont ignorés. `smtp` subit une vraie
  poignée de main TCP (bannière + `EHLO`, délai de 3 s). Les échecs de livraison de
  `NotificationService` sur 24 h apparaissent comme `failures_24h` (> 0 → `degraded`).

La sonde minimale `/up` de Laravel reste disponible. La version affichée ici (et
utilisée comme version Sentry) est la **version installée, stockée dans la base de données**
(ligne 1 de `configuration`, renseignée par les migrations de version) ; le fichier `VERSION` ne sert
que de repli si la base est injoignable.

### Supervision de disponibilité (GlitchTip)

Les moniteurs de disponibilité intégrés à GlitchTip (conteneur `glitchtip-worker`) peuvent interroger
`/health`. Dans GlitchTip → votre organisation → **Uptime Monitors** → **New
Monitor** :

| Champ           | Valeur                                    |
| --------------- | ----------------------------------------- |
| Monitor type    | `GET`                                     |
| URL             | `http://host.docker.internal:8080/health` |
| Expected status | `200`                                     |
| Interval        | `60` secondes                             |

> Utilisez `host.docker.internal:8080`, **et non** `http://app/health` : GlitchTip
> valide l'URL comme un nom de domaine complet et rejette avec une erreur `422` les hôtes à un seul
> label comme `app`. `host.docker.internal` (Docker Desktop) contient des points et
> atteint l'application par le port publié sur l'hôte.

Les alertes sont envoyées au projet du moniteur ; définissez un vrai `EMAIL_URL` (SMTP) pour les
services `glitchtip-web` et `glitchtip-worker` dans un `docker-compose.override.yml`,
ou utilisez une intégration par webhook, car la valeur par défaut `consolemail://` de compose
écrit seulement dans le journal du worker.

---

## Suivi des performances

[`App\Http\Middleware\TrackPerformance`](../../../app/Http/Middleware/TrackPerformance.php)
(groupe `web`) chronomètre chaque requête et journalise dans le canal `performance`
celles qui dépassent `obs_perf_slow_ms`, avec la durée, le pic de mémoire,
le code de statut et la route. L'onglet **Santé** résume les dernières 24 h (nombre, moyenne,
maximum) et liste les dix requêtes les plus lentes.

Pour le traçage distribué, définissez `traces_sample_rate` dans `config/sentry.php` (par
exemple `0.1`) afin que le SDK signale aussi les transactions de performance à GlitchTip.
