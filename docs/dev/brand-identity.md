# Brand identity

How OpenBrigade looks and sounds: words, symbols, colors, icons, images. Code structure is in
[conventions.md](conventions.md). **Consistency above all**: when a case is not covered, copy
the most common existing pattern, then add the rule here.

## 1. Tone

Professional but friendly: clear, calm, respectful. Never cold, never casual.

- Always **vous**, never "tu".
- Short, active sentences. Say what happened, then what to do.
- Direct imperatives ("Choisissez…") over repeated "Veuillez…".
- No blame, no exclamation marks, no capitals for emphasis, no "avec succès".

## 2. French UI copy

All UI text lives in `lang/fr/*.php` (Blade hardcoding is blocked by the i18n lint), with its
English twin in `lang/en/*.php`: same keys, same placeholders (`tests/Lint/I18n/EnglishParityTest`).
Add a text to both files in the same change. `lang/fr.json` only translates strings that framework
views use as `@lang('…')`, such as the mail layout footer and the pagination summary (« Affichage
de 1 à 48 sur 66 résultats »).

English UI copy (`lang/en`) follows §3: US spelling, sentence case, "you", no space before
`: ; ? !`, quotes “…”, the same vocabulary for the same things (Activity, Duty, Skill, Dues,
Staff, Delete, Save, Edit).

- **Sentence case** everywhere: `Journal d'activité`. Acronyms and names keep their case.
- **Patterns**: success `Événement enregistré.` · error `Le fichier est trop volumineux. La taille maximale est de 10 Mo.` · confirm `Voulez-vous vraiment supprimer ce véhicule ? Cette action est irréversible.` · empty `Aucun événement pour cette période.` · loading `Chargement…`
- **Vocabulary**: Supprimer (not Effacer), Enregistrer (not Sauvegarder), Modifier (not Éditer), Ajouter, Rechercher, Exporter, Annuler, Personnel, Section.
- **Typography**: see §4 (spaces, guillemets, en dash, ellipsis); accented capitals (`État`).
- **Formats**: date `d/m/Y`, time `H:i`, range `08:00–12:00`, decimals `12,5`, money `Money::format()` → `12,50 €`, empty value `__('common.empty_value')` → `-`. Storage stays ISO.

## 3. English (code, docs, commits)

- US spelling (`organization`, `color`), matching identifiers.
- Docs: "you", sentence-case headings, short paragraphs, tables for reference data.
- Comments explain *why* in one short sentence.
- Doc files are lowercase kebab-case (`brand-identity.md`), except conventional names
  (`README`, `CHANGELOG`, `AGENTS`, `CLAUDE`, `CONTRIBUTING`, `TODO`, `IDEAS`).
- Product name: **OpenBrigade**. Legacy: **eBrigade**.

## 4. Symbols

Rules per language. Lint: `tests/Lint/Text/` (French on `lang/fr`, en dash in English prose).
Values joined in code go through `App\Support\Typography` (`join()`, `range()`, `dash()`), which
reads the separators of the UI language from `lang/<locale>/common.php` (`typography.*`): never
write a dash between two values in PHP, Blade or SQL.

| Sign | French UI text (`lang/fr`) | English (code, docs, commits) |
|---|---|---|
| En dash `–` | Ranges, no spaces (`0–14 ans`, `08:00–12:00`); between words, spaced (`Plafond – :section`) | Ranges only (`1–5`, `2025–2026`) |
| Em dash `—` | Not used | Sparingly, unspaced |
| Hyphen `-` | Compound words, reference numbers (`n° 88-1149`), empty value | Compound words, empty value |
| Before `: ; ? !` | A space (`&nbsp;` in HTML) | No space |
| Quotes | `« :name »`, never `"` | `"…"` |
| Ellipsis | `…`, never `...` | `...` in code, `…` in prose |
- **Pipe** `|`: page titles (`Événements | OpenBrigade`).
- **Arrow** `→`: docs only, for paths and mappings.
- **Guillemets** `« »`: quoting a name in French copy.
- **Emoji**: never.

## 5. Colors

- Every color is a token in `resources/css/variables.css`, named for its role. No raw hex in
  module CSS or Blade (legacy hex values: move them when you touch the file). Stylelint enforces
  it on migrated files (`npm run lint-css`).
