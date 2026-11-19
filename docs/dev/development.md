# Development environment

**Single source of truth** for running and developing OpenBrigade: setup,
database, auth, seeding, frontend assets, quality tooling. See
[conventions.md](conventions.md) (how to write code), [architecture.md](architecture.md)
(where things live), [CONTRIBUTING.md](../../.github/CONTRIBUTING.md) (branches, commits, PRs).

**Laravel 12 / PHP 8.4** backed by **MySQL/MariaDB**. Frontend bundled with
**Vite** (npm). Quality enforced by **Pint** (format), **PHPStan/Larastan**
(static analysis), **Pest** (tests).

---

## 1. Setup

### Option A: Docker Compose (recommended)

Requires [Docker](https://docs.docker.com/get-docker/) and Docker Compose.

```bash
cp .env.example.dev .env    # adjust credentials if needed
docker compose --profile dev up -d
```

The stack is split into nested Compose **profiles**: pass `--profile` (or set
`COMPOSE_PROFILES` in `.env`, which `.env.example.dev` defaults to `dev`). With
no profile, `docker compose up` starts nothing.

| Profile   | Services                                       |
| --------- | ---------------------------------------------- |
| `app`     | app only                                       |
| `minimal` | app + db                                       |
| `full`    | app + db + clamav + GlitchTip (error tracking) |
| `dev`     | full + DBGate                                  |

| Service                         | URL / port              | Notes                                         |
| ------------------------------- | ----------------------- | --------------------------------------------- |
| Application (`openbrigade_app`) | <http://localhost:8080> | `APP_PORT`, Apache → port 80                  |
| Database (`openbrigade_db`)     | `localhost:3306`        | MariaDB 11.4, `DB_PORT_EXTERNAL`: `minimal`+ |
| GlitchTip (`..._glitchtip_web`) | <http://localhost:8000> | Error tracking, `GLITCHTIP_PORT`: `full`+    |
| DBGate (`openbrigade_dbgate`)   | <http://localhost:8888> | Web DB browser, `DBGATE_PORT`: `dev` only    |

After the containers are up, run migrations and seed development data:

```bash
docker compose exec app php artisan migrate --seed
docker compose exec app sh -lc "npm ci && npm run build"
```

Stop everything with `docker compose down` (add `-v` to also drop the database
volume).

### Option B: VS Code Dev Container

Requires [VS Code](https://code.visualstudio.com/) and the
[Dev Containers extension](https://marketplace.visualstudio.com/items?itemName=ms-vscode-remote.remote-containers).

1. Open the repository folder in VS Code.
2. Run **Dev Containers: Reopen in Container** (or accept the prompt).
3. The container builds from `.devcontainer/Dockerfile`; the app is forwarded on
   port `8080`.

### Option C: manual

| Dependency      | Version                                                                                          |
| --------------- | ------------------------------------------------------------------------------------------------ |
| PHP             | 8.4 (ext: `mbstring`, `xml`, `ctype`, `json`, `intl`, `pdo_mysql`, `zip`, `gd`; optional `ldap`) |
| Composer        | 2.x                                                                                              |
| Node.js         | 18+ (with npm)                                                                                   |
| MySQL / MariaDB | 5.7+ / 10.3+                                                                                     |
| Web server      | Nginx 1.24+ or Apache 2.4+ (`mod_rewrite`)                                                       |

```bash
composer install
composer pdf-fonts   # once: generates the PDF fonts (needs network; Docker builds do it)
cp .env.example.dev .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve            # http://localhost:8000
```

> OpenBrigade does **not** use the legacy PHP setup wizard. The schema is created
> exclusively by Laravel migrations (see §2).

---

## 2. Database & migrations

Schema owned by Laravel migrations under `database/migrations/`. The first
migration imports the legacy eBrigade baseline; every later one is a
forward-only change on top of it.

```bash
php artisan migrate            # apply pending migrations
php artisan migrate:status     # list applied / pending
php artisan migrate --seed     # migrate then seed
php artisan migrate:fresh --seed   # DROP everything and rebuild (destructive)
```

Full reference, the legacy baseline, the `ob_` table-prefix rule, and the
`legacy:migration:validate` parity command are documented in
[../admin/database-migration.md](../admin/database-migration.md).

---

## 3. Authentication

Authentication reads the **legacy `pompier` table directly**: no separate
`users` table. The Laravel `User` model maps to `pompier`, so existing legacy
accounts log in unchanged.

| Concern             | Location                                                                                 |
| ------------------- | ---------------------------------------------------------------------------------------- |
| Auth provider model | `config/auth.php` → `App\Models\User`                                                    |
| Table mapping       | `app/Models/User.php` → `protected $table = 'pompier'`                                   |
| Login logic         | `app/Services/Auth/AuthService.php`: by `P_EMAIL` or `P_CODE`, requires `P_FIN IS NULL` |

Password checking accepts **both** legacy MD5 hashes and modern `password_hash()`
values. On a successful login against a legacy MD5 hash, the stored hash is
transparently upgraded to a modern one.

### Additional auth stack

Three capabilities layer on top of base login, each documented under
[`docs/security/`](../security/):

| Capability                     | Config               | Service / docs                                                                              |
| ------------------------------ | -------------------- | ------------------------------------------------------------------------------------------- |
| TOTP two-factor (via Fortify)  | `config/fortify.php` | [security/totp.md](../security/totp.md)                                                     |
| LDAP authentication delegation | `config/ldap.php`    | `Auth/LdapAuthService` - [security/ldap.md](../security/ldap.md)                            |
| Password policies              | -                    | `PasswordPolicyService` - [security/password-policies.md](../security/password-policies.md) |

### Reset a password

Local:

```bash
php artisan tinker --execute='App\Models\User::query()->where("P_CODE","admin")->update(["P_MDP"=>Illuminate\Support\Facades\Hash::make("NewStrongPass123!"),"P_PASSWORD_FAILURE"=>null,"P_MDP_EXPIRY"=>null]);'
```

Docker (prefix with `docker compose exec app`), or reset by email by swapping
`where("P_CODE","admin")` for `where("P_EMAIL","admin@mybrigade.org")`.

### Verify which table auth uses

```bash
php artisan tinker --execute='echo (new App\Models\User())->getTable();'   # -> pompier
```

---

## 4. Seeding

```bash
php artisan db:seed                                              # DatabaseSeeder
php artisan db:seed --class=Database\\Seeders\\DevelopmentDataSeeder
```

- `DatabaseSeeder` runs `CoreSeeder` everywhere, then `DevelopmentDataSeeder` in `local`,
  `development` and `testing` only.
- `DevelopmentDataSeeder` runs `DemoScenarioSeeder`: the fictional association "Brigade
  régionale Vallée-Rhône" during a flood crisis (crue de la Drôme). It sets the organisation
  type to *Association de secourisme* and marks the setup wizard done. Dates are relative to
  today, so the crisis is always in progress. Re-running it rebuilds its own data.

  | Data | Content |
  | ---- | ------- |
  | Sections | Direction régionale (900) ▸ Drôme, Ardèche, Isère delegations ▸ 7 antennas |
  | Members | ~60 volunteers with PSC1/PSE1/PSE2 (some expired or expiring), permits, roles |
  | Activities | Regional flood response with 2 departmental reinforcements, emergency shelter, daily crisis cell, main courante; upcoming PSE1 refresher, PSC1 course, trail first-aid post, weekend duty; past exercises. **960008 « Foire de Crest »** (type DPS, added when missing) has every part filled, to see the activity desk full: required positions, an absent member, vehicles, material, 2 reinforcements, options with answers, teams with status, main courante, 4 victims with full assessments and a reception centre, a SITAC drawing (points, perimeter, access line, sector label), files, an accepted quote, a pending replacement |
  | Documents | `DemoDocumentsSeeder`: 7 folders with sub-folders and ~30 sheets (real one-page PDFs) in the Direction régionale library, filed by `secretariat.vr`; rerun alone with `php artisan db:seed --class=Database\\Seeders\\DemoDocumentsSeeder` |
  | Photos | `DemoPhotosSeeder`: 4 albums, 18 generated landscape pictures (GD), filed by `secretariat.vr`; rerun alone with `php artisan db:seed --class=Database\\Seeders\\DemoPhotosSeeder` |
  | Logistics | VPSP, VTU, rescue boats (one broken down, one under service), pumps, generators, camp beds, consumables below minimum |

  Demo logins, all with password `Brigade-Test-2026!`:

  | Login | Profile |
  | ----- | ------- |
  | `dev.manager` | Regional director, Admin group |
  | `secretariat.vr` | Regional secretary (Secrétaire role) |
  | `chef.drome`, `chef.ardeche`, `chef.isere` | Delegation heads (Chef de section role) |
  | `log.drome` | Drôme logistician (Logistique role) |
  | `chef.valence` | Valence antenna head and Drôme trainer |
  | `benevole.valence` | Plain volunteer (Secouriste role) |

  The super-admin account comes from `CoreSeeder`, which prints its password once.

Under Docker, prefix every command with `docker compose exec app`.

---

## 5. Frontend assets (CSS / JS / Vite)

All source lives under `resources/`. **Nothing is loaded from a CDN**: Bootstrap,
FontAwesome, Leaflet, etc. are npm packages bundled by Vite into `public/build/`
(git-ignored). Blade views load bundles via `@vite()`.

### CSS structure (`resources/css/`)

`app.css` is an **import hub only**: never add rules there. Add code to the
matching file, or create `resources/css/<module>.css` and `@import` it at the
bottom of `app.css`.

| File                                                                                           | What goes there                                                        |
| ---------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- |
| `app.css`                                                                                      | Import hub only                                                        |
| `variables.css`                                                                                | Design tokens (`--ob-*`, `--font-size-*`, `--motion-*`)  |
| `base.css`                                                                                     | `body`, resets, global utilities                                       |
| `ob-motion.css`                                                                                | Motion system: Bootstrap timings, enter animations, reduced motion    |
| `ob-card.css`                                                                                  | `<x-ob-card>` / `ob-widget-card`                                       |
| `ob-pagebar.css` / `ob-forms.css` / `ob-objects.css`                                           | Page bar and segmented tabs; fieldset and note; desk objects           |
| `ob-navbar.css` / `ob-sidebar.css` / `ob-window.css`                                           | Shell: navbar, sidebar, rail, content offset (`.ob-content`), windows  |
| `ob-components.css` + `ob-toolbar.css` / `ob-table.css` / `ob-badge.css` / `ob-avatar.css` / … | Reusable `ob-*` components, one file per component                     |
| `ob-<module>.css`                                                                              | One file per feature module (`ob-personnel.css`, `ob-planning.css`, …) |

### JS structure (`resources/js/`)

`app.js` is the single global entry (jQuery + Bootstrap + layout logic: `ob-sidebar.js` rail,
menu search, context pill and theme picker; `ob-shortcuts.js` pins; `ob-windows.js` and
`ob-embed.js` windows). Page-specific
scripts are their own files (`ob-<module>-<page>.js`) loaded with
`@push('scripts') @vite('resources/js/ob-foo.js') @endpush`.

Per-page JS that needs Blade data must read it from a plain (non-module) `<script>`
block: `window.MY_DATA = @json($data);`: the deferred ES module then reads
`window.MY_DATA`.

### Build & dev server

```bash
npm install        # install / update dependencies (also installs Husky hooks)
npm run build      # production build → public/build/
npm run dev        # Vite dev server with hot reload (local only)
```

After a `build`, hard-refresh the browser (Ctrl+Shift+R). After editing Blade
templates under Docker, clear the compiled views:

```bash
docker compose exec app php artisan view:clear
```

> The Vite dev server (`npm run dev`) must be reachable from the browser, so it only
> works when running on the host. Under Docker, use the `build` workflow or expose
> the HMR port in `docker-compose.yml`.

### Navigation menu

Top-level navigation is defined in **`config/navigation.php`** (not the
database), rendered server-side by `NavigationService`. Field reference: inline
comments in that file. Rules:

- An entry names a **route**, never a URL. The highlighted entry follows the route name
  (`active` patterns, most specific wins).
- `permission` and `feature` repeat the route's middleware; `tests/Lint/Navigation/MenuRoutesTest.php`
  fails when they drift. A list of permissions means the route is `permission:0` and the
  controller checks the list.
- Labels are `lang/fr/nav.php` keys, or `vocab` terms that change with the organisation
  type (`lang/fr/vocabulary/{sdis,association,armee,hopital}.php`, helper `vocab()`).
- A group's `owners` lists the role archetypes using it; the others fade (still clickable)
  when the user acts as one role.
- One entry, one page: tabs of a page (e.g. the duty `_tabs` partial) are not menu entries.

---

## 6. Quality tooling

Run before pushing; CI runs the same three steps and fails the build on any error.

```bash
composer pint -- --test     # code style check (drop --test to auto-fix)
composer analyse            # PHPStan / Larastan, level 5
composer test               # Pest test suite
```

```bash
npm run lint-i18n           # hardcoded French text in Blade views (pre-commit hook)
npm run lint-css            # Stylelint: tokens only, specificity <= 0,3,0, no !important (pre-commit hook, CI)
```

Every CSS file declares its cascade layer; colors are `--ob-*` tokens only (hex values live in
`variables.css`).

### Browser tests

Run with `.remote/e2e.sh` (reseeds the stack, then Playwright in its container on the Docker
host) or `npx playwright test` against a disposable stack: the workflows write data.

- Personas: `DemoScenarioSeeder` plus `PersonaSeeder` (chef.garde, salarie.valence, auditeur),
  password `Brigade-Test-2026!`; map in `tests/e2e/support/personas.ts`.
- Runs are headless; screenshots come from the review site (`.remote/review.sh`).
  `.remote/e2e-ui.sh` serves Playwright UI mode (`:9400`) for runs you start yourself; it takes `stop`.
- Login rate limit: the runner clears the `auth` limiter counter of the Playwright host
  (`E2E_RUNNER_IP`, default the Docker host) before each run, since every project replays the
  login test.
- Cancel: `.remote/e2e-cancel.sh` stops the running suite (the `openbrigade_e2e_run` container,
  or the test in the live screen). A new `.remote/e2e.sh` run also stops a leftover one first:
  one run at a time, they share `storage/e2e/results`.
- Each persona logs in once (`storage/e2e/auth`); later runs reuse a saved session that still
  opens the dashboard. When the login rate limit (Sécurité ▸ Renforcement) is hit, the setup
  waits for `Retry-After`.
- `tests/e2e/characterization/crawl.spec.ts` visits every menu page per persona and viewport:
  status, JavaScript errors, overflow; screenshots and axe reports in
  `storage/e2e/reference/{variant}/{viewport}/{login}`.
- Screenshot review: `.remote/review.sh` runs the page gate then `review.spec.ts` (navigation menus, every sidebar page, its tabs, « new » forms, modals and dashboard widgets) on the four Transition / Nuit × desktop / phone projects with four workers. Each screen is captured once (`support/shots.ts` claims it by URL or slug): `storage/e2e/shots/<project>/<slug>.png` + `.json`. Plugins are not captured.
- `tests/e2e/characterization/workflows.spec.ts`: the §6 workflows of the UI migration plan.
- `tests/e2e/reference/mockups`: frozen copy of the Transition mockups (`SHA256SUMS`).

`tests/Lint/<kind>/` holds the rules Pest checks on source files, one folder per kind:
`Blade` (templates compile, no `<style>`), `Html` (balanced desk partials), `I18n` (every
literal `__('file.key')` exists in `lang/fr`), `Navigation` (menu and routes agree), `Release`
(VERSION, config and CHANGELOG agree), `Text` (French typography on `lang/fr`, en dash only for ranges elsewhere), `Url` (`ob:urls:lint`).
Everything else in `tests/Feature` and `tests/Unit` checks behaviour: input in, output out
(response, database, returned value), never how the code is written.

---

## See also

- [conventions.md](conventions.md): binding coding rules and UI component patterns
- [architecture.md](architecture.md): directory layout and layer responsibilities
- [admin/database-migration.md](../admin/database-migration.md): schema, baseline, parity
- [CONTRIBUTING.md](../../.github/CONTRIBUTING.md): branches, commits, PR process
