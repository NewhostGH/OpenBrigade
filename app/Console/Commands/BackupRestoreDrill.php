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

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Periodic restore drill: restores the latest backup into a scratch database
 * and asserts it loads, proving backups are actually recoverable. Scheduled
 * from routes/console.php when backup.restore_drill is enabled.
 */
class BackupRestoreDrill extends Command
{
    protected $signature = 'ob:backup:restore-drill';

    protected $description = 'Restore the latest backup into a scratch database to verify it is recoverable';

    public function handle(BackupService $backups): int
    {
        [$passed, $message] = $backups->restoreDrill();

        if ($passed) {
            $this->info($message);
            Log::channel(config('logging.default'))->info('Backup restore drill passed', ['detail' => $message]);

            return self::SUCCESS;
        }

        $this->error($message);
        Log::channel(config('logging.default'))->error('Backup restore drill FAILED', ['detail' => $message]);

        return self::FAILURE;
    }
}
