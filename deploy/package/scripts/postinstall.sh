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

# Runtime folders, the application key, the web server's access to the PHP-FPM socket, and the
# caches of the new version. The database is never touched here: run « openbrigade migrate
# --force » once it is configured (docs/admin/installation.md).
set -e

install -d -o openbrigade -g openbrigade -m 0750 /var/lib/openbrigade /var/lib/openbrigade/plugins \
	/var/lib/openbrigade/storage /var/cache/openbrigade
for dir in app/public/uploads app/private framework/cache/data framework/sessions framework/views logs; do
	install -d -o openbrigade -g openbrigade -m 0750 "/var/lib/openbrigade/storage/$dir"
done
chmod 0755 /var/lib/openbrigade /var/lib/openbrigade/storage /var/lib/openbrigade/storage/app \
	/var/lib/openbrigade/storage/app/public /var/lib/openbrigade/storage/app/public/uploads

env=/etc/openbrigade/openbrigade.env
chown root:openbrigade "$env"
chmod 0640 "$env"
if grep -q '^APP_KEY=$' "$env"; then
	key="base64:$(head -c 32 /dev/urandom | base64)"
	sed -i "s|^APP_KEY=$|APP_KEY=${key}|" "$env"
fi

# The web server reads public/storage and talks to the socket of the openbrigade pool.
for user in www-data nginx apache; do
	if getent passwd "$user" >/dev/null; then
		usermod -a -G openbrigade "$user"
	fi
done

if command -v systemd-tmpfiles >/dev/null; then
	systemd-tmpfiles --create /usr/lib/tmpfiles.d/openbrigade.conf || true
fi

# Upgrades: the compiled caches belong to the previous version.
rm -f /var/cache/openbrigade/*.php
runuser -u openbrigade -- sh -c 'cd /usr/share/openbrigade && php artisan package:discover --quiet && php artisan view:clear --quiet' || true

if command -v systemctl >/dev/null && [ -d /run/systemd/system ]; then
	systemctl daemon-reload || true
	for unit in php8.4-fpm php-fpm; do
		if systemctl is-active --quiet "$unit"; then
			systemctl reload-or-restart "$unit" || true
		fi
	done
	for unit in openbrigade-queue openbrigade-scheduler; do
		if systemctl is-active --quiet "$unit"; then
			systemctl restart "$unit" || true
		fi
	done
fi

cat <<'MSG'
OpenBrigade is installed in /usr/share/openbrigade, its settings in /etc/openbrigade/openbrigade.env.
New install: set APP_URL and the database there, then
    openbrigade migrate --force
    systemctl enable --now openbrigade-queue openbrigade-scheduler
and serve it with /usr/share/doc/openbrigade/examples/nginx.conf or apache.conf.
Upgrade: openbrigade migrate --force
MSG
