# Sauvegarde et restauration (guide d'administration)

Instantanés manuels et planifiés de la **base de données et de l'arborescence des fichiers téléversés**, écrits
sur un disque de stockage avec un **miroir externe** facultatif, avec téléchargement, restauration,
rétention et un **test de restauration** périodique. Interface : **Administration ▸ Maintenance ▸ Sauvegarde**
(`/admin/maintenance?tab=backup`, droit 14). Moteur :
[`App\Services\BackupService`](../../../app/Services/BackupService.php).

---

## Où sont stockées les sauvegardes

Les sauvegardes sont écrites sur un disque du système de fichiers Laravel (`config/backup.php`) :

| Paramètre        | Défini par                                | Défaut                      | Signification                                    |
| ---------------- | ----------------------------------------- | --------------------------- | ------------------------------------------------ |
| `disk`           | `OB_BACKUP_DISK` dans `.env`              | `local`                     | Disque sur lequel les sauvegardes sont écrites   |
| `offsite_disk`   | `OB_BACKUP_OFFSITE_DISK` dans `.env`      | *(aucun)*                   | Second disque sur lequel chaque sauvegarde est copiée (par exemple `s3`) |
| rétention        | Administration ▸ Maintenance ▸ Sauvegarde | `30`                        | Nombre de sauvegardes conservées ; les plus anciennes sont purgées |
| `path`           | `config/backup.php`                       | `backups`                   | Dossier sur ce disque                            |
| `include_files`  | `config/backup.php`                       | `true`                      | Inclure tous les fichiers stockés dans l'archive |
| `drill_database` | `config/backup.php`                       | `openbrigade_restore_drill` | Base temporaire utilisée par le test de restauration hebdomadaire |

Avec les valeurs par défaut, les sauvegardes arrivent dans `storage/app/private/backups/` (via le disque `local`,
dont la racine est `storage/app/private`).

### Format de l'archive

