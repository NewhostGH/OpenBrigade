# Vérification de version

Après un déploiement, `ob:release:verify` lance des **vérifications rapides post-déploiement** et
se termine avec un code non nul si la version ne fonctionne pas correctement. C'est le verrou que le pipeline
CD ([release-runbook.md](release-runbook.md) §5) exécute après la construction des assets et les migrations : une
mauvaise version échoue bruyamment au lieu de servir des erreurs en silence.

```bash
php artisan ob:release:verify           # table report, exit 0/1
php artisan ob:release:verify --strict  # degraded checks also fail the gate
php artisan ob:release:verify --json    # machine-readable report
php artisan ob:release:verify --no-webhook
```

Code de sortie `0` = la version est validée, `1` = elle ne l'est pas. Dans un pipeline, conditionnez
l'étape de promotion ou de bascule du trafic à ce code de sortie.

## Ce qui est vérifié

Toute la logique est dans `App\Services\ReleaseVerificationService` ; chaque vérification
indique `ok` / `degraded` / `down` / `skipped`. L'état global est le pire des états
individuels (`skipped` ne l'aggrave jamais), avec le même vocabulaire que
[`/health`](observability.md).

| Vérification     | Échoue (`down`) quand…                                                                      |
| ---------------- | ------------------------------------------------------------------------------------------- |
| `infrastructure` | Un service essentiel sondé par le point d'accès `/health` est indisponible (base de données, cache, stockage, disque, Redis, file d'attente) ; ClamAV ou le courrier indisponibles ne font que la dégrader |
| `migrations`     | Des migrations présentes sur le disque n'ont pas été appliquées : le code et le schéma sont désynchronisés |
| `assets`         | Le manifeste Vite construit est absent : `npm run build` n'a jamais été lancé pour cette version |
| `configuration`  | `APP_KEY` est absente, ou `APP_DEBUG` est activé / `APP_ENV` est erroné en production       |
| `version`        | La version attendue ne correspond pas à la version installée de référence (voir ci-dessous) |
| `routes`         | Une route nommée critique (`login`, `health`, `dashboard`) n'est pas enregistrée            |

`infrastructure` réutilise exactement les sondes de `/health` : le verrou de version
et le panneau d'état en direct ne se contredisent donc jamais.

## Configuration

[`config/release.php`](../../../config/release.php) lit deux variables du `.env` :

| Variable d'env                | Défaut           | Rôle                                                            |
| ----------------------------- | ---------------- | --------------------------------------------------------------- |
| `OB_RELEASE_EXPECTED_VERSION` | *(vide → ignoré)* | Vérifie la version déployée ; réglez-la sur l'étiquette publiée |
| `OB_RELEASE_WEBHOOK_URL`      | *(vide → ignoré)* | Envoie le rapport en POST à cette adresse après chaque exécution (suivi de déploiement ou de disponibilité) |

Les vérifications `degraded` ne comptent comme un échec qu'avec `--strict` ; le webhook expire
après 5 secondes.

### Contrôle de version (référence unique)

La version déployée est la **version installée de référence** : ligne 1 de `configuration`,
exposée par `config('brigade.version')`, posée par les migrations de version.
Réglez `OB_RELEASE_EXPECTED_VERSION` sur l'étiquette publiée ; la vérification échoue
si l'application en cours indique une version différente, ce qui détecte un
déploiement à moitié appliqué (code livré, migrations non exécutées).

## Point d'accroche de supervision

Quand `OB_RELEASE_WEBHOOK_URL` est définie, le rapport est envoyé en POST après chaque exécution
sous la forme `{event: "release.verified", status, version, timestamp, checks}`.
Au mieux : un webhook en échec ou injoignable est consigné mais ne change jamais le code de
sortie.

## Dans un pipeline

```yaml
# after build + migrate, before switching traffic
- run: php artisan ob:release:verify --strict
```

Voir aussi : [Observabilité](observability.md) · [Migration de la base de données](database-migration.md).
