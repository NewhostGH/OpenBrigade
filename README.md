<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/logo-dark.svg">
    <img src="public/images/logo.svg" alt="OpenBrigade" width="160">
  </picture>
</p>

# OpenBrigade

**OpenBrigade** is a free, open-source fork of eBrigade, based on the last available open-source release (5.3.2). It is a web application for managing volunteer emergency-response organizations (fire brigades, rescue teams, associations, etc.).

> The original eBrigade editor announced on 15/07/2022 that the open-source version would no longer receive updates. Version 5.3.2 is the last available release. OpenBrigade picks up where it left off.

---

## Features

- Personnel and membership management
- Event and intervention tracking
- Scheduling, on-call rosters, and duty tables
- Equipment and vehicle inventory
- Training records and qualifications
- Document management
- Reports and exports (Excel, PDF)
- Notifications (email / SMS)

---

## Quick Start (Docker)

```bash
git clone https://github.com/NewHostGH/OpenBrigade.git
cd OpenBrigade
cp .env.example.prod .env   # edit credentials as needed
docker compose --profile minimal up -d   # app + db; use --profile full for clamav + error tracking
```

The stack uses nested Compose profiles: `app` ⊂ `minimal` ⊂ `full` ⊂ `dev`.
Pass `--profile` or set `COMPOSE_PROFILES` in `.env`; with no profile nothing starts.
Open `http://localhost:8080` and follow the setup wizard. Frontend assets are
built with Vite during the Docker image build (no CDN). For local (non-Docker)
builds: `npm install && npm run build`.

See [CONTRIBUTING.md](.github/CONTRIBUTING.md) for full setup.

Documentation:

- [Documentation index](docs/README.md): full doc map (developer + admin)
- [Developer setup](docs/dev/development.md): environment, database, auth, assets, tooling
- [Database Migration Guide](docs/admin/database-migration.md): schema, migrations, parity

### Moving from eBrigade

```bash
php artisan ob:legacy:import ebrigade.sql --files=/path/to/ebrigade
```

See the [Database Migration Guide](docs/admin/database-migration.md#moving-an-ebrigade-site-to-openbrigade).

---

## Contributing

Contributions are welcome! See [CONTRIBUTING.md](.github/CONTRIBUTING.md) for
branching, commits, PRs, and how to report bugs or request features.

---

## License

GNU General Public License v2.0 or later. See [LICENSE](LICENSE) for details ([version française](docs/legal/license-fr.txt)).

---

## Credits

Originally developed as **eBrigade** by Nicolas MARCHE (eBrigade Technologies), Copyright © 2004-2021.  
See [the eBrigade release notes](docs/legal/ebrigade-5.3.2-readme.txt).

The logo is CC BY-SA 4.0, built from a fleur-de-lys by Bluebear2 and a sword by Archimatth (Wikimedia Commons): see [docs/legal/logo.md](docs/legal/logo.md).
