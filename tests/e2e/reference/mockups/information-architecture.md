# Information architecture: groundwork

Groundwork for the redesign: what the app is made of, the principles that decide where
things belong, and the menu built on them. Facts come from the OpenBrigade code (tables,
`config/navigation.php`, controllers).

## 1. What the app is made of

| Concept | In the data | Belongs to |
|---------|-------------|------------|
| Activité | `evenement`, with one or more créneaux (`evenement_horaire`) | Section, responsable(s) |
| Type d'activité | `type_evenement` + capability flags (crew seats, victims/bilan, replacements, client, reinforcements, documents…) | - |
| Garde | Activity of type GAR, one per day and duty type, day and night shifts, crew seats per vehicle (`evenement_piquets_feu`) | Section on duty |
| Astreinte | On-call slot (`astreinte`): person × role × period, not an activity | Section |
| Main courante | Log of the day: interventions and messages (`evenement_log`, entry types I and M) | Section and day |
| Participation | Person × activity × shift, with role, team, presence | Activity |
| Remplacement | Swap on one participation (activity, shift, replaced → substitute) | Activity |
| Bilan | Figures and victims of an activity (`bilan_evenement`, `victime`) | Activity |
| Facturation | Client, convention, invoice of an activity | Activity |
| Disponibilité, absence, repos, horaires | The agent's own time. Repos excuses a garde shift | Person |
| Section, rôle | Data scope and the hat worn (navbar context) | User session |

## 2. Principles

1. **One activity, one dossier.** Everything that belongs to an activity is a tab of its
   dossier, shown only when the type has that capability (`activite.html`).
2. **Gardes are activities.** They live in "Opérations" with the other activities. "Garde du
   jour" is today's garde dossier. The tableau de garde is a view of garde activities, with
   astreintes on the same board.
3. **The main courante is the log of the day.** It stands on its own, one per section and
   day: what was done (interventions) and what was received (messages). An entry can point to
   the activity it concerns, and a dossier links to the day's log. Today's
   `evenement_log` hangs off an event, so the real app needs either a "journal" event per
   section and day (the current MC type) or a log keyed by section and date.
4. **The agent's own time is "Mon planning".** Calendar, disponibilités, demandes and
   absences, horaires. The section view and the decisions on them sit with managers.
5. **Who does what shapes the menu, not its labels.** Groups follow jobs and permissions
   (role archetypes chef, adjoint, formation, logistique, secrétariat, membre). The UI never
   prints owners ("Tenu par", "Pour"); a role simply sees its groups, the role switcher
   brings them forward.
6. **One menu skeleton for every organisation.** Groups are generic. What changes per
   organisation type is which modules are on and what things are called (section 4).

## 3. Proposed menu

Toggle it with the "Menu" selector in the demo, then pick an "Organisation". Module keys in
brackets are the app's `ob_feature` flags; italic labels come from the vocabulary (§4).

| Group | Items |
|-------|-------|
| Tableau de bord | Direct link |
| Mon planning | Calendrier, Disponibilités, Absences, Repos (disponibilites), Horaires (horaires), Remplacements (remplacements) |
| Opérations | *Activités*, *Garde du jour*, *Tableau de garde* (tabs Jour, Semaine, Mois, Calendrier), *Main courante* (main_courante), Carte des activités (geolocalize_enabled) |
| *Personnel* | Annuaire, Trombinoscope, Compétences (competences), Cotisations (cotisations), Géolocalisation (geolocalize_enabled) |
| *Logistique* | *Véhicules* (vehicules), Matériels (materiel), Consommables (consommables) |
| Communication | Message, Alerte, Chat, Actualités, Historique SMS |
| Documents | Bibliothèque, Album photos |
| Clients | Clients, Éléments facturables (client) |
| Organisation | *Sections*, Organigramme (multi_site), Cartographie (carte) |
| Statistiques | Tableau de bord, Bilan annuel, Bilan financier, Reporting |
| Administration | Options, Fonctionnalités, Paramétrage, Types de garde, Notifications, Sécurité, Permissions, Monitoring, Connexions, Sauvegarde, Maintenance, Plugins |

Groups left empty disappear. The user menu (Mon profil, Mes droits, Authentification, Mes
préférences, Ma section) and quick add stay in the navbar.

## 4. Organisation types

The app already knows organisation types (`config/brigade.php` `organisation_types`) and
feature flags (`ob_feature`). The demo maps them to modules (`ob_feature` keys; `gardes` stands for the duty pages, `sms` for the SMS history) and vocabulary:

