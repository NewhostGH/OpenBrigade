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

/**
 * Take a backup immediately, regardless of the automatic schedule: the CLI
 * twin of Configuration ▸ Sauvegarde ▸ « Créer une sauvegarde ». The release
 * runbook runs it before every deploy (docs/admin/release-runbook.md).
 */
class BackupRun extends Command
{
    protected $signature = 'ob:backup:run';

    protected $description = 'Create a backup now (database, plus files when BACKUP_INCLUDE_FILES)';

    public function handle(BackupService $backups): int
    {
        [$filename, $error] = $backups->createBackup();

        if ($error !== null) {
            $this->error('Backup failed: '.$error);

            return self::FAILURE;
        }

        $this->info("Backup created: {$filename}");

        return self::SUCCESS;
    }
}
