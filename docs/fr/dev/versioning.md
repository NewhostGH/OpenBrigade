# Versions et journal des modifications

**Source unique de vérité sur la numérotation des versions d'OpenBrigade et la publication d'une version.**

OpenBrigade suit le [versionnage sémantique 2.0.0](https://semver.org/spec/v2.0.0.html)
et tient à la racine du dépôt un [`CHANGELOG.md`](../../../CHANGELOG.md) au format
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Docs associées : [database-migration.md](../admin/database-migration.md) (propriété du schéma
et politique de migration), [installation.md](../admin/installation.md)
(déploiement / mise à jour), [CONTRIBUTING.md](../../../.github/CONTRIBUTING.md) (commits).

---

## Les trois versions

Trois valeurs de version coexistent. `App\Services\VersionService` est l'unique endroit qui
les nomme et les compare ; rien d'autre ne doit les recalculer.

| Version | Où elle se trouve | Signification |
| --- | --- | --- |
| **code** | fichier [`VERSION`](../../../VERSION) à la racine → `config('brigade.version')` | La version des sources extraites |
| **installée** | base de données, ligne `version` de `configuration` | La version à laquelle l'instance en cours est migrée |
| **changelog** | titre `## [x.y.z]` le plus haut de `CHANGELOG.md` | La dernière version documentée |

Sur une instance correctement publiée, les trois concordent. **code** est la source de vérité
des sources ; **installée** est la source de vérité d'une instance en cours et remplace
`config('brigade.version')` au démarrage (voir
`GeneralSettingService::appVersion()`, `AppServiceProvider::configureAppIdentity()`).

### Écart

Quand **code ≠ installée**, le code est déployé mais sa migration de version n'a pas encore
été exécutée. `VersionService::hasDrift()` le signale, `php artisan ob:version:show`
avertit ; `php artisan migrate` résout l'écart.

## `ob:version:show`

```bash
php artisan ob:version:show          # human-readable table + drift warning
php artisan ob:version:show --json   # { "code", "installed", "changelog", "drift" }
```

Utilisez-la dans les scripts de déploiement et dans la [vérification de version](../admin/release-verification.md) après déploiement.

## Politique SemVer

Pour une version `MAJEURE.MINEURE.CORRECTIF`, incrémentez :

- **MAJEURE** : changements incompatibles : une route supprimée ou renommée, un changement de
  schéma cassant sans chemin rétrocompatible, une cible de passerelle héritée abandonnée, ou
  tout changement signalé `BREAKING CHANGE:` dans un commit.
- **MINEURE** : fonctionnalités rétrocompatibles : un menu migré, un nouvel écran, un nouvel
  export.
- **CORRECTIF** : uniquement des corrections de bugs rétrocompatibles.

Les préversions utilisent un suffixe (`6.1.0-rc.1`) ; les métadonnées de build utilisent `+`
(`6.1.0+ci.42`). Une préversion est publiée comme une version (voir plus bas), avec son propre
titre dans `CHANGELOG.md` ; sa migration de version inscrit la préversion, et la version finale
renomme le titre et l'inscription
([database-migration.md](../admin/database-migration.md#une-migration-par-version)).
La migration native elle-même est sortie en **6.0.0** (l'eBrigade historique était en 5.5).

## Tenir le changelog

`CHANGELOG.md` contient toujours une section `## [Unreleased]` en tête. **Chaque PR qui change
un comportement visible par l'utilisateur y ajoute une ligne**, dans le groupe Keep a Changelog
approprié (`Added` / `Changed` / `Deprecated` / `Removed` / `Fixed` / `Security`). Les PR
limitées à la documentation ou à une refonte interne peuvent s'en dispenser.

## Publier une version

1. **Choisissez la version** selon la politique SemVer ci-dessus, d'après les entrées de `Unreleased`.
2. **Appliquez-la partout** avec `php artisan ob:version:set <x.y.z> [--date=YYYY-MM-DD]`. La
   commande écrit [`VERSION`](../../../VERSION), fait avancer le changelog (les notes de
   `Unreleased` passent sous `## [x.y.z] - date`, une nouvelle section `## [Unreleased]` vide
   est ajoutée en tête, et les liens de comparaison et de tag en bas suivent), fait pointer le
   démarrage rapide de `README.md` et `README.fr.md` sur les téléchargements de la version, et fait inscrire
   la version par la migration de version. Une préversion et sa version finale partagent une
   seule migration (`6.0.0-rc.1` et `6.0.0` vivent toutes deux dans
   `…_openbrigade_6_0_0.php`) ; une version qui n'en a pas reçoit une nouvelle migration de
   version et un dossier d'étapes vide `database/migrations/<x>.<y>.<z>/`. La lancer deux fois
   ne change rien de plus.
3. **Relisez le résultat** : modifiez les notes de version sous le nouveau titre ;
   `ob:version:show` affiche les trois versions, et le lint de version
   (`tests/Lint/Release/VersionFilesTest.php`) échoue quand VERSION, le changelog et
   l'inscription de la migration ne concordent pas.
4. **La migration de version** se termine par `ReleaseVersion::stamp('<x.y.z>')`, l'unique
   endroit qui écrit `configuration.version`. Règles :
   [database-migration.md](../admin/database-migration.md#une-migration-par-version).
5. **Validez** avec un message `chore(release): x.y.z`, **taguez** `vX.Y.Z` et poussez le tag.
   Le tag est le repère immuable de la version référencé depuis `CHANGELOG.md`. Le pousser
   démarre le pipeline de publication (build, préproduction, production) : voir
   [release-runbook.md](../admin/release-runbook.md) §5.
6. **Publiez la documentation** sur le wiki : `git clone https://github.com/NewhostGH/OpenBrigade.wiki.git`,
   `python3 scripts/wiki.py <copie du wiki>`, puis committez et poussez la copie. Le wiki ne contient que
   des pages générées : `docs/` et `docs/fr/` en sont les sources.

## Voir aussi

- [CHANGELOG.md](../../../CHANGELOG.md) : le changelog tenu à jour
- [database-migration.md](../admin/database-migration.md) : politique de migration
