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

use App\Support\ReleaseFiles;
use Illuminate\Console\Command;

/**
 * Set the version everywhere the repository writes it (docs/dev/versioning.md « Cutting a
 * release »): VERSION, the CHANGELOG heading and links, and the version the release
 * migration stamps (a new release gets its migration and its steps folder).
 */
class VersionSet extends Command
{
    protected $signature = 'ob:version:set
        {version : The new version, SemVer (6.0.1, 6.1.0-rc.1)}
        {--date= : Release date of the CHANGELOG heading (default: today)}';

    protected $description = 'Write a new version to VERSION, CHANGELOG.md and the release migration';

    public function handle(): int
    {
        $version = (string) $this->argument('version');
        if (! ReleaseFiles::valid($version)) {
            $this->components->error("« {$version} » is not a SemVer version (x.y.z or x.y.z-pre.n).");

            return self::FAILURE;
        }
        $date = (string) ($this->option('date') ?: now()->format('Y-m-d'));

        $files = new ReleaseFiles(base_path());
        $migration = $files->setVersion($version, $date);

        $this->components->twoColumnDetail('VERSION', $version);
        $this->components->twoColumnDetail('CHANGELOG.md', "## [{$version}] - {$date}");
        $this->components->twoColumnDetail('Release migration', str_replace(base_path().'/', '', $migration));
        $this->newLine();
        $this->line('Write the release notes under the new CHANGELOG heading, then commit as « chore(release): '.$version.' ».');

        return self::SUCCESS;
    }
}
