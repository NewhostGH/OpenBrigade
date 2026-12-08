# Maintenance

Administration ▸ Maintenance (droit 14) regroupe les informations système,
l'état des migrations et les paramètres liés à la maintenance.

## Mode maintenance

Activez **Mode maintenance** (ligne de configuration 37) pour restreindre l'application aux
administrateurs. Tant qu'il est activé :

- les utilisateurs **sans** le droit 14 reçoivent la page 503 standard avec le
  **Texte de maintenance** (ligne 41 ; l'ancien balisage `<br>` est aplati en
  texte brut) et peuvent toujours se déconnecter ;
- les **administrateurs** (droit 14 ou super administrateur) gardent un accès complet : profitez-en
  pour effectuer la maintenance, puis désactivez le mode ;
- les **invités** gardent tout le processus de connexion, avec un avis de maintenance affiché sur la
  page de connexion, de sorte qu'un administrateur peut toujours se connecter.

Remplace `php artisan down` de Laravel : administrable depuis l'interface, résiste aux
déploiements, ne verrouille jamais l'administrateur. Appliqué par
`App\Http\Middleware\MaintenanceMode` (groupe web) ; `/health` et `/up` restent
hors du verrou pour que les sondes de disponibilité continuent à répondre pendant la maintenance.

Depuis un shell (déploiements, voir [release-runbook.md](release-runbook.md)) :
`php artisan ob:maintenance:set on --message="..."` / `php artisan ob:maintenance:set off`
règlent les deux mêmes lignes.

## Bandeau de connexion

Administration ▸ Sécurité ▸ **Bandeau de connexion** (droit 14) annonce
une interruption planifiée, une nouvelle procédure ou un rappel. Remplace l'ancien
`specific_info.php`.

| Paramètre            | Ligne | Effet                                                               |
| -------------------- | ----- | ------------------------------------------------------------------- |
| Afficher le bandeau  | 155   | Sur la page de connexion et le tableau de bord                      |
| Texte                | 156   | Texte brut, retours à la ligne conservés, 2000 caractères           |
| Niveau               | 157   | `info` (bleu) ou `warning` (ambre)                                  |
| Début / fin          | 158, 159 | Dates facultatives, incluses ; vide signifie aucune limite       |
| Lecture obligatoire  | 69 (`info_connexion`) | Après la connexion, les membres arrivent sur `/account/notice` jusqu'à ce qu'ils cliquent sur « J'ai lu ce message » |

L'accusé de lecture est propre à chaque version : `pompier.P_ACCEPT_DATE2` est comparé à la ligne
160 (`login_banner_updated_at`), qui change quand le texte change ou quand
« Demander une nouvelle lecture » est cochée. La fiche du membre affiche la date
sous « Bandeau de connexion lu ». Appliqué par
`App\Http\Middleware\RequireLoginBannerAcknowledgement`, après le verrou de la charte.

## Optimisation de la base de données

