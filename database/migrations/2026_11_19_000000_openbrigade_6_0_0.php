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

use App\Support\ReleaseVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| OpenBrigade 6.0.0: the release migration (one migration per release, see
| docs/admin/database-migration.md). Its steps live in database/migrations/6.0.0/
| and run in file-name order:
|
| - empty database: step 1 builds the eBrigade 5.5 schema, the others follow;
| - eBrigade 5.5 dump loaded (cutover, `php artisan ob:legacy:import`): step 1 is
|   skipped, the others upgrade the legacy data in place (charset, rights,
|   assignments, features, letterheads, diplomas, badges…);
| - older eBrigade: refused, upgrade it to 5.5 with eBrigade first;
| - database built before the squash (dev stacks): the old per-step rows are
|   replaced by this one, nothing runs.
*/

return new class extends Migration
{
    private const STEPS = 'migrations/6.0.0';

    private const SCHEMA_STEP = '2026_05_06_000000_create_legacy_5_5_schema';

    public function up(): void
    {
        if ($this->builtBeforeSquash()) {
            DB::table('migrations')->where('migration', '<', '2026_11_19_000000')->delete();

            return;
        }

        $legacyLoaded = Schema::hasTable('pompier');
        if ($legacyLoaded) {
            $version = (string) DB::table('configuration')->where('NAME', 'version')->value('VALUE');
            if ($version !== '5.5') {
                throw new RuntimeException("eBrigade $version found: upgrade it to 5.5 with eBrigade, then import again.");
            }
        }

        // Steps that only make sense on a new install (seeded catalogues) read this flag.
        config(['database.legacy_import' => $legacyLoaded]);

        // eBrigade wrote zero dates under sql_mode='': run the steps in that mode so the
        // legacy rows convert as they are (a step then turns them into NULL).
        $mysql = DB::getDriverName() !== 'sqlite';
        $mode = $mysql ? DB::selectOne('select @@SESSION.sql_mode as m')->m : '';
        if ($mysql) {
            DB::statement("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        }

        try {
            foreach ($this->stepNames() as $step) {
                if ($legacyLoaded && $step === self::SCHEMA_STEP) {
                    continue;
                }
                $migration = $this->step($step);
                if (method_exists($migration, 'up')) {
                    $migration->up();
                }
            }
        } finally {
            if ($mysql) {
                DB::statement('SET SESSION sql_mode = ?', [$mode]);
            }
        }

        // The configuration row 'version' is the version SSOT (overlays config at boot).
        ReleaseVersion::stamp('6.0.0-rc.1');
    }

    public function down(): void
    {
        foreach (array_reverse($this->stepNames()) as $step) {
            $migration = $this->step($step);
            if (method_exists($migration, 'down')) {
                $migration->down();
            }
        }
    }

    /** @return list<string> */
    private function stepNames(): array
    {
        $files = glob(database_path(self::STEPS.'/*.php')) ?: [];
        sort($files);

        return array_map(fn (string $file): string => basename($file, '.php'), $files);
    }

    private function step(string $name): Migration
    {
        return require database_path(self::STEPS.'/'.$name.'.php');
    }

    private function builtBeforeSquash(): bool
    {
        return Schema::hasTable('migrations')
            && DB::table('migrations')->where('migration', '2026_05_06_000000_migrate_legacy_5_5_to_openbrigade_6_0_0')->exists();
    }
};
