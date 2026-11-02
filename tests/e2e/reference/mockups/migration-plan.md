# Migration plan: OpenBrigade to the "Transition" design

Plan to move the whole app to the design and information architecture validated in this
folder. **Implementation does not start before the go-ahead and before the gate in §1 is met.**

References: mockups in this folder (the visual spec), [information-architecture.md](information-architecture.md)
(model, menu, organisation types), app docs `docs/dev/*.md`.

## 1. Gate before any implementation

| Check | How |
|-------|-----|
| Every UI feature is ported from legacy | `routes/web_legacy_bridge.php` serves no page anymore (today: chat, activity map, export, about, section edit, equipment and consumable pages, company detail) |
| Mockups frozen | This folder tagged; one screenshot per page × variant × viewport archived as the reference |
| Characterization tests on the current UI | Playwright workflows of §6 recorded against today's app and green, so behavior regressions show up later |
| Open decisions answered | §9 |

## 2. Rules every page follows

| Rule | Detail |
|------|--------|
| One menu item = one page | Each entry has its own route, controller action and view. No entry is a query filter of another page (today `/events?type=MC`, `/messages?category=amicale`) |
| Only exception: me / my team | Pages where a manager plans for himself and for his people (disponibilités, absences, horaires, remplacements, calendrier) carry a "Moi / Mon équipe" switch on the page bar |
| Active menu item by route | `config/navigation.php` gives each item a route name and `active` route patterns. The highlight never comes from comparing URLs, so two entries reaching related pages light up correctly |
| Breadcrumb names the page | No duplicate title. Page commands sit on the breadcrumb row (`x-ob-pagebar`) |
| Bulk actions are desktop only | Selection checkboxes and the bulk bar show from `md` up. Phones get a row action instead |
| Real objects | Tables on paper sheets, calendar, planning board, logbook, drawer, cork. Sticky notes pinned on cork, stuck elsewhere. No floating text |
| Motion explains a move | Nothing animates on load or on its own (except live state). `prefers-reduced-motion` turns it off |
| No who-does-what labels | Roles shape the menu through permissions only |
| Every page works in a window | A page renders without the shell (embed layout) and lays out by its own width, not the screen's: at 560 px inside a 1440 px screen it looks like its phone or tablet layout (container queries, §3) |
| Brand | `docs/dev/brand-identity.md` stays the authority (vouvoiement, `lang/fr`, `fas` icons, tokens) |

## 3. Maintainable CSS

| Decision | Detail |
|----------|--------|
| One token source | `resources/css/variables.css` holds the Transition block and the Nuit block (`[data-theme="nuit"]`). Old token names become aliases during the migration and are deleted in phase 6 |
| Cascade layers | `@layer tokens, bootstrap, base, components, objects, pages, motion;` set once in `app.css`. Order decides, not specificity |
| One file per thing | Existing `ob-*.css` pattern: `ob-sheet`, `ob-board`, `ob-logbook`, `ob-note`, `ob-drawer`, `ob-cork`, `ob-flap`, `ob-gauge`, `ob-stamp`, `ob-pagebar`, `ob-fieldset`, `ob-context`, plus the existing `ob-calendar`, `ob-motion`, `ob-navbar`, `ob-sidebar` |
| Variants are tokens only | A component never tests `[data-theme]`. Nuit only overrides tokens. Objects that change material (sheet into blueprint, board into black glass) read material tokens |
| Markup through Blade components | `x-ob-sheet`, `x-ob-board`, `x-ob-note`, `x-ob-pagebar`, `x-ob-stamp`, `x-ob-flap`, `x-ob-gauge`, `x-ob-logbook`, `x-ob-drawer`, `x-ob-dossier`, `x-ob-fieldset`, `x-ob-context-picker`. Pages never hand-write object classes, so a change happens in one place |
| Behaviors as JS modules | `resources/js/ob-*.js`, driven by `data-*` attributes, no inline scripts: shared `flip`/`fly` helpers, board, flap, dossier tabs, nav highlight |
| Lint in the pre-commit hook and CI | Stylelint: no hex outside `variables.css`, `selector-max-specificity 0,3,0`, no `!important` outside utilities, no unknown custom properties. New `npm run lint-css` next to `lint-i18n` |
| Dead CSS stays out | Playwright CSS coverage report at the end of each phase; unused rules are deleted, not kept "in case" |
| Breakpoints | Bootstrap's only (`sm 576`, `md 768`, `lg 992`). Every component file ends with its phone rules |
| Container queries | Page content (`main`) is a size container. Components that change layout (toolbar, sheet table to cards, board columns, dossier tabs, detail anchor menu) switch on `@container` at the same widths, so they adapt in a window as well as on a phone. Media queries stay for the shell only |
| Windows | `ob-window.css` (clipboard, clip, dock) and `ob-windows.js` (open, detach, drag, resize, reduce, dock, Alt+1…9). The shell renders the dock and the sidebar buttons; pages add nothing |

