# Guide de publication

Comment livrer une version en préproduction ou en production, la politique de migration de la
base de données, comment revenir en arrière et le pipeline automatisé (§5). La publication elle-même (changement de version, journal des modifications, tag)
est décrite dans [versioning.md](../dev/versioning.md). La mise en place des environnements est décrite dans
[environments.md](environments.md).

## 1. Avant le déploiement

- [ ] Le tag `vX.Y.Z` existe et l'intégration continue est verte dessus (Pint, PHPStan, Pest).
- [ ] La version a d'abord été déployée en **préproduction** et vérifiée
      (mêmes étapes que ci-dessous, même tag).
- [ ] `CHANGELOG.md` a été lu pour repérer les mentions `Removed`, `BREAKING CHANGE` et les nouvelles variables d'environnement ;
      les nouvelles clés sont ajoutées au `.env` cible (comparez avec `.env.example`).
- [ ] Une fenêtre de maintenance est annoncée si la version contient des migrations lentes.

## 2. Déploiement

Lancez les commandes depuis le dossier d'installation. Avec Docker, faites précéder chaque `php artisan`
de `docker compose exec app`.

| #   | Étape                  | Commande                                                                             |
| --- | ---------------------- | ------------------------------------------------------------------------------------ |
| 1   | Isoler l'application   | `php artisan ob:maintenance:set on --message="Mise à jour en cours"`                     |
| 2   | Sauvegarder la base et les fichiers | `php artisan ob:backup:run` (notez le nom du fichier pour un retour arrière)  |
| 3   | Noter le tag actuel    | `git describe --tags > ../previous-release`                                          |
| 4   | Récupérer le code      | `git fetch --tags && git checkout vX.Y.Z`                                            |
| 5   | Installer et compiler  | Docker : `docker compose build && docker compose up -d`                              |
|     |                        | Manuel : `composer install --no-dev --optimize-autoloader && npm ci && npm run build` |
| 6   | Migrer                 | Docker : automatique au démarrage de `app` (`AUTO_RUN_MIGRATIONS=1`)                 |
|     |                        | Manuel : `php artisan migrate --force`                                               |
| 7   | Reconstruire les caches | `php artisan optimize:clear && php artisan optimize`                                |
| 8   | Redémarrer les workers | Docker : fait par l'étape 5. Manuel : `php artisan queue:restart`                    |
| 9   | Vérifier               | `OB_RELEASE_EXPECTED_VERSION=X.Y.Z php artisan ob:release:verify --strict`              |
| 10  | Ouvrir l'application   | `php artisan ob:maintenance:set off`                                                     |

Si l'étape 9 échoue, **ne lancez pas** l'étape 10 : corrigez en avant ou revenez en arrière (§4).
`ob:release:verify` est décrit dans [release-verification.md](release-verification.md).

Après l'ouverture : connectez-vous en administrateur, ouvrez le tableau de bord, une fiche du personnel et
une activité, puis surveillez le suivi des erreurs ([observability.md](observability.md))
pendant 15 minutes.

## 3. Politique de migration de la base de données

