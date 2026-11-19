# Engineering conventions

**Single source of truth for how code is written.** Binding for all migrated
and new code.

`tests/Feature/ConventionsTest.php` enforces the most mechanical rules in CI.
Run `composer test` before pushing.

Companion docs: [architecture.md](architecture.md) (where things live),
[development.md](development.md) (how to run it), [TODO.md](../../.github/TODO.md)
(migration tracker).

---

## 1. Single Source of Truth (SSOT)

A value or rule is defined in exactly **one** place. Never copy logic between a
controller, a service, and a Blade view.

| What                                                                            | Where it belongs                                                              |
| ------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| Derived values (avatar URL, full name, état/status label, age, net total)       | A method or accessor on the Eloquent model (e.g. `Personnel::getAvatarUrl()`) |
| Lookup / label / badge maps (status → label+class, civility → prefix)           | A `config/` file (e.g. `config/personnel.php`), referenced everywhere         |
| External URLs (third-party services, CDNs, map tiles, API endpoints, doc links) | A `config/` file, read via `config('...')`: never hardcoded in PHP/Blade/JS  |
| Business logic (sums, filters, eligibility rules, query shaping)                | A service (`app/Services/`) or the model: never a Blade view                 |
| Raw DB rows needing a derived value                                             | The shared model accessor or a service helper: never a second inline copy    |
| Column / field definitions (list columns, export field lists)                   | One definition reused by both the list view and the export                    |

**Raw rows are not exempt**: if a query builder returns `stdClass` rows needing a
derived value, either return Eloquent models or put the derivation in a shared
service method called from both paths.

## 2. Models

- **One model per table** is the goal.
- Where two models intentionally map to the same table (`User` = auth concerns,
  `Personnel` = domain concerns, both on `pompier`), shared behavior **MUST** live
  in a trait (e.g. `app/Models/Concerns/HasAvatar.php`) used by both: never
  copy-pasted. Document the split at the top of each model.
- Casts, accessors, and shared scopes that apply to the underlying table belong in
  the shared trait, not in only one of the two models.

### New database tables

- Tables introduced for **native OpenBrigade features** (not part of the migrated
  legacy schema) **MUST** be prefixed `ob_` (e.g. `ob_backup_settings`,
  `ob_user_shortcuts`). The prefix makes it obvious: in migrations, models, and raw
  queries: which tables are native vs inherited from the legacy `eBrigade` schema.
- Legacy tables (`pompier`, `configuration`, `personnel_cotisation`, …) keep their
  original names. Never rename them or add the `ob_` prefix retroactively.
- Declare `protected $table = 'ob_...'` explicitly on the model: Eloquent's
  pluralized-class-name guess won't include the prefix.

## 3. Controllers & services

- **No raw SQL in controllers.** Use Eloquent or the Query Builder, and put any
  non-trivial business logic in a service under `app/Services/`.
- SQL uses parameterised bindings: never string-interpolate user input.
- Services that encapsulate a reusable operation implement
  `App\Services\ServiceInterface`.
- Controllers stay thin: validate (via a Form Request where input is non-trivial),
  call a service/model, return a view or redirect.
  Exception: the `/api/v1` webservices validate in their services through
  `App\Services\Api\ApiInput`, to keep eBrigade's check order and `errnum` codes
  ([admin/api.md](../admin/api.md)).
- **Mail to members goes through the notification engine**, never a hand-built body.
  A sender decides *when* and builds a `NotificationContext` (tags, lists, item roles,
  addresses, section scopes), then calls `NotificationEngine::raise('domain.event', $context)`.
  A new event needs an entry in `NotificationCatalogue`, a factory notification in
  `DefaultNotifications` (plus a migration calling `DefaultNotifications::install()`)
  and its labels in `lang/fr/notification.php`. Only account mails (password reset)
  use `NotificationService::sendEmail()` directly. See
  [admin/notifications.md](../admin/notifications.md).

## 4. Blade views

- **Minimal PHP.** No business logic, no DB access, no array/map declarations in
  `@php` blocks. Presentation data (nav arrays, badge maps) comes from the controller
  or a view composer. A `@php` block, if truly unavoidable, is a couple of trivial
  presentation lines.
- **No `<style>` blocks and no `@push('styles')` with inline CSS.** All CSS lives in
  `resources/css/<module>.css` and is bundled by Vite.
- **No inline `<script>` with logic** where a module JS file fits.

## 5. CSS / JS naming

- **Every custom class and id uses the `ob-` prefix**, with a module sub-namespace.
  Bootstrap utility classes are used as-is; only *our* classes get the prefix.

  | Scope                | Prefix        | Example             |
  | -------------------- | ------------- | ------------------- |
  | Dashboard-specific   | `ob-dash-*`   | `ob-dash-stat` |
  | Reusable widget card | `ob-widget-*` | `ob-widget-card`    |
  | Sidebar / navbar     | `ob-*`        | `ob-side-item`      |
  | Login page           | `ob-login-*`  | `ob-login-card`     |
  | Personnel module     | `ob-pers-*`   | `ob-pers-sidenav`   |

- CSS **design tokens** (`--ob-*`, `--font-size-*`, `--motion-*`) are not classes:
  do not rename or prefix them.
- One CSS file and one JS file per module under `resources/css/` and `resources/js/`.

### Cascade layers (Transition design)

`app.css` declares `@layer tokens, bootstrap, base, components, objects, pages, motion;`. Order
decides, not specificity:

| Layer | Holds |
| ----- | ----- |
| `tokens` | `variables.css`: Transition and Nuit tokens, variant-independent brand colors |
| `bootstrap` | Bootstrap itself (`@import … layer(bootstrap)`) |
| `base` | `ob-bootstrap.css`: Bootstrap markup in the Transition look |
| `components`, `objects`, `pages`, `motion` | Component, desk-object, page and motion files |

Every file declares its layer (Font Awesome is the only unlayered CSS). An `!important` inside a
layer beats every normal declaration and loses to Bootstrap's own `!important` utilities, so
prefer the layer order; only the reduced-motion block uses it.

### Migrating a module's CSS to the prefix

Collision-safe Perl one-liner (lookbehind/lookahead prevent double-prefixing
`ob-ob-*` and protect design tokens):

```bash
perl -i -pe 's/(?<![a-zA-Z0-9_\-])(OLD_CLASS)(?![a-zA-Z0-9_\-])/ob-new-class/g' file...
```

