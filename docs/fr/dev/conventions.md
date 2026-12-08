# Conventions de développement

**Source unique de vérité sur la manière d'écrire le code.** Contraignant pour tout le code
migré et nouveau.

Les tests de lint de `tests/Lint/` appliquent en CI les règles les plus mécaniques.
Lancez `composer test` avant de pousser.

Documents associés : [architecture.md](architecture.md) (où se trouvent les choses),
[development.md](development.md) (comment lancer l'application).

---

## 1. Source unique de vérité (SSOT)

Une valeur ou une règle est définie à **un seul** endroit. Ne copiez jamais de logique entre un
contrôleur, un service et une vue Blade.

| Quoi | Où le placer |
| --- | --- |
| Valeurs dérivées (URL d'avatar, nom complet, libellé d'état/statut, âge, total net) | Une méthode ou un accesseur du modèle Eloquent (par exemple `Personnel::getAvatarUrl()`) |
| Tables de correspondance (statut → libellé + classe, civilité → préfixe) | Un fichier `config/` (par exemple `config/personnel.php`), référencé partout |
| URL externes (services tiers, CDN, tuiles de carte, points d'accès d'API, liens vers la documentation) | Un fichier `config/`, lu via `config('...')` : jamais en dur dans le PHP, le Blade ou le JS |
| Logique métier (sommes, filtres, règles d'éligibilité, forme des requêtes) | Un service (`app/Services/`) ou le modèle : jamais une vue Blade |
| Lignes brutes de la base nécessitant une valeur dérivée | L'accesseur partagé du modèle ou une méthode utilitaire de service : jamais une seconde copie en ligne |
| Définitions de colonnes et de champs (colonnes de liste, champs d'export) | Une seule définition réutilisée par la vue de liste et par l'export |

**Les lignes brutes ne font pas exception** : si le Query Builder renvoie des lignes `stdClass`
nécessitant une valeur dérivée, renvoyez des modèles Eloquent ou placez la dérivation dans une
méthode de service partagée, appelée par les deux chemins.

## 2. Modèles

- **Un modèle par table** est l'objectif.
- Quand deux modèles correspondent volontairement à la même table (`User` = authentification,
  `Personnel` = domaine, tous deux sur `pompier`), le comportement commun **DOIT** vivre dans
  un trait (par exemple `app/Models/Concerns/HasAvatar.php`) utilisé par les deux : jamais
  copié-collé. Documentez la répartition en tête de chaque modèle.
- Les casts, accesseurs et scopes partagés qui s'appliquent à la table sous-jacente
  appartiennent au trait partagé, pas à un seul des deux modèles.

### Nouvelles tables

- Les tables introduites pour les **fonctionnalités natives d'OpenBrigade** (hors schéma hérité
  migré) **DOIVENT** avoir le préfixe `ob_` (par exemple `ob_backup_settings`,
  `ob_user_shortcuts`). Le préfixe rend évident, dans les migrations, les modèles et les
  requêtes brutes, quelles tables sont natives et lesquelles viennent du schéma hérité
  d'`eBrigade`.
- Les tables héritées (`pompier`, `configuration`, `personnel_cotisation`, …) gardent leur nom
  d'origine. Ne les renommez jamais et n'ajoutez pas le préfixe `ob_` rétroactivement.
- Déclarez explicitement `protected $table = 'ob_...'` sur le modèle : la déduction d'Eloquent à
  partir du nom de classe au pluriel n'inclut pas le préfixe.

## 3. Contrôleurs et services

- **Pas de SQL brut dans les contrôleurs.** Utilisez Eloquent ou le Query Builder, et placez
  toute logique métier non triviale dans un service sous `app/Services/`.
- Le SQL utilise des paramètres liés : n'interpolez jamais une saisie utilisateur dans une
  chaîne.
- Les services qui encapsulent une opération réutilisable implémentent
  `App\Services\ServiceInterface`.
- Les contrôleurs restent fins : validez (via une Form Request quand la saisie n'est pas
  triviale), appelez un service ou un modèle, renvoyez une vue ou une redirection.
  Exception : les webservices `/api/v1` valident dans leurs services via
  `App\Services\Api\ApiInput`, pour conserver l'ordre des contrôles et les codes `errnum`
  d'eBrigade ([admin/api.md](../admin/api.md)).
- **Les e-mails aux membres passent par le moteur de notifications**, jamais par un corps écrit
  à la main. Un émetteur décide *quand* envoyer et construit un `NotificationContext` (tags,
  listes, rôles des éléments, adresses, périmètres de sections), puis appelle
  `NotificationEngine::raise('domain.event', $context)`. Un nouvel événement exige une entrée
  dans `NotificationCatalogue`, une notification d'usine dans `DefaultNotifications` (plus une
  migration appelant `DefaultNotifications::install()`) et ses libellés dans
  `lang/fr/notification.php`. Seuls les e-mails de compte (réinitialisation du mot de passe)
  utilisent directement `NotificationService::sendEmail()`. Voir
  [admin/notifications.md](../admin/notifications.md).

## 4. Vues Blade

- **Un minimum de PHP.** Pas de logique métier, pas d'accès à la base, pas de déclaration de
  tableaux ou de correspondances dans les blocs `@php`. Les données de présentation (tableaux
  de navigation, correspondances de badges) viennent du contrôleur ou d'un view composer. Un
  bloc `@php`, s'il est vraiment inévitable, tient en quelques lignes de présentation
  triviales.
- **Pas de blocs `<style>` ni de `@push('styles')` avec du CSS en ligne.** Tout le CSS vit dans
  `resources/css/<module>.css` et est assemblé par Vite.
- **Pas de `<script>` en ligne contenant de la logique** quand un fichier JS de module
  convient.

## 5. Nommage CSS et JS

- **Chaque classe et chaque id personnalisés portent le préfixe `ob-`**, avec un sous-espace de
  noms par module. Les classes utilitaires de Bootstrap s'utilisent telles quelles : seules
  *nos* classes reçoivent le préfixe.

  | Périmètre | Préfixe | Exemple |
  | --- | --- | --- |
  | Spécifique au tableau de bord | `ob-dash-*` | `ob-dash-stat` |
  | Carte de widget réutilisable | `ob-widget-*` | `ob-widget-card` |
  | Barre latérale / barre de navigation | `ob-*` | `ob-side-item` |
  | Page de connexion | `ob-login-*` | `ob-login-card` |
  | Module Personnel | `ob-pers-*` | `ob-pers-sidenav` |

- Les **jetons de design** CSS (`--ob-*`, `--font-size-*`, `--motion-*`) ne sont pas des
  classes : ne les renommez pas et ne les préfixez pas.
- Un fichier CSS et un fichier JS par module, sous `resources/css/` et `resources/js/`.

### Couches de cascade (design Transition)

`app.css` déclare `@layer tokens, bootstrap, base, components, objects, pages, motion;`. C'est
l'ordre qui décide, pas la spécificité :

| Couche | Contenu |
| ----- | ----- |
| `tokens` | `variables.css` : jetons Transition et Nuit, couleurs de marque indépendantes de la variante |
| `bootstrap` | Bootstrap lui-même (`@import … layer(bootstrap)`) |
| `base` | `ob-bootstrap.css` : le balisage Bootstrap dans l'aspect Transition |
| `components`, `objects`, `pages`, `motion` | Fichiers de composants, d'objets de bureau, de pages et de mouvement |

Chaque fichier déclare sa couche (Font Awesome est le seul CSS hors couche). Un `!important`
dans une couche l'emporte sur toute déclaration normale et perd contre les utilitaires
`!important` de Bootstrap : préférez donc l'ordre des couches. Seul le bloc de réduction des
animations l'utilise.

### Migrer le CSS d'un module vers le préfixe

Une commande Perl sans collision (les assertions avant et arrière évitent le double préfixe
`ob-ob-*` et protègent les jetons de design) :

```bash
perl -i -pe 's/(?<![a-zA-Z0-9_\-])(OLD_CLASS)(?![a-zA-Z0-9_\-])/ob-new-class/g' file...
```

L'assertion arrière n'exclut pas `$` : une variable JS portant le même nom qu'un jeton (par
exemple `$siglet` en jQuery) peut donc être renommée à tort. Lancez toujours `npm run build`
après chaque module pour le détecter, et corrigez en rétablissant le seul nom de variable.

