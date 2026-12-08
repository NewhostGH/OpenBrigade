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

use App\Services\LoggingSettingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| eBrigade kept its action log for `days_log` days and could switch it off (`log_actions`).
| OpenBrigade logs through the Monitoring settings: the retention becomes
| obs_db_retention_days, and a switched-off log keeps only warnings and errors of the
| « activity » channel.
*/

return new class extends Migration
{
    public function up(): void
    {
        $legacy = DB::table('configuration')->whereIn('NAME', ['days_log', 'log_actions'])->pluck('VALUE', 'NAME');
        if ($legacy->isEmpty()) {
            return;
        }
        app(LoggingSettingService::class)->ensureSeeded();

        $days = (int) ($legacy['days_log'] ?? 0);
        if ($days > 0) {
            DB::table('configuration')->where('NAME', 'obs_db_retention_days')->update(['VALUE' => (string) $days]);
        }
        if (($legacy['log_actions'] ?? '1') === '0') {
            DB::table('configuration')->where('NAME', LoggingSettingService::canalLevelKey('activity'))->update(['VALUE' => 'warning']);
        }
    }

    public function down(): void
    {
        // The Monitoring settings keep their values.
    }
};
