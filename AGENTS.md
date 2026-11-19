# AGENTS.md

OpenBrigade is a Laravel 12 app (French UI, English code and docs). Before changing anything,
read:

- [.github/CONTRIBUTING.md](.github/CONTRIBUTING.md): setup, commits, pull requests, keeping the docs up to date
- [docs/dev/conventions.md](docs/dev/conventions.md): how code is written
- [docs/dev/architecture.md](docs/dev/architecture.md): where things live
- [docs/dev/brand-identity.md](docs/dev/brand-identity.md): UI text, colours, icons, images

Non-negotiables: vouvoiement only, UI text in `lang/fr/*.php`, colour tokens from
`resources/css/variables.css`, Font Awesome `fas` icons, and `composer test`, `composer analyse`,
`composer pint -- --test` green before any pull request.
