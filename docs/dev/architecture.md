# Architecture & project structure

**Single source of truth for where things live.** Standard Laravel 12 app;
legacy eBrigade pages are migrated in menu by menu, served through the legacy
bridge until ported (see §Legacy bridge).

Companion docs: [conventions.md](conventions.md) (how to write code),
[development.md](development.md) (how to run it).

---

## Top-level layout

```files
app/            Application code (HTTP, models, services, console)
bootstrap/      Framework bootstrap (app.php, cache)
config/         Configuration (see below)
database/       Migrations, seeders, factories, legacy baseline
docs/           Documentation (dev/, admin/, user/)
public/         Web root; Vite build output in public/build/
resources/      Blade views, CSS and JS source (bundled by Vite)
routes/         web.php, api.php, console.php, web_legacy_bridge.php
storage/        Logs, cache, sessions, uploaded files, DB backups
tests/          Pest tests (Feature/, Unit/)
archive/        Frozen legacy eBrigade app (archive/legacy_app/): read-only
.github/        CI, issue/PR templates, CONTRIBUTING, TODO
```

## `app/`

```files
app/
├── Console/Commands/      Artisan commands (e.g. RunAutomaticBackup)
├── Exceptions/            Custom exceptions / handler
├── Http/
│   ├── Controllers/       Request handlers, one per domain (PersonnelController, …)
│   │   └── Legacy/        LegacyBridgeController: serves not-yet-migrated pages
│   ├── Middleware/        e.g. permission middleware
│   └── Requests/          Form Request validation (e.g. Auth/LoginRequest)
├── Models/
│   ├── Concerns/          Shared traits (HasAvatar) for models on the same table
│   └── Pivots/            Custom pivot models (EvenementParticipation)
├── Providers/             Service providers
└── Services/              Business logic layer (see below)
```

### Layer responsibilities

- **Controllers**: thin: validate, delegate to a service/model, return a view or
  redirect. No raw SQL, no business logic (see [conventions.md](conventions.md) §3).
- **Services** (`app/Services/`): reusable business logic; implement
  `ServiceInterface` where appropriate.