L'interrupteur **Optimisation automatique de la base de données** (ligne 14)
commande `ob:db:optimize`, un passage hebdomadaire de `OPTIMIZE TABLE` sur toutes les tables
(le dimanche à 04:30, échecs isolés table par table, résumé dans la piste d'audit).
Le bouton **Optimiser la base de données** le lance immédiatement
(`--force`, sans tenir compte de l'interrupteur). Les tables sont brièvement verrouillées : préférez
les heures creuses.

## Actions

La carte **Actions** propose des opérations en un clic, auditées :

| Bouton                       | Effet                                                         |
| ---------------------------- | ------------------------------------------------------------- |
| Vider les caches             | `cache:clear` + `config:clear` + `route:clear` + `view:clear` |
| Optimiser la base de données | `ob:db:optimize --force` (résumé affiché dans le message flash) |
| Purger les journaux          | `ob:logs:prune` (respecte la durée de conservation configurée) |
| Envoyer maintenant (Télémétrie) | `ob:telemetry:ping`, seulement quand l'option est activée  |

## Télémétrie

L'option **Aider à améliorer OpenBrigade** (ligne 80, onglet Options) active
un ping anonyme hebdomadaire (`ob:telemetry:ping`, le lundi à 03:30) vers
`https://telemetry.openbrigade.fr`.
Les données envoyées se limitent strictement à : un hachage d'instance non réversible
(sha256 de la clé de l'application, tronqué), les versions de l'application, de PHP et de Laravel, l'identifiant du type d'organisation
et le nombre de membres actifs arrondi à la dizaine la plus proche. Aucun nom, e-mail, nom d'hôte ni adresse IP, contrairement à l'ancien
`push_monitoring_info()` qu'elle remplace. Un point d'accès injoignable est ignoré silencieusement.

La carte **Télémétrie** de la page Maintenance affiche l'option, la
destination, le dernier envoi (date et acceptation ou non) et le
JSON exact qui part. « Envoyer maintenant » l'envoie aussitôt (l'ancien
« Envoyer feedback », `push_monitor.php`).

## Commandes Artisan

Toute commande OpenBrigade est de la forme `ob:<area>:<verb>` ; sa classe est `app/Console/Commands/<Area><Verb>.php`.
Lancez `php artisan <command> --help` pour ses options. Celles qui sont planifiées s'exécutent depuis `routes/console.php`.

| Commande                   | Ce qu'elle fait                                                              | Planification         |
| -------------------------- | ---------------------------------------------------------------------------- | --------------------- |
| `ob:backup:run`            | Sauvegarde maintenant (base de données, plus les fichiers si activé)         |                       |
| `ob:backup:run-scheduled`  | Sauvegarde quand l'horaire de sauvegarde automatique est atteint             | chaque minute         |
| `ob:backup:restore-drill`  | Restaure la dernière sauvegarde dans une base temporaire pour prouver qu'elle fonctionne | le lundi à 04:00, si activé |
| `ob:db:optimize`           | Optimise toutes les tables (quand « optimisation automatique » est activée)  | le dimanche à 04:30   |
| `ob:gdpr:purge`            | Anonymise les anciens membres et victimes au-delà de leur durée de conservation | le 1er du mois à 03:20 |
| `ob:geo:geocode`           | Géocode les activités, sections et membres (OpenStreetMap Nominatim)         |                       |
| `ob:legacy:import`         | Migre un site eBrigade 5.5 ([database-migration.md](database-migration.md))  |                       |
| `ob:logs:prune`            | Supprime les entrées de journal au-delà de la durée de conservation         | tous les jours à 03:10 |
| `ob:main-courante:group`   | Regroupe les entrées de la main courante en un journal par section et par jour |                     |
| `ob:maintenance:set`       | Active ou désactive le mode maintenance                                      |                       |
| `ob:maps:prefetch`         | Télécharge dans le cache les tuiles de carte d'une zone                      |                       |
| `ob:positions:purge`       | Supprime les positions partagées de plus de 24 heures, fait expirer les demandes de localisation | toutes les heures |
| `ob:postal-codes:import`   | Importe les codes postaux (GeoNames) pour l'autocomplétion code postal → ville |                     |
| `ob:release:verify`        | Vérifications rapides après déploiement ([release-verification.md](release-verification.md)) |        |
| `ob:reminders:activities`  | Rappels de participation la veille, rappels de statistiques manquantes      | tous les jours à 18:00 |
| `ob:reminders:expiry`      | Prévient les membres des qualifications qui expirent bientôt                 | tous les jours à 07:00 |
| `ob:telemetry:ping`        | Ping de télémétrie anonyme hebdomadaire (option activée)                     | le lundi à 03:30      |
| `ob:urls:lint`             | Vérifie les routes et les liens selon les conventions d'URL (développement)  |                       |
| `ob:user:reset-password`   | Réinitialise le mot de passe d'un utilisateur ([passwords.md](passwords.md)) |                       |
| `ob:version:set`           | Écrit une nouvelle version dans VERSION, CHANGELOG.md et la migration de version ([versioning.md](../dev/versioning.md#publier-une-version)) | |
| `ob:version:show`          | Affiche les versions du code, installée et du changelog                      |                       |
| `ob:views:lint`            | Compile chaque vue Blade et en vérifie la syntaxe (développement)            |                       |

## Appliquer une mise à jour

1. Déployez le nouveau code (voir [release-runbook.md](release-runbook.md)) et activez le **Mode
   maintenance**.
2. Administration ▸ Maintenance affiche la version du code à côté de la version installée et les
   migrations en attente. **Appliquer les migrations** les exécute (`php artisan migrate --force`),
   après une sauvegarde sauf si *Faire une sauvegarde avant* est décochée ; si la sauvegarde échoue, rien
   n'est modifié. Les caches sont vidés ensuite. Droit 14.
3. Désactivez le mode maintenance.
