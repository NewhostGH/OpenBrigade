# Base de données et migrations (guide d'administration)

Comment le schéma est construit et mis à niveau, et comment migrer un site eBrigade vers OpenBrigade. Mise
en place pour le développement : [../dev/development.md](../dev/development.md).

---

## Une migration par version

Chaque version a **une** migration, qui porte son nom :
`database/migrations/<date>_openbrigade_<x>_<y>_<z>.php`. Ses étapes sont dans
`database/migrations/<x>.<y>.<z>/` et s'exécutent dans l'ordre des noms de fichiers. Laravel ne voit que
le fichier de la version : `migrate:status` affiche donc une ligne par version.

| Version | Migration                               | Étapes                                |
| ------- | --------------------------------------- | ------------------------------------- |
| 6.0.0   | `2026_11_19_000000_openbrigade_6_0_0`   | `database/migrations/6.0.0/` (83)     |

Règles :

- La migration de version se termine par `ReleaseVersion::stamp('<x.y.z>')`
  ([versioning.md](../dev/versioning.md)).
- Tant qu'une version est en développement, ajoutez un fichier d'étape à son dossier et reconstruisez votre base
  (`php artisan migrate:fresh --seed`) : une base qui a déjà exécuté la migration de la version
  ne voit pas les nouvelles étapes.
- Une fois la version étiquetée, son dossier est figé. Les changements vont dans le dossier de la version suivante.
- Une préversion (`6.0.0-rc.1`) pose son propre numéro de version et laisse le dossier ouvert : la version
  finale peut encore modifier ses étapes et pose le numéro final (`ob:version:set` déplace le
  marquage). Un site qui a exécuté une
  préversion est un site de test, reconstruit (ou réimporté) pour la suivante, jamais mis à niveau.
- Les étapes ne supposent jamais une base vide : elles doivent aussi s'exécuter sur des données eBrigade importées
  (`config('database.legacy_import')` vaut `true` pendant un import, pour les étapes qui n'ont de sens
  que sur une nouvelle installation, comme les catalogues pré-remplis).

### Ce que fait la 6.0.0

Sur une base vide, la première étape construit le schéma eBrigade 5.5 à partir de
`database/migrations/legacy/reference.sql`. Sur une base eBrigade 5.5 importée, elle saute cette
étape et met à niveau les données sur place. Une version d'eBrigade plus ancienne est refusée : mettez-la à niveau en 5.5 avec
eBrigade d'abord.

Les étapes s'exécutent dans le mode SQL d'eBrigade (`NO_ENGINE_SUBSTITUTION`), de sorte que les anciennes lignes se convertissent
telles quelles. Ensuite, la migration de version :