- Two variants of the Transition design: **Transition** (light, default) and **Nuit** (dark), set
  on `<html data-theme>`. The user's choice (`data-theme-pref`: `transition`, `nuit` or `auto`)
  defaults to `auto`, which follows the device (`public/js/ob-theme.js`). A variant only
  overrides `--ob-*` tokens; components never test `[data-theme]`.
- `--ob-*` tokens come from the frozen mockup (`tests/e2e/reference/mockups/skeuo.css`, `--sk-*`
  there).
- Bootstrap classes carry meaning: `primary` main action (one per view), `secondary` neutral,
  `success` done/valid, `danger` destructive/error, `warning` attention, `info` neutral info.
- Brand: navy (`--bs-primary`, `--ob-mod`, `--ob-primary-bg`) for brand surfaces, coral `--ob-accent` for active states only (never
  text on white, never danger).
- Color never carries meaning alone; text meets WCAG AA contrast.

## 6. Icons

Font Awesome 7 Free, `fas` only. One icon per action: add `fa-plus`, edit `fa-pen` (not
`fa-edit`), delete `fa-trash`, save `fa-save`, cancel `fa-times`, confirm `fa-check`, view
`fa-eye`, duplicate `fa-copy`, back `fa-arrow-left`, search `fa-search`, refresh `fa-sync`, Excel `fa-file-excel`,
download `fa-download`, print `fa-print`.

- Icon before text, `me-1`, `aria-hidden="true"`.
- Icon-only buttons get `title` and `aria-label` (same French text).

## 7. Images