## 6. Exports

- Les exports **XLSX / CSV** **DOIVENT** utiliser `App\Services\TableExportService`
  (`toXlsx()` / `toCsv()`). N'instanciez jamais `PhpSpreadsheet` directement dans un
  contrôleur.
- Les documents **PDF** **DOIVENT** utiliser `App\Services\PdfService` (tc-lib-pdf : `html()`, `table()`, `compose()` pour les feuilles dessinées comme la SITAC A3,
  `download()`) ; un export de liste est `TableExportService::toPdf()` sur les mêmes colonnes
  à plat (contrôleur : ajoutez une branche `pdf` et une route à côté de xls/csv, passez
  `:export-pdf-url`).
  Les polices sont générées une fois (`composer pdf-fonts`, intégré à l'image Docker) dans
  `vendor/tecnickcom/tc-lib-pdf-font/target/fonts` (`config/pdf.php`).
- Les exports **iCal** **DOIVENT** utiliser `App\Services\ICalExportService` (`toResponse()`).
  N'instanciez jamais `Sabre\VObject` directement.
- Les définitions de colonnes d'export suivent le format à plat `[[label, getter], …]`
  compris par `TableExportService`. Définissez les colonnes une fois et réutilisez-les pour la
  vue de liste et pour l'export (règle 1).

### Recherche dans les listes (D2, en cours de déploiement)

`App\Services\ListSearch` : une `ListDefinition` par liste (clé, `ListField`, colonnes par défaut).

| Élément | Rôle |
|---|---|
| `ListField` | clé, colonne SQL (code uniquement), clé de libellé, type `text`/`number`/`date`/`enum`/`bool`/`hierarchy` → opérateurs autorisés ; `hierarchy` (données arborescentes, `ListField::sections()` pour les sections) ajoute « est rattaché à » (la valeur et en dessous), « est enfant de », « est parent de », résolus à partir de sa table des parents |
| `ListSearchService::apply()` | lignes `c[i][f\|o\|v\|l]` + `sort`/`dir` → clauses ; le ET lie plus fort que le OU ; les lignes invalides sont écartées |
| `ListPreferenceService` | `ob_list_columns` (membre, sinon valeur par défaut de l'administrateur `P_ID` nul, sinon valeur par défaut de la liste) et `ob_saved_search` (partage `none`/`section`/`all`, une recherche par défaut par membre et par liste) |

Déclarez la liste dans `config/list_search.php` (clé → classe). Routes `list-search.columns|store|apply|star|destroy`
sous `/lists/{list}/…` (tout membre, ses propres données ; `back` = chemin local uniquement). Épingle du panneau des recherches enregistrées : `localStorage`
`ob-ls-pin:{key}`. Appelez `apply()` dans le `buildFilteredQuery()` de la liste, pour que la pagination, le tri et les exports suivent la recherche.

Placer le reste d'une page de liste :

| Élément | Emplacement |
|---|---|
| Titre, boutons « Ajouter » et boutons de page | `x-ob-pagebar` (titre + emplacement des commandes) |
| Filtres, colonnes | fiche `x-ob-list-search` (barre de recherche `q` = contient, sur les champs texte simples de la liste, puis lignes de critères ; « + » sur la dernière ligne réglée en ajoute une) et menu « Colonnes » (`:columns-tab="false"` le masque) |
| Exports | propriétés `export-xls-url`, `export-csv-url`, `export-pdf-url` de `x-ob-list-search` : onglets « bac de sortie » (un seul menu « Exporter » sur une page étroite) ; les liens portent `c`, `sort`, `dir` |
| Filtres de toute sorte (anciennes bascules de page, onglets) | des critères : `ListField::custom()` (clause propre, `showable: false` sauf si c'est une colonne) et `HasDefaultCriteria` pour les anciennes valeurs par défaut ; `cs=1` (formulaire, « Effacer », recherche enregistrée) désactive les valeurs par défaut |
| Pied (`x-ob-commandbar`, D2.9) | à gauche : le panneau du menu « Actions », qui s'ouvre vers le haut pour qu'une liste courte ne le coupe pas (emplacement `actions` : toutes les actions de masse), puis le nombre d'éléments sélectionnés, puis `tools` (boutons hors masse comme « Enregistrer » d'une feuille) ; à droite : les pages, le total (filtré), puis le nombre de lignes par page (`:per-page="$perPage"`, contrôleur `UsesListSearch::perPage()` : `?perPage=` mémorisé pour toutes les tables (PP 20), sinon Mes préférences ▸ Apparence (PP 19) si renseigné, sinon la valeur par défaut de la liste) |
| Paramètres de page qui ne sont pas des filtres (la période des cotisations) | `x-ob-list-search :keep="['param']"` pour qu'une recherche et les exports les conservent (`perPage` est toujours conservé) |
| Bascule cartes / tableau | aucune (les lignes se transforment en cartes sur les pages étroites) |

Brancher une liste : une `ListDefinition` dans `app/Services/ListSearch/Lists` (clés de champ = clés de colonne de `x-ob-table`
et `sortField` ; les colonnes non recherchables reçoivent `searchable: false`), déclarée dans
`config/list_search.php` ; le contrôleur utilise `Concerns\UsesListSearch` : `listSearch()` (critères,
tri, `?order=` → `sort`, ordre de repli), `shownColumns()` (les colonnes du membre, dans l'ordre,
toujours visibles) et `exportColumns()` (les exports réutilisent la même requête et les colonnes affichées).

Actions de masse (D2.10) : toute liste qui n'est pas en lecture seule implémente `HasBulkActions` (droit,
`bulkFields()`, `bulkUpdate()`, `bulkDelete()`, `bulkDeleteLabel()` facultatif quand « Supprimer » archive ou
annule) ; les listes à une seule table utilisent `Concerns\BulkByColumns` (sections visibles uniquement, `editableIds()` /
`deleteOne()` réutilisent les règles de la ligne seule). La vue définit `:show-select="true" select-id-field="…"` et
`<x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => '…'])</x-slot:actions>`.
Route `list-search.bulk` (`POST /lists/{list}/bulk`, ids : nombres, codes courts ou `a:b`).

Libellés des opérateurs : `lang/fr/list_search.php`. Noms des champs dans les critères et dans « Colonnes » : `lang/fr/list_fields.php`
(clé de liste → clé de champ → nom complet ; les en-têtes de tableau gardent leur `label` court).

## 7. URL eBrigade

L'application ne contient aucun code d'eBrigade. Les points d'entrée d'eBrigade `/index.php` et `/login.php`
ouvrent la page de connexion (routes `ebrigade.*` dans `routes/web.php`, pour que les favoris continuent de fonctionner) ;
toute autre URL d'eBrigade est une 404. Déplacer un site : [database-migration.md](../admin/database-migration.md).

---

## 8. Modèles de composants d'interface

Les nouvelles pages de liste et de détail utilisent l'ensemble de composants `ob-*`
réutilisables : suivez ces modèles plutôt que de réécrire le balisage à la main.

### Inventaire des composants

| Composant | Balise / classe | Fichier |
| -------------- | ------------------------------------ | ------------------------------------------------------------------ |
| Barre de page | `<x-ob-pagebar :items>` + emplacement des commandes (`<x-ob-breadcrumb>` est l'ancien nom) | `components/ob-pagebar.blade.php`, `ob-pagebar.css` |
| Onglets segmentés | `.nav-tabs`, `.ob-segmented`, `.ob-subnav` (même aspect) | `resources/css/ob-pagebar.css` |
| « Moi / Mon équipe » | `<x-ob-team-switch :team>` sur les pages Mon planning ; les contrôleurs utilisent `App\Support\TeamView::team($request, $canSee)` pour ce qui est affiché seulement | `components/ob-team-switch.blade.php`, `app/Support/TeamView.php` |
| Curseur de thème | `<x-ob-theme-slider>` (Jour · Système · Nuit ; enregistre la préférence 17 via `POST /preferences/ui`, appliquée aussitôt) | `components/ob-theme-slider.blade.php`, `ob-toggle.css`, `js/ob-sidebar.js` |
| Graphiques croqués | `js/ob-sketch.js` (`bars`, `ring`, `approx`, `onResize` ; SVG rough.js, jetons lus dans le CSS, valeurs exactes dans `aria-label` / `<title>`) ; `scribbles()` entoure les `[data-sketch="circle"]` et souligne les `[data-sketch-underline]`, `tally()` trace des bâtons de comptage ; `data-sketch-number` écrit un nombre arrondi (« ~120 ») ; jeton de police `--ob-font-hand` ; page = `.ob-napkin` (Tableau de bord) | `ob-statistics.css`, `js/ob-statistics-index.js` |
| Recherche de liste | `<x-ob-list-search :list :action>` (cartes de critères, menu « Colonnes » d'onglets séparateurs déplaçables appliqué à la fermeture, panneau de repères des recherches enregistrées ; voir §6 Recherche dans les listes) | `app/View/Components/ObListSearch.php`, `components/ob-list-search.blade.php` + `partials/ob-list-search-*`, `ob-list-search.css`, `js/ob-list-search.js` |
| Fieldset | `<x-ob-fieldset legend=… help=…>` | `components/ob-fieldset.blade.php`, `ob-forms.css` |
| Feuille réglée | `.ob-ruled` sur l'enveloppe de la grille (`.ob-sp-wrap`) de Disponibilités et Repos ; `ruledPaper()` dans `js/ob-sketch.js` (chargé par `js/ob-ruled.js`) trace des lignes rough.js complètes réglées à la main : lignes au-dessus de la colonne des noms fixe, colonnes de jours en dessous, marge rouge toujours visible ; `<x-ob-period-icon :code>` (M, AM, S, N, J) est l'unique icône par moment de la journée sur les deux pages | `ob-availability.css`, `components/ob-period-icon.blade.php` |
| Documents imprimés | pas d'impression navigateur d'une page (jamais `window.print()`) : une page imprimable est une route PDF renvoyant `PdfService::download(…, inline: true)` ; tableaux via `PdfService::table()`, mises en page libres via `html()`. Services : `PlanningSheetPdfService` (Disponibilités, Repos), `PrintPdfService` (Horaires, calendrier, astreinte, rapport d'activité) | `app/Services/PdfService.php` |
| Note adhésive | `<x-ob-note title=…>` | `components/ob-note.blade.php`, `ob-forms.css` |
| Objets de bureau | tampon, rabat, jauge, tableau, liège, fichier, registre, tiroir | `components/ob-*.blade.php`, `ob-objects.css`, `js/ob-objects.js` ([brand-identity.md §7b](brand-identity.md)) |
| Objets d'administration | Bordereau de prix `.ob-price` (montants facturables), fichier à tiroirs `.ob-catalogue-<group>` > `a.ob-catdrawer` (Paramétrage ; quatre groupes codés par couleur, jetons `--ob-cat-<group>-front/-edge`, un compteur sur chaque tiroir), bac de modèles `.ob-tray`, rouleau de journal `.ob-logroll`, tableau de fusibles `.ob-fusebox` > `.ob-fuse` (voyant `.ob-rocker-lamp`, levier `.ob-fuse-lever`), module de baie `.ob-plugin`, reste replié `details.ob-more` (« Afficher les N autres », `admin.show_others`) ; contenus des documents de bureau dans `ob-desk-docs.css` | `ob-admin.css`, `ob-components.css`, `ob-billable.css`, `ob-communication.css`, `ob-plugins.css`, `ob-desk-docs.css` |
| Feuille dessinée à la main | Droits (`.ob-hab-sheet` sous les `.nav-tabs` partagés) : papier quadrillé à marge rouge, écriture manuscrite Caveat, traits de crayon dessinés en masques SVG (propriétés personnalisées `--pencil-*`, `--scribble-*`, aucune couleur dans le SVG), cellules `.ob-hab-cell` parcourues par un clic (neutre > accordé > refusé ; le select reste pour le clavier) | `ob-permissions.css`, `views/admin/permissions` |
| Bilan annuel | Feuille de calcul sur papier millimétré (bloc de titre `.ob-sheet`, `.ob-sheet-tabs`, grille `.ob-bilan-content` de `.ob-sheet-kpi`, `.ob-sheet-fig` + `.ob-sheet-table`) : trois feuilles (effectifs et moyens, activités, formation) construites par `AnnualReportService` sous forme de blocs (`heading`, `kpis`, `chart`, `table`) dessinés par `statistics/annual-report/sheet.blade.php` et `js/ob-bilan-sheet.js` (ECharts, couleurs lues dans les jetons) ; sélecteurs de section (« Toutes les sections » = toutes les sections visibles, sous-sections comprises) et d'année dans la barre de page ; « Télécharger PDF » (`statistics.annual-report.pdf`) dessine les mêmes blocs avec `AnnualReportPdfService` sur `PdfService::html()` ; chaque libellé dans `lang/fr/bilan.php` | `ob-bilan.css`, `AnnualReportService`, `AnnualReportPdfService` |
| Table de référence | `<x-ob-ref-crud :id :title :parent :rows :columns :fields :store-url :update-url :destroy-url :values :deletable :confirm :extra-actions :edit-link :reorder :labels>` : tableau standard (`x-ob-table` + `x-ob-commandbar`) avec un filtre rapide, un bouton « + » dans la barre de page qui ouvre une modale de création, un clic sur une ligne qui remplit la même modale depuis le `data-values` de la ligne (son pied contient « Supprimer », désactivé par `deletable` ; pas de bouton de modification ou de suppression par ligne), `edit-link` pour un bouton de cette modale qui en ouvre une autre ; `fields` = `name`, `label`, `type` (text, number, select, checkbox, textarea), `options`, `maxlength`, `min`, `max`, `required`, `default`, `help`, `create_only` ; `reorder` de `x-ob-table` (`url`, `id`, `group`, `field`) rend les lignes déplaçables dans leur groupe et envoie le nouvel ordre. Utilisé par toutes les listes de Paramétrage, sauf celles qui ont des sous-éditeurs dans leurs propres modales (rôles de véhicule, compétences de la hiérarchie) | `components/ob-ref-crud.blade.php`, `components/ob-table.blade.php` |
| Classeur | `<x-ob-cabinet :open store steel label>` + `<x-ob-cabinet-drawer :id :label :count :front fixed>` (les tiroirs coulissent, en nombre quelconque ; un seul composant pour la Bibliothèque en bois et les Rapports en acier). Dans les tiroirs des Rapports : chemises cartonnées `.ob-rfolder` ; la chemise ouverte est `.ob-rdossier`, qui contient l'éditeur de requêtes de rapport : panneaux `.ob-rpanel`, une carte `.ob-rrow` par champ / filtre / regroupement / clé de tri, dessinée par `js/ob-report-builder.js` à partir d'un plan (tous les mots viennent de `lang/fr/reports.php`) ; le résultat est un `x-ob-table` avec des onglets d'export `.ob-rtable-out` | `components/ob-cabinet*.blade.php`, `ob-documents.css`, `ob-reports.css`, `js/ob-documents.js` |
| Tableau de clés | `<x-ob-keyboard :label :rails :move-url>` (rails de crochets ; une clé = une étiquette avec `label`, `sub`, `by`, et `move` quand elle peut changer de rail : glissée ou déplacée par son bouton, un POST par déplacement, `js/ob-keyboard.js` ; étiquettes toutes de même taille, une clé de voiture inclinée dans le coin de l'étiquette, l'une de quatre via `model` (`<x-ob-key-model>`) ; le tableau se replie derrière son en-tête et chaque rail se cache derrière l'œil de sa plaque (les longs rails démarrent masqués), états dans `localStorage` ; les véhicules hors service n'ont pas de clé ; Véhicules : `VehicleKeyService`, `POST /vehicles/{id}/key`, table `ob_vehicle_checkout`) et `<x-ob-plate>` pour une immatriculation | `components/ob-keyboard.blade.php`, `ob-plate.blade.php`, `ob-objects.css` |
| Carte murale | `<x-ob-wallmap :markers :label :world>` + emplacement `bar` (`world` s'ouvre sur le monde entier au lieu de cadrer les épingles, trace chaque pays et les subdivisions des pays contenant une épingle, `@amcharts/amcharts5-geodata` via `js/ob-world-outlines.js` : Organisation ▸ Carte ; carte papier dans un cadre ; `kind` activité / domicile / section = épingle `.ob-mappin`, partagé = figurine ; Leaflet ; `.ob-pin` est le bouton d'épingle du menu, pas celle-ci) | `components/ob-wallmap.blade.php`, `ob-objects.css`, `js/ob-geolocation.js`, `js/ob-dept-map.js` |
| Mois personnel | `@include('components.partials.ob-self-month', ['days', 'first', 'cellView', 'data'])` : le mois d'une personne sous forme de calendrier de feuille à 7 colonnes, une ligne de liste par jour en dessous de 768 px ; `cellView` dessine chaque jour (vues propres de Disponibilités et Repos) | `components/partials/ob-self-month.blade.php`, `ob-availability.css` |
| Carte tactique | `<x-ob-tacmap :label :center :zoom base id>` + emplacement `bar` (MapLibre GL sur une table lumineuse ; fonds Plan / Satellite / Relief 2.5D sur tous les appareils ; bascules Noms / Pictos sur tous les fonds (conservées dans `localStorage`) ; clic = données des éléments dessous + recherche OpenStreetMap (`maps.lookup`) ; dessinez via `el.obTacmap.map`, mettez `inspect = false` pendant qu'un outil garde les clics, rajoutez les couches sur `ob:tacmap-style`). Sources : `<x-ob-map-sources>` imprime les sources de carte une fois par page, `js/ob-map-sources.js` choisit par type la première qui couvre le lieu (`pickSource`) et donne leur fond aux cartes Leaflet (`leafletBase`) ; administration et proxy dans [geolocation.md](../admin/geolocation.md) | `components/ob-tacmap.blade.php`, `ob-map-sources.blade.php`, `ob-objects.css`, `js/ob-tacmap.js`, `js/ob-map-sources.js`, `MapSourceService` |
| Tableau SITAC | `event/sitac` : boîtier de carte (`.ob-sitac-board`) autour de `<x-ob-tacmap>` dont la bascule de fond flotte sur la carte (pas de rail) ; modes « Carte » (déplacer, sélectionner) et « Objets » (déplacer les éléments, `localStorage` `sitac.mode`), dessin depuis le pochoir dans les deux ; panneaux flottants repliables `.ob-sitac-panel` (`data-panel`, `localStorage` `sitac.panels`), pochoir de la charte graphique (`js/ob-sitac-symbols.js` : `CATALOG`, `pointSvg`, `displayData`, `symbolLayers` ; noms dans `lang/fr/sitac.php` `symbols`) ; moyens engagés dessinés en symboles de la charte ; barre de dessin flottante ; sur le bureau, la barre de titre de la fenêtre pilote la carte (emplacement `head` de `x-ob-desk-pane`, `event/desk/_sitac-head`, `data-tacmap-remote` dans `js/ob-desk.js`), pas de barre de page dans le cadre ; relecture chronologique des situations figées (`data-replay`, lecture seule, `.is-replay`) ; « Imprimer en A3 » (`data-print`, `data-remote-print` sur le bureau) envoie la carte capturée à `event.sitac.print` (`js/ob-sitac-print.js`, `SitacPrintService`) ; téléphones (< 576 px), page et bureau confondus : la carte seule, bord à bord, sans barres (la fenêtre de bureau `.ob-desk-pane-sitac` perd sa barre de titre et sa bordure) : flèche de retour en haut à droite (`.ob-sitac-back`, sur le bureau elle remet la fenêtre en place) avec « Recentrer » dessous (`.ob-sitac-recenter`), bascule de fond en bas à gauche, « Résumé » en bas à droite (`data-summary`) qui ouvre le volet de droite en une seule carte (interrupteurs noms / icônes `data-summary-toggle`, moyens engagés, situations figées en sections) ; lecture seule quels que soient les droits (pochoir, sélection, barre de dessin, « Figer », impression et plein écran retirés), pas de boutons de zoom, pas de carte de données au clic sur la carte (`obTacmap.popups = false`) | `event/sitac.blade.php`, `ob-sitac.css`, `js/ob-sitac.js`, `js/ob-sitac-symbols.js`, `js/ob-sitac-print.js` |
| Barre de commandes | `<x-ob-commandbar>` (la feuille de papier) | `resources/views/components/ob-commandbar.blade.php` |
| Tableau | `<x-ob-table>` (toutes les colonnes toujours affichées : sous 992 px de largeur de page, une ligne devient un bloc de lignes « libellé  valeur », une par colonne ; ne masquez jamais une colonne selon la taille d'écran, pas de `d-none d-*-table-cell`). Les tableaux de feuille écrits à la main utilisent `table.ob-table` : `ob-table.js` étiquette leurs cellules d'après les en-têtes et empile celles de cinq colonnes ou plus | `resources/views/components/ob-table.blade.php` |
| Sélecteur de section | `<x-ob-section-select>` | `resources/views/components/ob-section-select.blade.php` (voir §10) |
| Carte | `<x-ob-card>` | `resources/views/components/ob-card.blade.php`, `ob-card.css` |
| Messages flash | `<x-ob-flash>` (layouts uniquement) | `resources/views/components/ob-flash.blade.php` |
| Erreurs de formulaire | `<x-ob-form-errors>` | `resources/views/components/ob-form-errors.blade.php` |
| Bouton de suppression | `<x-ob-delete-button>` | `resources/views/components/ob-delete-button.blade.php` |
| Éditeur HTML | `<x-ob-html-editor name=… :value=…>` | `components/ob-html-editor.blade.php` + `js/ob-notification-editor.js` |
| Demande de confirmation | `data-confirm="…"` (posée dans la boîte de message de l'application) | `resources/js/ob-confirm.js` |
| Boîte de message | `window.obDialog.alert / confirm / prompt` (Promesses ; jamais les `alert`, `confirm`, `prompt` du navigateur) | `resources/js/ob-dialog.js`, modèle dans `layout/app.blade.php`, `ob-toggle.css` |
| Interrupteur | `<x-ob-switch name label :checked hint>` (interrupteur à bascule avec voyant autour d'une vraie case à cocher) | `components/ob-switch.blade.php`, `ob-toggle.css` |
| Badge | `<span class="ob-badge ob-badge-*">` | `resources/css/ob-badge.css` |
| Avatar | `Personnel::getAvatarUrl()` | `app/Models/Concerns/HasAvatar.php` |

### Squelette d'une page de liste

```blade
@extends('layout.app')

<x-ob-breadcrumb :items="[['label' => 'Foos']]">
    <a href="{{ route('foo.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> Nouveau</a>
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('foo.index')"
    :export-xls-url="route('foo.export.xls')" :export-csv-url="route('foo.export.csv')">
    <x-ob-commandbar table-id="fooTable" :total="$items->total()" total-label="foo" :per-page="$perPage">
        <x-ob-table :columns="$columns" :items="$items" table-id="fooTable" :current-order="request('sort')"
            :show-select="true" select-id-field="FOO_ID" />
        <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'fooTable'])</x-slot:actions>
        <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
    </x-ob-commandbar>
</x-ob-list-search>
```

Les pages se mettent en forme selon leur propre largeur, pas celle de l'écran : `main` est un
conteneur dimensionné (`main`), si bien que les composants changent avec
`@container main (width < …)` aux largeurs de Bootstrap et se comportent de la même façon sur un
téléphone et dans une fenêtre de 560 px. La sélection en masse s'affiche à partir de 768 px de
largeur de page ; les pages plus étroites utilisent des actions par ligne.

Une ligne ouvre sa fiche (`row-url-pattern`) ou une modale (`:row-modal="fn ($row) => ['target' => '#id', 'data-x' => …]"`, la touche Entrée fonctionne aussi, `ob:row-modal` est émis sur la ligne pour que la page remplisse la modale ; la modale contient « Supprimer ») : n'ajoutez pas de bouton « modifier » ou « voir » par ligne pour
ce que le clic sur la ligne fait déjà ; gardez `row-actions` pour une action différente uniquement.

Accessibilité (axe propre, vérifié par `tests/e2e/characterization/pages.spec.ts`) : chaque champ a
un `<label for>` ou un `aria-label`, les boutons à icône seule ont `title` et `aria-label` (même texte,
issu de `lang/fr`), les bandes d'onglets qui chargent des pages sont de simples `.nav` (pas de `role="tablist"`). En filet de sécurité,
`resources/js/ob-a11y.js` nomme les contrôles sans nom dans les lignes de tableau d'après leur ligne et leur colonne et
rend focalisables les tableaux défilants ; le nouveau code ne s'appuie pas dessus.

Le formulaire de masse de `<x-ob-commandbar>` est un `<form id="{tableId}_form">` vide placé avant le
tableau : les cases à cocher des lignes et les boutons du pied le rejoignent avec `form="{tableId}_form"`, de sorte que les formulaires à l'intérieur des
lignes (accepter, supprimer…) fonctionnent. N'enveloppez jamais un tableau dans un formulaire où les lignes placent aussi des formulaires (un
formulaire imbriqué est ignoré par le navigateur). Les formulaires de modification d'un tableau entier sans formulaires de ligne utilisent `:wrap="true"`.

Côté contrôleur : `$columns` est défini une fois et réutilisé pour l'export (règle 1 + 6) :

```php
private function fooColumns(): array
{
    return [
        ['key' => 'name',   'label' => 'Nom',    'type' => 'text',
         'value' => fn ($r) => $r->F_NAME,        'exportable' => true],
        ['key' => 'status', 'label' => 'Statut',  'type' => 'badge',
         'value' => fn ($r) => $r->F_STATUS,
         'badgeMap' => ['A' => ['Actif', 'ob-badge-actif']],
         'exportable' => true],
    ];
}
```

### Règles des pages de détail

- **La carte d'en-tête d'abord** : titre + badge de statut + boutons d'action, puis des sections
  `<x-ob-card>` empilées :

  ```blade
  <x-ob-card :title="__('foo.list_title')" icon="list" body-class="table-responsive">
      <x-slot:actions><a href="…" class="btn btn-sm btn-light">…</a></x-slot:actions>
      <table class="table table-sm mb-0">…</table>
  </x-ob-card>
  ```

  Passez un titre contenant du balisage (badge, compteur) sous la forme `<x-slot:title>`.
- **Grille `dl` pour les paires clé-valeur** : `grid-template-columns: auto 1fr`,
  `gap: 5px 16px`, `font-size: var(--font-size-sm)` ; `<dt>` reçoit `text-muted fw-normal`.
- **`ob-widget-empty`** pour les paragraphes d'état vide dans le corps d'une carte.
- **`p-0` sur `ob-widget-card-body`** quand le corps est un simple tableau.
- **Les messages flash** sont affichés une seule fois par les layouts (`<x-ob-flash>`) : les
  contrôleurs flashent `success`, `error`, `warning` ou `info` ; les vues n'impriment jamais `session(...)`.
- **Erreurs de validation** : `<x-ob-form-errors class="mb-3"/>` en haut du formulaire
  (`first` pour un seul message, `inline` pour une indication d'une ligne).
- **Les actions destructrices** demandent confirmation par `data-confirm="{{ __('…') }}"` sur le formulaire,
  le bouton d'envoi ou le lien (jamais `onsubmit="return confirm(...)"` en ligne, qui casse sur
  les apostrophes). Un simple bouton corbeille est `<x-ob-delete-button :action="…" :confirm="…"/>`.
- À partir de 4 sections, faites de la page un dossier : `<x-ob-drawer :local="true" :hash="true">` (`data-ob-drawer-url`) avec un
  `data-folder-pane` par section (le dossier ouvert est `?tab=<key>`, §11 URL). L'activité (`event/show`) est un bureau à la place :
  `<x-ob-desk>` contenant un `<x-ob-desk-doc>` par objet (son emplacement dessine le vrai contenu)
  et, dans l'emplacement `panes`, un `<x-ob-desk-pane>` (`embed` affiche une autre page de l'application
  dans le bureau : rien sur le bureau ne mène ailleurs ; son emplacement, s'il y en a un, se place au-dessus de la page). Bureau dans `event/desk/_desk.blade.php`,
  corps des volets dans `event/desk/<key>.blade.php`, emplacements et matières par clé dans `ob-desk.css`,
  comportement dans `ob-desk.js`, jetons `--ob-desk-*` ; le document soulevé est `?tab=<key>`, l'URL nue est le bureau. La fiche de membre
  (`personnel/show` et `personnel/form`) est un dossier d'affaire à la place : `.ob-casefile*` dans
  `ob-personnel.css`, couverture partagée `personnel/_casefile-cover.blade.php`, jetons `--ob-file-*`.
- La création et la modification se font toujours dans une modale (§11 URL) : un petit formulaire est une modale Bootstrap de la page
  (`data-ob-url="modal=add-qualification"`), une vue de formulaire complète s'ouvre par `Concerns\FormModals`.

### Mouvement et mise en page adaptative

- **Le mouvement** utilise les jetons `--motion-*` (`variables.css`) et vit dans `ob-motion.css` :
  150-250 ms, discret. Animez `opacity` et `translate`, pas `transform` (Popper s'en sert sur
  les menus déroulants). `prefers-reduced-motion` désactive tout ; n'ajoutez pas de mouvement hors des jetons.
- **État occupé** : les formulaires POST désactivent leur bouton d'envoi avec un indicateur de chargement pendant l'envoi
  (`ob-form-busy.js`). Désactivez-le avec `data-ob-no-busy`. `.ob-skeleton` est l'espace réservé pour
  le contenu chargé de façon asynchrone.
- **Points de rupture** : ceux de Bootstrap, `sm 576 · md 768 · lg 992 · xl 1200`, écrits en
  notation par plage (`width < 992px`). Sous `lg`, la barre latérale est un offcanvas Bootstrap (`#obSidebar`) et
  la partie droite de la barre de navigation se replie dans un panneau (`#navbarMain`). À partir de `lg`, la barre latérale peut se replier
  en rail d'icônes (`html[data-rail="1"]`, enregistré par utilisateur).
- **Écrans étroits** : les tableaux vont dans `table-responsive` ou dans un corps de carte `p-0` (les deux défilent
  latéralement) ; les bandes d'onglets défilent au lieu de passer à la ligne ; les en-têtes de carte font passer leurs actions à la ligne. Les pages de détail à navigation latérale
  utilisent `ob-sidenav-layout`, qui s'empile sous `md`. Les zones tactiles font au moins
  44 px de haut dans les menus mobiles.
- **Fenêtres** (ordinateur) : toute page s'ouvre dans une fenêtre, depuis la barre latérale (bouton de fenêtre à côté de
  l'épingle) ou sa ligne de fil d'Ariane (détacher). La fenêtre charge la page avec `?embed=1` : le layout
  retire l'enveloppe (`html.ob-embed`), `EmbedMode` conserve le paramètre lors des redirections et
  `ob-embed.js` sur les liens, les formulaires et les clics de ligne de `x-ob-table` (`data-href`), si bien qu'une page n'a besoin de rien de spécial pour fonctionner dans une fenêtre. Les pages qui n'existent que comme documents de bureau (victimes, centres, interventions) renvoient une visite sans `?embed=1` vers `/events/{code}#victimes`.
  Jusqu'à quatre fenêtres, conservées par onglet de navigateur (`sessionStorage`), les fenêtres réduites dans le dock de la barre de navigation
  (Alt+1…9). La connexion et les pages 419 sortent dans l'onglet entier ; une 403 reste à l'intérieur.
  `frame-ancestors 'self'` est envoyé sur chaque réponse, même quand la CSP est désactivée.

### Classes de badge

| Classe | Signification | Couleur |
| ------------------------------------------ | ----------------------------------- | ----------------------------- |
| `ob-badge-actif` | Actif / ouvert | Vert |
| `ob-badge-archive` | Archivé / pastille neutre | Gris |
| `ob-badge-bloqued` | Bloqué / annulé | Rouge |
| `ob-badge-int` / `-ben` / `-ext` / `-pres` | Statut du personnel (INT/BEN/EXT/PRES) | Bleu / Sarcelle / Orange / Violet |

Préférez l'accesseur du modèle à une classe écrite en dur :

```blade
<span class="ob-badge {{ $personnel->statutBadgeClass() }}">{{ $personnel->statutBadgeLabel() }}</span>
```

### Routes (modèle CRUD)

```php
Route::get('/foos',  [FooController::class, 'index'])->name('foo.index'); // ?modal=add opens the form
Route::post('/foos', [FooController::class, 'store'])->name('foo.store');
Route::resource('foos', FooController::class)->only(['show', 'update', 'destroy']); // show?modal=edit
```

Pas de routes GET `create` / `edit` : les formulaires sont des modales (§11 URL, `Concerns\FormModals`).

## 9. Contrôle des droits (par section, ACL complète)

Les droits forment une **ACL par section avec autorisation *et* refus explicites** à chaque
niveau. Une fonctionnalité (`F_ID`) est décidée pour un utilisateur dans une section par la première
règle applicable : la plus spécifique l'emporte (voir `PermissionResolver`) :

| # | Règle | Table source | Résultat |
| --- | --------------------------------------------------- | ----------------------- | ------ |
| 1 | **refus** par personne | `ob_user_permission` | REFUS |
| 2 | **autorisation** par personne | `ob_user_permission` | AUTORISATION |
| 3 | **refus** par plafond de section (toute section de la chaîne) | `ob_section_permission` | REFUS |
| 4 | **refus** de groupe/rôle (tout groupe ou rôle détenu) | `ob_group_permission` | REFUS |
| 5 | **autorisation** de groupe/rôle (tout groupe ou rôle détenu) | `ob_group_permission` | AUTORISATION |
| 6 | rien ne l'accorde | - | REFUS |

Une ligne est « dans le périmètre » quand son `section_id ≤ 0` (global) ou qu'elle nomme une section de la
chaîne active (section + ancêtres). Les groupes globaux (`ob_personnel_group`) s'appliquent toujours.
Au sein d'un niveau, **le refus l'emporte**. Les valeurs par défaut assurent la rétrocompatibilité :
`ob_group_permission.effect` vaut `allow` par défaut, `ob_user_permission` est
vide, si bien que les données héritées se réduisent à « refus de section, puis autorisation de groupe/rôle ».

Les droits sont résolus par un seul chemin : `App\Services\PermissionResolver`,
atteint via l'assistant du modèle :

```php
auth()->user()->hasPermission($fid);                  // active section (ContextStore, default home)
auth()->user()->hasPermissionInSection($fid, $sId);   // explicit section, ignores active-role filter
Gate::allows('feature', $fid);                          // same, through the Gate
->middleware('permission:'.$fid)                         // RequirePermission middleware, same path
```

Règles :

- **Ne décidez jamais d'un accès à partir d'une requête brute sur une table.** Ne faites pas de `DB::table('habilitation')`,
  `ob_group_permission`, `ob_section_permission`, `ob_user_permission`,
  `section_role`, et ne lisez pas `pompier.GP_ID` pour protéger une fonctionnalité : appelez `hasPermission()`.
  Le résolveur compose déjà la cascade complète ci-dessus (dérogations par personne +
  groupes globaux + rôles de section + liste de refus de section, le parent plafonne l'enfant).
- **Les matrices d'administration écrivent autorisation/refus, jamais seulement « activé/désactivé ».** Modifier une attribution
  fixe `effect = allow|deny` ou supprime la ligne (neutre). Le quatrième onglet,
  **Dérogations**, modifie `ob_user_permission` (dérogations par personne, par section).
- **Les menus et la navigation** protègent chaque entrée avec `hasPermission()` (voir `NavigationService`,
  `RequirePermission`, l'ajout rapide de la barre de navigation). Les nouveaux menus doivent faire de même.
- **Lire la structure de l'organisation pour l'afficher** (par exemple « qui détient un rôle dans la section X ») est
  le seul accès direct autorisé, et il doit lire les **nouvelles** tables : `ob_user_assignment`
  (appartenances aux rôles) jointe à `ob_group` / `groupe` : jamais `section_role`, qui est
  une donnée de référence héritée qui n'est plus alimentée.
- **Attribuer** à un membre : les groupes globaux (`pompier.GP_ID` / `GP_ID2`,
  `ObGroup::groups()`) comme les rôles de section (`ob_user_assignment`) se modifient dans le
  formulaire CRUD du membre, onglet « Accès », et sont enregistrés à la sauvegarde : l'éditeur de rôles n'est
  affiché ni pris en compte que pour les utilisateurs ayant le F_ID 9 (voir `PersonnelController::syncRoles`).
  Les responsables de section se modifient aussi depuis l'onglet Organigramme de la section avec le F_ID 22
  dans cette section (`SectionRoleService`, ancien `upd_responsable.php`). Un
  membre appartient à plusieurs sections par ces lignes de rôle. Les matrices d'administration
  se trouvent sous `admin.habilitations` (onglets Plafonds · Groupes · Rôles).

Voir [project_habilitations memory] et `tests/Unit/PermissionResolverTest.php` pour l'algorithme
de résolution et des exemples détaillés.

### Super-administrateur, groupes de base et catalogue des droits

Les données de base des habilitations sont natives (non reprises de l'héritage). SSOT :
`config/habilitations.php` + `App\Support\Habilitations\BaseHabilitations`
(le constructeur qu'appellent à la fois la migration de reconstruction et `CoreSeeder`, pour qu'ils ne divergent jamais).

- **Le super-administrateur est l'indicateur de compte `pompier.P_SUPERADMIN`**, pas un groupe.
  Il court-circuite `PermissionResolver::allows()` pour tout AUTORISER (après
  `isBlocked`), **sans plafond possible** par une section. Il en existe toujours au moins un ;
  les contrôleurs refusent de retirer, de dater la fin, de fusionner ou de supprimer le **dernier**
  qui peut se connecter (`PermissionResolver::isLastSuperAdmin` : les comptes bloqués, anciens,
  à date de fin et verrouillés ne comptent pas). Protégez avec `isSuperAdmin()` ; ne lisez jamais
  `P_SUPERADMIN` directement (utilisez `hasPermission()`).
- **Quatre groupes de base** : Admin, Auditor, User, Guest (identifiants réservés dans
  `config('habilitations.base_groups')`), `is_system`/`isProtected()` pour que l'interface
  d'administration ne puisse ni les renommer ni les supprimer. Les attributions sont **initialisées avec des valeurs par défaut**,
  puis **librement modifiables** droit par droit : jamais recalculées à l'exécution.
- **`ob_permission`** est le catalogue canonique (`id` = ancien
  `fonctionnalite.F_ID`). Classé selon `domain` (`config`|`data`), `is_read`,
  `is_critical` (ancien `F_FLAG`) ; ne pilote que les valeurs par défaut **initialisées** des groupes de base
  (Admin = tous les droits non critiques, Auditor = lectures, User = la liste en libre-service
  `habilitations.self_features`, Guest = lectures de données ; la gestion vient des rôles de section) ; ce n'est pas un chemin d'application à l'exécution.
- **Les rôles de section dépendent du type d'organisation** (`ob_group.org_type`, indexé par
  `config('brigade.organisation_types')`) ; le seeder crée l'ensemble de rôles de chaque type.
- **Initialisation selon l'environnement** : `DatabaseSeeder` exécute toujours `CoreSeeder`
  (canonique en production, idempotent) et n'exécute `DevelopmentDataSeeder`
  (données jetables) **qu'**hors production. Les données canoniques vont dans
  `CoreSeeder` via `BaseHabilitations`, jamais dans `DevelopmentDataSeeder`.

**Droits et fonctionnalités activables.** `hasPermission()` répond à *« cet utilisateur
peut-il faire X ? »* ; les indicateurs de fonctionnalité répondent à *« la capacité X est-elle activée pour cette brigade ? »* Ils sont
orthogonaux et un écran protégé a besoin des **deux**. Les indicateurs de fonctionnalité passent par un
seul chemin : `App\Services\FeatureService` (le registre `ob_feature`), jamais une requête brute sur
`configuration` / `ob_feature` :

```php
app(FeatureService::class)->isEnabled('vehicules');     // read a flag
'vehicules' => ['vehicle.*', …]                          // config/features.php: routes 404 and leave the menu when off
['feature:vehicules']                                    // a tab (routes/redirects.php) or dialog of a shared page
```

N'activez ou ne désactivez les indicateurs que via `FeatureService::setEnabled()` (il maintient
la ligne héritée de `configuration` synchronisée). Voir [architecture.md](architecture.md) §« Indicateurs de fonctionnalité et contrôle d'accès ».

---

## 10. Isolation des données par section (multi_site)

**Autorité unique :** `App\Services\SectionScopeService` est le seul arbitre de la
visibilité et des droits de modification des données quand `multi_site` est activé. Il calcule un **ensemble
visible** par requête :

```equation
visible = (user's member sections + descendants)  ∩  (navbar-chosen section + descendants)
```

Un utilisateur est membre d'une section par :

- `pompier.P_SECTION` (section principale/de rattachement, obligatoire, toujours incluse)
- `ob_personnel_section` (appartenances supplémentaires)
- `ob_user_assignment` limitée à un `section_id` (sections des attributions de rôle)

Le **sélecteur de section de la barre de navigation** affiche l'ensemble de base (appartenances + descendantes,
jamais restreint par le choix en cours, sinon passer d'une section à une autre devient
impossible), via `switcherSections()` dans l'**ordre de l'organigramme** (`S_ORDER`, `S_CODE`).

Le **périmètre d'opération actif** (`activeOperationScope()`) est ce qui est réellement
filtré à la consultation et à la modification des données : il croise l'ensemble de base avec le choix
de la barre de navigation, et vaut `null` quand il n'y a pas de restriction (multi_site désactivé).

**Contrôleurs :** dans chaque action qui liste ou enregistre des données liées à une section, utilisez
`SectionScopeService` pour garantir l'isolation :

```php
// Listing: data isolation
app(SectionScopeService::class)->apply($query, 'column_name', $requestedFilter, $subsections);

// Creating: default section  
$validated['S_ID'] = app(SectionScopeService::class)->defaultSectionId();

// Editing: prevent out-of-scope assignment
$validated['S_ID'] = app(SectionScopeService::class)->coerce((int) $validated['S_ID']);

// Navbar switch: validate the chosen section is in the user's base set
if (!app(SectionScopeService::class)->canChoose((int) $sId)) abort(403);
```

**Hiérarchie des sections :** utilisez `S_PARENT = 0` (ou NULL, obsolète) pour les sections racines.
Pour interroger ou afficher des sections, utilisez toujours :

```php
->orderBy('S_ORDER')      // Explicit ordering first (applies within siblings)
->orderBy('S_CODE')       // Then alphabetically
```

Ainsi la racine de l'organigramme apparaît en premier, et non en dernier.
`SectionScopeService::descendantIds()` développe une section en elle-même + toutes ses
descendantes : utilisez-le pour les sous-arbres dans les contrôles de périmètre ou la prévention des cycles.

**Sélection multiple des appartenances dans un formulaire :** modifier les appartenances `ob_personnel_section`
ne touche que les lignes du périmètre visible de l'éditeur, de sorte qu'un
éditeur au périmètre étroit ne peut pas retirer les appartenances plus larges d'un membre. Il en va de même pour
les lignes de rôle `ob_user_assignment`.

**Composant de liste déroulante des sections :** `<x-ob-section-select>`
(`App\View\Components\ObSectionSelect`) n'affiche rien quand multi_site est désactivé
et s'alimente seul depuis `SectionScopeService` dans le cas contraire : une seule source d'affichage pour
chaque sélecteur de section.

**Les groupes globaux n'élargissent pas la visibilité.** Les attributions de rôle globales
(`ob_user_assignment` avec `section_id = 0`) accordent des droits mais jamais l'accès aux
données : seule l'appartenance à une section le fait. La barre de navigation et le contrôle de périmètre
ne regardent jamais les rôles.

---

## 11. Nommage et langue

**Toute la couche applicative est écrite en anglais.** Le français restant concerne
strictement la couche de *données* héritée : immuable, ce n'est pas un choix de style.

Tous les identifiants sont en anglais : noms de classes de contrôleurs, de modèles, de services et de Form Requests,
noms de routes, segments de chemin d'URL, dossiers et fichiers de vues Blade, noms de fichiers CSS/JS,
classes et ids CSS, variables JS, `code`/`key` de `config/navigation.php`.

Les transformations de texte sur les noms utilisent les fonctions multioctets (`mb_strtoupper`, `mb_strtolower`,
`Str::ucfirst`), jamais `strtoupper` / `ucfirst`, qui laissent `é` et `É` inchangés.

### Le français ne reste que dans la couche de données

**Les données reprises de l'héritage** ne doivent pas être renommées :

- **Noms de tables et de colonnes hérités** : `pompier`, `evenement`, `type_evenement`,
  `P_NOM`, `E_CODE`, … (CONVENTIONS §2). Un modèle fait le pont avec
  `protected $table = '<legacy french>'` et le documente en tête de classe
  (par exemple `Event` → table `evenement`).
- **Clés d'indicateurs de fonctionnalité**, `feature:vehicules`, valeurs de `ob_feature.key`, qui reprennent
  `configuration.NAME` hérité ; les renommer casse la synchronisation avec l'héritage (voir
  ARCHITECTURE §« Feature flags »).
- **Cibles du pont `/legacy/*.php`** : elles pointent vers des scripts hérités figés ; gardez
  leurs noms de fichier d'origine.

**Les textes visibles par l'utilisateur restent en français.** Libellés de menu, texte des boutons, messages flash et de validation
sont en français (`'label' => 'Cotisations'`). Cette règle régit les *identifiants*,
pas la traduction.

### URL

Contrôlées par `php artisan ob:urls:lint` (lancé par `tests/Lint/Url/UrlConventionsTest.php`) ; sa liste de mots anglais
est `config/urls.php` : n'ajoutez un mot que s'il est de l'anglais courant.

| Partie | Règle | Exemple |
|---|---|---|
| Chemin | minuscules, `/` initial, kebab-case, mots anglais uniquement ; pluriel pour les collections, noms indénombrables tels quels | `/operations/events`, `/logistics/equipment` |
| Fiche | son identifiant reste dans le chemin | `/personnel/9040`, `/operations/events/960008` |
| Onglet, section, partie ouverte | `?tab=<key>`, plusieurs parties ouvertes `?tab=<a>,<b>` ; jamais un chemin à part, jamais un hash | `/admin/monitoring?tab=logs`, `/personnel/9040?tab=info,skills` |
| Modale | `?modal=<verb>` ou `?modal=<verb>-<thing>` quand l'écran en a plusieurs sortes | `?modal=add`, `?modal=edit-vehicle` |
| Après un enregistrement | `back()` supprime `modal` et `item` (`App\Http\Middleware\CloseModalAfterSave`) ; en cas d'erreurs de validation l'URL est conservée et la modale se rouvre avec elles ; une redirection qui nomme une modale volontairement la conserve | |
| Ligne | `&item=<id>` avec la modale | `/admin/notifications?tab=templates&modal=edit&item=12` |
| Formulaire de création / modification | une modale de sa liste ou de sa fiche, jamais une page `/create` ou `/{id}/edit` | `/logistics/vehicles?modal=add`, `/logistics/vehicles/9001?modal=edit` |
| Autres clés de requête | `view`, `mode` et filtres de liste, en anglais | `?view=team` |
| Changement d'état | un POST, jamais un lien GET (`<a data-ob-post>`, `js/ob-post-link.js`) | changement de section, recherche enregistrée |

**Redirections.** Aucune, sauf `routes/redirects.php` : la racine du site `/`, et une page à onglets nue vers son
onglet par défaut (`App\Http\Middleware\DefaultTab`, qui conserve le message flash ; `'default' => null` quand l'URL nue est une
vue à part entière, le bureau de l'activité). Une URL déplacée est supprimée, jamais redirigée ; parmi les
adresses d'eBrigade, seules `/index.php` et `/login.php` subsistent (§7).

**Onglets.** Chaque page à onglets est listée dans `routes/redirects.php` avec ses clés ; une clé inconnue est une
404. Un onglet géré par sa propre action de contrôleur s'écrit `key => [Controller::class, 'method', [middleware]]`
et la route de la page est `TabbedPageController`. Un volet affiché dans le bureau de l'activité est chargé comme
`/operations/events/{code}?tab=<key>&embed=1` (`EventController::show`). Les onglets côté client (barres d'onglets
Bootstrap, tiroirs, dossiers d'affaire, bureaux) réécrivent `?tab=` avec `history.replaceState`
(`js/ob-url-state.js`).

**Modales.** Chaque modale porte `data-ob-url="modal=<verb>[-<thing>]"` (`config/urls.php`
`modal_verbs`) ; l'ouvrir écrit l'URL, la fermer la retire, charger l'URL l'ouvre. Une ligne de
`x-ob-table` qui ouvre une modale ajoute `&item=<data-row-key>`. Les formulaires d'ajout et de modification gardent une URL de modale mais
s'affichent comme une page : avec `Concerns\FormModals`, l'action de la liste ou de la fiche appelle
`$this->formModal($request, add: [fn () => $this->create(…), ['permission:17']], edit: […])`,
et `layout/app` affiche alors le formulaire à la place de l'écran, sous une barre de page avec « Retour »
(l'URL sans `modal` ni `item`). La vue du formulaire étend `$obLayout ?? 'layout.app'`, et ses
routes POST ne changent pas. Un dialogue ouvert par un bouton à l'intérieur d'une page (vraie `.modal`) n'affiche pas
de fil d'Ariane.

| Place | Contenu |
|---|---|
| `/planning` | `calendar`, `availability`, `absences`, `rest`, `timesheet`, `replacements` |
| `/operations` | `events` (onglets : tactical-map, victims, billing, reinforcements…), `duty`, `logbook`, `map` |
| `/personnel` | l'annuaire, les fiches `/personnel/{id}`, `photos`, `qualifications`, `dues`, `expenses`, `map` |
| `/logistics` | `vehicles`, `equipment`, `consumables` |
| `/communication` | `compose`, `alert`, `chat`, `news`, `sms-history` |
| `/documents` | la bibliothèque, `photos` |
| `/clients` | `companies`, `billable-elements` |
| `/organization` | `sections`, `org-chart`, `map` |
| `/statistics` | `dashboard`, `annual-report`, `financial-report`, `reports` |
| `/admin` | paramètres, `references`, `security`, `permissions`, `monitoring`… |
| `/account` | les pages propres à l'utilisateur (charte, notice, données) |

Une place n'a pas de page propre (`/admin`, `/planning`… sont des 404) : le menu renvoie vers ses pages.

### Noms de routes

Au singulier, **séparés par des points**, `resource.action` / `resource.subresource.action` ; kebab-case
au sein d'un segment ; **pas d'abréviations** (`availability`, pas `dispo`) ; chaque route
porte un préfixe de domaine (`photo.album`, pas un nom nu) ; l'ensemble standard de verbes
(`index/store/show/update/destroy`).

### Noms de classes et de fichiers

- Contrôleurs `NomAnglaisAuSingulier + Controller` ; modèles en PascalCase anglais au singulier ;
  services en anglais + `Service` ; Form Requests `Verbe + Nom + Request`.
- Vues : `resources/views/<english-domain>/{index,show,form}.blade.php` ; partiels
  `_name.blade.php` ou `partials/` ; un dossier par domaine.
- Ressources : `ob-<english-domain>[-<page>].(css|js)`.

### Dictionnaire canonique des domaines (français hérité → anglais)

| Hérité | Anglais | | Hérité | Anglais |
| ------------- | --------------- | --- | --------------- | -------------- |
| evenement | event | | organisation | organization |
| vehicule | vehicle | | statistique | statistics |
| materiel | equipment | | habilitation | permissions |
| consommable | consumable | | parametrage | references |
| cotisation | dues | | geolocalisation | geolocation |
| garde | duty | | remplacement | replacement |
| astreinte | on-call | | disponibilite | availability |
| equipe | team | | indisponibilite | unavailability |
| renfort | reinforcement | | bilan | annual-report |
| organigramme | org-chart | | cartographie | map |
| trombinoscope | photo-board | | main-courante | logbook |
| sitac | tactical-map | | cav | reception-centre |

---

## Voir aussi

- [architecture.md](architecture.md) : arborescence des dossiers et responsabilités des couches
- [brand-identity.md](brand-identity.md) : textes visibles par l'utilisateur, couleurs, icônes, images
- [development.md](development.md) : lancer l'application, ressources, outillage
- [CONTRIBUTING.md](../../../.github/CONTRIBUTING.md) : branches, commits, processus de pull request