| Term | SDIS | Association | Hôpital | Armée | Entreprise |
|------|------|-------------|---------|-------|------------|
| Personnel | Personnel | Membres | Personnel | Effectifs | Collaborateurs |
| Sections | Centres | Antennes | Services | Unités et bases | Sites et services |
| Activités | Activités | Activités | Activités | Missions | Événements |
| Tableau de garde | Tableau de garde | Planning des permanences | Tableau de service | Tableau de service | Planning des astreintes |
| Main courante | Main courante | Main courante | Journal de service | Journal des marches et opérations | - |
| Véhicules | Engins | Véhicules | - | Véhicules | Flotte |

| Module | SDIS | Association | Hôpital | Armée | Entreprise |
|--------|------|-------------|---------|-------|------------|
| gardes | yes | yes | yes | yes | yes |
| main_courante | yes | yes | yes | yes | - |
| disponibilites | yes | yes | yes | yes | yes |
| horaires | yes | - | yes | - | yes |
| remplacements | yes | yes | yes | - | yes |
| competences | yes | yes | yes | yes | yes |
| geolocalize_enabled | yes | - | - | yes | - |
| vehicules | yes | yes | - | yes | yes |
| materiel | yes | yes | yes | yes | - |
| consommables | yes | yes | yes | yes | - |
| multi_site | yes | yes | yes | yes | yes |
| carte | yes | yes | - | yes | - |
| grades | yes | - | - | yes | - |
| sms | yes | yes | - | yes | - |
| cotisations | - | yes | - | - | - |
| client | - | yes | - | - | yes |

In the real app: vocabulary goes in `lang/fr/*.php` keyed by organisation type, modules map
to `ob_feature` flags, and the menu config reads both.

## 5. Coverage: every current menu item

| Current menu | Proposed place |
|--------------|----------------|
| Personnel › Liste, Compétences, Cotisations, Géolocalisation | *Personnel* › Annuaire, Compétences, Cotisations, Géolocalisation |
| *(list page only)* Trombinoscope | *Personnel* › Trombinoscope |
| Activités › Liste | Opérations › *Activités* |
| Activités › Main courante | Opérations › *Main courante* |
| Activités › Actualités | Communication › Actualités |
| Activités › Géolocalisation | Opérations › Carte des activités |
| Garde › Garde du jour | Opérations › *Garde du jour* |
| Garde › semaine, mois, calendrier, tableau | Opérations › *Tableau de garde*, one tab each |
| Garde › Types de garde | Administration › Types de garde |
| Planning › Calendrier, Disponibilités, Horaires, Absences, Repos, Remplacements | Mon planning, same items |
| Clients › Liste, Éléments facturables | Clients, same items |
| Logistique › Véhicules, Matériels, Consommables | *Logistique*, same items |
| Communication › Chat, Alerte, Message, Historique SMS | Communication, same items |
| Documents › Bibliothèque, Album photos | Documents, same items |
| Organisation › Sections, Organigramme, Cartographie | Organisation, same items |
| Statistiques › Tableau de bord, Bilan annuel, Reporting, Cotisations | Statistiques, same items ("Cotisations" renamed "Bilan financier") |
| Administration › all 11 items | Administration, same items + Types de garde |

Screens reached only from inside other pages (detail tabs, the Paramétrage and Notifications
hubs, print views, account flows) keep their current entry points.

## 6. Decisions

Taken (2026-10-31):

- **Main courante**: one event per section and day holding every entry of that day.
- **Astreintes**: a band on the tableau de garde, filled with the same name strips. The data
  keeps two models (GAR seats, astreinte slots), the UI shows one board.
- **Month roster**: a tab of the tableau de garde.
- **Patient and victim data**: its own module with stricter access, later.

Open:

- **Hats and the menu**: when you switch to a role (say Formateur), should the groups that role
  never uses fade out but stay clickable (demo behavior), or vanish until you switch back?
- **Missing screens**: notes de frais and formations have tables but no screen yet; they get a
  menu entry when they get a page.

## 7. Mismatches found in the current app

- The "Main courante" menu link opens `/events?type=MC`, but the events list excludes the MC
  type and roster gardes (`E_EQUIPE > 0`), so it shows little.
- Notes de frais have tables (`note_de_frais*`) but no screen or menu entry.
- Menu and route permissions differ: events list 41 vs create 15, replacements menu 41 vs
  route 0, absences menu 11 vs decision 12.
- Two garde models coexist (astreinte slots and GAR activities). "Garde du jour" merges them
  without naming a chef de garde.