- **Models**: Eloquent; derived values live here as accessors. Two models may map to
  the same legacy table: shared behavior goes in a `Concerns/` trait.

  | Service                  | Responsibility                                                                                                                             |
  | ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------ |
  | `Auth/AuthService`       | Login against `pompier`, legacy-hash upgrade                                                                                               |
  | `Auth/LdapAuthService`   | LDAP authentication delegation (see [../security/ldap.md](../security/ldap.md))                                                            |
  | `OrganizationService`   | Organigramme read model: active sections as a tree with chief, member count and member list (`orgTree`)                                                |
  | `NavigationService`      | Render `config/navigation.php`: permission + feature filtering, active entry by route name, role fading                                   |
  | `FeatureService`         | Read/toggle feature-module flags (`ob_feature`), kept in sync with legacy `configuration`                                                  |
  | `DashboardService`       | Aggregate dashboard widget data                                                                                                            |
  | `BrigadeService`         | Brigade identity / global settings                                                                                                         |
  | `PermissionResolver`     | Section-scoped, ceiling-based permission resolution (see CONVENTIONS §9)                                                                   |
  | `SectionScopeService`    | Data-isolation authority for `multi_site`: per-request visible section set (see CONVENTIONS §10)                                          |
  | `PasswordPolicyService`  | Per-group password policy (length, expiry, attempts, blocklist): see [../security/password-policies.md](../security/password-policies.md) |
  | `DocumentService`        | Document library: folders/files for a section (uses `DocumentAclService`)                                                                 |
  | `DocumentAclService`     | Per-folder document ACL resolution (principal sets + ancestor chain)                                                                       |
  | `NotificationService`    | Mail/SMS transport and the `mail_allowed` switch; plain-text mail for account messages (password reset)                                    |
  | `NotificationEngine`     | HTML notifications (`raise(event, NotificationContext)`): targets, templates with `##tags##`, layout, `ob_mail_queue` + `SendQueuedMail` job |
  | `DutyRosterService`       | Duty roster (tableau de garde): monthly GAR activities per duty type, shifts, required competences, rotation, publish/hide/delete |
  | `DutyBoardService`        | Magnetic duty boards: day crew board (seats, people present, astreinte band), week whiteboard (days × shifts), month whiteboard (calendar grid); moves in `DutyBoardController` |
  | `MainCouranteService`     | Main courante as the log of the day: one MC activity per section and day, opened by its first entry, dropped with its last; entries linked to an activity (`ob_log_link`); `ob:main-courante:group` regroups older entries (reversible) |
  | `DutyAutoFillService`     | "Remplir" a duty roster: competence slots, availability per half-day, legacy select_pid scoring |
  | `ActivityStatisticsService` | Activity statistics: fields per activity type (`type_bilan`, numbered, last one deletable), values per main activity (`bilan_evenement`), rights (15, chief, AH participants) |
  | `EventConsumableService`  | Consumables used on an activity (`evenement_consommable`): from a stock (decrement, capped, returned on removal) or by type alone, reinforcement lines included |
  | `PersonalDataService`     | GDPR: member data export (JSON), anonymisation of former members, retention purge of members and victim identities (`gdpr:purge`, config 174-175), see [../admin/gdpr.md](../admin/gdpr.md) |
  | `VictimService`           | Victims (`victime`, numbered per activity, initials unless `store_confidential_data`), interventions (`evenement_log` I + `intervention_equipe`), reception centres (`centre_accueil_victime`), PSE/PSSP assessment from `bilan_victime_*`, statistics raised from `type_bilan.VICTIME_DETAIL` (never lowered) |
  | `SelfRegistrationService` | A member registers himself to an activity or unregisters (permission 39): type takes personnel, not closed/cancelled/over, section family or open to all, not already registered on the activity family, photo rule |
  | `EventDeletionService`    | Deleting an activity removes every row keyed by its number (training records and expense notes detached); `nextCode()` skips numbers still used by orphan rows |
  | `SitacService`            | SITAC board of an activity (live positions in `geolocalisation`: Q teams + `evenement_equipe.IS_ID` status, I interventions, C victim centres; E = activity position, zoom only; legacy F flags / 1-4 traces not shown), view 76, edit 15/chiefs, types flagged `TE_MAP`; `logged()` freezes the SITAC at each main courante entry |
  | `SitacDrawingService`     | SITAC drawing (`ob_sitac_feature`: point, line, area, text; `symbol` = code of the graphic chart, style keys color / width / rotation / size / planned / level / code / position / time; GeoJSON in [lng, lat], soft delete for undo) and frozen situations (`ob_sitac_snapshot`, GeoJSON FeatureCollection with the live positions) |
  | `SitacPrintService`       | SITAC A3 print: the map image captured by the page (`js/ob-sitac-print.js`: base canvas + markers, north up) laid out by `PdfService::compose()` with title block, north arrow, scale bar and legend |
  | `DpsSizingService`        | DPS sizing (RNMSC-DPS grid, port of CalcRIS): RIS, DPS type, first-aiders, sectors/posts/teams/pairs, saved in `evenement_facturation` (dim*) and `evenement.E_NB_DPS`; types flagged `TE_DPS` |
  | `ChatService`             | Communication ▸ Chat (`chat`, permission 51): general room, section rooms (members only) and direct rooms (`C_ROOM` = `all`, `s<id>`, `d<low>-<high>`), polling, last 200 kept per room, presence in the cache, unread counter per room (`ob_chat_room_read`), `chat.message` e-mail (62, general room only), delete with 14 |
  | `AttachmentService`       | Files attached to members (2), vehicles (17), equipment (70), activities (15/47/chief): `document` rows, security levels (`document_security`), `storage/app/private/attachments/{kind}/{id}`, eBrigade `user-data/files_*` read as fallback |
  | `MessageBoardService`     | Tableau d'affichage (`message`): news (16) and instructions (8) per section, duration, type, attachment (`storage/app/messages/{id}`), HTML text through `EmailHtmlSanitizer`, `information.publiee` e-mail |
  | `DutyStaffingService`     | "Composer la garde" grid of a GAR activity: members of the organising tree with availability and absences per shift, registration sync (permission 6 or chief) |
  | `QualificationService`    | Who may edit a competence (`poste.F_ID` in the member's section, or self when `PS_USER_MODIFIABLE`) and the bulk entry of one competence for many members |
  | `VehicleSeatService`      | Crew seats per shift (`evenement_piquets_feu`): roles per vehicle type, one seat per person, automatic seating |
  | `EventBillingService`     | Activity billing (`evenement_facturation*`): quote, invoice, reminder, payment, lines with optional VAT, numbering, stage |
  | `BillingReportService`    | Statistiques ▸ Bilan financier ▸ Facturation (tab, `/statistics/financial-report?tab=billing`): the legacy export-sql.php billing reports (typed columns, money totals) |
  | `AttestationService`      | Training and fiscal attestations, membership receipt and dues invoice as page texts for `ob-pdf-attestation.js` (letterhead, section signature) |
  | `MemberLetterService`     | Letter to a new member from its model (unified editor), server PDF |
  | `EventDocumentService`    | Documents printed from an activity (attendance sheet, call-ups…): one method per kind in `KINDS`, pages for `ob-pdf-attestation.js` |
  | `VehicleKeyService`       | Key board of Véhicules: vehicles out on a running activity or taken by hand (`ob_vehicle_checkout`), take / hang back |
  | `BulletinService`         | Bulletin de renseignement: operational summary of a period as tables, rendered by `PdfService` |
  | `ExpenseNoteService`      | Expense notes (`note_de_frais*`): lines, numbering, workflow CRE→ATTV→VAL/VAL1→VAL2→REMB, rejection, receipts, engine notifications, report filters and export columns, PDF data for `ob-pdf-expense.js` |
  | `PostalCodeService`       | Postal codes (`ob_postal_code`): GeoNames import per country, suggestions for the address fields |
  | `GeocodingService`        | Nominatim geocoding of activities, sections and members (`geolocalisation`), queued `GeocodeAddress` job, 1 request/s, `geo:geocode` |
  | `EquipmentService`        | Equipment add / edit / delete: lots and their contents, vehicle placement, position stamp, rights (70, 24, 19) |
  | `ReplacementService`      | Replacements: request / accept / refuse / approve / reject, candidates, swap on approval (participation, crew seats), notification |
  | `OnCallService`           | On-call periods (`astreinte`) add / edit / delete, role from the section roles (`ob_group`), permission 26 |
  | `CompanyService`          | Clients add / edit / delete and responsables (`company_role`), rights 29 / 45 / 19+37, Particulier (C_ID 0) protected |
  | `ConsumableService`       | Consumable stocks add / edit / delete (71), best-before for expiring types, activity movements kept |
  | `ReportBuilderService`    | Statistiques ▸ Rapports: query builder in plain French: validates and runs version-2 definitions (fields with a calculation, AND/OR filters, any number of groupings, several sort keys, limit, panel) over `App\Support\Reports\ReportCatalogue` (subjects: base query, whitelisted column expressions, preset filters, section and date columns) and `ReportVocabulary` (calculations and operators by type). No user text reaches SQL: values are bound, `sql()` only renders a read-only copy for display. Saved reports `ob_report`. New report data: add a subject or a column there, labels in `lang/fr/reports.php` (`col.*`, `agg.*`, `op.*`). UI: `js/ob-report-builder.js` draws the rows from a blueprint (no French in the script) |
  | `DiplomaService`          | Diplomas: layout per competence and level (`diplome_param`), background image, print modes, page texts for `ob-pdf-diploma.js` |
  | `TrainingResultService`   | Training results: trainees, passed / diploma number / validity, `personnel_formation` + `qualification`, hierarchy prolongation, notifications |
  | `ConventionService`       | Activity conventions: template per type, ##tags## of the activity, editable copy (`ob_event_convention`), server PDF on the section's convention model (`DocumentModelService`) |
  | `MessageComposerService` | Communication ▸ Écrire un message and Alerte: recipients in visible sections (alert filters: section tree, competence, availability), e-mail via `NotificationEngine::compose`, SMS + `smslog` |
  | `EventNotificationService` | When activity notifications are raised (legacy `evenement_notify.php`) and their context; content and recipients come from the engine |
  | `NotificationSubscriptionService`| Member opt-outs per notification type (`notification_block`): senders call `wants(P_ID, F_ID)` before mailing                      |
  | `SectionRoleService`     | Section responsables: holders of organigramme roles (`ob_user_assignment`) per section, candidates, assign/revoke                           |
  | `PreferenceService`      | Member preferences (`personnel_preferences`, `P_FAVORITE_SECTION`): section order, dashboard (set from Personnaliser), favorite section, theme (17) and sidebar rail (18) saved by `UiPreferenceController` (`POST /preferences/ui`) |
  | `StatisticsDashboardService` | Napkin figures of a section and year (statistics page and home widget `napkin`); top participants follow the dashboard « number of items » choice |
  | `AnnualReportService` | Bilan annuel: the three worksheets of a section set and a year as blocks (`heading`, `kpis`, `chart`, `table`); labels in `lang/fr/bilan.php` |
  | `AnnualReportPdfService` | The same blocks as a real PDF through `PdfService::html()` (route `statistics.annual-report.pdf`) |
  | `StatisticsHealthService` | Dashboard napkin indicators of a section (team, participation, fill rate, skills, fleet, stock, dues, what waits for a decision) |
  | `PdfService`             | Server PDF engine (tc-lib-pdf): HTML or ruled table → PDF bytes, `compose()` for free drawing (any format, e.g. A3), download response; `TableExportService::toPdf()` for lists |
  | `PlanningSheetPdfService` | Disponibilités (week) and Repos (month) as ruled PDF tables with period codes |
  | `PrintPdfService`        | Printable documents as PDFs: Horaires week, calendar, monthly on-call report, event report |
  | `TableExportService`     | Universal XLSX / CSV / PDF export                                                                                                                |
  | `ICalExportService`      | iCal export                                                                                                                                |
  | `PersonnelExportService` | vCard / PDF data (livret: rendered client-side with pdf-lib + section letterhead); member card records for the server card PDF (`DocumentModelService::renderCards`)                                         |

## `config/`

| File                                                      | Purpose                                                                                           |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `app.php`                                                 | Application identity (name, env, debug, URL)                                                      |
| `auth.php`                                                | Auth guards/providers: `users` provider → `App\Models\User` (table `pompier`)                    |
| `fortify.php`                                             | Laravel Fortify config: enables TOTP two-factor (see [../security/totp.md](../security/totp.md)) |
| `ldap.php`                                                | LDAP connections + auth settings (see [../security/ldap.md](../security/ldap.md))                 |
| `habilitations.php`                                       | Obsolete-feature list for the permission matrices (SSOT for those)                                |
| `documents.php`                                           | Document library: storage subpath, supported extensions, size cap, feature IDs                   |
| `brigade.php`                                             | Brigade-specific settings (version, features)                                                     |
| `personnel.php`                                           | Personnel lookup maps (statuts, badges, civilités): SSOT for those                               |
| `navigation.php`                                          | Top-level menu definition (rendered by `NavigationService`)                                       |
| `legacy_bridge.php`                                       | Which legacy `.php` pages the bridge still serves                                                 |
| `backup.php`                                              | Backup destination, schedule, retention                                                           |
| `database.php`                                            | Connections (default + optional `legacy` for parity validation)                                   |
| `cache.php` / `queue.php` / `session.php` / `logging.php` | Framework subsystems                                                                              |

> New lookup maps and external URLs belong in `config/` (SSOT, rule 1): never inline.

## `database/`

```files
database/
├── migrations/
│   ├── 2026_05_06_..._migrate_legacy_5_5_to_openbrigade_6_0_0.php   Baseline import
│   ├── 2026_05_07_..._create_sessions_table.php
│   ├── 2026_05_12_..._convert_database_to_utf8.php
│   ├── 2026_05_28_..._create_user_shortcuts_table.php  (ob_user_shortcuts)
│   ├── 2026_06_04_..._alter_qualification_q_val_to_varchar.php
│   ├── 2026_06_08_..._create_ob_backup_settings_table.php
│   ├── 2026_06_08_..._create_ob_habilitation_tables.php + ..._backfill_ob_habilitations_from_legacy.php
│   ├── 2026_06_09_..._create_ob_personnel_assignments.php + ..._backfill_ob_personnel_assignments.php
│   ├── 2026_06_09_..._add_urgence_person_id_to_pompier.php
│   ├── 2026_06_09_..._create_ob_feature.php + ..._backfill_ob_feature_from_configuration.php
│   ├── 2026_06_11_..._create_ob_dashboard_layout_table.php + ..._extend_ob_acl.php
│   ├── 2026_06_12_..._create_ob_document_acl.php
│   ├── 2026_06_13_..._create_ob_password_policy_table.php
│   ├── 2026_06_13_..._add_totp_support.php
│   ├── 2026_06_13_..._create_ldap_domains.php
│   └── legacy/
│       └── reference.sql        Legacy schema reference (parity validation source)
├── seeders/                     DatabaseSeeder, DevelopmentDataSeeder
└── factories/                   Model factories
```

- The schema is **forward-only** after the baseline. Native tables are prefixed `ob_`
  (rule 2); legacy tables keep their original names.
- See [../admin/database-migration.md](../admin/database-migration.md) for the
  migration workflow and `legacy:migration:validate` parity command.

## `routes/`

| File                    | Responses                                                          |
| ----------------------- | ------------------------------------------------------------------ |
| `web.php`               | Native HTML routes (the migrated app)                              |
| `api.php`               | JSON API routes                                                    |
| `console.php`           | Closure-based Artisan commands (incl. `legacy:migration:validate`) |
| `web_legacy_bridge.php` | Bridge routes for pages not yet migrated                           |

## `resources/`

```files
resources/
├── views/
│   ├── layout/          app, navbar, sidebar shells
│   ├── components/      ob-breadcrumb, ob-toolbar, ob-commandbar, ob-table
│   ├── <module>/        One English folder per domain (personnel, event, vehicle, …; see CONVENTIONS §11)
│   └── admin/           Settings, parametrage, habilitations, backup, maintenance
├── css/                 app.css import hub + per-module ob-*.css (Vite)
└── js/                  app.js global entry + per-page ob-*.js (Vite)
```

Asset structure and the build pipeline are documented in
[development.md](development.md) §5.

## `storage/`

- `logs/`: application logs
- `framework/`: cache, sessions, compiled views
- `app/backups/`: database dumps written by the backup feature
- `app/private/documents/{S_ID}/{DF_ID}/`: document-library files (auth-gated via `DocumentController`)
- `app/private/profile_pictures/`: personnel portrait photos (auth-gated via `PersonnelController::photo()`)
- `app/private/document-models/{id}/`: background (image or PDF) of a document model (#118); the old `sections/{S_ID}/pdf/` letterheads were copied there
- `app/private/sections/{S_ID}/images/`: section badge images (auth-gated via `OrganizationController`)
- `app/photos/{S_ID}/{album_id}/`: photo-album images (auth-gated via `PhotoController::photoServe()`)

### Public vs private storage policy

**`public/`** only contains files with no expectation of privacy (UI assets,
default avatars, app-bundled PDFs):

| Path             | Contents                                                               |
| ---------------- | ---------------------------------------------------------------------- |
| `public/build/`  | Vite-compiled JS/CSS bundles                                           |
| `public/images/` | App UI images (`boy.png`, `girl.png`, `autre.png`, grade icons, theme) |
| `public/pdf/`    | App-bundled PDF templates (`pdf_page.pdf`)                             |

**Everything user-uploaded goes into `storage/app/private/…`** and is served exclusively
through an authenticated controller action. Direct URL guessing must not grant access to
any user data. Run `php artisan storage:migrate` (see `MigrateStorage` command) to
relocate files from legacy public paths into the canonical private tree.

---

## Feature flags & gating

Optional capabilities (Véhicules, Matériel, Cotisations, Cartographie, Animaux, …)
are switched on/off from one place: the native `ob_feature` registry, unifying
the two legacy `configuration` buckets (TAB 1 "Fonctionnalités", TAB 6 "Modules").

- **`ob_feature`** (one row per capability): `key` (mirrors `configuration.NAME`),
  `name`, `category` (`fonctionnalite` | `module`), `status` (`native` | `wip`),
  `enabled`, `legacy_config_id`. Toggles write back to the legacy row so
  un-migrated code keeps working.
- **`FeatureService`**: per-request-cached `isEnabled(key)` / `all()` /
  `setEnabled()`. The single read/write point; never query `ob_feature` directly.
- **Route gate**: `Route::…->middleware('feature:vehicules')` responds **404**
  when the flag is off.
- **Nav gate**: add `'feature' => 'key'` to a `config/navigation.php` entry.
- **Admin UI**: Administration ▸ **Fonctionnalités** (`/admin/fonctionnalites`)
  lists every capability with a toggle; `status = wip` shows a **WIP** marker
  but stays toggleable.

To gate a newly-migrated screen: add `feature:<key>` to its route(s) and a
`'feature' => '<key>'` hook to its nav entry, then flip the row to `status = native`.

---

## Legacy bridge

Until every menu is migrated, legacy eBrigade (`archive/legacy_app/`, read-only)
is reached through:

- `routes/web_legacy_bridge.php`: `/legacy/...` route entries
- `app/Http/Controllers/Legacy/LegacyBridgeController.php`: executes the legacy script
- `config/legacy_bridge.php`: the allow-list of bridged pages

When a page is migrated: move its route to `web.php`, remove its bridge entry,
flag remaining references per [conventions.md](conventions.md) §7. Phase 4
deletes `archive/legacy_app/` and the bridge entirely. Status:
[TODO.md](../../.github/TODO.md); full file map: [legacy-mapping.md](legacy-mapping.md).

---

## See also

- [conventions.md](conventions.md): binding coding rules and UI patterns
- [development.md](development.md): setup, database, auth, assets, tooling
- [legacy-mapping.md](legacy-mapping.md): legacy file → new implementation map