- **Une migration par version**, dont les étapes sont dans un dossier portant le nom de la version
  ([database-migration.md](database-migration.md#une-migration-par-version)). La migration et les étapes d'une
  version taguée ne sont jamais modifiées : les corrections vont dans la version suivante.
- **Rétrocompatible autant que possible** (étendre, puis restreindre) : une version
  ajoute des colonnes ou des tables que la version précédente ignore. La suppression ou le renommage d'une
  colonne lue par la version précédente intervient une version plus tard, de sorte que
  l'ancien code puisse encore fonctionner sur le nouveau schéma lors d'un retour arrière.
- **Une migration qui ne peut pas être rétrocompatible** (modification destructive de données,
  colonne supprimée encore lue par la version précédente) est signalée dans
  l'entrée de `CHANGELOG.md` et fait de la version une version MAJEURE selon
  [versioning.md](../dev/versioning.md). Son retour arrière est une restauration (§4, cas B).
- **`down()` est fait au mieux.** La production n'exécute jamais `migrate:rollback` ;
  les retours arrière restaurent la sauvegarde.
- **La migration de la version** inscrit la version installée avec
  `ReleaseVersion::stamp()` ([versioning.md](../dev/versioning.md)).
- **Les longues migrations** (grosses tables) sont d'abord testées sur une copie de préproduction
  des données de production, et leur durée est notée dans la PR.

Propriété du schéma et base héritée : [database-migration.md](database-migration.md).

## 4. Retour arrière

Décidez vite : si la version est défaillante et qu'aucun correctif ne peut être livré dans la
fenêtre de maintenance, revenez en arrière.

**Cas A : les migrations de la version sont rétrocompatibles** (le cas habituel).
Gardez la base de données, remettez l'ancien code :

```bash
php artisan ob:maintenance:set on
git checkout "$(cat ../previous-release)"
# Docker: docker compose build && docker compose up -d
# Manual: composer install --no-dev --optimize-autoloader && npm ci && npm run build
php artisan optimize:clear && php artisan optimize && php artisan queue:restart
php artisan ob:release:verify       # without --strict: pending-migration checks
                                    # may report the newer schema, that is expected
php artisan ob:maintenance:set off
```

**Cas B : une migration a détruit ou remodelé des données** (ou la base est en mauvais
état). Restaurez la sauvegarde de l'étape 2, puis remettez l'ancien code :

1. `php artisan ob:maintenance:set on` (ou arrêtez le conteneur `app`).
2. Restaurez l'archive de l'étape 2 : Administration ▸ Maintenance ▸ Sauvegarde ▸ Restaurer, ou les
   commandes shell de [backup-and-restore.md](backup-and-restore.md#restauration).
   Les modifications faites par les utilisateurs depuis le déploiement sont perdues : indiquez-le dans la note d'incident.
3. Appliquez le cas A à partir de `git checkout`. Le schéma restauré correspond déjà à
   la version précédente, donc son `migrate` de démarrage n'a rien à exécuter.
4. `php artisan ob:release:verify --strict`, puis `ob:maintenance:set off`.

Après tout retour arrière : ouvrez un ticket avec la cause, et gardez le tag défaillant hors
de la production jusqu'à la publication d'un correctif.

## 5. Déploiements automatisés (CD)

`.github/workflows/release.yml` construit chaque mode d'installation d'une version
([installation.md](installation.md)) et exécute le §2 pour les **installations manuelles (hors Docker)**.
Les installations Docker et par paquet suivent le §2 à la main.

| Déclencheur                      | Action                                                                                                                                                                                       |
| -------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pousser un tag `vX.Y.Z`          | CI → construction de l'archive, du `.deb` et du `.rpm` → publication de l'image `ghcr.io/<owner>/openbrigade:X.Y.Z` → déploiement en **préproduction** → déploiement en **production** → version GitHub avec l'archive, les paquets, `compose.yml` et `env.example` |
| Actions ▸ Release ▸ Run workflow | CI → construction de l'archive à partir d'une référence → déploiement dans l'environnement choisi                                                                                            |

Un tag avec suffixe (`v6.0.0-rc.1`) crée une préversion : l'image ne reçoit pas de tag `latest`.

La construction échoue si le tag ne correspond pas à `VERSION`. Chaque déploiement copie
l'archive et `scripts/deploy.sh` sur le serveur et l'exécute :

1. Extraction dans `releases/<name>`, liens vers `shared/.env` et `shared/storage`.
2. `ob:backup:run`, `migrate --force`, `storage:link`, `optimize` : la version
   précédente continue de servir pendant ce temps (les migrations sont rétrocompatibles, §3).
3. Bascule atomique du lien symbolique `current`, exécution de `DEPLOY_RELOAD_CMD`, `queue:restart`.
4. `ob:release:verify --strict` (avec la version du tag). En cas d'échec, `current`
   revient à la version précédente et la tâche échoue : c'est le cas A du
   §4, fait automatiquement. Le cas B reste manuel.
5. Conservation des 5 dernières versions.

Aucune fenêtre de maintenance n'est nécessaire pour les versions rétrocompatibles. Pour une
version dont l'entrée de `CHANGELOG.md` dit le contraire, lancez `ob:maintenance:set on`
avant et `off` après.

### Configuration unique du serveur

- Racine web `<DEPLOY_PATH>/current/public` ; Nginx utilise `$realpath_root`
  ([installation.md](installation.md)) pour que PHP-FPM suive la bascule du lien symbolique.
- `<DEPLOY_PATH>/shared/.env` renseigné ([environments.md](environments.md)).
  Déplacez le `storage/` d'une installation existante vers `shared/storage`.
- Un utilisateur de déploiement qui possède `DEPLOY_PATH`, peut exécuter `php` et peut lancer la commande
  de rechargement (par exemple une ligne sudoers pour `systemctl reload php8.4-fpm`).
- Les entrées cron ou supervisor pointent vers `current/` (planificateur, worker de file d'attente).

### Configuration GitHub

Créez les environnements `staging` et `production` (Settings ▸ Environments).
Donnez à `production` des **relecteurs requis** : un tag attend alors une approbation une fois
la préproduction réussie. Pour chaque environnement :

| Nom                  | Type   | Valeur                                                  |
| -------------------- | ------ | ------------------------------------------------------- |
| `DEPLOY_HOST`        | var    | Nom d'hôte du serveur. Vide = cet environnement est ignoré. |
| `DEPLOY_USER`        | var    | Utilisateur SSH                                         |
| `DEPLOY_PATH`        | var    | Racine d'installation (contient `releases/`, `shared/`, `current`) |
| `DEPLOY_RELOAD_CMD`  | var    | Facultatif, par exemple `sudo systemctl reload php8.4-fpm` |
| `DEPLOY_SSH_KEY`     | secret | Clé privée d'une paire de clés réservée au déploiement  |
| `DEPLOY_KNOWN_HOSTS` | secret | Sortie de `ssh-keyscan <host>`, vérifiée avant d'accorder sa confiance |
