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
set -e

# When source is bind-mounted in dev, image files under /var/www/html are masked.
# Restore critical build artifacts from /opt/bootstrap when missing.
if [ ! -f /var/www/html/vendor/autoload.php ] && [ -d /opt/bootstrap/vendor ]; then
	echo "vendor/ missing in bind mount. Restoring from image cache..."
	mkdir -p /var/www/html/vendor
	cp -a /opt/bootstrap/vendor/. /var/www/html/vendor/
	cp /opt/bootstrap/composer.lock /var/www/html/vendor/.ob-composer.lock 2>/dev/null || true
fi

# After an upgrade (new composer.lock checked out, image rebuilt), the bind-mounted
# vendor/ still holds the previous release's packages. Refresh it when the image
# was built from the checked-out lock but vendor/ was installed from another one.
# A lock edited on the host (composer require in dev) never matches the image, so
# a developer's own vendor/ is left alone.
if [ -f /opt/bootstrap/composer.lock ] \
	&& cmp -s /opt/bootstrap/composer.lock /var/www/html/composer.lock \
	&& ! cmp -s /opt/bootstrap/composer.lock /var/www/html/vendor/.ob-composer.lock; then
	echo "vendor/ installed from another composer.lock. Refreshing from image cache..."
	find /var/www/html/vendor -mindepth 1 -maxdepth 1 -exec rm -rf {} +
	cp -a /opt/bootstrap/vendor/. /var/www/html/vendor/
	cp /opt/bootstrap/composer.lock /var/www/html/vendor/.ob-composer.lock
fi

# Refresh public/build when missing OR when the image holds a newer build than
# the copy previously written into the bind mount (stale manifest after rebuild).
if [ -d /opt/bootstrap/public-build ]; then
	if [ ! -f /var/www/html/public/build/manifest.json ] \
		|| [ /opt/bootstrap/public-build/manifest.json -nt /var/www/html/public/build/manifest.json ]; then
		echo "public/build missing or older than image cache. Restoring..."
		mkdir -p /var/www/html/public/build
		cp -a /opt/bootstrap/public-build/. /var/www/html/public/build/
	fi
fi

# Ensure writable Laravel directories keep correct permissions even with mounted volumes.
mkdir -p \
	/var/www/html/storage/logs \
	/var/www/html/storage/framework \
	/var/www/html/storage/app/public/uploads \
	/var/www/html/bootstrap/cache
chown -R www-data:www-data \
	/var/www/html/storage/logs \
	/var/www/html/storage/framework \
	/var/www/html/storage/app/public/uploads \
	/var/www/html/bootstrap/cache
chmod -R ug+rwX \
	/var/www/html/storage/logs \
	/var/www/html/storage/framework \
	/var/www/html/storage/app/public/uploads \
	/var/www/html/bootstrap/cache

# Optional auto-migration on startup (enabled by default).
# This ensures required tables like `sessions` exist on first boot.
if [ "${AUTO_RUN_MIGRATIONS:-1}" = "1" ]; then
	echo "Running Laravel migrations..."

	attempt=1
	max_attempts="${MIGRATION_MAX_ATTEMPTS:-30}"

	while [ "$attempt" -le "$max_attempts" ]; do
		# Run as www-data so files created by artisan (e.g. storage/logs/laravel.log)
		# stay writable by PHP-FPM.
		if runuser -u www-data -- php artisan migrate --force; then
			echo "Migrations completed successfully."
			break
		fi

		if [ "$attempt" -eq "$max_attempts" ]; then
			echo "Migration failed after $max_attempts attempts. Exiting."
			exit 1
		fi

		echo "Migration attempt $attempt/$max_attempts failed. Retrying in 2s..."
		attempt=$((attempt + 1))
		sleep 2
	done
fi

# Start PHP-FPM in background
php-fpm -D

# Run the Laravel scheduler every minute (drives automatic backups, etc.)
# Runs as www-data for the same file-ownership reason as migrations above.
( while true; do
	runuser -u www-data -- php artisan schedule:run >> /dev/null 2>&1
	sleep 60
done ) &

# Start Nginx in the foreground (keeps the container alive)
exec nginx -g 'daemon off;'
