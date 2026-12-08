<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/logo-dark.svg">
    <img src="public/images/logo.svg" alt="OpenBrigade" width="160">
  </picture>
</p>
<p align="center">
  <img alt="English" src="https://img.shields.io/badge/lang-English-1f3a5f">
  <a href="README.fr.md"><img alt="Lire en français" src="https://img.shields.io/badge/lang-fran%C3%A7ais-e8eef5"></a>
</p>

# OpenBrigade

**OpenBrigade** runs a volunteer emergency organisation: fire and rescue brigades, first-aid
associations, civil protection teams. It plans activities and duty rosters, keeps the members'
files, skills and dues, follows vehicles and equipment, and gives the people on the ground a
tactical map and a log of the day. It is free software (GNU GPL v2 or later), in French and English,
and self-hosted.

OpenBrigade continues **eBrigade**, whose open-source edition stopped receiving updates in 2022.
An eBrigade 5.5 site moves over in one command, with its data and files.

Two themes, **Transition** for the day and **Nuit** for night shifts, on a computer, a tablet and
a phone:

<p align="center">
  <img src="docs/images/screenshots/devices-transition.webp" alt="The dashboard in the Transition theme on a desktop screen, a tablet and a phone">
</p>
<p align="center">
  <img src="docs/images/screenshots/devices-nuit.webp" alt="The dashboard in the Nuit theme on a desktop screen, a tablet and a phone">
</p>

<table>
  <tr>
    <td width="50%"><img src="docs/images/screenshots/activity.webp" alt="An activity: programme, sign-ups, crews, resources, log and documents on one desk"></td>
    <td width="50%"><img src="docs/images/screenshots/sitac.webp" alt="The tactical map (SITAC) of an activity, with its symbol stencil"></td>
  </tr>
  <tr>
    <td>An activity on its desk</td>
    <td>Tactical map (SITAC)</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/duty.webp" alt="Weekly duty roster: members dragged onto day and night shifts"></td>
    <td><img src="docs/images/screenshots/calendar.webp" alt="A member's calendar of activities and absences"></td>
  </tr>
  <tr>
    <td>Duty roster</td>
    <td>Personal calendar</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/member.webp" alt="A member's file: identity card, figures and tabbed folder"></td>
    <td><img src="docs/images/screenshots/logbook.webp" alt="The log of the day (main courante) of a section"></td>
  </tr>
  <tr>
    <td>Member file</td>
    <td>Log of the day</td>
  </tr>
  <tr>
    <td><img src="docs/images/screenshots/dashboard.webp" alt="Dashboard with the member's activities, alerts and figures"></td>
    <td><img src="docs/images/screenshots/statistics.webp" alt="Statistics of the year, drawn as a notebook"></td>
  </tr>
  <tr>
    <td>Dashboard</td>
    <td>Statistics</td>
  </tr>
</table>

---

## What it does

**Activities.** Plan any activity (first-aid cover, training, exercise, meeting, intervention) with
its programme, sign-ups, crews and positions, vehicles, equipment and consumables. Ask other teams
for reinforcements, find replacements, keep the log of the activity, register victims and
reception centres, draw the tactical map, size a first-aid cover (RNMSC grid), print the
convention, quote and invoice the client, record training results and print the diplomas.

**Planning.** Each member's calendar and their team's, availability, absences with approval, rest
days, timesheets for employees, replacements, and duty rosters by day, week or month with on-call
periods. Members are dragged onto shifts; the roster shows what is missing.

**Members.** The directory and photo board, the member file (skills with expiry dates, training,
dues, issued items, documents, history), badges and member cards, dues with SEPA direct-debit
files, expense claims, bank details, and the GDPR tools: data export, anonymisation, retention
purge.

**Logistics.** Vehicles with their insurance and inspections, equipment and uniforms, consumables
with stock alerts.

**Communication.** Messages and alerts by e-mail and SMS (SMSGateway.me, smsmode, Clickatell,
SMSEagle or any HTTP gateway), a chat, the news and instructions board, and notifications sent by
the application from editable templates.

