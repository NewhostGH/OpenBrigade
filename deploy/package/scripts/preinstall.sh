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

# The openbrigade system user runs PHP-FPM's pool, the queue worker and the scheduler.
set -e
if ! getent group openbrigade >/dev/null; then
	groupadd --system openbrigade
fi
if ! getent passwd openbrigade >/dev/null; then
	useradd --system --gid openbrigade --home-dir /var/lib/openbrigade --no-create-home \
		--shell /usr/sbin/nologin --comment "OpenBrigade" openbrigade
fi
