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

# Print the env.example of a release (the .env of deploy/docker/compose.yml), made from the
# repository's .env.example: the release stack's own settings instead of the development
# stack's profiles, without GlitchTip, the development tools and the database's host port.
#   deploy/docker/env-example.sh 6.0.0-rc.1 > env.example
set -e
[ -n "$1" ] || { echo "Usage: $0 <version>" >&2; exit 1; }
cd "$(dirname "$0")/../.."
awk -v version="$1" '
	/^# ── / {
		skip = ($0 ~ /GlitchTip|Development tools/)
		if ($0 ~ /Docker Compose/) {
			print "# ── Docker Compose (compose.yml) ─────────────────────────────────────────────"
			print "# Release of the image to run: change it to upgrade (docker compose pull && docker compose up -d)."
			print "OB_VERSION=" version
			print "# Empty, or clamav to scan uploads (about 2 GB of memory; then also OB_UPLOAD_SCAN=1)."
			print "COMPOSE_PROFILES="
			print "OB_UPLOAD_SCAN=0"
			compose = 1
			next
		}
		compose = 0
	}
	skip { next }
	# The profiles of the development stack do not apply; the application port does.
	compose && /^#   |^# Services to start|^COMPOSE_PROFILES=/ { next }
	/^# Port of MariaDB on the host\.$/ || /^OB_DB_PORT_EXTERNAL=/ { next }
	{ print }
' .env.example | cat -s
