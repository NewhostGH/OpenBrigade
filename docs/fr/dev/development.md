# Environnement de développement

**Source unique de vérité** pour lancer et développer OpenBrigade : installation,
base de données, authentification, jeux de données, ressources front, outils de qualité. Voir
[conventions.md](conventions.md) (comment écrire le code), [architecture.md](architecture.md)
(où se trouvent les choses), [CONTRIBUTING.md](../../../.github/CONTRIBUTING.md) (branches, commits, pull requests).

**Laravel 13 / PHP 8.4** avec **MySQL/MariaDB**. Front assemblé par
**Vite** (npm). Qualité assurée par **Pint** (format), **PHPStan/Larastan**
(analyse statique), **Pest** (tests).

---

## 1. Installation

### Option A : Docker Compose (recommandée)

Nécessite [Docker](https://docs.docker.com/get-docker/) et Docker Compose.

```bash
cp .env.example .env    # then the development values listed at its top
docker compose --profile dev up -d
```

La pile est répartie en **profils** Compose imbriqués : passez `--profile` (ou définissez
`COMPOSE_PROFILES` dans `.env` : `dev` pour le développement). Sans
profil, `docker compose up` ne démarre rien.

| Profil | Services |
| --------- | ---------------------------------------------- |
| `app` | application seule |
| `minimal` | application + base de données |
| `full` | application + base de données + clamav + GlitchTip (suivi des erreurs) |
| `dev` | full + Mailpit + DBGate |
| `ldap` | contrôleur de domaine Samba AD, ajouté à un autre profil : `COMPOSE_PROFILES=dev,ldap` ([../security/ldap.md](../security/ldap.md#tester-avec-active-directory)) |

| Service | URL / port | Remarques |
| ------------------------------- | ----------------------- | ----------------------------------------------- |
| Application (`openbrigade_app`) | <http://localhost:8080> | `OB_APP_PORT`, Apache → port 80 |
| Base de données (`openbrigade_db`) | `localhost:3306` | MariaDB 11.4, `OB_DB_PORT_EXTERNAL` : `minimal` et plus |
| GlitchTip (`..._glitchtip_web`) | <http://localhost:8000> | Suivi des erreurs, `OB_GLITCHTIP_PORT` : `full` et plus |
| DBGate (`openbrigade_dbgate`) | <http://localhost:8888> | Navigateur web de base de données, `OB_DBGATE_PORT` : `dev` uniquement |

Une fois les conteneurs démarrés, lancez les migrations et chargez les données de développement :

```bash
docker compose exec app php artisan migrate --seed
docker compose exec app sh -lc "npm ci && npm run build"
```

Arrêtez tout avec `docker compose down` (ajoutez `-v` pour supprimer aussi le volume
de la base de données).

### Option B : installation manuelle

| Dépendance | Version |
| --------------- | ------------------------------------------------------------------------------------------------ |
| PHP | 8.4 (ext : `mbstring`, `xml`, `ctype`, `json`, `intl`, `pdo_mysql`, `zip`, `gd` ; `ldap` facultative) |
| Composer | 2.x |
| Node.js | 18+ (avec npm) |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Serveur web | Nginx 1.24+ ou Apache 2.4+ (`mod_rewrite`) |

```bash
composer install
composer pdf-fonts   # once: generates the PDF fonts (needs network; Docker builds do it)
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve            # http://localhost:8000
```

> OpenBrigade n'utilise **pas** l'ancien assistant d'installation PHP. Le schéma est créé
> exclusivement par les migrations Laravel (voir §2).

---

## 2. Base de données et migrations

Le schéma appartient aux migrations Laravel sous `database/migrations/`. La première
migration importe la base eBrigade héritée ; chacune des suivantes est une
modification à sens unique par-dessus.

```bash
php artisan migrate            # apply pending migrations
php artisan migrate:status     # list applied / pending
php artisan migrate --seed     # migrate then seed
php artisan migrate:fresh --seed   # DROP everything and rebuild (destructive)
```

Les migrations de version, la règle du préfixe `ob_` des tables et l'import eBrigade sont documentés dans
[../admin/database-migration.md](../admin/database-migration.md).

---

## 3. Authentification

L'authentification lit **directement la table héritée `pompier`** : pas de table
`users` distincte. Le modèle Laravel `User` correspond à `pompier`, de sorte que les comptes
hérités existants se connectent sans changement.

| Sujet | Emplacement |
| ------------------- | ----------------------------------------------------------------------------------------- |
| Modèle du fournisseur d'authentification | `config/auth.php` → `App\Models\User` |
| Correspondance de table | `app/Models/User.php` → `protected $table = 'pompier'` |
| Logique de connexion | `app/Services/Auth/AuthService.php` : par `P_EMAIL` ou `P_CODE`, exige `P_FIN IS NULL` |

La vérification du mot de passe accepte **à la fois** les anciens hachages MD5 et les valeurs
modernes de `password_hash()`. Après une connexion réussie avec un hachage MD5 hérité, le hachage
enregistré est remplacé de façon transparente par un hachage moderne.

### Pile d'authentification supplémentaire

Trois fonctionnalités s'ajoutent à la connexion de base, chacune documentée sous
[`docs/security/`](../../security/) :

| Fonctionnalité | Configuration | Service / documentation |
| ------------------------------ | -------------------- | ------------------------------------------------------------------------------------------- |
| Double authentification TOTP (via Fortify) | `config/fortify.php` | [security/totp.md](../security/totp.md) |
| Délégation de l'authentification à LDAP | `config/ldap.php` | `Auth/LdapAuthService` - [security/ldap.md](../security/ldap.md) |
| Politiques de mot de passe | - | `PasswordPolicyService` - [security/password-policies.md](../security/password-policies.md) |

### Réinitialiser un mot de passe

En local :

```bash
php artisan tinker --execute='App\Models\User::query()->where("P_CODE","admin")->update(["P_MDP"=>Illuminate\Support\Facades\Hash::make("NewStrongPass123!"),"P_PASSWORD_FAILURE"=>null,"P_MDP_EXPIRY"=>null]);'
```

Sous Docker (préfixez avec `docker compose exec app`), ou réinitialisez par e-mail en remplaçant
`where("P_CODE","admin")` par `where("P_EMAIL","admin@mybrigade.org")`.

### Vérifier quelle table l'authentification utilise

```bash
php artisan tinker --execute='echo (new App\Models\User())->getTable();'   # -> pompier
```

---

## 4. Jeux de données

```bash
php artisan db:seed                                              # DatabaseSeeder
php artisan db:seed --class=Database\\Seeders\\DevelopmentDataSeeder
```

- `DatabaseSeeder` exécute `CoreSeeder` partout, puis `DevelopmentDataSeeder` uniquement dans
  les environnements `local`, `development` et `testing`.
- `DevelopmentDataSeeder` exécute `DemoScenarioSeeder` : l'association fictive « Brigade
  régionale Vallée-Rhône » pendant une crise d'inondation (crue de la Drôme). Il règle le type
  d'organisation sur *Association de secourisme* et marque l'assistant d'installation comme terminé. Les dates sont relatives à
  aujourd'hui, la crise est donc toujours en cours. Le relancer reconstruit ses propres données.

  | Données | Contenu |
  | ---- | ------- |
  | Sections | Direction régionale (900) ▸ délégations Drôme, Ardèche, Isère ▸ 7 antennes |
  | Membres | ~60 bénévoles avec PSC1/PSE1/PSE2 (certains expirés ou bientôt expirés), permis, rôles |
  | Activités | Réponse régionale à l'inondation avec 2 renforts départementaux, hébergement d'urgence, cellule de crise quotidienne, main courante ; remise à niveau PSE1, formation PSC1, poste de secours de trail et garde de week-end à venir ; exercices passés. **960008 « Foire de Crest »** (type DPS, ajoutée si elle manque) a toutes ses parties renseignées, pour voir le bureau d'activité au complet : postes requis, un membre absent, véhicules, matériel, 2 renforts, options avec réponses, équipes avec statut, main courante, 4 victimes avec bilans complets et un centre d'accueil, un dessin SITAC (points, périmètre, ligne d'accès, étiquette de secteur), fichiers, un devis accepté, un remplacement en attente |
  | Documents | `DemoDocumentsSeeder` : 7 dossiers avec sous-dossiers et ~30 fiches (vrais PDF d'une page) dans la bibliothèque de la Direction régionale, classées par `secretariat.vr` ; relancez-le seul avec `php artisan db:seed --class=Database\\Seeders\\DemoDocumentsSeeder` |
  | Photos | `DemoPhotosSeeder` : 4 albums, 18 images de paysage générées (GD), classées par `secretariat.vr` ; relancez-le seul avec `php artisan db:seed --class=Database\\Seeders\\DemoPhotosSeeder` |
  | Logistique | VPSP, VTU, bateaux de sauvetage (un en panne, un en révision), pompes, groupes électrogènes, lits de camp, consommables sous le minimum |

  Identifiants de démonstration, tous avec le mot de passe `Brigade-Test-2026!` :

  | Identifiant | Profil |
  | ----- | ------- |
  | `dev.manager` | Directeur régional, groupe Admin |
  | `secretariat.vr` | Secrétaire régional (rôle Secrétaire) |
  | `chef.drome`, `chef.ardeche`, `chef.isere` | Chefs de délégation (rôle Chef de section) |
  | `log.drome` | Logisticien de la Drôme (rôle Logistique) |
  | `chef.valence` | Chef de l'antenne de Valence et formateur de la Drôme |
  | `benevole.valence` | Simple bénévole (rôle Secouriste) |

  Le compte super-administrateur vient de `CoreSeeder`, qui affiche son mot de passe une seule fois.

Sous Docker, préfixez chaque commande avec `docker compose exec app`.

---

## 5. Ressources front (CSS / JS / Vite)

Toutes les sources se trouvent sous `resources/`. **Rien n'est chargé depuis un CDN** : Bootstrap,
FontAwesome, Leaflet, etc. sont des paquets npm assemblés par Vite dans `public/build/`
(ignoré par git). Les vues Blade chargent les bundles via `@vite()`.

### Structure du CSS (`resources/css/`)

`app.css` n'est qu'un **point d'import** : n'y ajoutez jamais de règles. Ajoutez le code au
fichier correspondant, ou créez `resources/css/<module>.css` et importez-le avec `@import` en bas de
`app.css`.

| Fichier | Ce qu'il contient |
| ---------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- |
| `app.css` | Point d'import uniquement |
| `variables.css` | Jetons de design (`--ob-*`, `--font-size-*`, `--motion-*`) |
| `base.css` | `body`, réinitialisations, utilitaires globaux |
| `ob-motion.css` | Système de mouvement : durées Bootstrap, animations d'entrée, réduction des animations |
| `ob-card.css` | `<x-ob-card>` / `ob-widget-card` |
| `ob-pagebar.css` / `ob-forms.css` / `ob-objects.css` | Barre de page et onglets segmentés ; fieldset et note ; objets de bureau |
| `ob-navbar.css` / `ob-sidebar.css` / `ob-window.css` | Enveloppe : barre de navigation, barre latérale, rail, décalage du contenu (`.ob-content`), fenêtres |
| `ob-components.css` + `ob-toolbar.css` / `ob-table.css` / `ob-badge.css` / `ob-avatar.css` / … | Composants `ob-*` réutilisables, un fichier par composant |
| `ob-<module>.css` | Un fichier par module fonctionnel (`ob-personnel.css`, `ob-planning.css`, …) |

### Structure du JS (`resources/js/`)

`app.js` est l'unique point d'entrée global (jQuery + Bootstrap + logique de mise en page : rail de `ob-sidebar.js`,
recherche dans le menu, pastille de contexte et sélecteur de thème ; épingles de `ob-shortcuts.js` ; fenêtres de `ob-windows.js` et
`ob-embed.js`). Les scripts propres à une page sont des fichiers à part (`ob-<module>-<page>.js`) chargés avec
`@push('scripts') @vite('resources/js/ob-foo.js') @endpush`.

Le JS d'une page qui a besoin de données Blade doit les lire dans un bloc `<script>` simple (non module) :
`window.MY_DATA = @json($data);` : le module ES différé lit ensuite
`window.MY_DATA`.

### Build et serveur de développement

```bash
npm install        # install / update dependencies (also installs Husky hooks)
npm run build      # production build → public/build/
npm run dev        # Vite dev server with hot reload (local only)
```

Après un `build`, rafraîchissez le navigateur sans cache (Ctrl+Maj+R). Après modification de
templates Blade sous Docker, videz les vues compilées :

```bash
docker compose exec app php artisan view:clear
```

> Le serveur de développement Vite (`npm run dev`) doit être joignable depuis le navigateur : il ne
> fonctionne donc que sur l'hôte. Sous Docker, utilisez le flux `build` ou exposez
> le port HMR dans `docker-compose.yml`.

### Menu de navigation

La navigation de premier niveau est définie dans **`config/navigation.php`** (pas dans la
base de données) et affichée côté serveur par `NavigationService`. Référence des champs : commentaires
en ligne de ce fichier. Règles :

- Une entrée nomme une **route**, jamais une URL. L'entrée mise en évidence suit le nom de la route
  (motifs `active`, le plus spécifique l'emporte).
- `permission` et `feature` reprennent le middleware de la route ; `tests/Lint/Navigation/MenuRoutesTest.php`
  échoue en cas de divergence. Une liste de droits signifie que la route est `permission:0` et que le
  contrôleur vérifie la liste.
- Les libellés sont des clés de `lang/fr/nav.php`, ou des termes `vocab` qui changent selon le type
  d'organisation (`lang/fr/vocabulary/{sdis,association,armee,hopital}.php`, assistant `vocab()`).
- Les `owners` d'un groupe listent les archétypes de rôle qui l'utilisent ; les autres sont estompés (toujours cliquables)
  quand l'utilisateur agit sous un seul rôle.
- Une entrée, une page : les onglets d'une page (par exemple le partiel `_tabs` de la garde) ne sont pas des entrées de menu.

---

## 6. Outils de qualité

Lancez-les avant de pousser ; la CI exécute les mêmes étapes et fait échouer le build à la moindre erreur.

```bash
composer pint -- --test     # code style check (drop --test to auto-fix)
composer analyse            # PHPStan / Larastan, level 5
composer test               # Pest test suite
composer license            # GNU GPL v2 notice on every source file (php scripts/license-header.php --fix adds it)
```

```bash
npm run lint-i18n           # hardcoded French text in Blade views (pre-commit hook)
npm run lint-css            # Stylelint: tokens only, specificity <= 0,3,0, no !important (pre-commit hook, CI)
```

Chaque fichier CSS déclare sa couche de cascade ; les couleurs sont uniquement des jetons `--ob-*` (les valeurs hexadécimales vivent dans
`variables.css`).

### Tests navigateur

Lancez `npm run e2e` (Playwright) sur une pile jetable, jamais sur une pile réelle : les parcours
écrivent des données. `E2E_BASE_URL` désigne la pile (par défaut `http://localhost:8080`), `E2E_VARIANTS`
les thèmes (par défaut `transition,nuit`, chacun en taille téléphone, tablette et ordinateur). Réinitialisez les données de la pile avant un lancement (`php artisan db:seed`, puis `php artisan db:seed --class=PersonaSeeder` :
`db:seed` seul supprime les identifiants des personas), puis `php artisan cache:clear`.

- Personas : `DemoScenarioSeeder` plus `PersonaSeeder` (chef.garde, salarie.valence, auditeur),
  mot de passe `Brigade-Test-2026!` ; correspondance dans `tests/e2e/support/personas.ts`.
- Les exécutions sont sans interface ; `npx playwright test --ui` ouvre le mode interface de Playwright.
- Limite de tentatives de connexion : l'exécuteur remet à zéro le compteur du limiteur `auth` de l'hôte Playwright
  (`E2E_RUNNER_IP`, par défaut l'hôte Docker) avant chaque exécution, puisque chaque projet rejoue le
  test de connexion.
- Une exécution à la fois : les exécutions partagent `storage/e2e/results`.
- Chaque persona se connecte une fois (`storage/e2e/auth`) ; les exécutions suivantes réutilisent une session enregistrée qui ouvre encore
  le tableau de bord. Quand la limite de tentatives de connexion (Sécurité ▸ Renforcement) est atteinte, l'initialisation
  attend le `Retry-After`.
- `tests/e2e/characterization/crawl.spec.ts` visite chaque page de menu par persona et par fenêtre d'affichage :
  statut, erreurs JavaScript, débordement ; captures d'écran et rapports axe dans
  `storage/e2e/reference/{variant}/{viewport}/{login}`.
- Revue des captures : `E2E_REVIEW=1 npm run e2e -- review.spec` lance `review.spec.ts` (menus de navigation, chaque page de la barre latérale, ses onglets, formulaires « nouveau », modales et widgets du tableau de bord) sur les quatre projets Transition / Nuit × ordinateur / téléphone avec quatre workers. Chaque écran est capturé une seule fois (`support/shots.ts` le réserve par URL ou par slug) : `storage/e2e/shots/<project>/<slug>.png` + `.json`. Les extensions ne sont pas capturées.
- `tests/e2e/characterization/workflows.spec.ts` : les principaux parcours, de bout en bout.
- `tests/e2e/reference/mockups` : copie figée des maquettes Transition (`SHA256SUMS`).

`tests/Lint/<kind>/` contient les règles que Pest vérifie sur les fichiers source, un dossier par type :
`Blade` (les templates compilent, pas de `<style>`), `Html` (partiels de bureau équilibrés), `I18n` (chaque
`__('file.key')` littéral existe dans `lang/fr`), `Navigation` (le menu et les routes concordent), `Release`
(VERSION, config et CHANGELOG concordent), `Text` (typographie française dans `lang/fr`, tiret demi-cadratin uniquement pour les plages ailleurs), `Url` (`ob:urls:lint`).
Tout le reste dans `tests/Feature` et `tests/Unit` vérifie un comportement : entrée, sortie
(réponse, base de données, valeur renvoyée), jamais la façon dont le code est écrit.

---

## Voir aussi

- [conventions.md](conventions.md) : règles de code contraignantes et modèles de composants d'interface
- [architecture.md](architecture.md) : organisation des dossiers et responsabilités des couches
- [admin/database-migration.md](../admin/database-migration.md) : schéma, base de départ, parité
- [CONTRIBUTING.md](../../../.github/CONTRIBUTING.md) : branches, commits, processus de pull request
