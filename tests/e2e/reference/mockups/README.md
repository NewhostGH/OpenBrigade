# OpenBrigade "Transition" mockups

Open `index.html` in a browser. Pick **Transition** (light) or **Nuit** (dark) at the bottom
right, or use the URL hash (`garde.html#nuit`). The choice follows you across pages.

The newest pages are pinned in the navbar shortcuts. The "Menu" selector switches between the
current menu and the proposed one; with the proposed menu, "Organisation" switches modules
and vocabulary (SDIS, association, hôpital, armée, entreprise). See [information-architecture.md](information-architecture.md) and the [migration plan](migration-plan.md).

## Pages

They copy the component placement of the real app; only the styling is new.

| Page | Real counterpart | Shows |
|------|------------------|-------|
| `index.html` | `dashboard/index` | Stats strip, bulletin board strip (section notices), alert bar, 3 widget columns |
| `personnel.html` | `personnel/index` | Toolbar, list on a paper sheet, row selection, bulk actions |
| `personnel-edit.html` | `personnel/form` | Edit form: photo, 5 tabs, action bar, save toast |
| `vehicules.html` | `vehicle/index` | Toolbar, sheet with number plates, card view |
| `vehicule.html` | `vehicle/show` | Anchor menu + section cards; "Modifier" opens the edit modal |
| `competences.html` | `admin/references/competence-hierarchy` | Sticky-note explanation, add form, hierarchy sheet with switches and level chips, edit modal |
| `calendrier.html` | Planning › Calendrier | Wall calendar: wire binding, washi-tape events, today circled; agenda list on mobile |
| `garde.html` | Garde › Garde du jour | Magnetic planning board: printed grid (posts × vehicles), name strips dragged (or tapped) onto posts, red/green button magnet per crew, marker tray. Black glass board in Nuit |
| `organigramme.html` | Organisation › Organigramme | Corkboard with pinned index cards and red string; branches fold and unfold |
| `main-courante.html` | Activités › Main courante | Main courante of the day for a section: interventions and messages, links to the activities concerned, day stepper |
| `bilan.html` | Statistiques › Bilan annuel | Departure board of split-flap totals, hatched ink charts on graph paper, analog dials, key facts; year switch |
| `activite.html` | Activités › fiche | Activity dossier: grey folder whose tabs come from the type's capabilities (Garde, Poste de secours, Formation), status stamps |
| `bibliotheque.html` | Documents › Bibliothèque | Filing drawer: hanging-folder tabs, documents with dog-ears, paperclips and stamps |

## Windows

Any page can leave the main area and lie on a small clipboard over the page, so several pages stay
at hand while you browse (desktop, ≥ 992 px).

- **Open:** the window button at the end of the breadcrumb row detaches the current page; the main
  area goes back to the previous page. Or hover a sidebar item and click the window icon next to
  the pin: that page opens in a window and you stay where you are. Up to 4 windows; opening a page
  already in a window brings it forward.
- **Use:** drag by the clip, resize by the corner, click to bring forward. Links inside a window stay in it.
- **Reduce:** the window becomes a round icon in the navbar dock, right of the pinned shortcuts
  (title on hover, Alt+1…9). Click the icon to bring it back.
- **Ouvrir en page principale** makes the window's page the main page; × closes it.
- Windows follow you across pages for the life of the browser tab (`sessionStorage`). Window pages
  load with `?embed=1` (no shell) and report their title through `postMessage`.

| Action | Motion |
|--------|--------|
| Detach a page | A ghost sheet shrinks from the page into its window |
| Open from the sidebar | The window grows out of the menu item |
| Reduce | The window shrinks into its navbar icon |
| Bring back | The window grows out of its icon |
| Close | The window fades and shrinks a little |

## Layout rules

- The breadcrumb names the page, so there is no separate title. Page commands sit on the
  breadcrumb row (`sk-pagebar`).
- A sticky note is pinned when it hangs on cork, and stuck by its adhesive band anywhere
  else. It always sits inside something: a bulletin board strip, a grid column, a panel.
- Form hints go in the legend area of a printed group box (`sk-fieldset`), not in loose text.
- Nothing animates on page load; values appear as they are and move only when they change.

## Motion

Each animation shows where something came from or went. Nothing moves on its own.

| Action | Motion |
|--------|--------|
| Pin a menu item | It flies to its new slot in the navbar; unpinning closes the gap |
| Open a menu | The menu grows out of its button |
| Open a modal | The dialog opens out of the clicked button and shrinks back into it |
| Change section or role | The capsule label slides in, the check mark moves, a toast confirms |
| Change form tab | The thumb slides to the tab, the pane enters from that side |
| Scroll a detail page | The menu thumb follows the section in view; a menu jump flashes its target |
| Select rows | A highlighter stroke marks the row, the counter updates, bulk buttons wake up |
| Toggle a switch in a list | A short "Enregistré" tick appears next to it |
| Remove or add a level chip | It shrinks away or arrives from the + button; the others shift over |
| Unit in intervention | Its status light breathes, because the state is live |
| Place a name strip | It glides to the post; the crew's button magnet turns green "Armé" when every post is filled |
| Switch year on the report | Bars grow or shrink to the new values, changed digits flip, needles swing |
| Open a folder | The folder slides forward out of the drawer |
| Unfold a branch | Child cards drop out of their parent card |
| Add a logbook entry | The line is written in, left to right |

`prefers-reduced-motion` turns all of it off.

## How the CSS works

- `skeuo.css` loads after Bootstrap 5.3. Markup is plain Bootstrap plus `sk-*` helpers.
- Sections 1-2 are the light and dark token blocks; section 8 the paper sheet
  (`card sk-sheet`, blueprint in Nuit); section 9 the sticky note (`sk-note`); section 10
  the motion; section 11 the desk objects: `sk-stamp`, `sk-tape`, `sk-flap`, `sk-gauge`,
  `sk-graph`, `sk-wallcal`, `sk-board`/`sk-magnet`/`sk-dot`, `sk-flapboard`, `sk-noticeboard`, `sk-fieldset`, `sk-pagebar`, `sk-cork`/`sk-index`/`sk-org`,
  `sk-logbook`, `sk-drawer`/`sk-folder`/`sk-doc`. Paper objects all turn into blueprints in Nuit.
- `sk-plate` has a neutral band; add `data-band="F"` to print a country code.
- `shell.js` builds the navbar, sidebar and pickers, and holds the motion behaviors.