- **`include_files = true`** (par défaut) : un **`.zip`** contenant `database.sql` et
  l'arborescence des fichiers stockés (`config('backup.files_path')`, par défaut `storage/app`)
  sous leurs chemins réels : extraire à la racine du projet restaure donc les deux.
  Sont inclus : `storage/app/private/profile_pictures` (photos de profil),
  `storage/app/photos` (photos d'album), `storage/app/private/documents`
  (bibliothèque de documents), `storage/app/private/attachments` (fichiers joints aux membres, véhicules,
  matériels et activités), `storage/app/private/messages` (pièces jointes du tableau d'affichage),
  `storage/app/private/sections` (ressources des sections, RIB),
  `storage/app/private/charte` (charte), `storage/app/public/theme`
  (thème et logo). Le dossier des sauvegardes lui-même est exclu.
- **`include_files = false`** : un simple dump **`.sql`** (base de données seule, ancien format).

La restauration de la base de données détecte automatiquement `.zip` ou `.sql` ; les fichiers se restaurent en extrayant
l'archive sur la racine du projet (voir Restauration).

---

## Sauvegarde manuelle

**Interface :** Administration ▸ Maintenance ▸ Sauvegarde → **Créer une sauvegarde**. Lance `mysqldump`
(chemin défini par `config('database.mysqldump_path')`, par défaut `mysqldump`), puis
purge jusqu'à la limite de rétention. Les sauvegardes peuvent être **téléchargées** et **supprimées**
depuis la même page.

**Ligne de commande :** `php artisan ob:backup:run` fait la même chose (lancée avant chaque déploiement par le
[guide de publication](release-runbook.md)).

---

## Sauvegardes automatiques (planifiées)

1. **Paramètres** (`ob_backup_settings`, modifiés dans l'interface) : `auto_enabled`, fréquence
   (toutes les heures / quotidienne / hebdomadaire / mensuelle), heure du jour, `start_date`, rétention.
2. **Planificateur** : `routes/console.php` planifie `ob:backup:run-scheduled`
   `->everyMinute()` ; `BackupRunScheduled` vérifie si l'échéance est atteinte.

Le planificateur Laravel doit tourner. Docker fournit un service **`scheduler`**
(dans chaque profil qui exécute l'application, `php artisan schedule:work` ; le conteneur de l'application n'en lance aucun), sans cron
sur l'hôte. Hors Docker, ajoutez une entrée cron :

```cron
* * * * * cd /path/to/openbrigade && php artisan schedule:run >> /dev/null 2>&1
```

Vous pouvez déclencher manuellement la vérification d'échéance à tout moment :

```bash
php artisan ob:backup:run-scheduled
```

### Miroir externe

Définissez `OB_BACKUP_OFFSITE_DISK` sur un disque configuré (typiquement `s3`) et chaque
sauvegarde y est copiée immédiatement (renseignez le bloc `AWS_*` dans `.env`). Un échec
de copie est journalisé comme avertissement et n'invalide jamais la sauvegarde locale.

### Test de restauration

Le planificateur lance `ob:backup:restore-drill`
chaque semaine (le lundi à 04:00) : il restaure la **dernière** sauvegarde dans une base
temporaire (`drill_database`), vérifie qu'elle se charge, puis la supprime (sans jamais toucher à la base
en production). Le résultat est consigné dans le journal d'observabilité. Lancez-le à la demande :

```bash
php artisan ob:backup:restore-drill
```

> **Droits de la base :** le test exige que l'utilisateur de la base de l'application détienne
> `CREATE`/`DROP` sur la base temporaire. Docker les accorde à la première création du volume
> de la base (`docker/db-init/`) ; sur une installation manuelle, accordez-les une fois :
>
> ```sql
> GRANT ALL PRIVILEGES ON `openbrigade_restore_drill`.* TO 'openbrigade'@'%';
> FLUSH PRIVILEGES;
> ```
>
> Sans eux, le test échoue et journalise l'erreur ; les sauvegardes elles-mêmes ne sont pas
> affectées.

---

## Restauration

> **La restauration écrase la base de données actuelle.** Faites d'abord une sauvegarde récente et
> vérifiez le fichier.

**Interface :** Administration ▸ Maintenance ▸ Sauvegarde → choisissez un fichier → **Restaurer** (fenêtre
de confirmation). Restaure la **base de données uniquement** à partir de l'archive (détecte automatiquement `.zip`
ou `.sql` ; pour un `.zip`, extrait et rejoue le `database.sql` intégré). Pour
récupérer les fichiers stockés (photos, documents, RIB…) d'un `.zip`, extrayez-le sur
la racine du projet afin que les chemins `storage/app/…` retrouvent leur place.

Pour restaurer manuellement une sauvegarde téléchargée :

```bash
# DB only (.sql)
mysql -u <user> -p <database> < backup_file.sql

# From a .zip (DB + files)
unzip backup_file.zip database.sql -d /tmp && mysql -u <user> -p <database> < /tmp/database.sql
unzip -o backup_file.zip 'storage/*' -d /path/to/openbrigade   # restores the files in place

# Docker (DB)
docker compose exec -T db mysql -u <user> -p<password> <database> < backup_file.sql
```

Après une restauration manuelle, videz les caches et vérifiez la connexion :

```bash
php artisan optimize:clear
```

---

## Notes d'exploitation

- Conservez des sauvegardes **hors du serveur de l'application** pour la reprise après sinistre :
  définissez `OB_BACKUP_OFFSITE_DISK=s3` pour que chaque sauvegarde soit répliquée automatiquement.
- Le **test de restauration** vérifie une restauration pour vous chaque semaine, mais consultez son journal et
  répétez tout de même périodiquement une reprise complète : une sauvegarde non testée n'est pas une sauvegarde.
- Les sauvegardes contiennent des données personnelles (et, avec les fichiers inclus, des photos de membres et des
  documents) ; protégez-les selon vos obligations de conservation des données.

---

## Voir aussi

- [database-migration.md](database-migration.md) : schéma, migrations, validation de la parité
- [installation.md](installation.md) : déploiement et `.env`
- [../dev/architecture.md](../dev/architecture.md) : organisation de `storage/` et `config/`
