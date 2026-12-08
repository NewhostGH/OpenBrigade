# Architecture et structure du projet

**Source unique de vérité sur l'emplacement des choses.** Application Laravel 13 standard sur le
schéma d'eBrigade 5.5 (les tables d'eBrigade gardent leur nom, les tables natives sont `ob_*`).

Documents associés : [conventions.md](conventions.md) (comment écrire le code),
[development.md](development.md) (comment lancer l'application).

---

## Organisation de premier niveau

```files
app/            Code de l'application (HTTP, modèles, services, console)
bootstrap/      Amorçage du framework (app.php, cache)
config/         Configuration (voir plus bas)
database/       Migrations de version, seeders, factories, schéma eBrigade 5.5
docs/           Documentation (dev/, admin/, user/)
public/         Racine web ; sortie du build Vite dans public/build/
resources/      Vues Blade, sources CSS et JS (assemblées par Vite)
routes/         web.php, api.php, console.php, redirects.php
storage/        Journaux, cache, sessions, fichiers téléversés, sauvegardes de la base
tests/          Tests Pest (Feature/, Unit/)
.github/        CI, modèles de tickets et de pull requests, CONTRIBUTING
```

## `app/`

```files
app/
├── Console/Commands/      Commandes Artisan (par exemple BackupRunScheduled)
├── Exceptions/            Exceptions personnalisées / gestionnaire
├── Http/
│   ├── Controllers/       Gestionnaires de requêtes, un par domaine (PersonnelController, …)
│   ├── Middleware/        par exemple le middleware de droits
│   └── Requests/          Validation par Form Request (par exemple Auth/LoginRequest)
├── Models/
│   ├── Concerns/          Traits partagés (HasAvatar) pour les modèles sur la même table
│   └── Pivots/            Modèles de pivot personnalisés (EvenementParticipation)
├── Providers/             Fournisseurs de services
└── Services/              Couche de logique métier (voir plus bas)
```

### Responsabilités des couches

- **Contrôleurs** : fins : ils valident, délèguent à un service ou à un modèle, renvoient une vue ou
  une redirection. Pas de SQL brut, pas de logique métier (voir [conventions.md](conventions.md) §3).
- **Services** (`app/Services/`) : logique métier réutilisable ; ils implémentent
  `ServiceInterface` quand c'est approprié.
- **Modèles** : Eloquent ; les valeurs dérivées y vivent sous forme d'accesseurs. Deux modèles peuvent correspondre à
  la même table héritée : le comportement partagé va dans un trait de `Concerns/`.

  | Service | Responsabilité |
  | ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------ |
  | `Auth/AuthService` | Connexion sur `pompier`, mise à niveau des anciens hachages |
  | `Auth/LdapAuthService` | Délégation de l'authentification à LDAP (voir [../security/ldap.md](../security/ldap.md)) |
  | `OrganizationService` | Modèle de lecture de l'organigramme : sections actives sous forme d'arbre avec chef, nombre de membres et liste des membres (`orgTree`) |
  | `NavigationService` | Affiche `config/navigation.php` : filtrage par droit et par fonctionnalité, entrée active selon le nom de la route, estompage des rôles |
  | `FeatureService` | Lit et bascule les indicateurs des modules fonctionnels (`ob_feature`), synchronisés avec l'ancienne `configuration` |
  | `DashboardService` | Agrège les données des widgets du tableau de bord |
  | `BrigadeService` | Identité de la brigade / paramètres globaux |
  | `PermissionResolver` | Résolution des droits par section, avec plafonds (voir CONVENTIONS §9) |
  | `SectionScopeService` | Autorité d'isolation des données pour `multi_site` : ensemble de sections visibles par requête (voir CONVENTIONS §10) |
  | `PasswordPolicyService` | Politique de mot de passe par groupe (longueur, expiration, tentatives, liste d'interdits) : voir [../security/password-policies.md](../security/password-policies.md) |
  | `DocumentService` | Bibliothèque de documents : dossiers et fichiers d'une section (utilise `DocumentAclService`) |
  | `DocumentAclService` | Résolution de l'ACL de documents par dossier (ensembles de principaux + chaîne d'ancêtres) |
  | `NotificationService` | Transport e-mail/SMS et interrupteur `mail_allowed` ; e-mail en texte brut pour les messages de compte (réinitialisation du mot de passe) |
  | `NotificationEngine` | Notifications HTML (`raise(event, NotificationContext)`) : destinataires, modèles avec `##tags##`, mise en page, `ob_mail_queue` + tâche `SendQueuedMail` |
  | `DutyRosterService` | Tableau de garde : activités GAR mensuelles par type de garde, créneaux, compétences requises, rotation, publier/masquer/supprimer |
  | `DutyBoardService` | Tableaux magnétiques de garde : tableau d'équipage du jour (sièges, personnes présentes, bandeau d'astreinte), tableau blanc de la semaine (jours × créneaux), tableau blanc du mois (grille calendrier) ; déplacements dans `DutyBoardController` |
  | `MainCouranteService` | La main courante comme journal du jour : une activité MC par section et par jour, ouverte par sa première entrée, supprimée avec la dernière ; entrées liées à une activité (`ob_log_link`) ; `ob:main-courante:group` regroupe les anciennes entrées (réversible) |
  | `DutyAutoFillService` | « Remplir » un tableau de garde : créneaux de compétences, disponibilité par demi-journée, notation select_pid héritée |
  | `ActivityStatisticsService` | Statistiques d'activité : champs par type d'activité (`type_bilan`, numérotés, le dernier supprimable), valeurs par activité principale (`bilan_evenement`), droits (15, chef, participants AH) |
  | `EventConsumableService` | Consommables utilisés sur une activité (`evenement_consommable`) : depuis un stock (décrémenté, plafonné, restitué au retrait) ou par type seul, lignes de renfort comprises |
  | `PersonalDataService` | RGPD : export des données d'un membre (JSON), anonymisation des anciens membres, purge de conservation des membres et des identités de victimes (`ob:gdpr:purge`, config 174-175), voir [../admin/gdpr.md](../admin/gdpr.md) |
  | `VictimService` | Victimes (`victime`, numérotées par activité, initiales sauf `store_confidential_data`), interventions (`evenement_log` I + `intervention_equipe`), centres d'accueil (`centre_accueil_victime`), bilan PSE/PSSP issu de `bilan_victime_*`, statistiques relevées depuis `type_bilan.VICTIME_DETAIL` (jamais abaissées) |
  | `SelfRegistrationService` | Un membre s'inscrit lui-même à une activité ou se désinscrit (droit 39) : le type accepte du personnel, ni clôturée, ni annulée, ni passée, famille de section ou ouverte à tous, pas déjà inscrit sur la famille d'activité, règle de la photo |
  | `EventDeletionService` | Supprimer une activité retire chaque ligne indexée par son numéro (fiches de formation et notes de frais détachées) ; `nextCode()` saute les numéros encore utilisés par des lignes orphelines |
  | `SitacService` | Tableau SITAC d'une activité (positions en direct dans `geolocalisation` : équipes Q + statut `evenement_equipe.IS_ID`, interventions I, centres de victimes C ; E = position de l'activité, zoom seulement ; anciens drapeaux F / traces 1-4 non affichés), vue 76, modification 15/chefs, types marqués `TE_MAP` ; `logged()` fige la SITAC à chaque entrée de la main courante |
  | `SitacDrawingService` | Dessin SITAC (`ob_sitac_feature` : point, ligne, surface, texte ; `symbol` = code de la charte graphique, clés de style color / width / rotation / size / planned / level / code / position / time ; GeoJSON en [lng, lat], suppression logique pour l'annulation) et situations figées (`ob_sitac_snapshot`, GeoJSON FeatureCollection avec les positions en direct) |
  | `SitacPrintService` | Impression SITAC A3 : l'image de la carte capturée par la page (`js/ob-sitac-print.js` : canevas de fond + marqueurs, nord en haut) mise en page par `PdfService::compose()` avec cartouche, flèche du nord, échelle graphique et légende |
  | `DpsSizingService` | Dimensionnement DPS (grille RNMSC-DPS, portage de CalcRIS) : RIS, type de DPS, secouristes, secteurs/postes/équipes/binômes, enregistré dans `evenement_facturation` (dim*) et `evenement.E_NB_DPS` ; types marqués `TE_DPS` |
  | `ChatService` | Communication ▸ Chat (`chat`, droit 51) : salon général, salons de section (membres uniquement) et salons directs (`C_ROOM` = `all`, `s<id>`, `d<low>-<high>`), interrogation périodique, 200 derniers messages conservés par salon, présence dans le cache, compteur de non-lus par salon (`ob_chat_room_read`), e-mail `chat.message` (62, salon général uniquement), suppression avec 14 |
  | `AttachmentService` | Fichiers joints aux membres (2), véhicules (17), matériel (70), activités (15/47/chef) : lignes `document`, niveaux de sécurité (`document_security`), `storage/app/private/attachments/{kind}/{id}`, `user-data/files_*` d'eBrigade lu en repli |
  | `MessageBoardService` | Tableau d'affichage (`message`) : actualités (16) et consignes (8) par section, durée, type, pièce jointe (`storage/app/messages/{id}`), texte HTML via `EmailHtmlSanitizer`, e-mail `information.publiee` |
  | `DutyStaffingService` | Grille « Composer la garde » d'une activité GAR : membres de l'arbre organisateur avec disponibilité et absences par créneau, synchronisation des inscriptions (droit 6 ou chef) |
  | `QualificationService` | Qui peut modifier une compétence (`poste.F_ID` dans la section du membre, ou soi-même quand `PS_USER_MODIFIABLE`) et saisie en masse d'une compétence pour plusieurs membres |
  | `VehicleSeatService` | Sièges d'équipage par créneau (`evenement_piquets_feu`) : rôles par type de véhicule, un siège par personne, placement automatique |
  | `EventBillingService` | Facturation d'une activité (`evenement_facturation*`) : devis, facture, relance, paiement, lignes avec TVA facultative, numérotation, étape |
  | `BillingReportService` | Statistiques ▸ Bilan financier ▸ Facturation (onglet, `/statistics/financial-report?tab=billing`) : les anciens rapports de facturation d'export-sql.php (colonnes typées, totaux monétaires) |
  | `AttestationService` | Attestations de formation et fiscales, reçu d'adhésion et facture de cotisation sous forme de textes de page, dessinés par `pdf()` à partir de `resources/views/pdf/attestation.blade.php` (en-tête, signature de la section) |
  | `MemberLetterService` | Courrier à un nouveau membre à partir de son modèle (éditeur unifié), PDF serveur |
  | `EventDocumentService` | Documents imprimés depuis une activité (feuille de présence, convocations…) : une méthode par type dans `KINDS`, pages pour `AttestationService::pdf()` |
  | `VehicleKeyService` | Tableau de clés de Véhicules : véhicules sortis sur une activité en cours ou pris à la main (`ob_vehicle_checkout`), prendre / raccrocher |
  | `BulletinService` | Bulletin de renseignement : synthèse opérationnelle d'une période sous forme de tableaux, rendue par `PdfService` |
  | `ExpenseNoteService` | Notes de frais (`note_de_frais*`) : lignes, numérotation, circuit CRE→ATTV→VAL/VAL1→VAL2→REMB, rejet, justificatifs, notifications du moteur, filtres de rapport et colonnes d'export, PDF (`resources/views/pdf/expense.blade.php`) |
  | `PostalCodeService` | Codes postaux (`ob_postal_code`) : import GeoNames par pays, suggestions pour les champs d'adresse |
  | `GeocodingService` | Géocodage Nominatim des activités, sections et membres (`geolocalisation`), tâche en file `GeocodeAddress`, 1 requête/s, `ob:geo:geocode` |
  | `EquipmentService` | Ajout / modification / suppression de matériel : lots et leur contenu, affectation à un véhicule, horodatage de position, droits (70, 24, 19) |
  | `ReplacementService` | Remplacements : demander / accepter / refuser / approuver / rejeter, candidats, échange à l'approbation (participation, sièges d'équipage), notification |
  | `OnCallService` | Ajout / modification / suppression des périodes d'astreinte (`astreinte`), rôle issu des rôles de section (`ob_group`), droit 26 |
  | `CompanyService` | Ajout / modification / suppression des clients et responsables (`company_role`), droits 29 / 45 / 19+37, Particulier (C_ID 0) protégé |
  | `ConsumableService` | Ajout / modification / suppression des stocks de consommables (71), date de péremption pour les types concernés, mouvements d'activité conservés |
  | `ReportBuilderService` | Statistiques ▸ Rapports : constructeur de requêtes en français courant : valide et exécute les définitions version 2 (champs avec calcul, filtres ET/OU, nombre quelconque de regroupements, plusieurs clés de tri, limite, panneau) sur `App\Support\Reports\ReportCatalogue` (sujets : requête de base, expressions de colonnes en liste blanche, filtres prédéfinis, colonnes de section et de date) et `ReportVocabulary` (calculs et opérateurs par type). Aucun texte utilisateur n'atteint le SQL : les valeurs sont liées, `sql()` ne produit qu'une copie en lecture seule pour l'affichage. Rapports enregistrés `ob_report`. Nouvelle donnée de rapport : ajoutez-y un sujet ou une colonne, libellés dans `lang/fr/reports.php` (`col.*`, `agg.*`, `op.*`). Interface : `js/ob-report-builder.js` dessine les lignes à partir d'un plan (aucun français dans le script) |
  | `DiplomaService` | Diplômes : mise en page par compétence et niveau (`diplome_param`), image de fond, modes d'impression, PDF serveur via `DocumentModelService` |
  | `TrainingResultService` | Résultats de formation : stagiaires, réussi / numéro de diplôme / validité, `personnel_formation` + `qualification`, prolongation de la hiérarchie, notifications |
  | `ConventionService` | Conventions d'activité : modèle par type, ##tags## de l'activité, copie modifiable (`ob_event_convention`), PDF serveur sur le modèle de convention de la section (`DocumentModelService`) |
  | `MessageComposerService` | Communication ▸ Écrire un message et Alerte : destinataires dans les sections visibles (filtres d'alerte : arbre des sections, compétence, disponibilité), e-mail via `NotificationEngine::compose`, SMS + `smslog` |
  | `EventNotificationService` | Quand les notifications d'activité sont émises (ancien `evenement_notify.php`) et leur contexte ; le contenu et les destinataires viennent du moteur |
  | `NotificationSubscriptionService` | Refus des membres par type de notification (`notification_block`) : les émetteurs appellent `wants(P_ID, F_ID)` avant d'envoyer un e-mail |
  | `SectionRoleService` | Responsables de section : titulaires des rôles de l'organigramme (`ob_user_assignment`) par section, candidats, attribuer/révoquer |
  | `PreferenceService` | Préférences des membres (`personnel_preferences`, `P_FAVORITE_SECTION`) : ordre des sections, tableau de bord (défini depuis Personnaliser), section favorite, thème (17) et rail de la barre latérale (18) enregistrés par `UiPreferenceController` (`POST /preferences/ui`) |
  | `StatisticsDashboardService` | Chiffres « au dos d'une nappe » d'une section et d'une année (page de statistiques et widget d'accueil `napkin`) ; les meilleurs participants suivent le choix « nombre d'éléments » du tableau de bord |
  | `AnnualReportService` | Bilan annuel : les trois feuilles d'un ensemble de sections et d'une année sous forme de blocs (`heading`, `kpis`, `chart`, `table`) ; libellés dans `lang/fr/bilan.php` |
  | `AnnualReportPdfService` | Les mêmes blocs en vrai PDF via `PdfService::html()` (route `statistics.annual-report.pdf`) |
  | `StatisticsHealthService` | Indicateurs « nappe » du tableau de bord d'une section (équipe, participation, taux de remplissage, compétences, parc, stock, cotisations, ce qui attend une décision) |
  | `PdfService` | Moteur PDF serveur (tc-lib-pdf) : HTML ou tableau réglé → octets PDF, `compose()` pour le dessin libre (tout format, par exemple A3), réponse de téléchargement ; `TableExportService::toPdf()` pour les listes |
  | `PlanningSheetPdfService` | Disponibilités (semaine) et Repos (mois) sous forme de tableaux PDF réglés avec codes de période |
  | `PrintPdfService` | Documents imprimables en PDF : Horaires de la semaine, calendrier, rapport mensuel d'astreinte, rapport d'activité |
  | `TableExportService` | Export universel XLSX / CSV / PDF |
  | `ICalExportService` | Export iCal |
  | `PersonnelExportService` | vCard, le livret PDF (`resources/views/pdf/logbook.blade.php` sur l'en-tête de la section) ; fiches de cartes de membre pour le PDF de cartes serveur (`DocumentModelService::renderCards`) |

## `config/`

| Fichier | Rôle |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `app.php` | Identité de l'application (nom, env, debug, URL) |
| `auth.php` | Gardes et fournisseurs d'authentification : fournisseur `users` → `App\Models\User` (table `pompier`) |
| `fortify.php` | Configuration de Laravel Fortify : active la double authentification TOTP (voir [../security/totp.md](../security/totp.md)) |
| `ldap.php` | Connexions LDAP + paramètres d'authentification (voir [../security/ldap.md](../security/ldap.md)) |
| `habilitations.php` | Liste des fonctionnalités obsolètes pour les matrices de droits (SSOT pour celles-ci) |
| `documents.php` | Bibliothèque de documents : sous-chemin de stockage, extensions prises en charge, taille maximale, identifiants de fonctionnalité |
| `brigade.php` | Paramètres propres à la brigade (version, fonctionnalités) |
| `personnel.php` | Tables de correspondance du personnel (statuts, badges, civilités) : SSOT pour celles-ci |
| `navigation.php` | Définition du menu de premier niveau (affiché par `NavigationService`) |
| `backup.php` | Destination, planification et conservation des sauvegardes |
| `database.php` | Connexions à la base de données |
| `cache.php` / `queue.php` / `session.php` / `logging.php` | Sous-systèmes du framework |

> Les nouvelles tables de correspondance et les URL externes appartiennent à `config/` (SSOT, règle 1) : jamais en ligne.

## `database/`

```files
database/
├── migrations/
│   ├── <date>_openbrigade_<x>_<y>_<z>.php   Une migration de version par version
│   ├── <x>.<y>.<z>/                         Ses étapes, exécutées dans l'ordre des noms de fichier
│   └── legacy/reference.sql                 Schéma eBrigade 5.5 (première étape de la 6.0.0)
├── seeders/                                 CoreSeeder, données de démonstration, personas
└── factories/                               Factories de modèles
```

- Les tables natives portent le préfixe `ob_` (règle 2) ; les tables d'eBrigade gardent leur nom.
- Migrations de version, étapes et import eBrigade :
  [../admin/database-migration.md](../admin/database-migration.md).

## `routes/`

| Fichier | Réponses |
| ----------------------- | ------------------------------------------------------------------ |
| `web.php` | Routes HTML |
| `api.php` | Routes de l'API JSON |
| `console.php` | La planification des commandes Artisan |
| `redirects.php` | Les redirections de l'application (pages à onglets nues, accueil), lues par `TabbedPages` |

## `resources/`

```files
resources/
├── views/
│   ├── layout/          enveloppes app, navbar, sidebar
│   ├── components/      ob-breadcrumb, ob-toolbar, ob-commandbar, ob-table
│   ├── <module>/        Un dossier anglais par domaine (personnel, event, vehicle, … ; voir CONVENTIONS §11)
│   └── admin/           Paramètres, paramétrage, habilitations, sauvegarde, maintenance
├── css/                 point d'import app.css + ob-*.css par module (Vite)
└── js/                  point d'entrée global app.js + ob-*.js par page (Vite)
```

La structure des ressources et la chaîne de build sont documentées dans
[development.md](development.md) §5.

## `storage/`

- `logs/` : journaux de l'application
- `framework/` : cache, sessions, vues compilées
- `app/private/backups/` : sauvegardes (export de la base et fichiers stockés) sur le disque `local` par défaut
- `app/private/documents/{S_ID}/{DF_ID}/` : fichiers de la bibliothèque de documents (accès protégé via `DocumentController`)
- `app/private/profile_pictures/` : photos d'identité du personnel (accès protégé via `PersonnelController::photo()`)
- `app/private/document-models/{id}/` : fond (image ou PDF) d'un modèle de document ; les anciens en-têtes `sections/{S_ID}/pdf/` y ont été copiés
- `app/private/sections/{S_ID}/images/` : images d'insigne des sections (accès protégé via `OrganizationController`)
- `app/photos/{S_ID}/{album_id}/` : images des albums photo (accès protégé via `PhotoController::photoServe()`)

### Politique de stockage public et privé

**`public/`** ne contient que des fichiers sans attente de confidentialité (ressources de l'interface,
avatars par défaut, PDF fournis avec l'application) :

| Chemin | Contenu |
| ---------------- | ---------------------------------------------------------------------- |
| `public/build/` | Bundles JS/CSS compilés par Vite |
| `public/images/` | Images de l'interface (`boy.png`, `girl.png`, `autre.png`, icônes de grade, thème) |
| `public/pdf/` | Modèles PDF fournis avec l'application (`pdf_page.pdf`) |

**Tout ce que les utilisateurs téléversent va dans `storage/app/private/…`** et n'est servi que
par une action de contrôleur authentifiée. Deviner une URL ne doit donner accès à
aucune donnée d'utilisateur. Les fichiers d'un site eBrigade y arrivent par `ob:legacy:import --files`.

---

## Indicateurs de fonctionnalité et contrôle d'accès

Les capacités facultatives (Véhicules, Matériel, Cotisations, Cartographie, Animaux, …)
s'activent et se désactivent en un seul endroit : le registre natif `ob_feature`, qui unifie
les deux ensembles hérités de `configuration` (TAB 1 « Fonctionnalités », TAB 6 « Modules »).

- **`ob_feature`** (une ligne par capacité) : `key` (reprend `configuration.NAME`),
  `name`, `category` (`fonctionnalite` | `module`), `status` (`native` | `wip`),
  `enabled`, `legacy_config_id`. Les bascules sont réécrites dans la ligne héritée pour que
  le code non migré continue de fonctionner.
- **`FeatureService`** : `isEnabled(key)` / `all()` /
  `setEnabled()` avec cache par requête. Le seul point de lecture et d'écriture ; n'interrogez jamais `ob_feature` directement.
- **Ce que possède une fonctionnalité** : `config/features.php` : motifs de noms de route, et marqueurs CSS pour
  les parties de pages partagées (champs de formulaire). `GateFeatureRoutes` répond **404** sur ces routes
  quand la fonctionnalité est désactivée ; le menu masque les entrées dont il détient la route. Les onglets et les dialogues
  portent eux-mêmes `feature:<key>` (`routes/redirects.php`, modales de formulaire).
- **Détection de fuites** : sur les requêtes envoyées avec `X-OB-Feature-Check: 1`, `DetectFeatureLeaks` fait échouer une
  page qui renvoie vers la route ou l'onglet d'une fonctionnalité désactivée ou qui contient l'un de ses marqueurs ; le
  parcours e2e « fonctionnalités désactivées » (`features-off.spec.ts`) explore chaque page avec toutes les fonctionnalités désactivées.
- **Interface d'administration** : Administration ▸ **Fonctionnalités** (`/admin/features`)
  liste chaque capacité avec une bascule ; `status = wip` affiche un marqueur **WIP**
  mais reste activable.

Un nouvel écran d'une fonctionnalité : ajoutez ses noms de route à la fonctionnalité dans `config/features.php`.

---

## Voir aussi

- [conventions.md](conventions.md) : règles de code contraignantes et modèles d'interface
- [development.md](development.md) : installation, base de données, authentification, ressources, outillage
