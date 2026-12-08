# Changelog

All notable changes to **OpenBrigade** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

The version stamped here is the **code** version: the single source of truth is
the [`VERSION`](VERSION) file at the repository root (surfaced as
`config('brigade.version')`). The **installed** version (what a running instance
has actually been migrated to) is stored in the database (`configuration` row
`version`) and stamped by a release migration; see
[`docs/dev/versioning.md`](docs/dev/versioning.md) for how the two relate and how
to cut a release.

## [Unreleased]

_Changes landing after 6.0.0 are listed here._

### Added

- `php artisan ob:legacy:import <dump> --files=<eBrigade folder>`: moves an eBrigade 5.5 site (database and files) to OpenBrigade in one command, with a before / after row count of every table.

- Modèles de documents: one editor for printed documents (#118). Each document can have a model per section (else the parent section's, up to the root section), with page format and margins, a header and footer on every page, the text, texts placed at a fixed spot and a background image; « Aperçu PDF » shows the result. Starts with the letterhead, the conventions and the new-member letter.
- Papier à en-tête: set in Modèles de documents (background image or PDF, margins, header and footer) instead of the section's Personnalisation tab; existing letterheads and margins were carried over, and every PDF drawn on the letterhead uses it.
- Conventions and the letter to a new member are drawn on the server from their model (section's own or inherited) and download directly; the signed copy carries the section's signature.
- Diplômes: each diploma is a model of Modèles de documents (fields placed on the page, background, print settings), with its own per section as before; diplomas and duplicatas download as server PDFs. Existing layouts and backgrounds were converted.
- Carte de membre and Personnel ▸ Badges: the card is a model of Modèles de documents per section (background, texts, photo, QR code to the member's file) and prints as a server PDF, alone or ten to an A4 sheet with cut marks; the section's badge image moved into it.
- Locate a member on request (#122): from the Géolocalisation folder of the member file, or from the members map with « Demander une position », a manager asks for the member's position for a period; the member gets an SMS or e-mail to install OwnTracks and accept, then the app's setup (button, QR code). Positions show on the members map for 24 hours; the member can withdraw at any time from the link or Mon compte ▸ Position, and the app is then told to stop.
- Remplacements: the status column shows rubber stamps (Validé, Refusé, Accepté, En attente), and a manager opens the list on « Ma section » instead of an empty « Mine ».
- Compétences: the list sits on a ring-binder sheet, and the expiry column shows an « Expirée » or « À renouveler » stamp.
- Notes de frais: the list uses the search bar (criteria, columns, saved searches) with XLS, CSV and PDF exports, and the status shows as a stamp.
- SITAC: an army planning map of the activity. The map fills a canvas map case with fold-away panels and goes full screen; its base switch floats on the map, and on the activity desk sits in the window's title bar. Two modes: « Carte » to move around and select, « Objets » to drag elements; drawing works in both. A stencil offers the symbols of the French graphic chart of the operational tools (zone, sinistre, actions, moyens, organisation, contexte), coloured by family and drawn solid when active, dashed when planned, with their codes (EMUL, PRV…), position and planned time; teams, interventions and victim centres show as chart symbols and stay live. Elements are edited, rotated, resized, deleted and undone (Ctrl+Z); « Figer la situation » keeps the situation at a moment, and each main courante entry does so on its own. The old flags and traces of eBrigade are not carried over. The frozen situations replay on a timeline (slider, « Lire la chronologie », « Retour au direct »), read-only. « Imprimer en A3 » prints the map as shown, live or replayed, north up, with a title block (activity, place, time, author, base map), a scale bar and the legend of the symbols on the map. On a phone the SITAC, on its page or on the desk, is the map alone on the whole screen, without bars: an arrow back and a recentre button at the top, the Plan / Satellite / Relief switch and a « Résumé » button at the bottom; « Résumé » is one card with the names and icons switches, the engaged means and the frozen situations (with replay). It is read-only there, cannot be printed, and a tap on the map opens no information card.
- Pages shown in a desk window use their whole frame (no padding).
- Maps: Configuration ▸ Localisation ▸ Fonds de carte lists the map sources of every map per type (Plan, Satellite, Relief, Bâtiments 3D), main first then as many fallbacks as wanted, each with an optional covered zone; tiles, styles and fonts go through a caching proxy on the server (fetched once, then served from storage; `php artisan maps:prefetch` prepares an area ahead of time).
- Tactical map `<x-ob-tacmap>` (MapLibre GL, for the coming SITAC): Plan, Satellite and a 2.5D relief with extruded buildings, from IGN in France and OpenStreetMap data (OpenFreeMap, Sentinel-2) abroad; names and icons can be hidden, a click shows the data of a building or place and its OpenStreetMap object.
- Véhicules: the fiche and the edit form are a vehicle card (security-print ground, boxed cells, plate, holographic strip, « Expiré » / « À renouveler » stamps, the four equipment tags always shown), followed by the activities logbook and the inventory; the side menu and the eye button of the list are gone, and the Neige, Climatisation, Public Address and Attelage columns show by default.
- Notes de frais: a note looks like a restaurant ticket (torn edges, typewriter type, dotted lines, big total, status stamp).
- Activité ▸ Plus: « Fiche de présence » and « Convocations individuelles » as PDF on the section letterhead, for the activity's responsable or with permission 15; a participant gets « Ma convocation » (#127). Trainings also get « Liste des stagiaires » and « Procès-verbal de formation » and « Fiche d'évaluation de la formation »; every activity gets « Consommables utilisés », « Demande de moyens », « Convocation collective » and « Ordres de mission » (a participant gets « Mon ordre de mission »).
- Fiche personnel ▸ Cotisations: « Courrier de bienvenue », the letter to a new member, as PDF on the section letterhead. Its text is the new template « Courrier au nouvel adhérent » in Administration ▸ Modèles de documents (#127).
- Statistiques ▸ Reporting ▸ Activités: « Bulletin de renseignement », the operational summary of a day or a period as PDF (activities by type, reinforcement columns, recorded figures, notable interventions, operations with ten victims or more, DPS by category), with permission 44 (#127).
- Fiche personnel ▸ Cotisations: « Reçu d'adhésion » and, on each payment, « Facture de cotisation » as PDF on the section letterhead, for the member or with permission 59 (#127).
- Cotisations ▸ « Enregistrer les prélèvements »: one payment by direct debit for every active member paying by debit who has not paid the period, at the section tariff share (own section, else the parent's) plus any pending regularisation, on the chosen debit day (#127).

### Changed

- New OpenBrigade logo (a sword in front of a fleur-de-lys on an eight-pointed star, in a roundel), in a light and a dark version that follow the theme, and the matching favicon. CC BY-SA 4.0, see docs/legal/logo.md.

- Every Artisan command is named `ob:<area>:<verb>` (e.g. `ob:backup:run`, `ob:user:reset-password`, `ob:version:show`); the list is in docs/admin/maintenance.md.

- French typography in every label and joined value: an en dash for ranges (« 0–14 ans », « 08:00–17:00 ») and between labels (« D26 – Drôme »), a space before « : », guillemets instead of straight quotes. The separators come from the language file, so another UI language can set its own.

- Tests: lint rules moved to `tests/Lint/<kind>/` (Blade, Html, I18n, Navigation, Release, Text, Url), with a new check that every literal translation key exists; tests that checked how code is written (source greps, route-exists loops, view names, mock-only calls) and the legacy-link rules are gone.

- Modèles de documents: the section list is shown as the section tree, starting at the root section; the separate « Organisation » entry is gone (the root section is the organisation).
- Default rights: the base group User now only gives what a member needs for themselves (own absences, availability, sign-ups and expense claims, views, messaging); entering every absence, accounting, expense validation, SMS, audit, duty roster editing and full read access come from section roles. Applies to new installs and reseeds; existing groups keep their grants.
- Time range picker: its panel no longer slides under the side menu when the button is near the left edge of the page (activities map).

- Add and edit forms (`?modal=add`, `?modal=edit`, members, vehicles…) show as a full page with a « Retour » button instead of a dialog; the URLs stay the same. Dialogs opened inside a page no longer show a breadcrumb.
- Sécurité ▸ Réseau lists every outbound connection (map sources, place lookup, geocoding, SMTP, SMS, postal codes, telemetry, plugin catalogues, release webhook) with where it leaves from, and reads well on a phone.
- À propos is a full-width brochure, with the up-to-date list of free components and open data.
- Vehicle types show the same icons as the vehicle list.
- Carte des activités: the day field is now the period picker used elsewhere (Aujourd’hui, Demain, Cette semaine, 7 prochains jours, months…); the map shows every activity that overlaps the period.
- Addresses: one rule for every screen, in English. A tab or a part of a page is `?tab=` (several open folders: `?tab=info,skills`), a dialog is `?modal=` (`add`, `edit`, `add-intervention`…) with `&item=` for the row it is about, and nothing is kept after a `#` any more. Creation and edit forms open as a dialog over their list or record instead of a page of their own (`/logistics/vehicles?modal=add`, `/personnel/9040?modal=edit`). A dialog closes once its form is saved and opens again with its errors when the form is refused; the « saved » message is kept. The activity's tactical map, victims, billing and reinforcement request are tabs of the activity (`?tab=tactical-map`), French words left the addresses (`/operations/logbook`, `/personnel/{id}/uniforms`, `?view=team`), and changing the section or the role is no longer a link that can be bookmarked.
- The reinforcement request of an activity sits in the « Renforts » panel and is edited in a dialog, not on a page of its own.
- Organisation map: the whole world on OpenStreetMap with every country outlined, and the departments or regions of the countries that hold a section; one pin per section with a position, without the « Sections » button. Planning permanences month: gardes read « Garde de jour / de nuit », astreintes carry their own caption, and a member comes off by dropping it back on the list (the sponge is gone; the pen tray sponge is dark in Transition, white in Nuit). Calendar: the « Liste » button and uncoloured events show in the day theme. Sections: one card per section on a phone, no eye button. Horaires: team overview on two lines per person on a phone. Switches keep a gap before their label; the permissions sheet keeps its text off the margin line on a phone; the main courante flagged rows are readable in Nuit.
- Disponibilités and Repos: your own view shows the whole month as a calendar (one list row per day on a phone), without the personnel column (R22). Notes de frais: the form stacks on a phone (R23); the report is the standard list with its criteria and exports (R24). Vehicle: the history is a plain list on a phone (R25). Tableau d'affichage: the cork board with tabs, like the dashboard (R26). Sections: cleaner phone rows (R27). Organisation map: a quiet grey backdrop (R28).
- Activity desk and forms: the replacement slip takes the full width (R14); the roster keeps one line between participants (R15); the main courante is readable in Nuit (R16); « Ajouter une partie » is a stamp in the form's theme (R17).
- Planning permanences: no « Types de garde » button on the week (R18); the month drops the list table and has a single « PDF » button (R19). Calendar: the toolbar buttons show in the day theme (R20); the team roster marks your own row « (Moi) » (R21).
- Victimes: victim, centre and intervention pages open only inside the activity desk (a typed address lands on the desk), start with a header bar holding « Retour », and end with « Supprimer » then « Enregistrer » on every tab; an intervention in the main courante opens in the Victimes window (R13).
- Victimes: the victim, centre and intervention forms take the full width and end with « Retour » instead of « Annuler »; a victim row opened from the activity desk stays in its window (R13).
- Victimes: the victims list, the centres d'accueil and the interventions use the standard table on its paper background (sortable headers, cards on a phone) (R13).
- Sitac: the « Carte » and « Objets » mode buttons show only their icon, leaving room for the recenter button (R12).
- Qualifications en masse: the content keeps a space from the red margin line (R11).
- Mes préférences: the sidebar and notification switches use the rocker switch with room between switch and label (R10).
- Paramétrage: the tab switcher sits above the card like on the other admin pages. Fonctionnalités: no more WIP badge, plain descriptions. Maintenance: the actions are plain buttons (R9).
- Consommables: the quantity column shows a bin gauge (green, red at or under the alert threshold) next to the stock (S17).
- Lists: the personnel list no longer has a row edit button and the activities list no longer has a row show icon: the row itself opens the record (R6).
- Reference lists (Paramétrage, document types, duty types): the row opens the edit window, which holds « Supprimer »; no more edit or delete buttons per row. Vehicle types and competence hierarchies reach their roles / competences from that window, and vehicle types show the roles in a read-only column (R7).
- Modèles de documents (conventions, diplômes) are now tabs of Paramétrage and « Connexions » is a tab of Monitoring (`/admin/monitoring?tab=connected-users`); both lose their own menu entry. In Nuit the group plates of Paramétrage (« Personnel et compétences »…) are dark with light text, and the diploma editor sheet keeps dark text (R8).
- Replacements: the « no substitute yet » choice is written without em dashes (R5).
- Dashboard: « Documentation » and « Communauté » open the GitHub project, the « À propos » card no longer shows the no-reply sender address as support contact (only a webmaster's address), and the widgets use « · » instead of em dashes (R4).
- Dashboard: the KPI tiles become four paper slips with a ring and a big number (participations done vs upcoming, activities and new members this month vs quarter, hours served this month vs year); the Agenda is a compact month with event dots and working previous/next buttons (R3).
- Message is a spread of the yellow pages (cream paper, the dashboard paper fold as spine, chapter headings and boxed listings); Alerte an enamel warning sign with a red frame and hazard band; both full width, with clickable tags for the first name, surname, section, e-mail, sender, organisation and date (new tags `##destinataire.section##` and `##destinataire.email##`, also in Notifications) (S18). Notifications ▸ tag picker now shows the tag labels instead of their keys.
- Chat is a handwritten diary on a leather cover: the summary lists the general chat, your sections and your direct messages (unread counts as page numbers), a search opens a new conversation with a member or one of your sections, and a conversation shows your words on the left page and the answers on the right page; Actualités are notes pinned on the cork board, urgent ones stamped (S19).
- Éléments facturables use the standard table with the search bar (criteria, columns, saved searches); « Nouvel élément » and the edit button open a modal, rows can be selected for mass edit and delete, and the section is a search criterion (S20). Bilan annuel is rebuilt as a statistician's worksheet on graph paper (S21): a title block, three sheet tabs (effectifs and means, activities, training) and lettered sections with boxed key figures, bar, line and pie charts under numbered figures, and ruled tables with totals, with an « all sections » choice next to the year, covering personnel (age pyramid, groups, status, sex, arrivals and departures, qualifications validity, absences), means (fleet, equipment, consumables), activities (by month against last year, type, weekday and time of day, presence, most active, victims, expense claims) and training. « Imprimer / PDF » prints the sheet with the browser; the former generated PDF with letterhead is gone.
- Paramétrage is a card-catalogue cabinet in four colour-coded groups (personnel, activities, means, finance), one brass-pulled drawer per list, each with its count; team, vehicle function, contact type, expense type, grade category, equipment type and category, consumable type and category, participation type, position, activity type, vehicle type and custom field, grade, competence hierarchy and duty type lists use the standard table with a « + » modal and a quick filter (S22). Notifications ▸ Modèles lie in a wire tray as stacked sheets (S22).
- Permissions: the whole page (ceilings, groups, roles, derogations) is one hand-written sheet of ruled paper with pencil index tabs and a red margin; the rights matrix has no frame or panel: handwritten rows, a pencil rule under each, scribbled ticks and crosses; one click on a cell cycles a right neutral, granted, refused. Sécurité uses rocker switches and shows a padlock, closed or open, in each settings group (S23).
- Monitoring ▸ Journaux is a perforated printer roll; Maintenance actions are fuses with a lamp and a lever, and migrations and backups beyond the tenth fold into « Afficher les N autres »; Plugins are steel rack modules whose power is a rocker switch that applies at once (S24).
- Activity desk: the mission sheet is a typed order form, the roster a ruled checklist with hatched-out absences, the main courante a ledger with typed times and handwritten remarks, the bilan a count sheet in ballpoint, the reinforcements a green-bar telex printout, the documents manila folders with a tab, and the options a steel panel with label-maker names (S28-S34).
- Disponibilités and Repos: same page bar as the redone pages, a ruled personnel roster, hand-ruled grid lines and one icon per part of the day on both pages (dawn, day, dusk, night); Disponibilités icons are coloured per period. Repos saves each ticked half-day at once, no « Enregistrer » button (S11).
- Horaires: the week is a manila punch card with a cut corner (S12). « Moi » is the own card; « Mon équipe », only with permission 13, lists every salaried member with the week total and status (pending first) and opens their card, with a hand-drawn back arrow on the card to return to the list.
- Calendar: the personnel list is the same ruled sheet as in Disponibilités, the legend a sticky note whose lines switch the activities, accepted absences and pending absences on or off.
- Printing: the calendar, Horaires, monthly on-call (permanence) and event reports are real PDFs drawn on the server (selectable text, hand-ruled tables), no longer browser prints of the page; the directory and dues lists drop their print button, their PDF export stays (S8).
- Disponibilités ▸ PDF and Repos ▸ PDF: the week or month as a real PDF drawn server-side (selectable text, hand-ruled grid, period codes with a legend), replacing the browser print page.
- « Types de garde » is now a tile of Paramétrage and « Sauvegarde » a tab of Maintenance, instead of menu entries of their own.
- Administration ▸ Paramétrage ▸ Types de document now lives at `/admin/references/document-type` like the other panels.
- Sections: rows are tinted by nesting depth and indented, actions are in the page bar.
- Administration ▸ Fonctionnalités and Options: on/off settings are rocker switches; features sit on screwed metal plates (S6).
- Confirmations, alerts and text prompts in scripts use the app's own dialog instead of the browser one (S7).

- Lists: the pagination summary is in French (« Affichage de 1 à 48 sur 66 résultats »).
- Trombinoscope: members are photo ID badges (punched slot, photo, name, section, role) on a grid.
- Absences: the start and end hours appear only when « Heures » is chosen.
- Lists: the « Actions » panel opens above the footer, so « Modifier la sélection » is no longer cut off (and unclickable) on a short list.
- Absences: the status column shows a stamp (Validé, Refusé, En attente) and the declaration form is a request slip with a perforated top edge.
- Organigramme: the tree is now index cards pinned on a corkboard (section, chief, member count), a card folds its children, « Tout déplier » / « Tout replier » sit in the page bar. Each card lists its members (linked to their file); the image export is gone.
- Remplacements ▸ « Demander un remplacement » is a carbon-copy slip: numbered boxes (activity, person, period, substitute), answers typed on the lines, the substitute picked among name tags, a stamp to send.
- Activité: the page is now an operations desk seen from above. Every part of the activity is an object lying on it and showing its content: the mission order, the roster on a clipboard, the crew whiteboard, the SITAC map, the main courante logbook, triage tags, the replacement form, the vehicle plates in a folder, the invoice, the reinforcement telex, the tally sheet, the options panel and the in-tray. A click brings it forward, Échap puts it back; SITAC, Victimes, Facturation and Remplacement now open on the desk instead of the « Plus » menu, without their breadcrumb; Remplacement lists the requests still waiting above the request form. The desk can go full screen and documents can be folded away; on narrow screens it is a list of cards. « Je m'inscris » moves to the bar next to « Modifier » and asks the registration options with the slots; each participant's answers are written on the roster. « Modifier » shows the activity as a pre-printed « Fiche d'activité »: numbered sections, answers typed on the lines, a stamp to save.
- Personnel ▸ fiche and « Modifier »: the member file is an open personnel folder. Left leaf: the photo clipped to a typed index card, and the figures circled in pen. Right leaf: the section sheets on a fastener, with coloured divider tabs, one per section. A divider pulls its sheet out of the folder or files it back, so several sections can lie open side by side; « Tout » opens them all and, pressed again, puts back the ones open before; the open sheets are kept in the address (`#info,cotisations`). Open sheets lie one under the other, each divider level with the top of its sheet. When the dividers run along the top (narrow screens) they switch views, one sheet at a time. Paper and folder have a grain, and the index card's lines run under each field. The edit form is the same folder: click the photo to change it, its sheets (Identité, Contact…) open the same way, and Identité is less dense.
- Error pages: the texts now all come from the language file, and the « Session expirée » page (419) offers « Recharger la page » first.
- Statistiques: the page and menu entry « Reporting » are now called « Rapports ».
- Rapports: the report form is now a query builder in plain French: fields with a calculation (count, sum, average, minimum, maximum, distinct), filters with operators by type (and « ou »), any number of groupings (dates by day, month or year), several sort keys, a limit, a time range, a table / bars / line / pie / number presentation, and the read-only query shown under the result. Reports saved before this change are not carried over (ready-made ones are).
- Statistiques: « Facturation » and « Notes de frais » are now tabs of « Bilan financier » (`/statistics/financial-report/billing` and `/expenses`) and no longer of Reporting. The old addresses under `/statistics/reports/` no longer exist. The « Bilan financier » menu entry opens for anyone who may see one of the three tabs.
- Garde: the Journée board is now the page `/duty` (the week stays at `/duty/weekly`), and the menu entry opens it. The old addresses `/duty/day`, `/account/password`, `/account/2fa` and `/billing/reports` no longer exist: the application keeps no redirects for moved pages.
- Véhicules: a key board above the list shows which vehicles are out. A vehicle is « Sorti » while an activity it is assigned to is running, or when someone takes its key on the board (drag the key to « Sortis », or its « Sortir » button; « Rentrer » hangs it back); the tag says who or which activity holds it and since when. Vehicles out of service have no key on the board. Every tag has the same size and carries one of four car keys. The board folds behind its header, and each rail hides behind the eye on its plate; both stay as you left them. Registrations show as number plates.
- Lists show every column on every screen: on a phone, a tablet or in a window, each row lists all its columns as « label  value » lines (several side by side when there is room) instead of hiding some. Cotisations shows the payment method, section and dates on narrow screens again.
- Carte des activités, Géolocalisation des membres and Cartographie are a printed paper map taped to the wall (cut edge, white margin, fold shadows): push pins for activities, homes and sections, a figurine for a shared live position, with a legend. The section map's popups show the section and its count again.
- Confirmations (« Supprimer… ? ») open in the application's own message box, a slip of note paper, instead of the browser's dialog; Escape or « Annuler » cancels.
- Statistiques ▸ Reporting is a steel filing cabinet: one drawer per theme (Personnel, Activités, Logistique, Organisation); inside, a blank folder per subject and the ready-made and saved reports. The chosen folder opens below with its criteria and result, and exports to XLS, CSV and now PDF from the tabs on its edge. The Bulletin de renseignement is a folder of the Activités drawer.
- Cotisations saves as you type (no save button, one request per burst of changes, a mark on each row), the payment method is chosen in the table, and the sheet has the per-page choice, pagination, and CSV and PDF next to XLS. « Tout cocher » is replaced by the mass action « Marquer comme payé » on the ticked members.
- Statistiques ▸ Bilan financier is now a paper ledger: debit, credit and balance columns, with rows that fold section ▸ type (cotisations, facturation, notes de frais, remboursements) ▸ member or activity. Each line is one entry with its date (and time when known) and opens the member, activity or expense note behind it. The eye hides any line, category or section: it is struck out and left out of the totals and the exports. The period is chosen with a time filter at the top right (quick ranges or exact dates), and the XLS and CSV exports are tabs on the ledger like on the lists. They keep the cotisations-by-profession detail.
- Statistiques ▸ Tableau de bord chooses the year with the same time filter; Cotisations chooses year and period (année complète, semestres, trimestres, mois) in it, under « Périodes courantes ».
- The napkin folds no longer show as white bands in the Nuit theme.

### Removed

- The eBrigade bridge and the eBrigade source copy: every screen is native. eBrigade's `/index.php` and `/login.php` bookmarks open the login page; other eBrigade addresses are 404. Not ported: #128-#133 and the federation-specific letters and exports.
- `legacy:migration:validate`, the `LEGACY_DB_*` settings and `storage:migrate`: `ob:legacy:import` replaces them.

- Addresses that only redirected to another screen: `/admin/connected-users`, `/documents/types`, `/legacy`, `/geolocation`, `/account/authentification`, `/statistics` and the bare menu groups (`/admin`, `/planning`, `/operations`, `/logistics`, `/communication`, `/clients`, `/organization`). Old addresses now answer « page introuvable »; the old eBrigade `.php` addresses still lead to the new pages.
- « Mes droits » (`/account/permissions`): a member no longer sees their own permissions page.

### Fixed

- Message and alert: the default text greets with a plain « Bonjour ##destinataire.prenom## » instead of raw conditional markers.
- Types de consommables: packaging and unit are read from their reference tables, so the edit form shows the stored values.
- Names: surnames with accented letters (é, è, ç…) are now fully upper-cased in lists, calendars, exports and mails (R2).
- Plugins: an error raised by a plugin (its page, view or controller) now shows a « Ce module a rencontré une erreur » page (status 424) in the app shell instead of a 500; it is still logged.
- Plugins: activating a plugin whose menu entry gives a `url` instead of a route name no longer breaks every page (« Undefined array key "route" »).
- Phone and tablet: « Section » and « Rôle » are two separate menus (each half of the pill opens its own), opening inside the top panel, which grows with it, instead of floating over the page.
- Activité ▸ Victimes ▸ an intervention: the page failed (« Undefined property … engaged ») when a team listed before an engaged one was not engaged itself.
- Remplacements ▸ « Demander un remplacement »: an activity already under way (its first part yesterday, others still to come) was missing from the list, so it was not preselected from the activity.
- Activité ▸ Bilan ▸ Dimensionnement DPS: the choices of P2, E1 and E2 showed their translation key (« dps.p2_options.0.25 ») instead of their text.
- The period picker opens toward the right when its button is near the left edge of the screen (Rapports), so its dates and « Appliquer » are no longer cut off.

- After a session expired with windows open, logging in again opened the window's page without the menu and the windows were lost; the login now returns to the dashboard and the windows come back.
- Photo albums created from the document library (« Auto-albums », import) stored their pictures where the album page could not read them, so they showed as broken images.
- Downloads of PDFs, calendars and member exports sent a misspelt `Content-Disposition` header; « Dispositif prévisionnel de secours » had a typo in the organisation settings.

### Added

- Home page: a « La brigade en nombres » widget shows the napkin statistics in the usual widget card (statistics right); it shows more as the « number of items » choice grows: the four figures only (Très peu), then the health figures (Peu), the month drawing and what to watch (Normal), the weekdays, types and fun facts (Beaucoup), everything (Énormément, Tout). The year selector of the Statistiques page moved to the right of the title.
- « Personnaliser » (home page): « Nombre d'éléments dans les widgets et les statistiques » is now Très peu · Peu · Normal · Beaucoup · Énormément · Tout and applies to every list widget (activities, my activities, consignes, actualités, birthdays, training, expense notes, alerts…) and to the number of top participants drawn on the napkin (at most 30).
- Statistiques ▸ Tableau de bord: the whole page is a paper napkin with rough estimates scribbled on it instead of panels: circled figures written rounded (« ~120 »), hachured bar and ring drawings and red-underlined captions, all in a handwriting font, with the folds as soft shadows. The napkin now also shows the health of the brigade: share of the team that took part, share of requested places found, hours per volunteer, average seniority, vehicles ready, dues up to date, the ages of the team, the busiest weekdays, dated skills, the fleet, the top 10 as vertical bars, what to watch (absences, expense notes, replacements, skills, vehicle checks, stock) and a few fun facts. The « Bilan annuel » link is gone from this page. The exact figure shows on hover and in the screen-reader text; precise figures stay in the reports.
- Lists: on a narrow screen the XLS / CSV / PDF export tabs fold into one « Exporter » dropdown instead of wrapping onto the « Colonnes » tab.
- « Exporter en PDF » on Véhicules, Matériels, Consommables, Personnel, Compétences, Activités, Remplacements, Absences, Clients, Astreintes and Bibliothèque: prints the searched list (shown columns, sort) as a PDF on faint millimetre paper, in a hand-drawn black frame with ink headers. The server now has a shared PDF engine (tc-lib-pdf) that the other PDF documents will use.
- Album photos: each album is a bound photo album on the shelf (leather cover, cover photo mounted with corners, name plate with the number of photos); an album opens as a printed page with the photos mounted with corners. The demo data now includes four photo albums.
- Bibliothèque: the library is a wooden filing cabinet. Each root folder is an oak drawer with a brass name tag (document count) and handle; pressing it slides the drawer open, and several can be open at once. Inside, documents are paper sheets with a type stamp and sub-folders are small drawers that open sideways. Drag a document onto a drawer to move it (the edit form no longer has a folder field) and drag files onto a drawer to upload them; « Modifier » ticks sheets for the mass actions. The demo data now includes a filled library.
- « Types de documents » moved from the Bibliothèque toolbar to Administration ▸ Paramétrage.
- Véhicules: the list now has the new search (criteria cards, a « Colonnes » menu to show and order columns, saved searches);
  Excel and CSV exports follow the search, the sort and the shown columns.
- The same search now runs on Matériels, Consommables, Personnel, Compétences, Activités, Remplacements,
  Absences, Clients, Bibliothèque, Types de documents, Cotisations, Astreintes, Historique SMS and
  Monitoring ▸ Journaux.
  The old quick search box and filter dropdowns are gone; the section filter is now a criterion.
- List search: a search bar on top of the criteria card looks in the text fields of the list (« Effacer » then « Rechercher » sit to its right); « + » to add a criterion moved to the last line of the card.
- List search: section criteria offer « est rattaché à », « est enfant de » and « est parent de »;
  criteria and « Colonnes » use full field names; every filter is now a criterion (the lists open
  with the same defaults as before, « Effacer » shows everything); once a search is set the
  criteria card folds to one line « Liste filtrée : … », a click unfolds it.
- Table footers, one layout: « Actions » (every mass action) then the selection count on the left;
  pages, total and lines per page on the right. Lines per page is remembered for every table, and
  Mes préférences ▸ Apparence can set it for good.
- Mass actions on every list that is not read-only: tick rows, then « Modifier la sélection » (one
  field, one value) or « Supprimer la sélection », with the same rights as one row. Personnel
  archives instead of deleting, Absences cancel, Remplacements and Absences « Modifier » is the
  decision, Cotisations clears the period's payment.
- New look, first step: buttons, fields, cards, tables and menus take the "Transition" design,
  and a dark variant (Nuit) follows the device's dark mode.
- New menu: Tableau de bord, Mon planning, Opérations, Personnel, Logistique, Communication,
  Documents, Clients, Organisation, Statistiques, Administration. Each entry opens its own page
  (Main courante, Actualités, Carte des activités and Géolocalisation des membres are now
  separate), only one entry is highlighted at a time, and words follow the organisation type
  (Membres, Effectifs, Agents…). When you act as one role, the groups it does not use fade.
- The Tableau de garde pages (Journée, Semaine, Mois, Tableau du mois) share tabs.
- A page opened by its address now asks for the same right as its menu entry.
- New navbar and side menu: pinned shortcuts fly into the bar, one pill for the active section
  and role, a menu search, and a side menu that folds to icons. Your choices of look (Jour,
  Nuit or like the device) and of a folded menu are kept on your account. In the folded menu,
  pointing at a group shows its entries beside it. The pill reads « Toutes » / « Tous » when no
  section or role is chosen. The member search box of the top bar is gone: search from the
  Personnel list.
- The look is chosen with a three-position slider, Jour · Système · Nuit (Système follows the
  device). On a phone, the account menu opens in full inside the top panel, without scrolling.
- The account menu is shorter: Mon profil, Mes droits, Mes préférences, Ma section and
  Déconnexion, with the look slider at the bottom. Your name and role no longer repeat there.
- Mes préférences has three tabs: Apparence (look slider and folded side menu, both applied at
  once; section choices), Notifications and Sécurité (password and double authentification,
  which used to be the separate Authentification page; its old address opens this tab).
- Personnel ▸ Trombinoscope: the members as photos, with the list's search and sections.
- Lists sit on paper sheets, page paths are a pill strip with the page commands beside them, tabs
  are segmented, and dialogs open out of the button you pressed. In a narrow page each row of a
  list becomes a card.
- Desk objects for the coming pages (stamps, counters, dials, wall calendar, magnetic board,
  corkboard, logbook, filing drawer), shown together on a gallery page for checking.
- Tableau de bord in the new look: key figures as cards, instructions and news as notes pinned
  on cork, Personnaliser beside the page path, readable links and calendar in both looks.
- Personnel pages in the new look (list, Trombinoscope, member card and form, competences):
  every control has a name for screen readers, and status pills stay readable at night.
- Activities, duty and main courante pages checked in the new look; every icon-only button in
  the app now has a name for screen readers.
- Every page of the menu passes an accessibility check (named fields and buttons, readable
  contrast in both looks) and fits a phone screen without sideways scrolling.
- An activity opens as a dossier: its cover shows the type, section, place and how far it has
  come (Planifiée, En cours, Terminée, Clôturée), and its content sits in folder tabs
  (Programme, Inscrits, Équipage, Moyens, Bilan, Renforts, Options, Main courante, Documents),
  only those the activity uses. Each tab has its own address; the page commands sit beside the
  page path, the less frequent ones under « Plus ». After you save a form in a tab, the dossier
  opens on that tab again.
- Garde du jour and Tableau de garde ▸ Journée are a magnetic board: one column per vehicle, one
  row per post, the people present without a seat, and an astreinte band. Drag a name onto a
  seat, or tap it and then tap the seat (« Poser ici » with the keyboard). Seats the person
  cannot take step back while the name is held. Each move is saved at once; if someone changed
  the board meanwhile, you get a message and the board shows the current state. A vehicle
  turns « Armé » once every seat is taken.
- Mon planning ▸ Calendrier hangs as a wall calendar (spiral-bound sheet, today circled in red,
  activities as tape). Managers switch between « Moi » (their own time, the default) and « Mon
  équipe » on Calendrier, Disponibilités, Repos and Horaires; the choice is kept while you
  browse.
- Opérations ▸ Main courante is the log of the day of your section: pick the day, write
  interventions and messages on the next line of the logbook (time, title, details, the activity
  concerned, important), see the day's counts and activities, close or reopen the day, print it.
  The first entry opens the day; deleting its last entry removes it. « Toutes les journées »
  lists the days that hold entries. Older main courantes are regrouped one per section and day
  by `ob:main-courante:group` (reversible).
- Tableau de garde ▸ Semaine is a whiteboard of the seven days: put members on a shift from the
  list beside it, move them to another shift, take them back off, and place astreintes. ▸ Mois
  is a whiteboard on a calendar grid: the staffing of each shift, and astreintes you move from
  day to day or wipe off with the eraser. The Calendrier tab is gone.
- Windows (wide screens): open a page in a window from the side menu or its path bar, keep up to
  four open over the current page, reduce them to the navbar and bring them back (Alt+1…9).
- Members register themselves to an activity ("Je m'inscris", choosing the shifts and accepting
  the instructions when there are some) and unregister until it is closed. The activity list now
  also shows the activities of the sections above the member's and those open to every section.
- Administration ▸ Maintenance: apply pending migrations after an update from the browser, with
  a backup first, and see when the code version differs from the installed one.
- Personal data (GDPR): download all your data from Mon compte ▸ Charte; export a member's data
  or anonymise a former member from their page; set retention periods for former members and
  victim identities (Configuration ▸ Technique), applied by a monthly purge. Opening another
  member's record is logged. See docs/admin/gdpr.md.
- Victimes: on activities with a main courante, record interventions (engaged teams, times,
  address, report), victim reception centres and victims (state, care, transport, destination,
  regulation), with the detailed PSE and PSSP assessments and attached documents. A victim can be
  identified by scanning a code. The list filters by place, victims in progress and victims to
  regulate, and the activity statistics count victims automatically.
- SITAC: a situation map for activities of a type marked "SITAC" (Paramétrage ▸ Types
  d'activité). Place flags with a text, draw four coloured traces, place the teams and change
  their status, place interventions and victim reception centres. The map refreshes every
  30 seconds; it uses OpenStreetMap.
- Dimensionnement DPS: on activities of a type marked "Dimensionnement DPS" (Paramétrage ▸ Types
  d'activité), fill in the national risk grid (public, activity, site, response time, actors) to
  get the type of first-aid post, the number of first-aiders, a split into sectors, posts, teams
  and pairs, and the minimum staff of the activity.
- Communication ▸ Chat is now part of OpenBrigade: messages appear without reloading, the
  members on the chat are listed, and a counter in the top bar shows unread messages.
- Documents attachés: attach files to a member, a vehicle, an equipment or an activity, choose
  who can open each one (access level), change it or delete the file. Files already attached
  in eBrigade are listed and open from their old folders.
- Tableau d'affichage: write, edit and delete news and duty instructions for a section (and
  its sub-sections), with a display duration, a type, an attachment and an optional e-mail to
  the members concerned. Writers can also show the expired messages.
- Activity statistics: Paramétrage ▸ Types d'activité ▸ Statistiques defines the figures of each
  type (people helped, evacuations…), the activity page records them, and they appear in the
  annual report and in Reporting (new "Statistiques des activités" subject).
- Activity consumables: a Consommables section on the activity page takes items from a stock
  (or records a type alone), adjusts the stock when the quantity changes and puts it back when a
  line is removed. Reporting gains a "Consommables utilisés" subject.
- A native "À propos" page (version, licence, credits, links to the documentation and issues).
- Qualifications ▸ Saisie par compétence: grant, change or remove one competence for many
  members at once.
- Composer la garde: on a duty activity, a grid of the members with their availability and
  absences per shift, to register or unregister them in one go.
- Absences: XLS and CSV export of the list.
- Old eBrigade links (bookmarks, e-mails) now open the matching OpenBrigade page.
- Mes préférences, now in two tabs:
  - Général: choose a favorite section, selected automatically at each login, and the order of
    sections in drop-down lists (hierarchical or alphabetical). The time zone is shown.
  - Notifications: choose which e-mail notifications you receive.

  The "Mes préférences" link of the user menu now opens this page. The "big tooltips" option and
  the legacy navbar-button preferences are retired: pinned shortcuts replace the buttons.
- Géolocalisation: a map of the activities in progress (by date, section and type) next to the
  members map, a small map on each activity's page, and geocoding of activity, section and
  member addresses with OpenStreetMap Nominatim instead of Google. Geocoding is off until an
  administrator enables it (Administration ▸ Configuration ▸ Localisation); `php artisan
  geo:geocode` places existing data. Members appear at their home address or their last shared
  position.
- Postal codes: the postcode and city fields of members, sections and clients suggest matching
  places, for any country whose list was imported, at setup or with `php artisan
  postal-codes:import FR`.
- Remplacements: ask to be replaced on an activity (all of it or one part), from the
  Remplacements page or the activity's "Remplacement" button, with a proposed substitute among the
  free members of the section; the substitute accepts or declines, the activity's manager approves
  or rejects. Approval swaps them on the activity (absence excused, places and crew seats taken
  over). Each step is e-mailed (Administration ▸ Notifications). Requests without a substitute yet,
  or for a whole activity, now show in the list.
- Garde ▸ Astreintes: add, edit and delete an on-call period (role, section, person, start and
  end), replacing eBrigade's form. The role is one of the section roles of the organisation.
- Clients: add, edit and delete in OpenBrigade, with the client's responsables (referring
  doctor, training and operations contacts) and secondary establishments, replacing eBrigade's
  forms. A member with permission 45 can update the client they belong to.
- Matériel and Consommables: add, edit and delete in OpenBrigade (from the list, a row, or the
  quick-add menu), replacing eBrigade's forms. Equipment keeps eBrigade's rules: lots that hold
  other items and consumables (with their contents on the lot's page), placement in a vehicle,
  assignment to a member, clothing sizes, and who reformed or sold an item and when.
- Statistiques ▸ Reporting, replacing eBrigade's list of fixed reports with a report builder:
  choose a subject (members, participations, activities, competences, training, vehicles,
  equipment, clients, sections), the columns and the filters (section and sub-sections, period,
  status…), optionally group by one or two columns to count and total hours or kilometres, then
  show, print or export to XLS / CSV. Reports can be saved, for yourself or shared; ten ready-made
  ones cover the most used eBrigade reports (headcount per section, hours per person, expired
  competences, vehicle deadlines…). Billing and expense-note reports are tabs of the same page;
  the Clients ▸ Suivi de facturation menu entry is gone (its address redirects).
- Diplomas, replacing eBrigade's:
  - Administration ▸ Modèles de documents ▸ Diplômes (permission 54): for each competence with a
    diploma, drag its fields (name, birth date, diploma number, dates, trainers, signature, custom
    text…) onto a preview of the diploma, choose font, size and style, upload the background image and set whether the
    diploma is printable, numbered and printed with its image. A section can have its own layout.
  - Activité ▸ Résultats ▸ Diplômes: print the diplomas of the trainees who passed, on
    pre-printed sheets (numbered or not), on white paper with the image, or as a preview.
  - Fiche personnel ▸ Formations: a member prints a duplicata of their diploma.
- Activité ▸ Résultats on training activities: once the activity is closed, its responsables
  (or permission 4) tick the trainees who passed, enter diploma numbers and the validity of the
  competence. Trainees who pass an initial training receive the competence; validity dates are
  updated, with the lower competences of the hierarchy when it allows. Results are e-mailed to
  the responsables, the trainees and the section's training address.
- Personnel ▸ Badges: the cards of the selected members, on the section's badge background, as
  an A4 sheet of ten with cut marks or one card per page for card printers. Only members of your
  sections are printed.
- Conventions for activities, replacing eBrigade's fixed PDFs:
  - Administration ▸ Modèles de documents: the DPS and training convention texts, edited with
    the rich-text editor and ##tags## (client, dates, staff, quote…).
  - On an activity whose type is flagged "Convention" (Paramétrage ▸ Types d'activité), the
    "Convention" button opens the text filled in for it; adapt it, save it, then download the PDF
    on the section letterhead, unsigned or signed with the section's signature image.
  - The activity form gets the client and the convention details (number, date sent, legal
    representative, hours, vehicles, meals, transport, installation means, special clauses).
- Personnel ▸ Notes de frais (feature `notes`): members enter their expenses (mileage priced
  per km, meals, tolls…) with receipts, and submit them. Validators (permissions 73 and 74) validate
  or reject with a reason, never their own notes; treasury (permission 75) reimburses and marks
  notes as verified. A note given up as a donation is closed at its first validation. Each step
  sends a notification (see Administration ▸ Notifications). Expense types and the mileage rate
  are set in Administration ▸ Paramétrage ▸ Types de frais.
  - Each note downloads as a PDF on the section letterhead: beneficiary, activity, lines, total
    and who created, validated and reimbursed it, with room to sign.
  - Statistiques ▸ Reporting ▸ Notes de frais filters notes by period, section, status and
    national notes, with a total and XLS / CSV export, replacing eBrigade's expense-note reports.
    The Notes de frais list filters by status.
  - Whoever gave the first validation cannot give the second. Administration ▸ Configuration ▸
    Options ▸ "Notes de frais : deuxième validation" (on by default) can make one validation
    enough.
- Attestations as PDF, on the section letterhead with its signature image, replacing eBrigade's.
  - Training: on a training activity, "Attestations (PDF)" makes one page per trainee present
    (trainers left out), and each training on a member's profile has its own attestation. The
    wording follows the training type (initial, continuing, initiation) and shows the result and
    the diploma number.
  - Fiscal: on a member's profile, the certificate of dues paid last year for the income-tax
    reduction, net of rejected payments; unavailable while rejections remain to be settled,
    except for treasury (permission 159).
- Statistiques ▸ Reporting ▸ Facturation (accounting, permission 29): the eBrigade billing reports,
  for a period, a section and an activity type, with totals and XLS / CSV export: commercial
  follow-up, quote-to-payment recap, activities to invoice, unpaid activities, unpaid invoices,
  paid invoices, all invoices, turnover (with or without reinforcements), money received
  (activities and participants who paid their price) and cancelled activities.
- Activités ▸ Facturation, for activity types that bill a client (feature "Clients"), replacing
  the eBrigade "Client" tab. Open to the activity's responsables and accounting (permission 29).
  - Quote, invoice, payment reminder and payment, with the client details taken from the
    activity's company; a status shows quote issued / accepted, invoiced, reminded or paid.
  - Quote and invoice lines with quantity, unit price, discount and an optional VAT rate per line
    (totals excl. tax, VAT, incl. tax); items come from the billable-items catalogue; the
    invoice can take over the quote's lines.
  - Invoice numbers are suggested per section and year (2026-0001…) and checked for duplicates.
  - Setting a quote amount notifies the section's accounting (editable notification "Devis émis").
  - PDF documents for the quote, the invoice, the reminder and the paid invoice, on the section's
    letterhead with its quote / invoice texts, the lines and totals (excl. tax, VAT, incl. tax,
    deposit, balance due), and "TVA non applicable, article 293 B du CGI" when there is no VAT.
- Activités: a price per participant (field "Tarif" on the activity) and, per participant, the
  amount, paid, payment method, cheque number and payer, shown as a badge in the participant list.
- Activités ▸ Équipages: for each shift, seat the participants in the roles of each engaged
  vehicle (chef d'agrès, conducteur, équipier…), as in eBrigade. Only present participants with
  the role's competence are offered, each person holds one seat per shift, and "Affectation
  automatique" fills the empty roles evenly. Roles and their required competence are set per
  vehicle type in Administration ▸ Références ▸ Types de véhicule.
- Garde ▸ Tableau de garde: the monthly duty roster, replacing the eBrigade page.
  - Create a month of a duty type, for every day or chosen days. Each day becomes a duty activity
    with its day and night shifts, staff count, required competences, operational vehicles, the
    on-duty section's salaried staff and its chief.
  - One row per day shows who is on duty and the staffing against the requirement (red when
    short), and the section on duty when the type uses a rotation.
  - The roster stays hidden from members until it is published; publishing can e-mail each
    person their shifts. A month can be deleted.
  - Garde ▸ Calendrier shows each shift with its staffing (green when complete, red when short),
    linked to the duty activity; Garde du jour, de la semaine and du mois list the shifts with the
    people on duty and their phone numbers.
  - "Remplir" completes the open places of the month from today on with members who entered
    their availability for that half-day: competence holders first, then fewest duty hours this
    month, avoiding back-to-back days and anyone absent or on another duty that day. It reports
    the places still empty.
  - Garde ▸ Types de garde gains required competences per shift, the salaried-staff default and
    the rotation of sub-sections.
- Planning ▸ Repos: a rest half-day now excuses the member from the matching duty shift that day
  (day rest: day shift, night rest: night shift), and removing the rest lifts that excuse, as in
  eBrigade. The old eBrigade addresses open the native page.
- Administration ▸ Maintenance ▸ Télémétrie: see exactly what the anonymous "Aider à améliorer
  OpenBrigade" ping sends, when it last went out and whether it arrived, and send it now
  (replaces eBrigade's "Envoyer feedback").
- Activités: reminders, as in eBrigade.
  - Participants who asked for it get an e-mail the day before (sent at 18:00). New
    participations ask for it unless the member unticked "Notification participation" in
    Mes préférences.
  - Responsables are reminded 3 days after an activity whose statistics are still missing.
  - The participant edit window can now mark someone absent and switch the reminder on or off.
    Saving it no longer clears a recorded absence. Absent participants are flagged and greyed
    out in the activity's participant list.
- Communication ▸ Alerte: alert every member of a section and its subsections by e-mail or SMS,
  with no recipient limit, replacing the eBrigade page. Narrow it to holders of a competence
  (expired ones are left out) and/or to members available on a given day; the number of
  recipients updates as you choose.
- Communication ▸ Écrire un message: send an e-mail or an SMS to chosen members, replacing the
  eBrigade page.
  - Recipients are picked by name among the sections you can see, or pre-filled from the member
    list, a member's profile or an activity ("Écrire aux participants").
  - E-mails are written in the rich-text editor, use the e-mail layout and appear in the mail
    queue; `##destinataire.prenom##` greets each recipient by name.
  - SMS (permission "Envoyer des SMS"): 160 characters, cost warning, logged in the SMS history.
  - Up to 400 e-mail or 200 SMS recipients; confirmation above 10.
- Administration ▸ Notifications: GLPI-style HTML notification engine.
  - One notification per event (activity created, validation, cancellation, absence,
    reinforcement request, competences expiring…), with its template and recipients: roles of
    the item, permission or role holders in a section, groups, fixed addresses.
  - Templates in a rich-text editor, with tags (`##activite.libelle##`), repeated lists and
    conditions, and a live preview.
  - Shared layout: banner colour, logo, header, signature and footer.
  - Mail queue: every e-mail with its status, content and error; retry failed ones, purge old ones.
  - All member e-mails now use it, in HTML with a text version.
- Activités: e-mail notifications, as in eBrigade.
  - Sent automatically when an activity is created, and when a participant is removed or reported
    absent. Some registrations also warn managers: a salaried member, a member from outside the
    organising branch, or a reinforcement whose main activity is already closed.
  - New "Notifier" menu on the activity page: open registrations, send the validation with the
    list of people retained (reinforcement leads get their own message), or send the cancellation
    with its reason. The menu shows which messages were already sent.
  - Members who unticked "Notifications activités" in Mes préférences no longer receive the
    announcements; participants and responsables always do.
- Organisation ▸ section ▸ Organigramme: every role of the organisation type is listed, vacant
  ones included. With the "Gestion des sections" permission, add or remove the holders of each
  role from the section's active members.
- Dashboard ▸ Personnaliser: show or hide the statistics bar, and set how many activities the
  "Activités de la section" widget lists.
- Administration ▸ Sécurité ▸ Bandeau de connexion: a message shown on the login page and the
  dashboard, with a level (information or warning), optional start and end dates, and an
  optional "lecture obligatoire" that asks each member to confirm they read it, once per version
  of the text. Replaces the legacy first-login notice.
- Activités: the participant list and the trombinoscope show each member's competences, coloured
  by expiry (validated, held, expiring soon, expired), filtered by the event category display
  settings. Hierarchies set to "masquer les compétences inférieures" show only the highest one.
- Personnel: saving a competence expiry date also prolongs the lower expirable competences of
  its hierarchy when the hierarchy asks for it, and the confirmation says how many were prolonged.
- Cotisations: SEPA bank files. A new "Fichier SEPA" page builds the direct-debit file
  (pain.008) for dues paid by "prélèvement" and the transfer file (pain.001) for refunds paid by
  "virement", lists the members left out (no or invalid IBAN), and lets you pick the section
  account and the date. The creditor name, SEPA creditor identifier (ICS), debit label and
  mandate prefix are set in Administration > Paramètres > Organisation; legacy hardcoded them and
  produced the obsolete CFONB format (#35).
- Personnel: "Coordonnées bancaires" card on the member profile (IBAN with checksum validation,
  BIC), editable with the Cotisations permission; each change is logged (#35).
- Personnel: custom member fields. Admins define extra fields (checkbox, short or long text)
  in Administration > Paramétrage > "Champs personnalisés", choosing the object type they
  apply to (only members for now, other types can be added later); they appear on each member's
  profile, where the member can fill the ones marked editable, and as optional columns of the
  personnel list and its exports. Legacy had no screen for this (#9).
- Interface: consistent, subtle animations (dropdowns, modals, messages, page load) with a
  spinner on form buttons while saving; all motion is off when the system asks for reduced
  motion (#83).
- Interface: usable on phones and tablets: the side menu becomes a slide-in drawer, the user
  menu opens as a panel, tables and tab strips scroll sideways, card headers and detail pages
  reflow (#82).
- Admin: `php artisan ob:maintenance on|off` and `php artisan backup:now`, used by the new
  release runbook (`docs/admin/release-runbook.md`) to fence a deploy and back up before it (#74).
- Release pipeline: pushing a `vX.Y.Z` tag builds a release archive, deploys it to staging then
  production with an atomic switch and automatic rollback when `ob:release:verify` fails, and
  attaches the archive to the GitHub release (#73).
- Clients: native "Éléments facturables" page (per-section catalogue of invoice lines with a default price), replacing the legacy `element_facturable.php` screens (#33).
- API: token-protected `/api/v1` webservices to search members and import members and
  activities, replacing the legacy `api/` scripts; the old `api/export/search.php` and
  `api/import/*.php` paths keep working (#57, #58).

### Fixed

- « Nouveau … » buttons at the top of the lists showed dark text on purple: their text is white again.

- The member card showed the age with decimals ("50.09 ans").

- Buttons inside list rows (accept or refuse an absence, delete, etc.) did nothing: the list's
  selection form swallowed them.
- A member could validate or refuse their own absence.
- Deleting an activity left its competences, teams, main courante and other rows behind, which
  the next activity could inherit, or which made creating a duty roster fail.
- The "Cartographie" menu entry led to a missing page when the map module was off.
- Main courante: titles longer than 50 characters and the "sur les lieux" time could not be
  saved.
- Tableau d'affichage: messages with no end date (0 days) were hidden after their first day,
  and the formatting of eBrigade messages showed as raw tags on the dashboard.
- Géolocalisation: any member could change another member's GPS position; it is now limited to
  the member and to those who may edit them. Map pop-ups no longer interpret names as HTML.
- Links that still opened eBrigade pages now open OpenBrigade's: the dashboard widgets Main
  courante, À propos, Congés à valider, Horaires à valider (the right person and week) and
  Activités impayées. The "Ma section" entry of the avatar menu is removed. Dead links are removed: Ajouter on
  Matériel and Consommables (and in the quick-add menu) and Activités ▸ Géolocalisation; they
  come back with their native screens.
- Matériel and Consommables: the lists and their exports failed with a database error (unknown
  type column).
- Fiche personnel ▸ Carte adhérent (PDF) failed to download; it works again, and a member's card
  can only be printed by that member or for the sections you see.
- Télémétrie: the anonymous ping always reported 0 members; it now counts active internal members.
- Activités: editing a participant or a team failed with a "405" error page; both edit windows
  now save.
- Personnel: a member's competences and cotisations can be edited again: the edit buttons open
  their form, and saving an edited competence is no longer silently blocked by the browser.
- Equipment categories (Administration > Paramétrage): a description over 50 characters or an
  icon name over 30 crashed the page; names may now be written like the existing ones
  ("Déblais", "Promo-Com"), a category can be renamed (its equipment types follow, as in
  eBrigade), the list shows how many types use each one, and the internal "ALL" row is no
  longer listed or deletable (#36).
- On phones, the side menu could not be opened and an empty panel covered the left of every
  page; the user menu (profile, section, logout) was unreachable.
- The help icon in the top bar did nothing; it now opens the "À propos" page.
- Clicked menu buttons and items were highlighted in black or blue; they now use grey.
- Delete and reset confirmations whose message contains an apostrophe (plugin install, SSL
  skip, badge reset) ran without asking.
- Success messages showed twice on several admin and duty pages; "password expired" and other
  warning messages were never shown.
- Paramétrage ▸ Types de compétence: a second new type failed (the id was always 0).
- Docker: after an upgrade, the bind-mounted `vendor/` is refreshed from the rebuilt image
  instead of keeping the previous release's Composer packages.
- `.env.example.prod` ships `APP_DEBUG=false` and `LOG_LEVEL=info` (it had debug on, which
  `ob:release:verify` rejects in production).

### Security

- The last super-administrator who can still log in can no longer be removed, given an end
  date or merged away: a locked-out or blocked super-admin account no longer counts as a spare.

- A member's competences can only be added, changed or removed with the competence's own
  permission in the member's section (or by the member when the competence allows it).

## [6.0.0]

> **Not yet released.** This is the upcoming first native release; it has not been
> tagged. On release, this heading gains its date (`## [6.0.0] - YYYY-MM-DD`) per
> [`docs/dev/versioning.md`](docs/dev/versioning.md).

The first native Laravel release. OpenBrigade is rebuilt on **Laravel 12 / PHP 8.4**,
migrating the legacy eBrigade 5.5 PHP application menu by menu. This entry summarises
the baseline state of the upcoming native release; finer-grained history lives in the
migration tracker ([`.github/TODO.md`](.github/TODO.md)).

### Added

- Native application foundation on Laravel 12 / PHP 8.4, importing the legacy
  eBrigade 5.5 schema as a baseline migration.
- Universal `ob-*` UI component system (breadcrumb, toolbar, command bar, table,
  badge, avatar, toggle) and the migrated list/detail pages built on it.
- Section-scoped ACL habilitations (`PermissionResolver`), data isolation by
  section (`SectionScopeService`), and the super-admin account flag.
- Core feature migrations across Personnel, Activité, Garde, Planning, Client,
  Logistique, Inventaire, Communication, Document, Photos, Statistique,
  Organisation and Administration.
- Notification / messaging infrastructure, Redis queues + scheduler,
  observability (`/health`, structured logging, error tracking) and backup /
  restore robustness.
- Versioning & changelog policy: a root [`VERSION`](VERSION) file as the code-version
  single source of truth, this changelog (Keep a Changelog + SemVer), an `ob:version`
  console command reporting the code / installed / changelog versions, and
  [`docs/dev/versioning.md`](docs/dev/versioning.md) documenting the release process.

### Changed

- Addresses: every page now sits under the menu group it is reached from (`/planning/…`, `/operations/…`, `/personnel/…`, `/logistics/…`, `/communication/…`, `/documents/…`, `/clients/…`, `/organization/…`, `/statistics/…`, `/admin/…`; the dashboard and « À propos » keep theirs).
- Tabs: a page with tabs always shows the open tab in its address (`?tab=`); the page's bare address opens its first tab. This also applies to the tabs that used to be separate pages (Notifications, Maintenance and Sauvegarde, Compétences, Bilan financier, Bilan annuel) and to the documents of the activity desk.
- Modals: an open modal has its own address (`#…?add=…`, `?edit=…`); reloading or sharing it opens the same modal again.
- Mon planning ▸ Calendrier: the chosen view (« Mois » or « Liste ») shows as a light key, the other one in ink.
- On a phone, page buttons with an icon (Nouvelle activité, Nouveau matériel, Nouvel élément, Ajouter…) show the icon only.
- Personnel: « Ajouter » becomes « Nouveau personnel », in the accent colour.
- Message and Alerte: the « Historique SMS » link is gone (the menu keeps it).
- Actualités: « Afficher les messages expirés » becomes « Messages expirés »; « Nouvelle consigne » and « Nouvelle actualité » use the accent colour; writing a message opens under the Actualités address and uses the full width.
- Éléments facturables: a row opens its edit window, which holds « Supprimer »; the row buttons (modifier, dupliquer, supprimer) are gone.
- Sections: the « Organigramme » button is gone; Organigramme: the « Gérer les sections » button is gone.
- Paramétrage: vehicle types show their icon; the help texts of custom fields and competence hierarchies and the « Voir les compétences » and « Icônes de grades » buttons are gone.
- Véhicule: « Modifier », « Retour » and « Voir la fiche » sit in the page bar, top right.
- Main courante: no red margin line on a phone; activity main courante: handwritten comments are readable in Nuit.
- Tableau de bord: the agenda sits on the wall calendar sheet; « Véhicules » lists « Emprunts (clé sortie) »; « Mon profil » is tighter.
- Mes préférences ▸ Double authentification: flat sections, no « À propos » card.
- Activité ▸ Remplacement: « Demander un remplacement » opens the request slip in a window over the desk (no page inside the desk any more); once sent, the desk stays on Remplacement.
- Planning des permanences ▸ Mois: a name dropped on « Garde de jour » or « Garde de nuit » joins that garde; the « Nouvelle astreinte » form is gone (drop a name on a day instead).
- Organisation ▸ Carte: the map stays one world (no endless panning) and the country borders no longer draw lines across the map at the 180° meridian; a demo antenna in Liège shows the Belgian provinces. Documents: no multiple selection on a phone. Identifiants (send credentials): full width. Absence form: no hint about hours.
- Absence form: full width; cotisation window: fields stacked on a phone.
- Documents: the sharing window of a folder has its own address and opens filled.
- Mes préférences ▸ Sécurité: the current password is always asked, first login included.
- Installed version is now the single source of truth stored in the database
  (`configuration` row `version`, stamped by the baseline migration), overlaying
  `config('brigade.version')` at boot.

[Unreleased]: https://github.com/NewhostGH/OpenBrigade/commits/main
[6.0.0]: https://github.com/NewhostGH/OpenBrigade/tree/main