- Static images in `public/images/`. SVG for logos, icons, insignia; PNG/WebP for photos.
- **Logo**: a roundel, a sword in front of a fleur-de-lys on an eight-pointed star (CC BY-SA 4.0,
  credits in [../legal/logo.md](../legal/logo.md)). `images/logo.svg` (Transition) and
  `images/logo-dark.svg` (Nuit). Show it as `<img class="ob-logo" src="{{ asset('images/logo.svg') }}">`:
  the `--ob-logo` token swaps the file with the theme. Favicon: `public/favicon.svg`
  (follows the device's dark mode), `favicon.ico`, `apple-touch-icon.png`, linked from
  `layout/_theme.blade.php`.
- Meaningful images get a short French `alt`; decorative ones `alt=""`. Never omit `alt`.
- Avatars via `HasAvatar::getAvatarUrl()`. No hotlinking; external URLs go through `config/`.
- Nothing above 500 KB in the repo.

## 7b. Objects and motion (Transition design)

Things on screen are drawn as the real object they replace; pick the object, not a decoration.

| Object | Use for | Component |
|--------|---------|-----------|
| Paper sheet | Lists and tables | `<x-ob-commandbar>` + `<x-ob-table>` |
| Sticky note | Explanations, never errors | `<x-ob-note>` |
| Rubber stamp | A state reached (Clôturé, Validé) | `<x-ob-stamp tone="red\|ok\|ink">` |
| Washi tape | Events on a calendar | `.ob-tape .ob-tape-{garde,formation,dps,manoeuvre}` |
| Split-flap counter | Key totals | `<x-ob-flap :value :label>` in `.ob-flapboard` (`.ob-flapboard-compact`: side by side, label under) |
| Dial | A rate (0-100) | `<x-ob-gauge :value text label>` |
| Wall calendar | Month views | `.ob-wallcal` + `.ob-cal-grid`, or FullCalendar inside `.ob-wallcal` (overrides in `ob-calendar.css`). The `data-ob-calendar` element is the `.fc` root itself: FullCalendar's variables are set with `[data-ob-calendar].fc` (unlayered, solid colour tokens only, a gradient token leaves the buttons transparent). `data-compact` = dashboard month with event dots |
| Magnetic board | Duty planning, drag or tap-then-tap | `<x-ob-board>` (`eraser`, `actions` slot) + `.ob-magnet`; duty grids `ob-board.css`, moves `ob-board.js` → `POST /operations/duty/board/move` (one move saved at once, 409 when the board changed) |
| Corkboard + index cards | Org charts | `<x-ob-cork>`, `<x-ob-index>`, `ul.ob-org` |
| Logbook | Main courante, history | `<x-ob-logbook :entries>` (entry: time, title, text, link, stamp, author, important; `head` slot for the first line, default slot for the entry form) |
| Carbon-copy slip | Replacement request (`replacement/create`) | `.ob-slip*` in `ob-fiche.css`: white sheet on its pink copy, numbered boxes sharing borders, answers typed on the lines, choices as name tags (radio), stamp to send |
| Request slip | Declare an absence (`unavailability/create`) | `.ob-absence-slip` in `ob-absences.css`: paper sheet with a perforated top edge; hours fields shown only for « Heures » |
| ID badge | Trombinoscope (`personnel/photo-directory`) | `.ob-idbadge` in `ob-personnel.css`: punched slot, square photo, name, section, role (permission group); lifts on hover |
| Pre-printed form | Activity form (`event/form`) | `.ob-fiche*` in `ob-fiche.css`: letterhead with number box, numbered typed sections (CSS counter on `.ob-form-label`), answers typed on ruled lines, printed tick boxes, rubber-stamp save, delete coupon under a perforation; `--ob-file-*` paper |
| Operations desk | Activity | `<x-ob-desk>` + `<x-ob-desk-doc>` + `<x-ob-desk-pane>`: oak desk (`public/images/desk/oak.svg`, `walnut.svg` at night: whole boards with staggered joints, stretched over the desk, never tiled) keeping its shape (scales as one picture, full-screen button), objects scattered at fixed spots and drawing their real content (clipboard roster, pinned map, logbook lines, telex, plates in a folder, in-tray), mug / radio / pens as decor; a click lifts a document, Esc puts it back, `#key` URL, fold kept in localStorage; card list below 1100px; a page shown on the desk (`embed`) loses its breadcrumb (`html.ob-in-desk`), and the pane's slot can sit above it (Remplacement: waiting list) |
| Filing drawer / dossier | Documents | `<x-ob-drawer>` (`pressboard` for the dossier, `local hash` for in-page tabs with one URL each; a hash naming an element inside a pane opens it) |
| Account book | Bilan financier | `.ob-ledger` (ob-statistics.css): cloth cover, ruled page, euros / cents columns, entries in `--ob-font-hand`, one line per entry with its date (time when known) and a link to its record; sections and types fold with `<details>`; an eye hides any line, type or section (struck out, left out of totals and exports; `hide[]` in the URL, swapped in place by `ob-ledger.js`) |
| Filing cabinet | Bibliothèque (wood), Rapports (steel, manila folders) | `<x-ob-cabinet>` + `<x-ob-cabinet-drawer>` (`steel`), folders `.ob-rfolder`, open folder `.ob-rdossier` |
| Wall map | Carte des activités, Géolocalisation, Cartographie | `<x-ob-wallmap :markers :label>`: push pins = fixed points, figurine = live position, legend |
| Army planning map | SITAC | Olive canvas map case (stitched seam), acetate sheet with steel clips, grease-pencil captions (`--ob-font-hand`), field cards and a green plastic stencil as floating panels; symbols and colours from the French graphic chart (green people, red fire, blue water, orange special risks, magenta command, black routes) |
| Light table | SITAC (tactical map) | `<x-ob-tacmap>`: map under an acetate sheet, steel base switch |
| Key board, number plate | Véhicules: which keys are out (running activity, or taken by hand: drag or button) and by whom; registrations as plates | `<x-ob-keyboard :rails>`, `<x-ob-plate>` |
| Rocker switch | On / off settings on control panels | `<x-ob-switch name label :checked hint>` |
| Message box | Every alert, confirmation, short input | `window.obDialog.alert / confirm / prompt`, `data-confirm` (a slip of note paper; never the browser's dialogs) |
| Time range filter | Bilan financier, Statistiques ▸ Tableau de bord, Cotisations, Carte des activités (breadcrumb or map bar, right) | `<x-ob-timepicker from to action>`: Grafana-style button + panel (quick ranges, absolute dates); `years` + `year` for pages computed per year, `periods` + `period` adds a « Périodes courantes » column (Cotisations); `near` puts today, tomorrow, this week and the next 7 days first (Carte des activités); the button names the chosen quick range. Use it for every period / year choice |

Motion explains a move and nothing else: a dialog opens out of its button, a tab pane enters from
the side of the tab you left, a pin flies into the navbar, a window shrinks into the dock, a stamp
thumps down when its state becomes true. Nothing animates on load or on its own, except live
state. `prefers-reduced-motion` turns it all off (`ob-motion.css`).

## 8. Enforcement

- `tests/Lint/Text/`: French typography (`FrenchTypographyTest`), en dash only for ranges outside French text (`EnDashTest`).
- `.husky/lint-blade-i18n.mjs`: no hardcoded Blade text.
- The rest: review, and AI agents via [AGENTS.md](../../AGENTS.md).
