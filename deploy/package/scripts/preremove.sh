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

# Stop the worker and the scheduler on removal (not on upgrade). Data in /var/lib/openbrigade and
# the settings in /etc/openbrigade stay: remove them by hand to wipe the site.
set -e
case "$1" in
	remove|purge|0)
		if command -v systemctl >/dev/null && [ -d /run/systemd/system ]; then
			systemctl disable --now openbrigade-queue openbrigade-scheduler 2>/dev/null || true
		fi
		;;
esac