**Documents and maps.** A document library and photo albums. One editor for every printed document
(letterhead, conventions, diplomas, badges), per section, printed as PDF. Maps of activities,
members and sections on OpenStreetMap or IGN, with a tile cache for areas without network, and a
member located on request through OwnTracks, with their consent and for a limited time.

**Statistics.** A dashboard of the year, the annual report as PDF, the financial report, a report
builder, and Excel, CSV and PDF exports of the lists.

**Administration.** Any feature can be switched off. Rights by groups, organisational roles,
per-section ceilings and individual overrides. Password policies, two-factor authentication
(TOTP), LDAP and Active Directory, upload scanning (ClamAV), security headers. Monitoring, health
checks and error tracking (GlitchTip). Backups with an off-site copy (S3) and a weekly restore
drill. Maintenance mode, plugins, and an import/export API.

---

## Quick start (Docker)

Run the release image with its `compose.yml`, no clone needed:

```bash
mkdir openbrigade && cd openbrigade
release=https://github.com/NewhostGH/OpenBrigade/releases/download/v6.0.0-rc.1
curl -LO $release/compose.yml
curl -L -o .env $release/env.example
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
nano .env              # APP_URL, DB_PASSWORD and OB_DB_ROOT_PASSWORD (two long random passwords)
docker compose up -d
docker compose logs app | grep -E "login:|password:"   # first administrator, one-time password
```

**Fedora, RHEL and other SELinux hosts, 6.0.0-rc.1 only:** the `compose.yml` of this release
mounts `.env` without the SELinux label, so the application cannot read it: every migration
attempt fails with `Connection refused (… Host: 127.0.0.1 …)` in `docker compose logs app`. Before
`docker compose up -d`, add the label:

```bash
sed -i 's#/var/www/html/.env:ro$#/var/www/html/.env:ro,z#' compose.yml
```

Already started: run it, then `docker compose up -d` again. The following releases carry the fix.

Open `http://localhost:8080` and follow the setup wizard. For a server, put it behind a reverse
proxy with HTTPS: see [Installation](https://github.com/NewhostGH/OpenBrigade/wiki/Installation)
(also the .deb and .rpm packages) and every variable in
[Environments](https://github.com/NewhostGH/OpenBrigade/wiki/Environments). To work on the code,
clone the repository: [Development](https://github.com/NewhostGH/OpenBrigade/wiki/Development).

### Moving from eBrigade

```bash
docker compose cp ebrigade.sql app:/tmp/ && docker compose cp /path/to/ebrigade app:/tmp/ebrigade
docker compose exec app php artisan ob:legacy:import /tmp/ebrigade.sql --files=/tmp/ebrigade
```

See [Moving an eBrigade site](https://github.com/NewhostGH/OpenBrigade/wiki/Database-migration#moving-an-ebrigade-site-to-openbrigade).

## Documentation

The documentation is on the [wiki](https://github.com/NewhostGH/OpenBrigade/wiki), in English and
French, published from [`docs/`](docs/README.md):

- [Installation](https://github.com/NewhostGH/OpenBrigade/wiki/Installation) and
  [environments](https://github.com/NewhostGH/OpenBrigade/wiki/Environments)
- [Moving an eBrigade site](https://github.com/NewhostGH/OpenBrigade/wiki/Database-migration)
- [Developer setup](https://github.com/NewhostGH/OpenBrigade/wiki/Development)

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](.github/CONTRIBUTING.md) for branches, commits,
pull requests, and how to report a bug or ask for a feature.

## License

GNU General Public License v2.0 or later. See [LICENSE](LICENSE) ([version française](docs/legal/license-fr.txt)).

## Credits

Originally developed as **eBrigade** by Nicolas MARCHE (eBrigade Technologies), Copyright © 2004-2021.
See [the eBrigade release notes](docs/legal/ebrigade-5.3.2-readme.txt).

The logo is CC BY-SA 4.0, built from a fleur-de-lys by Bluebear2 and a sword by Archimatth (Wikimedia
Commons): see [docs/legal/logo.md](docs/legal/logo.md).