## 4. Information architecture in the app

| Change | Where |
|--------|-------|
| New menu (groups of information-architecture.md §3) | `config/navigation.php`: per item `route`, `active`, `icon`, `label` key, `permission`, `feature`, `scope` (self / team) |
| Organisation vocabulary | `lang/fr/vocabulary/{type}.php` with SDIS as fallback, read through one helper in labels, breadcrumbs, titles |
| Modules per organisation type | Defaults of `ob_feature` applied by the setup "Type d'organisation" page. Admins can still toggle each one |
| Distinct pages to create | Main courante (day log), Garde du jour (today's garde dossier), Tableau de garde with tabs Journée, Semaine, Mois, Calendrier (one URL per tab), Actualités under Communication, Carte des activités (native), Trombinoscope entry, Bilan financier |
| Activity dossier | `event.show` becomes the dossier. Tabs come from the type flags (`PIQUET`, `TE_BILAN`, `REMPLACEMENT`, `CLIENT`, documents…) |
| Main courante | One MC event per section and day, created when its first entry is written. Data migration groups today's MC events and logs by section and day |
| Astreintes | A band on the tableau de garde board. `DutyController` and `DutyRosterService` feed one view model |
| Permission alignment | Route middleware and menu permission become identical for each item (list in information-architecture.md §7) |
| Server-side preferences | Theme (Transition, Nuit, follow the device), pins (already `shortcuts.toggle`), sidebar rail |
| Windows | Desktop (`lg` and up). A page opens in a window from the window button on its page bar (detach: the main area goes back to the previous page) or from the window icon next to the pin in the sidebar (you stay where you are). Up to 4 windows; reduced windows wait as icons in the navbar dock, right of the pins. State per browser tab (`sessionStorage`), see §9 |
| Embed layout | `layouts/embed.blade.php` (no navbar, sidebar or dock) chosen by `?embed=1`. A middleware keeps the parameter on redirects and on links and forms rendered inside, so a form posted in a window, its validation errors and its redirect stay in the window. The page reports its title and icon to the host by `postMessage` |
| Framing | `Content-Security-Policy: frame-ancestors 'self'` (and `X-Frame-Options: SAMEORIGIN`) on every response: only OpenBrigade can frame itself. The login and session-expired (419) pages break out of the frame to the top window; a 403 stays inside the window |

## 5. Phases

Each phase is a series of PRs that ships on its own. The old look disappears page by page. No
second UI is maintained in parallel.

| Phase | Content | Done when |
|-------|---------|-----------|
| 0. Tooling | Playwright (3 viewports, 2 variants), axe, visual baselines, persona seeder, Stylelint, CSS layers skeleton | CI runs the characterization suite green |
| 1. Tokens | Transition and Nuit token blocks, aliases, Bootstrap overrides (buttons, forms, switches, cards, tables) | Every page still works, visual diff limited to colors and depth |
| 2. Shell | Navbar (pins, window dock, context pill, quick add, user menu), sidebar (search, groups, pins, window buttons, rail, phone drawer), new navigation config, active by route, vocabulary, theme preference, embed layout and windows | Navigation and window workflows pass for the 5 organisation types. Old-look pages already open in windows; they lay out well there once migrated (container queries come with phase 3) |
| 3. Core components | Page bar, sheet tables (toolbar, columns, card view, desktop-only bulk), fieldsets, segmented tabs, modals opening from their trigger, toasts, flash | `ob-table`, `ob-toolbar`, `ob-commandbar`, `ob-card` rebuilt on top, every list page migrated |
| 4. Objects | Calendar, board, logbook, drawer, cork org chart, flap counters, gauges, stamps, notes, graph-paper charts | Component gallery page (dev only) shows each object in both variants and at 3 viewports |
| 5. Pages by module | Order: dashboard, personnel, activities and dossier, garde (tableau, garde du jour, astreinte band, roster publish and auto-fill), main courante, mon planning, logistique, communication, documents, clients, organisation, statistiques, administration (references hub, notifications, security, permissions, monitoring, backup, maintenance, plugins, setup), account and auth pages, error pages, print views | Each page meets the definition of done (§7) |
| 6. Cleanup | Delete aliases, old CSS and JS, unused views. Docs and changelog | CSS coverage shows no dead rule. `docs/dev` matches the code |

## 6. Verification through the workflows

### Tools

| Layer | Checks |
|-------|--------|
| Pest feature tests | Each route: 200 for an allowed persona, 403 otherwise. Menu contains an item if and only if permission and feature allow it. Active item matches the route. Vocabulary per organisation type |
| Playwright workflows | The lists below at 390×844, 820×1180, 1440×900, in Transition and Nuit, reduced motion on for determinism |
| Visual regression | One screenshot per page × viewport × variant, reviewed in the PR |
| Accessibility | axe on every page, keyboard-only run of the main workflows, AA contrast in both variants, 200 % zoom |
| Layout guards | No horizontal overflow at 390 px outside designated scrollers, nor in a 560 px window. Phone tap targets ≥ 44 px. No bulk checkbox visible below `md` |
| Lints | `composer test`, `composer analyse`, `composer pint -- --test`, `npm run lint-i18n`, `npm run lint-css` |

### Personas (seeded)

Admin · Chef de centre (two sections) · Chef de garde · Formateur · Logisticien · Secrétariat ·
Membre bénévole · Salarié (horaires) · Auditeur. One dataset per organisation type.

### Common workflows

| # | Persona | Workflow |
|---|---------|----------|
| 1 | Membre | Logs in with 2FA, dashboard, opens his next garde, signs up for an activity, sees the toast and the count change |
| 2 | Membre (phone) | Fills next month's disponibilités |
| 3 | Membre, chef | Absence requested, validated, shown on the calendar, excluded from auto-fill |
| 4 | Membre, collègue, chef | Replacement on a garde shift: asked, accepted, approved, seat updated |
| 5 | Chef de garde | Builds today's crew on the board (drag on desktop, tap on phone), crews become "Armé", publishes |
| 6 | Chef de centre | Creates the month roster, auto-fill, adjusts, publishes. Members see it only once published |
| 7 | Chef de garde | Puts the officer on the astreinte band, sees it in Garde du jour |
| 8 | Chef de garde | Main courante: first entry creates the day, adds interventions and messages, links an activity, closes the day, prints |
| 9 | Responsable | Poste de secours for a client: competences required, vehicles, inscriptions, close, bilan, invoice |
| 10 | Formateur | Formation session, participants, presence stamps, documents |
| 11 | Secrétariat | Quick add a person, edits each tab, sends credentials, merges a duplicate |
| 12 | Secrétariat | Personnel list: filters, columns, card view, XLS and CSV export, bulk mail on desktop, row action on phone |
| 13 | Admin | Competence hierarchy: add and remove levels, switches save with the tick |
| 14 | Logisticien | Vehicle inspection date, attaches equipment, consumable stock |
| 15 | Chef | Alerts a section by SMS, checks the history |
| 16 | Secrétariat, membre | Uploads a document with access rights, the member sees only what he may |
| 17 | Chef de centre | Creates a sub-section, folds the org chart, switches the active section: data narrows |
| 18 | Chef de centre | Switches role to Formateur, menu follows his permissions, switches back |
| 19 | Chef | Annual report, changes the year, exports |
| 20 | Admin | Turns a module off: the menu entry disappears and the route refuses. Changes the organisation type: labels change |
| 21 | Admin | Edits a mail template, checks the queue |
| 22 | Anyone | Picks Nuit, finds it again on another device |
| 23 | Anyone | Pins and unpins shortcuts, searches the menu, collapses the rail, uses the phone drawer |
| 24 | Chef de centre | Disponibilités: switches between "Moi" and "Mon équipe" |
| 25 | Anyone | Two menu entries leading to related pages: only the entry used is highlighted |
| 26 | Chef de garde | Detaches the main courante into a window, goes on to the tableau de garde, writes an entry in the window, reduces it to the dock, brings it back with a click and with Alt+1 |
| 27 | Secrétariat | Opens a person from the sidebar in a window while editing another one, copies a phone number across, saves in the window, the toast shows in the window |

### Uncommon workflows

| # | Case |
|---|------|
| U1 | Night shift across midnight and across a daylight-saving change (28/03/2027) |
| U2 | An absence validated after the person was seated: the seat is flagged |
| U3 | Replacement by someone without the required competence: refused with a reason |
| U4 | Two chefs editing the same board at once: the second gets a conflict message, nothing is lost |
| U5 | Role inherited from a parent section; changing section resets the role |
| U6 | A module turned off while a user has its page open |
| U7 | Organisation type changed after years of data: only labels change |
| U8 | Main courante entry after the day was closed: needs the reopen permission. Two sections log the same day |
| U9 | Fresh install with no data: every page shows its empty state |
| U10 | Very long names, 500 rows per page, a board with 1 vehicle and with 20 |
| U11 | Keyboard only, screen reader labels, 200 % zoom, reduced motion |
| U12 | Session expires during a drag on the board or a long form: work kept after login |
| U13 | Print views: month roster, calendar, main courante, personnel badges |
| U14 | Direct URL to a page the menu hides: refused |
| U15 | Old `/legacy/...` bookmark: redirected to the new page |
| U16 | Member opens a hidden roster month by URL: refused |
| U17 | Person without photo, grade or section; external and contractor categories |
| U18 | Army dataset with units nested 4 levels deep: org chart on phone and desktop |
| U19 | Form in a window: validation error, then save and redirect, all inside the window; a download from a window |
| U20 | Session expires while windows are open: login opens in the top window, windows reload afterwards |
| U21 | Fifth window refused with a message; opening a page already in a window brings it forward |
| U22 | Screen narrowed below `lg` with windows open: windows and dock hide, come back when it widens. Nuit picked: open windows follow |
| U23 | A window shows a page the user loses access to (role switch, module off): the window shows the 403 page, not the shell |
| U24 | Another site tries to frame an OpenBrigade page: the browser refuses |

## 7. Definition of done for a page

- Matches its mockup in Transition and Nuit, at 390, 820 and 1440 px.
- Its workflows (§6) pass in Playwright. Pest covers its route and its menu entry.
- axe clean, no overflow, motion rules respected, tap targets ok.
- Built only from Blade components and tokens; Stylelint and the i18n lint pass.
- The owning doc is updated (`brand-identity.md` for objects and motion, `conventions.md` for
  CSS layers and components, `architecture.md` for files), plus a `CHANGELOG.md` entry.

## 8. Risks

| Risk | Answer |
|------|--------|
| The design drifts page after page | Components and the gallery page are the only source; visual diffs in review |
| CSS grows again | Layers, Stylelint budget, coverage report per phase |
| Data migration of the main courante | Dry run on a copy of production data, reversible migration, counts compared before and after |
| Users lost in the new menu | Legacy redirects, a one-time "what moved" notice listing the coverage table |
| Drag and drop on phones | Tap-then-tap is the phone path, tested at 390 px |
| Pages cramped in a window | Container queries (§3) and the 560 px layout guard; a page that cannot work narrow sets a minimum window width |
| Clickjacking through the embed layout | `frame-ancestors 'self'` on every response, tested (U24) |
| Four live pages at once | Limit of 4 windows; a reduced window keeps its frame but polls nothing visible (live widgets pause when hidden) |

## 9. Decisions still needed

- **Hats and the menu**: when a user switches to one role, should the groups that role never uses
  fade out but stay clickable, or disappear until he switches back?
- **Theme default**: Transition for everyone, or follow the device's light or dark setting?
- **Old look during the migration**: none (plan above), or a temporary per-user switch?
- **Window memory**: windows last for the browser tab (mockup), or are saved per user on the
  server so they come back after logging in again or on another computer?
