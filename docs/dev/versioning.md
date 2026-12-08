# Versioning & changelog

**Single source of truth for how OpenBrigade is versioned and how a release is cut.**

OpenBrigade follows [Semantic Versioning 2.0.0](https://semver.org/spec/v2.0.0.html)
and keeps a [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)-formatted
[`CHANGELOG.md`](../../CHANGELOG.md) at the repository root.

Companion docs: [database-migration.md](../admin/database-migration.md) (schema
ownership & migration policy), [installation.md](../admin/installation.md)
(deploy / upgrade), [CONTRIBUTING.md](../../.github/CONTRIBUTING.md) (commits).

---

## The three versions

Three version values coexist. `App\Services\VersionService` is the one place
that names and compares them; nothing else should re-derive them.

| Version       | Where it lives                                                   | Means                                          |
| ------------- | ---------------------------------------------------------------- | ---------------------------------------------- |
| **code**      | root [`VERSION`](../../VERSION) file → `config('brigade.version')` | The version of the checked-out source          |
| **installed** | database, `configuration` row `version`                          | The version the running instance is migrated to |
| **changelog** | top `## [x.y.z]` heading in `CHANGELOG.md`                        | The latest documented release                  |

On a correctly released instance all three agree. **code** is the SSOT for the
source; **installed** is the SSOT for a running instance and overlays
`config('brigade.version')` at boot (see
`GeneralSettingService::appVersion()`, `AppServiceProvider::configureAppIdentity()`).

### Drift

When **code ≠ installed**, code has deployed but its release migration hasn't
run yet. `VersionService::hasDrift()` reports it, `php artisan ob:version:show`
warns; `php artisan migrate` clears it.

## `ob:version:show`

```bash
php artisan ob:version:show          # human-readable table + drift warning
php artisan ob:version:show --json   # { "code", "installed", "changelog", "drift" }
```

Use it in deploy scripts and the post-deploy [release verification](../admin/release-verification.md).

## SemVer policy

Given a version `MAJOR.MINOR.PATCH`, increment:

- **MAJOR**: incompatible changes: a removed/renamed route, a breaking schema
  change with no backward-compatible path, a dropped legacy bridge target, or any
  change flagged `BREAKING CHANGE:` in a commit.
- **MINOR**: backward-compatible functionality: a migrated menu, a new screen,
  a new export.
- **PATCH**: backward-compatible bug fixes only.

Pre-release builds use a suffix (`6.1.0-rc.1`); build metadata uses `+` (`6.1.0+ci.42`). A
pre-release is cut like a release (below), with its own `CHANGELOG.md` heading; its release
migration stamps the pre-release version, and the final release renames the heading and the
stamp ([database-migration.md](../admin/database-migration.md#one-migration-per-release)).
The native migration itself shipped as **6.0.0** (legacy eBrigade was 5.5).

## Keeping the changelog

`CHANGELOG.md` always carries an `## [Unreleased]` section at the top. **Every PR
that changes user-visible behavior adds a line there** under the appropriate
Keep a Changelog group (`Added` / `Changed` / `Deprecated` / `Removed` / `Fixed`
/ `Security`). Documentation-only or internal-refactor PRs may skip it.

## Cutting a release

1. **Pick the version** per the SemVer policy above from the `Unreleased` entries.
2. **Set it everywhere** with `php artisan ob:version:set <x.y.z> [--date=YYYY-MM-DD]`. It
   writes [`VERSION`](../../VERSION), rolls the changelog (the `Unreleased` notes go under
   `## [x.y.z] - date`, a fresh empty `## [Unreleased]` goes on top, and the compare / tag
   links at the bottom follow), points the Quick start of `README.md` and `README.fr.md` at the
   release's downloads, and makes the release migration stamp the version. A
   pre-release and its final version share one migration (`6.0.0-rc.1` and `6.0.0` both live in
   `…_openbrigade_6_0_0.php`); a version without one gets a new release migration and an empty
   steps folder `database/migrations/<x>.<y>.<z>/`. Running it twice changes nothing more.
3. **Read the result**: edit the release notes under the new heading; `ob:version:show` shows the
   three versions, and the release lint (`tests/Lint/Release/VersionFilesTest.php`) fails when
   VERSION, the changelog, the READMEs and the migration's stamp disagree.
4. **The release migration** ends with `ReleaseVersion::stamp('<x.y.z>')`, the single place
   that writes `configuration.version`. Rules:
   [database-migration.md](../admin/database-migration.md#one-migration-per-release).
5. **Commit** with a `chore(release): x.y.z` message, **tag** `vX.Y.Z`, and push
   the tag. The tag is the immutable release marker referenced from `CHANGELOG.md`.
   Pushing it starts the release pipeline (build, staging, production): see
   [release-runbook.md](../admin/release-runbook.md) §5.
6. **Publish the docs** to the wiki: `git clone https://github.com/NewhostGH/OpenBrigade.wiki.git`,
   `python3 scripts/wiki.py <wiki checkout>`, then commit and push the checkout. The wiki only
   holds generated pages: `docs/` and `docs/fr/` are the sources.

## See also

- [CHANGELOG.md](../../CHANGELOG.md): the maintained changelog
- [database-migration.md](../admin/database-migration.md): migration policy