The lookbehind doesn't exclude `$`, so a JS variable sharing a token name (e.g.
jQuery `$siglet`) can be wrongly renamed. Always run `npm run build` after each
module to catch it; fix by reverting just the variable name.

## 6. Exports

- **XLSX / CSV** exports **MUST** use `App\Services\TableExportService`
  (`toXlsx()` / `toCsv()`). Never instantiate `PhpSpreadsheet` directly in a
  controller.
- **PDF** documents **MUST** use `App\Services\PdfService` (tc-lib-pdf: `html()`, `table()`, `compose()` for drawn sheets such as the SITAC A3,
  `download()`); a list export is `TableExportService::toPdf()` on the same flat columns
  (controller: add a `pdf` branch and a route next to xls/csv, pass `:export-pdf-url`).
  Fonts are generated once (`composer pdf-fonts`, built into the Docker image) into
  `vendor/tecnickcom/tc-lib-pdf-font/target/fonts` (`config/pdf.php`, `PDF_FONTS_PATH`).
- **iCal** exports **MUST** use `App\Services\ICalExportService` (`toResponse()`).
  Never instantiate `Sabre\VObject` directly.
- Export column definitions follow the flat `[[label, getter], …]` format understood
  by `TableExportService`. Define columns once and reuse them for both the list view
  and the export (rule 1).

### List search (D2, being rolled out)

`App\Services\ListSearch`: one `ListDefinition` per list (key, `ListField`s, default columns).

| Piece | Role |
|---|---|
| `ListField` | key, SQL column (code only), label key, type `text`/`number`/`date`/`enum`/`bool`/`hierarchy` → allowed operators; `hierarchy` (tree data, `ListField::sections()` for sections) adds « est rattaché à » (value and below), « est enfant de », « est parent de », resolved from its parent map |
| `ListSearchService::apply()` | `c[i][f\|o\|v\|l]` rows + `sort`/`dir` → clauses; AND binds tighter than OR; invalid rows dropped |
| `ListPreferenceService` | `ob_list_columns` (member, else admin default `P_ID` null, else list default) and `ob_saved_search` (share `none`/`section`/`all`, one default per member and list) |

Register the list in `config/list_search.php` (key → class). Routes `list-search.columns|store|apply|star|destroy`
under `/lists/{list}/…` (any member, own data; `back` = local path only). Saved-search panel pin: `localStorage`
`ob-ls-pin:{key}`. Call `apply()` inside the list's `buildFilteredQuery()`, so pagination, sort and exports follow the search.

Placing the rest of a list page:

| Item | Place |
|---|---|
| Title, « Ajouter » / page buttons | `x-ob-pagebar` (title + commands slot) |
| Filters, columns | `x-ob-list-search` slip (search bar `q` = contains on the list's plain text fields, then criteria rows; « + » on the last ruled line adds one) and « Colonnes » dropdown (`:columns-tab="false"` hides it) |
| Exports | `x-ob-list-search` props `export-xls-url`, `export-csv-url`, `export-pdf-url`: « out tray » tabs (one « Exporter » dropdown on a narrow page); the links carry `c`, `sort`, `dir` |
| Filters of any kind (former page toggles, tabs) | criteria: `ListField::custom()` (own clause, `showable: false` unless it is a column) and `HasDefaultCriteria` for the old defaults; `cs=1` (form, « Effacer », saved search) turns the defaults off |
| Footer (`x-ob-commandbar`, D2.9) | left: the « Actions » dropdown panel, which opens upward so a short list does not clip it (`actions` slot: every mass action), then the selection count, then `tools` (non-bulk buttons such as a sheet's « Enregistrer »); right: pages, total (filtered), then lines per page (`:per-page="$perPage"`, controller `UsesListSearch::perPage()`: `?perPage=` remembered for every table (PP 20), else Mes préférences ▸ Apparence (PP 19) when set, else the list's default) |
| Page params that are not filters (the dues period) | `x-ob-list-search :keep="['param']"` so a search and the exports keep them (`perPage` is always kept) |
| Card / table switch | none (rows turn into cards on narrow pages) |

Wiring a list: a `ListDefinition` in `app/Services/ListSearch/Lists` (field keys = `x-ob-table`
column keys and `sortField`s; columns not searchable get `searchable: false`), registered in
`config/list_search.php`; the controller uses `Concerns\UsesListSearch`: `listSearch()` (criteria,
sort, `?order=` → `sort`, fallback order), `shownColumns()` (the member's columns, in order,
always visible) and `exportColumns()` (exports reuse the same query and shown columns).

Mass actions (D2.10): every list that is not read-only implements `HasBulkActions` (permission,
`bulkFields()`, `bulkUpdate()`, `bulkDelete()`, optional `bulkDeleteLabel()` when « Supprimer » archives or
cancels); one-table lists use `Concerns\BulkByColumns` (visible sections only, `editableIds()` /
`deleteOne()` reuse the single-row rules). The view sets `:show-select="true" select-id-field="…"` and
`<x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => '…'])</x-slot:actions>`.
Route `list-search.bulk` (`POST /lists/{list}/bulk`, ids: numbers, short codes or `a:b`).

Operator labels: `lang/fr/list_search.php`. Field names in criteria and « Colonnes »: `lang/fr/list_fields.php`
(list key → field key → full name; table headers keep their short `label`).

## 7. Legacy references must be flagged

Any link, asset path, or redirect pointing at the legacy bridge
(`/legacy/...`, `*.php?...`, `archive/legacy_app/...`) **MUST** carry a marker
comment on the same or preceding line: Blade `{{-- TODO: Migrate code --}}`,
PHP/JS `// TODO: Migrate code`. Keeps every remaining coupling greppable (the
Phase 4 decommission work list): `grep -rn "TODO: Migrate code" resources/ app/`.

A legacy URL **without** a `/legacy/` prefix (e.g. `url('/ins_personnel.php')`) is a
**routing bug**, not a bridge: fix the route, or use `route()` when a native
route already exists.

### Quick reference: legacy URL → native route

| Legacy URL                                | Native route                                                    |
| ----------------------------------------- | --------------------------------------------------------------- |
| `evenement_display.php?evenement={code}`  | `route('event.show', $code)`                                    |
| `evenement_choice.php`                    | `route('event.index')`                                          |
| `personnel.php`                           | `route('personnel.index')`                                      |
| `upd_personnel.php?pompier={id}`          | `route('personnel.show', $id)` / `route('personnel.edit', $id)` |
| `upd_personnel.php?tab=2` (formations)    | `route('personnel.qualifications', $id)`                        |
| `vehicule.php`                            | `route('vehicle.index')`                                        |
| `consommable.php`                         | `route('consumable.index')`                                     |
| `remplacements.php`                       | `route('replacement.index')`                                    |
| `tableau_garde.php`                       | `route('duty.index')`                                           |
| `message.php`                             | `route('news.index')`                                        |
| `documents.php`                           | `route('document.index')`                                       |
| `upd_document.php` / `save_documents.php` | `route('document.index')` (upload/edit modals)                  |
| `showfile.php` (library doc)              | `route('document.download', $id)`                               |
| `bilans.php`                              | `route('statistics.index')`                                     |

The complete legacy-file → new-implementation map is in
[legacy-mapping.md](legacy-mapping.md).

---

## 8. UI component patterns

New list and detail pages use the reusable `ob-*` component set: follow these
patterns rather than hand-rolling markup.

### Component inventory

| Component      | Tag / class                          | File                                                               |
| -------------- | ------------------------------------ | ------------------------------------------------------------------ |
| Page bar       | `<x-ob-pagebar :items>` + commands slot (`<x-ob-breadcrumb>` is the old name) | `components/ob-pagebar.blade.php`, `ob-pagebar.css`   |
| Segmented tabs | `.nav-tabs`, `.ob-segmented`, `.ob-subnav` (same look) | `resources/css/ob-pagebar.css`                       |
| « Moi / Mon équipe » | `<x-ob-team-switch :team>` on Mon planning pages; controllers use `App\Support\TeamView::team($request, $canSee)` for what is displayed only | `components/ob-team-switch.blade.php`, `app/Support/TeamView.php` |
| Theme slider   | `<x-ob-theme-slider>` (Jour · Système · Nuit; saves pref 17 via `POST /preferences/ui`, applied at once) | `components/ob-theme-slider.blade.php`, `ob-toggle.css`, `js/ob-sidebar.js` |
| Sketch charts  | `js/ob-sketch.js` (`bars`, `ring`, `approx`, `onResize`; rough.js SVG, tokens read from CSS, exact values in `aria-label` / `<title>`); `scribbles()` circles `[data-sketch="circle"]` and underlines `[data-sketch-underline]`, `tally()` draws tally marks; `data-sketch-number` writes a number rounded (« ~120 »); font token `--ob-font-hand`; page = `.ob-napkin` (Tableau de bord) | `ob-statistics.css`, `js/ob-statistics-index.js` |
| List search    | `<x-ob-list-search :list :action>` (criteria cards, « Colonnes » dropdown of draggable divider tabs applied on close, saved-search markers panel; see §6 List search) | `app/View/Components/ObListSearch.php`, `components/ob-list-search.blade.php` + `partials/ob-list-search-*`, `ob-list-search.css`, `js/ob-list-search.js` |
| Fieldset       | `<x-ob-fieldset legend=… help=…>`    | `components/ob-fieldset.blade.php`, `ob-forms.css`                 |
| Ruled sheet    | `.ob-ruled` on the grid wrapper (`.ob-sp-wrap`) of Disponibilités and Repos; `ruledPaper()` in `js/ob-sketch.js` (loaded by `js/ob-ruled.js`) draws complete hand-ruled rough.js lines: rows above the sticky names column, day columns under it, red margin strip kept in view; `<x-ob-period-icon :code>` (M, AM, S, N, J) is the one icon per part of the day on both pages | `ob-availability.css`, `components/ob-period-icon.blade.php` |
| Printed documents | no browser print of a page (never `window.print()`): a printable page is a PDF route returning `PdfService::download(…, inline: true)`; tables via `PdfService::table()`, free layouts via `html()`. Services: `PlanningSheetPdfService` (Disponibilités, Repos), `PrintPdfService` (Horaires, calendar, on-call, event report) | `app/Services/PdfService.php` |
| Sticky note    | `<x-ob-note title=…>`                | `components/ob-note.blade.php`, `ob-forms.css`                     |
| Desk objects   | stamp, flap, gauge, board, cork, index, logbook, drawer | `components/ob-*.blade.php`, `ob-objects.css`, `js/ob-objects.js` ([brand-identity.md §7b](brand-identity.md)) |
| Admin objects  | Price list `.ob-price` (billable amounts), card-catalogue `.ob-catalogue-<group>` > `a.ob-catdrawer` (Paramétrage; four colour-coded groups, tokens `--ob-cat-<group>-front/-edge`, a count on every drawer), template tray `.ob-tray`, log roll `.ob-logroll`, fuse box `.ob-fusebox` > `.ob-fuse` (lamp `.ob-rocker-lamp`, lever `.ob-fuse-lever`), rack module `.ob-plugin`, folded remainder `details.ob-more` (« Afficher les N autres », `admin.show_others`); desk document contents in `ob-desk-docs.css` | `ob-admin.css`, `ob-components.css`, `ob-billable.css`, `ob-communication.css`, `ob-plugins.css`, `ob-desk-docs.css` |
| Hand-drawn sheet | Permissions (`.ob-hab-sheet` under the shared `.nav-tabs`): squared paper with a red margin, Caveat handwriting, pencil rules drawn as SVG masks (`--pencil-*`, `--scribble-*` custom properties, no colour in the SVG), cells `.ob-hab-cell` cycled by a click (neutral > granted > refused; the select stays for the keyboard) | `ob-permissions.css`, `views/admin/permissions` |
| Bilan annuel   | Worksheet on graph paper (`.ob-sheet` title block, `.ob-sheet-tabs`, `.ob-bilan-content` grid of `.ob-sheet-kpi`, `.ob-sheet-fig` + `.ob-sheet-table`): three sheets (effectifs and means, activities, training) built by `AnnualReportService` as blocks (`heading`, `kpis`, `chart`, `table`) drawn by `statistics/annual-report/sheet.blade.php` and `js/ob-bilan-sheet.js` (ECharts, colours read from tokens); section (« Toutes les sections » = every visible section, sub-sections included) and year selectors in the page bar; « Télécharger PDF » (`statistics.annual-report.pdf`) draws the same blocks with `AnnualReportPdfService` on `PdfService::html()`; every label in `lang/fr/bilan.php` | `ob-bilan.css`, `AnnualReportService`, `AnnualReportPdfService` |
| Reference table | `<x-ob-ref-crud :id :title :parent :rows :columns :fields :store-url :update-url :destroy-url :values :deletable :confirm :extra-actions :edit-link :reorder :labels>`: standard table (`x-ob-table` + `x-ob-commandbar`) with a quick filter, a « + » button in the page bar opening a create modal, a row click filling the same modal from the row's `data-values` (its footer holds « Supprimer », disabled by `deletable`; no per-row edit or delete button), `edit-link` for a button of that modal opening another one; `fields` = `name`, `label`, `type` (text, number, select, checkbox, textarea), `options`, `maxlength`, `min`, `max`, `required`, `default`, `help`, `create_only`; `x-ob-table` `reorder` (`url`, `id`, `group`, `field`) makes rows draggable inside their group and posts the new order. Used by every Paramétrage list except the ones with sub-editors in modals of their own (vehicle roles, hierarchy competences) | `components/ob-ref-crud.blade.php`, `components/ob-table.blade.php` |
| Cabinet        | `<x-ob-cabinet :open store steel label>` + `<x-ob-cabinet-drawer :id :label :count :front fixed>` (drawers slide open, any number; one component for the Bibliothèque in wood and Rapports in steel). Inside the Rapports drawers: manila folders `.ob-rfolder`; the open folder is `.ob-rdossier`, holding the report query editor: panels `.ob-rpanel`, one card `.ob-rrow` per field / filter / grouping / sort key, drawn by `js/ob-report-builder.js` from a blueprint (all words from `lang/fr/reports.php`); the result is an `x-ob-table` with export tabs `.ob-rtable-out` | `components/ob-cabinet*.blade.php`, `ob-documents.css`, `ob-reports.css`, `js/ob-documents.js` |
| Key board      | `<x-ob-keyboard :label :rails :move-url>` (rails of hooks; a key = tag with `label`, `sub`, `by`, and `move` when it may change rail: dragged or moved by its button, one POST per move, `js/ob-keyboard.js`; tags all one size, a car key tilted in the tag's corner, one of four via `model` (`<x-ob-key-model>`); the board folds behind its header and each rail hides behind the eye on its plate (long rails start hidden), states in `localStorage`; vehicles out of service have no key; Véhicules: `VehicleKeyService`, `POST /vehicles/{id}/key`, table `ob_vehicle_checkout`) and `<x-ob-plate>` for a registration | `components/ob-keyboard.blade.php`, `ob-plate.blade.php`, `ob-objects.css` |
| Wall map       | `<x-ob-wallmap :markers :label :world>` + `bar` slot (`world` opens on the whole world instead of fitting the pins, outlines every country and the subdivisions of the countries holding a pin, `@amcharts/amcharts5-geodata` via `js/ob-world-outlines.js`: Organisation ▸ Carte; paper map in a frame; `kind` activity / home / section = push pin `.ob-mappin`, shared = figurine; Leaflet; `.ob-pin` is the menu's pin button, not this) | `components/ob-wallmap.blade.php`, `ob-objects.css`, `js/ob-geolocation.js`, `js/ob-dept-map.js` |
| Own month      | `@include('components.partials.ob-self-month', ['days', 'first', 'cellView', 'data'])`: one person's month as a 7-column sheet calendar, one list row per day under 768 px; `cellView` draws each day (Disponibilités, Repos own views) | `components/partials/ob-self-month.blade.php`, `ob-availability.css` |
| Tactical map   | `<x-ob-tacmap :label :center :zoom base id>` + `bar` slot (MapLibre GL on a light table; bases Plan / Satellite / Relief 2.5D on every device; Noms / Pictos toggles on every base (kept in `localStorage`); click = data of the features under it + OpenStreetMap lookup (`maps.lookup`); draw through `el.obTacmap.map`, set `inspect = false` while a tool owns the clicks, re-add layers on `ob:tacmap-style`). Sources: `<x-ob-map-sources>` prints the map sources once per page, `js/ob-map-sources.js` picks per type the first one serving the place (`pickSource`) and gives Leaflet maps their base (`leafletBase`); admin and proxy in [geolocation.md](../admin/geolocation.md) | `components/ob-tacmap.blade.php`, `ob-map-sources.blade.php`, `ob-objects.css`, `js/ob-tacmap.js`, `js/ob-map-sources.js`, `MapSourceService` |
| SITAC board    | `event/sitac`: map case (`.ob-sitac-board`) around `<x-ob-tacmap>` whose base switch floats on the map (no rail); modes « Carte » (pan, select) and « Objets » (drag elements, `localStorage` `sitac.mode`), drawing from the stencil in both; floating fold-away panels `.ob-sitac-panel` (`data-panel`, `localStorage` `sitac.panels`), stencil of the graphic chart (`js/ob-sitac-symbols.js`: `CATALOG`, `pointSvg`, `displayData`, `symbolLayers`; names in `lang/fr/sitac.php` `symbols`); engaged means drawn as chart symbols; floating draw bar; on the desk the window title bar drives the map (`x-ob-desk-pane` `head` slot, `event/desk/_sitac-head`, `data-tacmap-remote` in `js/ob-desk.js`), no page bar in the frame; timeline replay of the frozen situations (`data-replay`, read-only, `.is-replay`); « Imprimer en A3 » (`data-print`, `data-remote-print` on the desk) posts the captured map to `event.sitac.print` (`js/ob-sitac-print.js`, `SitacPrintService`); phones (< 576 px), page and desk alike: the map alone, edge to edge, no bars (the desk window `.ob-desk-pane-sitac` drops its title bar and border): back arrow top right (`.ob-sitac-back`, on the desk it puts the window back) with « Recentrer » under it (`.ob-sitac-recenter`), base switch bottom left, « Résumé » bottom right (`data-summary`) opening the right-hand dock as one card (names / icons switches `data-summary-toggle`, engaged means, frozen situations as sections); read-only whatever the rights (stencil, selection, draw bar, « Figer », print and full screen removed), no zoom buttons, no data card on a map click (`obTacmap.popups = false`) | `event/sitac.blade.php`, `ob-sitac.css`, `js/ob-sitac.js`, `js/ob-sitac-symbols.js`, `js/ob-sitac-print.js` |
| Command bar    | `<x-ob-commandbar>` (the paper sheet) | `resources/views/components/ob-commandbar.blade.php`              |
| Table          | `<x-ob-table>` (every column always shown: under 992 px of page width a row is a block of « label  value » lines, one per column; never hide a column by screen size, no `d-none d-*-table-cell`). Hand-written sheet tables use `table.ob-table`: `ob-table.js` labels their cells from the headers and stacks those of five columns or more | `resources/views/components/ob-table.blade.php` |
| Section select | `<x-ob-section-select>`              | `resources/views/components/ob-section-select.blade.php` (see §10) |
| Card           | `<x-ob-card>`                        | `resources/views/components/ob-card.blade.php`, `ob-card.css`      |
| Flash messages | `<x-ob-flash>` (layouts only)        | `resources/views/components/ob-flash.blade.php`                    |
| Form errors    | `<x-ob-form-errors>`                 | `resources/views/components/ob-form-errors.blade.php`              |
| Delete button  | `<x-ob-delete-button>`               | `resources/views/components/ob-delete-button.blade.php`            |
| HTML editor    | `<x-ob-html-editor name=… :value=…>` | `components/ob-html-editor.blade.php` + `js/ob-notification-editor.js` |
| Confirm prompt | `data-confirm="…"` (asked in the app's message box) | `resources/js/ob-confirm.js`                                       |
| Message box    | `window.obDialog.alert / confirm / prompt` (Promises; never the browser's `alert`, `confirm`, `prompt`) | `resources/js/ob-dialog.js`, template in `layout/app.blade.php`, `ob-toggle.css` |
| Switch         | `<x-ob-switch name label :checked hint>` (rocker switch with pilot lamp around a real checkbox) | `components/ob-switch.blade.php`, `ob-toggle.css` |
| Badge          | `<span class="ob-badge ob-badge-*">` | `resources/css/ob-badge.css`                                       |
| Avatar         | `Personnel::getAvatarUrl()`          | `app/Models/Concerns/HasAvatar.php`                                |

### List page skeleton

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

Pages lay out by their own width, not the screen's: `main` is a size container (`main`), so
components switch with `@container main (width < …)` at Bootstrap's widths and work the same on a
phone and in a 560 px window. Bulk selection shows from 768 px of page width; narrower pages use
row actions.

A row opens its record (`row-url-pattern`) or a modal (`:row-modal="fn ($row) => ['target' => '#id', 'data-x' => …]"`, Enter works too, `ob:row-modal` fires on the row so the page fills the modal; the modal holds « Supprimer »): do not add a per-row « edit » or « view » button for
what the row click already does; keep `row-actions` for a different action only.

Accessibility (axe clean, checked by `tests/e2e/characterization/pages.spec.ts`): every field has
a `<label for>` or `aria-label`, icon-only buttons have `title` and `aria-label` (same text,
from `lang/fr`), tab strips that load pages are plain `.nav` (no `role="tablist"`). As a safety net
`resources/js/ob-a11y.js` names unnamed controls in table rows after their row and column and
makes scrolling tables focusable; new code does not rely on it.

The bulk form of `<x-ob-commandbar>` is an empty `<form id="{tableId}_form">` placed before the
table: row checkboxes and footer buttons join it with `form="{tableId}_form"`, so forms inside
rows (accept, delete…) work. Never wrap a table in a form that rows also put forms in (a nested
form is dropped by the browser). Whole-table edit forms with no row forms use `:wrap="true"`.

Controller side: `$columns` is defined once and reused for the export (rule 1 + 6):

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

### Detail page rules

- **Header card first**: title + status badge + action buttons, then stacked
  `<x-ob-card>` sections:

  ```blade
  <x-ob-card :title="__('foo.list_title')" icon="list" body-class="table-responsive">
      <x-slot:actions><a href="…" class="btn btn-sm btn-light">…</a></x-slot:actions>
      <table class="table table-sm mb-0">…</table>
  </x-ob-card>
  ```

  Pass a title containing markup (badge, count) as `<x-slot:title>`.
- **`dl` grid for key-value pairs**: `grid-template-columns: auto 1fr`,
  `gap: 5px 16px`, `font-size: var(--font-size-sm)`; `<dt>` gets `text-muted fw-normal`.
- **`ob-widget-empty`** for empty-state paragraphs inside a card body.
- **`p-0` on `ob-widget-card-body`** when the body is a bare table.
- **Flash messages** are rendered once by the layouts (`<x-ob-flash>`): controllers
  flash `success`, `error`, `warning` or `info`; views never print `session(...)`.
- **Validation errors**: `<x-ob-form-errors class="mb-3"/>` at the top of the form
  (`first` for a single message, `inline` for a one-line hint).
- **Destructive actions** confirm through `data-confirm="{{ __('…') }}"` on the form,
  submit button or link (never inline `onsubmit="return confirm(...)"`, which breaks on
  apostrophes). A plain trash button is `<x-ob-delete-button :action="…" :confirm="…"/>`.
- For 4+ sections, make the page a dossier: `<x-ob-drawer :local="true" :hash="true">` (`data-ob-drawer-url`) with one
  `data-folder-pane` per section (the open folder is `?tab=<key>`, §11 URLs). The activity (`event/show`) is a desk instead:
  `<x-ob-desk>` holding one `<x-ob-desk-doc>` per object (its slot draws the real content)
  and, in the `panes` slot, one `<x-ob-desk-pane>` (`embed` shows another page of the app
  inside the desk: nothing on the desk links away; its slot, if any, sits above the page). Desk in `event/desk/_desk.blade.php`,
  pane bodies in `event/desk/<key>.blade.php`, spots and materials per key in `ob-desk.css`,
  behaviour in `ob-desk.js`, `--ob-desk-*` tokens; the lifted document is `?tab=<key>`, the bare URL is the desk. The member file
  (`personnel/show` and `personnel/form`) is a case file instead: `.ob-casefile*` in
  `ob-personnel.css`, shared cover `personnel/_casefile-cover.blade.php`, `--ob-file-*` tokens.
- Create/edit is always a modal (§11 URLs): a small form is a Bootstrap modal of the page
  (`data-ob-url="modal=add-qualification"`), a full form view opens through `Concerns\FormModals`.

### Motion and responsive layout

- **Motion** uses the `--motion-*` tokens (`variables.css`) and lives in `ob-motion.css`:
  150-250ms, subtle. Animate `opacity` and `translate`, not `transform` (Popper owns it on
  dropdowns). `prefers-reduced-motion` disables all of it; don't add motion outside the tokens.
- **Busy state**: POST forms disable their submit button with a spinner while submitting
  (`ob-form-busy.js`). Opt out with `data-ob-no-busy`. `.ob-skeleton` is the placeholder for
  content loaded asynchronously.
- **Breakpoints** are Bootstrap's: `sm 576 · md 768 · lg 992 · xl 1200`, written in range
  notation (`width < 992px`). Below `lg` the sidebar is a Bootstrap offcanvas (`#obSidebar`) and
  the navbar's right side folds into a panel (`#navbarMain`). From `lg` up the sidebar can fold
  to an icon rail (`html[data-rail="1"]`, saved per user).
- **Narrow screens**: tables go in `table-responsive` or a `p-0` card body (both scroll
  sideways); tab strips scroll instead of wrapping; card headers wrap their actions. Side-nav
  detail pages use `ob-sidenav-layout`, which stacks below `md`. Touch targets are at least
  44px tall in the mobile menus.
- **Windows** (desktop): any page opens in a window, from the sidebar (window button next to the
  pin) or its breadcrumb row (detach). The window loads the page with `?embed=1`: the layout
  drops the shell (`html.ob-embed`), `EmbedMode` keeps the flag on redirects and
  `ob-embed.js` on links, forms and `x-ob-table` row clicks (`data-href`), so a page needs nothing special to work in a window. Pages that only exist as desk documents (victims, centres, interventions) send a visit without `?embed=1` back to `/events/{code}#victimes`.
  Up to four windows, kept per browser tab (`sessionStorage`), reduced ones in the navbar dock
  (Alt+1…9). Login and 419 pages break out to the whole tab; a 403 stays inside.
  `frame-ancestors 'self'` is sent on every response, even with the CSP off.

### Badge classes

| Class                                      | Meaning                             | Color                         |
| ------------------------------------------ | ----------------------------------- | ----------------------------- |
| `ob-badge-actif`                           | Active / open                       | Green                         |
| `ob-badge-archive`                         | Archived / neutral chip             | Gray                          |
| `ob-badge-bloqued`                         | Blocked / canceled                  | Red                           |
| `ob-badge-int` / `-ben` / `-ext` / `-pres` | Personnel statut (INT/BEN/EXT/PRES) | Blue / Teal / Orange / Purple |

Prefer the model accessor over a hardcoded class:

```blade
<span class="ob-badge {{ $personnel->statutBadgeClass() }}">{{ $personnel->statutBadgeLabel() }}</span>
```

### Routes (CRUD pattern)

```php
Route::get('/foos',  [FooController::class, 'index'])->name('foo.index'); // ?modal=add opens the form
Route::post('/foos', [FooController::class, 'store'])->name('foo.store');
Route::resource('foos', FooController::class)->only(['show', 'update', 'destroy']); // show?modal=edit
```

No `create` / `edit` GET routes: the forms are modals (§11 URLs, `Concerns\FormModals`).

## 9. Permission checks (section-scoped, full ACL)

Permissions are a **section-scoped ACL with explicit allow *and* deny** at every
tier. A feature (`F_ID`) is decided for a user in a section by the first matching
rule: most specific wins (see `PermissionResolver`):

| #   | Rule                                                | Source table            | Result |
| --- | --------------------------------------------------- | ----------------------- | ------ |
| 1   | per-person **deny**                                 | `ob_user_permission`    | DENY   |
| 2   | per-person **allow**                                | `ob_user_permission`    | ALLOW  |
| 3   | section ceiling **deny** (any section in the chain) | `ob_section_permission` | DENY   |
| 4   | group/role **deny** (any held group/role)           | `ob_group_permission`   | DENY   |
| 5   | group/role **allow** (any held group/role)          | `ob_group_permission`   | ALLOW  |
| 6   | nothing grants it                                   | -                       | DENY   |

A row is "in scope" when its `section_id ≤ 0` (global) or names a section in the
active chain (section + ancestors). Global groups (`ob_personnel_group`) always
apply. Within a tier, **deny wins**. Defaults keep this backward compatible:
`ob_group_permission.effect` defaults to `allow`, `ob_user_permission` is
empty, so legacy data reduces to "section deny, then group/role allow."

Permissions are resolved through one path only: `App\Services\PermissionResolver`,
reached via the model helper:

```php
auth()->user()->hasPermission($fid);                  // active section (ContextStore, default home)
auth()->user()->hasPermissionInSection($fid, $sId);   // explicit section, ignores active-role filter
Gate::allows('feature', $fid);                          // same, through the Gate
->middleware('permission:'.$fid)                         // RequirePermission middleware, same path
```

Rules:

- **Never decide access from a raw table query.** Do not `DB::table('habilitation')`,
  `ob_group_permission`, `ob_section_permission`, `ob_user_permission`,
  `section_role`, or read `pompier.GP_ID` to gate a feature: call `hasPermission()`.
  The resolver already composes the full cascade above (per-person overrides +
  global groups + section roles + the section deny-list, parent caps child).
- **The admin matrices write allow/deny, never just "on/off".** Editing a grant
  sets `effect = allow|deny` or removes the row (neutral). The fourth tab,
  **Dérogations**, edits `ob_user_permission` (per-person overrides, section-scoped).
- **Menus and nav** gate every item with `hasPermission()` (see `NavigationService`,
  `RequirePermission`, the navbar quick-add). New menus must do the same.
- **Reading org structure for display** (e.g. "who holds a role in section X") is the
  one allowed direct use, and it must read the **new** tables: `ob_user_assignment`
  (role memberships) joined to `ob_group` / `groupe`: never `section_role`, which is
  legacy reference data no longer written to.
- **Assigning** a member: both global groups (`pompier.GP_ID` / `GP_ID2`,
  `ObGroup::groups()`) and section roles (`ob_user_assignment`) are edited on the
  member's CRUD form, "Accès" tab, and persisted on save: the role editor is only
  rendered/honoured for users with F_ID 9 (see `PersonnelController::syncRoles`).
  Section responsables are also edited from the section's Organigramme tab with F_ID 22
  in that section (`SectionRoleService`, legacy `upd_responsable.php`). A
  member belongs to multiple sections through these role rows. The admin matrices
  live under `admin.habilitations` (tabs Plafonds · Groupes · Rôles).

See [project_habilitations memory] and `tests/Unit/PermissionResolverTest.php` for the
resolution algorithm and worked examples.

### Super-admin, base groups & the permission catalog

Base habilitation data is owned natively (not back-filled from legacy). SSOT:
`config/habilitations.php` + `App\Support\Habilitations\BaseHabilitations`
(the builder both the rebuild migration and `CoreSeeder` call, so they never drift).

- **Super-admin is the account flag `pompier.P_SUPERADMIN`**, not a group.
  Short-circuits `PermissionResolver::allows()` to ALLOW everything (after
  `isBlocked`), **uncappable** by any section ceiling. At least one always
  exists; controllers refuse to clear, end-date, merge away or delete the **last**
  one that can log in (`PermissionResolver::isLastSuperAdmin`: blocked, former,
  end-dated and locked-out accounts do not count). Gate with `isSuperAdmin()`; never
  read `P_SUPERADMIN` directly (use `hasPermission()`).
- **Four base groups**: Admin, Auditor, User, Guest (reserved ids in
  `config('habilitations.base_groups')`), `is_system`/`isProtected()` so the
  admin UI can't rename or delete them. Grants are **seeded with defaults**,
  then **freely editable** per-permission: never re-derived at runtime.
- **`ob_permission`** is the canonical catalog (`id` = legacy
  `fonctionnalite.F_ID`). Classified on `domain` (`config`|`data`), `is_read`,
  `is_critical` (legacy `F_FLAG`); drives **seeded** base-group defaults only
  (Admin = all non-critical, Auditor = reads, User = non-critical data, Guest
  = data reads); not a runtime enforcement path.
- **Section roles are per organisation type** (`ob_group.org_type`, keyed by
  `config('brigade.organisation_types')`); the seeder creates every type's role set.
- **Seeding split by environment**: `DatabaseSeeder` always runs `CoreSeeder`
  (production-canonical, idempotent) and runs `DevelopmentDataSeeder`
  (throwaway fixtures) **only** outside production. Canonical data goes in
  `CoreSeeder` via `BaseHabilitations`, never `DevelopmentDataSeeder`.

**Permissions vs. feature flags.** `hasPermission()` answers *"may this user do
X?"*; feature flags answer *"is capability X switched on for this brigade?"* They
are orthogonal and a gated screen needs **both**. Feature flags go through one
path only: `App\Services\FeatureService` (the `ob_feature` registry), never a raw
`configuration` / `ob_feature` query:

```php
app(FeatureService::class)->isEnabled('vehicules');     // read a flag
->middleware('feature:vehicules')                        // RequireFeature gate (404 when off)
'feature' => 'vehicules'                                 // nav hook (NavigationService hides it)
```

Toggle flags only via `FeatureService::setEnabled()` (it keeps the legacy
`configuration` row in sync). See [architecture.md](architecture.md) §"Feature
flags & gating".

---

## 10. Data isolation by section (multi_site)

**Single authority:** `App\Services\SectionScopeService` is the sole arbiter of
data visibility/edit rights when `multi_site` is on. Computes one **visible
set** per request:

```equation
visible = (user's member sections + descendants)  ∩  (navbar-chosen section + descendants)
```

A user is a member of a section via:

- `pompier.P_SECTION` (principal/home section, required, always included)
- `ob_personnel_section` (additional memberships)
- `ob_user_assignment` scoped to a `section_id` (role assignment sections)

The **navbar section switcher** shows the base set (membership + descendants,
never narrowed by the current choice, or switching sideways becomes
impossible), via `switcherSections()` in **org-chart order** (`S_ORDER`, `S_CODE`).

The **active operation scope** (`activeOperationScope()`) is what's actually
filtered when viewing/editing data: intersects the base set with the navbar
choice, `null` when unrestricted (multi_site off).

**Controllers:** In every action that lists or saves data tied to a section, use
`SectionScopeService` to enforce isolation:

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

**Section hierarchy:** Use `S_PARENT = 0` (or NULL, deprecated) for root sections.
When querying or displaying sections, always use:

```php
->orderBy('S_ORDER')      // Explicit ordering first (applies within siblings)
->orderBy('S_CODE')       // Then alphabetically
```

This ensures the org chart root appears first, not last.
`SectionScopeService::descendantIds()` expands a section to itself + all
descendants: use it for subtrees in scope checks or cycle prevention.

**Form membership multiselect:** editing `ob_personnel_section` memberships
only touches rows within the editor's visible scope, so a narrowly-scoped
editor can't strip a member's wider-scope memberships. Same for
`ob_user_assignment` role rows.

**Section dropdown component:** `<x-ob-section-select>`
(`App\View\Components\ObSectionSelect`) renders nothing when multi_site is off
and self-feeds from `SectionScopeService` otherwise: one rendering source for
every section select.

**Global groups do not widen visibility.** Global role assignments
(`ob_user_assignment` with `section_id = 0`) grant permissions but never grant data
access: only membership of a section itself does. The navbar and scope checking
never look at roles.

---

## 11. Naming & language

**The entire application layer is written in English.** Remaining French is
strictly the legacy *data* layer: immutable, not a style choice.

All identifiers are English: controller/model/service/Form Request class
names, route names, URL path segments, Blade view folders/files, CSS/JS file
names, CSS classes/ids, JS variables, `config/navigation.php` `code`/`key`.

Text transforms on names use the multibyte functions (`mb_strtoupper`, `mb_strtolower`,
`Str::ucfirst`), never `strtoupper` / `ucfirst`, which leave `é` and `É` untouched.

### French stays only in the data layer

**Data mirrored from legacy**, must not be renamed:

- **Legacy table & column names**: `pompier`, `evenement`, `type_evenement`,
  `P_NOM`, `E_CODE`, … (CONVENTIONS §2). A model bridges the two with
  `protected $table = '<legacy french>'` and documents it at the top of the class
  (e.g. `Event` → table `evenement`).
- **Feature-flag keys**, `feature:vehicules`, `ob_feature.key` values, mirror
  legacy `configuration.NAME`; renaming them breaks the legacy sync (see
  ARCHITECTURE §"Feature flags").
- **`/legacy/*.php` bridge targets**: point at frozen legacy scripts; keep their
  original filenames.

**User-facing copy stays French.** Menu labels, button text, flash and validation
messages are French (`'label' => 'Cotisations'`). This rule governs *identifiers*,
not translation.

### URLs

Checked by `php artisan ob:urls:lint` (run by `tests/Feature/UrlLintTest.php`); its English word
list is `config/urls.php`: add a word only when it is plain English.

| Part | Rule | Example |
|---|---|---|
| Path | lowercase, leading `/`, kebab-case, English words only; plural for collections, uncountable nouns as is | `/operations/events`, `/logistics/equipment` |
| Record | its id stays in the path | `/personnel/9040`, `/operations/events/960008` |
| Tab, section, open part | `?tab=<key>`, several open parts `?tab=<a>,<b>`; never a path of its own, never a hash | `/admin/monitoring?tab=logs`, `/personnel/9040?tab=info,skills` |
| Modal | `?modal=<verb>` or `?modal=<verb>-<thing>` when the screen has several kinds | `?modal=add`, `?modal=edit-vehicle` |
| After a save | `back()` drops `modal` and `item` (`App\Http\Middleware\CloseModalAfterSave`); with validation errors the URL is kept and the modal reopens with them; a redirect naming a modal on purpose keeps it | |
| Row | `&item=<id>` with the modal | `/admin/notifications?tab=templates&modal=edit&item=12` |
| Create / edit form | a modal of its list or record, never a `/create` or `/{id}/edit` page | `/logistics/vehicles?modal=add`, `/logistics/vehicles/9001?modal=edit` |
| Other query keys | `view`, `mode` and list filters, English | `?view=team` |
| State change | a POST, never a GET link (`<a data-ob-post>`, `js/ob-post-link.js`) | section switch, saved search |

**Redirects.** None, except `routes/redirects.php`: the site root `/`, and a bare tabbed page to
its default tab (`App\Http\Middleware\DefaultTab`, which keeps the flash message; `'default' => null` when the bare URL is a
view of its own, the activity desk). A moved URL is deleted, never redirected; old eBrigade
`.php` addresses keep `routes/web_legacy_bridge.php` (routes named `legacy_bridge.*`).

**Tabs.** Every tabbed page is listed in `routes/redirects.php` with its keys; an unknown key is a
404. A tab handled by its own controller action is `key => [Controller::class, 'method', [middleware]]`
and the page route is `TabbedPageController`. A pane shown inside the activity desk is loaded as
`/operations/events/{code}?tab=<key>&embed=1` (`EventController::show`). Client tabs (Bootstrap
tab bars, drawers, case files, desks) rewrite `?tab=` with `history.replaceState`
(`js/ob-url-state.js`).

**Modals.** Every modal carries `data-ob-url="modal=<verb>[-<thing>]"` (`config/urls.php`
`modal_verbs`); opening writes the URL, closing removes it, loading the URL opens it. A row of
`x-ob-table` that opens a modal adds `&item=<data-row-key>`. Add and edit forms keep a modal URL but
show as a page: with `Concerns\FormModals` the list or record action calls
`$this->formModal($request, add: [fn () => $this->create(…), ['permission:17']], edit: […])`,
and `layout/app` then shows the form in place of the screen, under a page bar with « Retour »
(the URL without `modal` and `item`). The form view extends `$obLayout ?? 'layout.app'`, and its
POST routes do not change. A dialog opened by a button inside a page (real `.modal`) shows no
breadcrumb.

| Place | Holds |
|---|---|
| `/planning` | `calendar`, `availability`, `absences`, `rest`, `timesheet`, `replacements` |
| `/operations` | `events` (tabs: tactical-map, victims, billing, reinforcements…), `duty`, `logbook`, `map` |
| `/personnel` | the directory, records `/personnel/{id}`, `photos`, `qualifications`, `dues`, `expenses`, `map` |
| `/logistics` | `vehicles`, `equipment`, `consumables` |
| `/communication` | `compose`, `alert`, `chat`, `news`, `sms-history` |
| `/documents` | the library, `photos` |
| `/clients` | `companies`, `billable-elements` |
| `/organization` | `sections`, `org-chart`, `map` |
| `/statistics` | `dashboard`, `annual-report`, `financial-report`, `reports` |
| `/admin` | settings, `references`, `security`, `permissions`, `monitoring`… |
| `/account` | the user's own pages (charter, notice, data) |

A place has no page of its own (`/admin`, `/planning`… are 404): the menu links to its pages.

### Route names

Singular, **dotted**, `resource.action` / `resource.subresource.action`; kebab-case
within a segment; **no abbreviations** (`availability`, not `dispo`); every route
carries a domain prefix (`photo.album`, not bare); the standard verb set
(`index/store/show/update/destroy`).

### Class & file names

- Controllers `EnglishSingular + Controller`; Models English singular PascalCase;
  Services English + `Service`; Form Requests `Verb + Noun + Request`.
- Views: `resources/views/<english-domain>/{index,show,form}.blade.php`; partials
  `_name.blade.php` or `partials/`; one folder per domain.
- Assets: `ob-<english-domain>[-<page>].(css|js)`.

### Canonical domain dictionary (legacy french → english)

| Legacy        | English         |     | Legacy          | English        |
| ------------- | --------------- | --- | --------------- | -------------- |
| evenement     | event           |     | organisation    | organization   |
| vehicule      | vehicle         |     | statistique     | statistics     |
| materiel      | equipment       |     | habilitation    | permissions    |
| consommable   | consumable      |     | parametrage     | references     |
| cotisation    | dues            |     | geolocalisation | geolocation    |
| garde         | duty            |     | remplacement    | replacement    |
| astreinte     | on-call         |     | disponibilite   | availability   |
| equipe        | team            |     | indisponibilite | unavailability |
| renfort       | reinforcement   |     | bilan           | annual-report  |
| organigramme  | org-chart       |     | cartographie    | map            |
| trombinoscope | photo-board     |     | main-courante   | logbook        |
| sitac         | tactical-map    |     | cav             | reception-centre |

---

## See also

- [architecture.md](architecture.md): directory structure and layer responsibilities
- [brand-identity.md](brand-identity.md): user-facing copy, colors, icons, images
- [development.md](development.md): running the app, assets, tooling
- [legacy-mapping.md](legacy-mapping.md): full legacy → Laravel file map
- [TODO.md](../../.github/TODO.md): migration strategy and per-menu tracker
- [CONTRIBUTING.md](../../.github/CONTRIBUTING.md): branching, commits, PR process