| Changement                      | Effet sur les données eBrigade                                                                               |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Jeu de caractères               | Toutes les tables passent en `utf8mb4`. Le texte est conservé octet pour octet, y compris les lignes intégrées que l'installateur d'eBrigade a stockées en double encodage (« accÃ¨s interdit ») : corrigez-les dans les écrans de référence. |
| Dates à zéro                    | `0000-00-00` devient `NULL` dans les colonnes de date nullables. Les colonnes NOT NULL la conservent.         |
| Groupes et droits               | Le groupe admin devient Admin, les groupes public et externe deviennent Invité. Les droits sont reconstruits dans les tables `ob_*`. |
| Affectations, fonctionnalités, journaux | Copiés vers `ob_personnel_*`, `ob_feature` et `ob_log_entry`.                                         |
| Papiers à en-tête, badges, diplômes | Les papiers à en-tête de section, les fonds de badge et les mises en page de diplôme deviennent des modèles de document (`ob_document_model`). |
| Paramètres                      | Les nouveaux paramètres sont ajoutés. Le nom et l'URL du site prennent `APP_NAME` / `APP_URL`. La durée de conservation du journal d'actions (`days_log`) devient `obs_db_retention_days` ; un journal d'actions désactivé (`log_actions`) ne conserve que les avertissements du canal `activity`. |
| `section_flat`                  | Supprimée (OpenBrigade parcourt l'arbre des sections).                                                         |
| Grades                          | Un site importé garde ses propres grades. Les nouvelles installations reçoivent les échelles de grades.         |

### Nommage des tables

| Type                              | Règle                        | Exemple                                            |
| --------------------------------- | ---------------------------- | -------------------------------------------------- |
| Tables héritées (d'eBrigade 5.5)  | Gardent les noms d'origine d'eBrigade | `pompier`, `configuration`, `personnel_cotisation` |
| Tables natives d'OpenBrigade      | Préfixées par `ob_`          | `ob_backup_settings`, `ob_user_shortcuts`          |

Voir [../dev/conventions.md](../dev/conventions.md) §2.

---

## Exécuter les migrations

```bash
php artisan migrate            # apply pending release migrations
php artisan migrate:status     # one line per release
php artisan migrate:fresh --seed   # DROP everything and rebuild (DESTRUCTIVE, dev only)
```

Docker exécute `migrate` au démarrage du conteneur `app` (`AUTO_RUN_MIGRATIONS=1`). À la main :
`docker compose exec app php artisan migrate`.

> La production ne fait jamais de retour arrière : restaurez plutôt la sauvegarde
> ([backup-and-restore.md](backup-and-restore.md)).

---

## Migrer un site eBrigade vers OpenBrigade

1. Dans eBrigade, passez en **5.5** si nécessaire, puis exportez la base :
   `mysqldump --single-transaction ebrigade > ebrigade.sql`.
2. Copiez le dossier d'eBrigade qui contient `user-data/` et `images/user-specific/` vers le
   serveur OpenBrigade (seuls ces deux dossiers sont lus).
3. Pointez le `.env` d'OpenBrigade vers une base **nouvelle et vide**.
4. Lancez l'import :

   ```bash
   php artisan ob:legacy:import ebrigade.sql --files=/path/to/ebrigade
   ```

   Il charge l'export, copie les fichiers, exécute la migration 6.0.0 et affiche le nombre de lignes de
   chaque table avant et après. Il s'arrête avec une erreur quand une table a perdu des lignes ; supprimez alors
   la base, corrigez la cause et relancez. `--force` saute la confirmation.
5. Définissez un mot de passe pour un administrateur : `php artisan ob:user:reset-password <login>`.
6. Facultatif : regroupez la main courante en journaux par jour (un par section et par jour) :
   `php artisan ob:main-courante:group --dry-run`, puis sans `--dry-run`. `--rollback`
   l'annule.

### Où vont les fichiers

| eBrigade                                         | OpenBrigade (`storage/app/…`)                           |
| ------------------------------------------------ | ------------------------------------------------------- |
| `user-data/files_personnel/<member>/`            | `private/attachments/personnel/<member>/`               |
| `user-data/files/<activity>/`, `files_interventions/<log>/` | `private/attachments/evenement/<activity>/`  |
| `user-data/files_vehicule/`, `files_materiel/`, `files_victime/` | `private/attachments/{vehicule,materiel,victime}/<id>/` |
| `user-data/files_note/<note>/`                   | `private/notes/<note>/`                                 |
| `user-data/files_section/<section>[/<folder>]/`  | `private/documents/<section>[/<folder>]/`               |
| `user-data/files_message/<message>/`             | `private/messages/<message>/`                           |
| `user-data/charte/`                              | `private/charte/`                                       |
| `user-data/diplomes/<code>.jpg`, `diplome.jpg`   | fonds des modèles de diplôme                            |
| `images/user-specific/trombi/`                   | `private/profile_pictures/`                             |
| `images/user-specific/` papier à en-tête, badge, signature | modèles de document des sections, `private/sections/<id>/images/` |
| `images/user-specific/` icônes de grade          | `public/grades/` (chemin de l'icône réécrit)            |
| autres fichiers de `images/user-specific/`       | Bibliothèque de documents de l'organisation, dossier « Import eBrigade » |

Les fichiers qu'une ligne nomme mais que le disque n'a pas sont listés comme « missing on disk ».

---

## Voir aussi

- [backup-and-restore.md](backup-and-restore.md) : sauvegardes et restaurations
- [release-runbook.md](release-runbook.md) : publier une version
- [../dev/versioning.md](../dev/versioning.md) : numéros de version et migration de version
