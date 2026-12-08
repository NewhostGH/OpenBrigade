# Documentation d'OpenBrigade

Chaque sujet ci-dessous relève d'un seul fichier (**source unique de vérité**). Les agents
de code IA commencent par [AGENTS.md](../../AGENTS.md) (racine du dépôt), qui donne les règles
courtes et la liste de contrôle de la maintenance des docs, puis renvoie ici pour le détail.

Chaque page existe aussi en anglais, au même chemin sans `fr/` ([index anglais](../README.md)). Les deux langues sont publiées
ensemble sur le [wiki](https://github.com/NewhostGH/OpenBrigade/wiki/Accueil) par `scripts/wiki.py` :
modifiez les fichiers ici, dans les deux langues, puis publiez (voir [versioning.md](dev/versioning.md)).

## Docs développeur (`dev/`)

| Doc | Contenu |
| --- | --- |
| [conventions.md](dev/conventions.md) | **Comment le code est écrit** : règles de source unique, modèles, Blade, nommage CSS/JS, exports, URL eBrigade, patterns des composants d'interface |
| [architecture.md](dev/architecture.md) | **Où sont les choses** : structure des fichiers du projet, responsabilités des couches |
| [development.md](dev/development.md) | **Comment le lancer** : installation (Docker ou manuelle), base de données, authentification, jeux de données, assets front, outils qualité |
| [versioning.md](dev/versioning.md) | **Comment les versions sont numérotées** : politique SemVer, workflow du `CHANGELOG.md`, `ob:version:show` et publication d'une version taguée |
| [brand-identity.md](dev/brand-identity.md) | **L'apparence et le ton du produit** : ton, textes français et anglais, symboles, couleurs, icônes, images |
| [plugins.md](dev/plugins.md) | **Comment créer une extension** : manifeste, service provider, tests, publication dans un dépôt |

## Docs administrateur (`admin/`)

| Doc | Contenu |
| --- | --- |
| [installation.md](admin/installation.md) | Déploiement d'OpenBrigade (Docker / manuel) |
| [release-runbook.md](admin/release-runbook.md) | Étapes de déploiement, politique de migration de la base, retour arrière, pipeline CD |
| [environments.md](admin/environments.md) | Configuration locale / préproduction / production, gestion des secrets |
| [database-migration.md](admin/database-migration.md) | Propriété du schéma, migrations, validation de la parité avec l'ancien système |
| [backup-and-restore.md](admin/backup-and-restore.md) | Sauvegardes de la base et des fichiers déposés, miroir externe, planificateur, restauration et exercice de restauration |
| [sms.md](admin/sms.md) | Couche SMS indépendante du fournisseur, configuration de SMSGateway.me, ajout d'un fournisseur |
| [notifications.md](admin/notifications.md) | Notifications par e-mail : modèles et balises, destinataires, mise en page, file d'attente des e-mails |
| [document-templates.md](admin/document-templates.md) | Un seul éditeur pour les documents imprimés (modèles par section, PDF), conventions, diplômes |
| [geolocation.md](admin/geolocation.md) | Sources de cartes et cache du proxy de cartes, `ob:maps:prefetch`, géocodage Nominatim, `ob:geo:geocode`, codes postaux |
| [gdpr.md](admin/gdpr.md) | Registre des traitements, export des données, anonymisation, purge de conservation (`ob:gdpr:purge`) |
| [observability.md](admin/observability.md) | Journalisation structurée, suivi des erreurs, point d'accès `/health`, supervision des performances |
| [passwords.md](admin/passwords.md) | Réinitialisation du mot de passe en libre-service et procédures d'administration (Artisan, Tinker) |
| [api.md](admin/api.md) | Webservices d'import/export (`/api/v1`) : jetons, points d'accès, erreurs, inventaire |
| [maintenance.md](admin/maintenance.md) | Mode maintenance, bandeau de connexion, optimisation de la base, télémétrie, commandes Artisan |
| [plugins.md](admin/plugins.md) | Catalogue d'extensions : dépôts, installation, activation/désactivation, désinstallation |
| [release-verification.md](admin/release-verification.md) | Contrôles rapides après déploiement avec `ob:release:verify` |

## Docs sécurité (`security/`)

| Doc | Contenu |
| --- | --- |
| [password-policies.md](security/password-policies.md) | Politiques de mot de passe nommées, affectation par groupe, recommandations NCSC/ANSSI |
| [totp.md](security/totp.md) | Double authentification TOTP : enrôlement, parcours de connexion, codes de secours |
| [ldap.md](security/ldap.md) | Délégation de l'authentification LDAP/AD, configuration, émulation en développement avec Docker |
| [hardening.md](security/hardening.md) | Contrôles en défense en profondeur : en-têtes de sécurité, limitation de débit, sûreté des dépôts de fichiers, CSP |

## Juridique (`legal/`)

| Doc | Contenu |
| --- | --- |
| [license-fr.txt](../legal/license-fr.txt) | Licence GNU GPL v2 (texte français) |
| [ebrigade-5.3.2-readme.txt](../legal/ebrigade-5.3.2-readme.txt) | Crédits et notes de version d'eBrigade (dont OpenBrigade dérive) |
| [logo.md](legal/logo.md) | Licence du logo et du favicon (CC BY-SA 4.0) et œuvres dont ils sont issus |

## Contribuer

Processus de contribution (branches, commits, pull requests) : [.github/CONTRIBUTING.md](../../.github/CONTRIBUTING.md).

> `user/` est réservé à la future documentation destinée aux utilisateurs.
