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

# Run once by the MariaDB image when the db volume is first created (sourced, so
# docker_process_sql is available). The weekly restore drill (ob:backup:restore-drill)
# restores the latest backup into a scratch database: the application user may
# create and drop that one database.
docker_process_sql --database=mysql <<-EOSQL
	GRANT ALL PRIVILEGES ON \`openbrigade_restore_drill\`.* TO '${MARIADB_USER}'@'%';
EOSQL
