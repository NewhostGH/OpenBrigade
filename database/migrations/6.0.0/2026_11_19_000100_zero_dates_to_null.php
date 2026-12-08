<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| eBrigade ran with sql_mode='' and wrote 0000-00-00 for « no date ». Nullable
| date / datetime columns get NULL instead, so strict MariaDB and Carbon read them.
| NOT NULL columns keep their zero dates (the release migration runs in the
| legacy SQL mode, the app reads them as they are).
*/

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $columns = DB::select("select table_name t, column_name c, data_type d from information_schema.columns
            where table_schema = database() and data_type in ('date', 'datetime') and is_nullable = 'YES'
            and table_name not like 'ob\\_%'");

        foreach ($columns as $column) {
            $zero = $column->d === 'date' ? '0000-00-00' : '0000-00-00 00:00:00';
            DB::update(sprintf('UPDATE `%s` SET `%s` = NULL WHERE `%2$s` = ?', $column->t, $column->c), [$zero]);
        }
    }

    public function down(): void
    {
        // Not reversible: NULL and the old zero date both mean « no date ».
    }
};
