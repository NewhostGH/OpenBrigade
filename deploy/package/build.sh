#!/bin/sh
# OpenBrigade
# Copyright (C) 2026 Maximilian NEU
#
# This program is free software; you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation; either version 2 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with this program; if not, see <https://www.gnu.org/licenses/>.

# Build the .deb and .rpm of the checked-out version into dist/ (nfpm on the PATH, or $NFPM).
# Run from a checkout where production dependencies and assets are built:
#   composer install --no-dev --optimize-autoloader && npm ci && npm run build
#   deploy/package/build.sh
set -e
cd "$(dirname "$0")/../.."
[ -f vendor/autoload.php ] && [ -f public/build/manifest.json ] || {
	echo "Build vendor/ (composer install --no-dev) and public/build (npm run build) first." >&2
	exit 1
}

tree=build/package/tree
rm -rf build/package && mkdir -p "$tree" dist
git archive HEAD | tar -x -C "$tree"
cp -a vendor "$tree/vendor"
cp -a public/build "$tree/public/build"

# Development files out; runtime folders become links to /var/lib, /var/cache and /etc (nfpm.yaml).
rm -rf "$tree/tests" "$tree/docs" "$tree/.github" "$tree/.husky" "$tree/deploy" "$tree/docker" \
	"$tree/storage" "$tree/bootstrap/cache" "$tree/plugins" "$tree/Dockerfile" "$tree/docker-compose.yml" \
	"$tree/playwright.config.ts" "$tree/stylelint.config.mjs" "$tree/phpstan.neon" "$tree/phpunit.xml.dist" \
	"$tree/pint.json" "$tree/.dockerignore" "$tree/AGENTS.md"
ln -s ../storage/app/public "$tree/public/storage"

# The settings file of a package install: local database and Redis instead of the Docker services.
sed -i -e 's/^DB_HOST=db$/DB_HOST=127.0.0.1/' -e 's/^REDIS_HOST=redis$/REDIS_HOST=127.0.0.1/' \
	-e '/^COMPOSE_PROFILES=/d' "$tree/.env.example"

OB_VERSION=$(tr -d '[:space:]' < VERSION)
export OB_VERSION
for packager in deb rpm; do
	"${NFPM:-nfpm}" package --config deploy/package/nfpm.yaml --packager "$packager" --target dist/
done
ls -l dist/
