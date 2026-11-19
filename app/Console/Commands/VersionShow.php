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

use App\Services\VersionService;
use Illuminate\Console\Command;

/**
 * Report the application's version state: the code version (VERSION file),
 * the installed version (database) and the latest CHANGELOG entry: and warn
 * when they drift (code deployed but its release migration not yet applied).
 *
 * Handy in deploy scripts and release verification: `php artisan ob:version:show`
 * for humans, `--json` for machines.
 */
class VersionShow extends Command
{
    protected $signature = 'ob:version:show {--json : Output the version state as JSON}';

    protected $description = 'Show the code / installed / changelog versions and any drift';

    public function handle(VersionService $versions): int
    {
        $installed = $versions->installed();
        $changelog = $versions->changelogLatest();
        $drift = $versions->hasDrift();

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'code' => $versions->code(),
                'installed' => $installed,
                'changelog' => $changelog,
                'drift' => $drift,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->components->twoColumnDetail('Code (VERSION)', $versions->code());
        $this->components->twoColumnDetail('Installed (database)', $installed !== '' ? $installed : '<unknown>');
        $this->components->twoColumnDetail('Changelog (latest)', $changelog !== '' ? $changelog : '<none>');

        if ($drift) {
            $this->newLine();
            $this->components->warn(sprintf(
                'Version drift: code is %s but the database is stamped %s. Run `php artisan migrate`.',
                $versions->code(),
                $installed,
            ));
        }

        return self::SUCCESS;
    }
}
