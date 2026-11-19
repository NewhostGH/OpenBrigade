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

use App\Services\LegacyFileImport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

/**
 * Cutover: load an eBrigade 5.5 dump into an empty database, then run the 6.0.0
 * release migration on top of it (it sees the legacy tables, skips the schema
 * build and upgrades the data in place). Prints the row count of every table
 * before and after, so the admin sees nothing was lost.
 */
class LegacyImport extends Command
{
    protected $signature = 'ob:legacy:import
        {dump : Path to the eBrigade 5.5 SQL dump (mysqldump / mariadb-dump)}
        {--files= : eBrigade root folder (holds user-data/ and images/user-specific/): copies the files too}
        {--force : Run without asking (production)}';

    protected $description = 'Import an eBrigade 5.5 database dump and upgrade it to OpenBrigade';

    /** Legacy tables the 6.0.0 migration removes on purpose. */
    public const DROPPED = ['section_flat'];

    public function handle(LegacyFileImport $files): int
    {
        $dump = (string) $this->argument('dump');
        if (! is_readable($dump)) {
            $this->error("Cannot read $dump.");

            return self::FAILURE;
        }

        $tables = $this->tables();
        if ($tables !== []) {
            $this->error('The database is not empty ('.count($tables).' tables). Import into a new, empty database.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Import '.$dump.' into '.DB::connection()->getDatabaseName().'?', true)) {
            return self::FAILURE;
        }

        $this->info('Loading the dump…');
        $error = $this->load($dump);
        if ($error !== null) {
            $this->error($error);

            return self::FAILURE;
        }

        if (! Schema::hasTable('pompier') || ! Schema::hasTable('configuration')) {
            $this->error('This dump is not an eBrigade database (no pompier / configuration table).');

            return self::FAILURE;
        }

        $before = $this->counts();
        $this->info('Loaded '.count($before).' tables.');

        // Files first: the letterhead, badge and diploma steps of 6.0.0 read them from storage.
        $root = $this->option('files');
        if (is_string($root) && $root !== '') {
            if (! is_dir($root)) {
                $this->error("No folder $root.");

                return self::FAILURE;
            }
            $result = $files->import($root);
            $this->table(['Files', 'Copied'], collect($result['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());
            foreach (array_slice($result['missing'], 0, 50) as $line) {
                $this->warn('missing on disk: '.$line);
            }
            if (count($result['missing']) > 50) {
                $this->warn('… and '.(count($result['missing']) - 50).' more missing files.');
            }
        }

        $this->info('Upgrading to OpenBrigade…');

        $code = Artisan::call('migrate', ['--force' => true], $this->output);
        if ($code !== 0) {
            $this->error('The migration failed: the database is half upgraded. Drop it, fix the cause and import again.');

            return self::FAILURE;
        }

        return $this->report($before, $this->counts());
    }

    private function load(string $dump): ?string
    {
        $db = config('database.connections.'.config('database.default'));
        $input = fopen($dump, 'rb');
        if ($input === false) {
            return "Cannot open $dump.";
        }

        $process = new Process([
            config('database.mysql_path', 'mysql'),
            '--host='.$db['host'],
            '--port='.$db['port'],
            '--user='.$db['username'],
            '--default-character-set=latin1',
            $db['database'],
        ], null, ['MYSQL_PWD' => $db['password']], $input);
        $process->setTimeout(null);
        $process->run();
        fclose($input);

        return $process->isSuccessful() ? null : trim($process->getErrorOutput());
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_map(fn ($t) => (string) $t, array_column(Schema::getTables(DB::getDriverName() === 'sqlite' ? null : DB::connection()->getDatabaseName()), 'name'));
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        $counts = [];
        foreach ($this->tables() as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        ksort($counts);

        return $counts;
    }

    /**
     * @param  array<string, int>  $before
     * @param  array<string, int>  $after
     */
    private function report(array $before, array $after): int
    {
        $rows = [];
        $lost = 0;
        foreach ($before as $table => $count) {
            $now = $after[$table] ?? null;
            $state = match (true) {
                $now === null && in_array($table, self::DROPPED, true) => 'removed (6.0.0)',
                $now === null => 'MISSING',
                $now < $count => 'ROWS LOST',
                $now > $count => 'rows added',
                default => 'ok',
            };
            if ($state === 'MISSING' || $state === 'ROWS LOST') {
                $lost++;
            }
            $rows[] = [$table, $count, $now ?? '-', $state];
        }
        $this->table(['Table', 'eBrigade', 'OpenBrigade', 'State'], $rows);
        $this->line(count(array_diff_key($after, $before)).' OpenBrigade tables created.');

        if ($lost > 0) {
            $this->error("$lost tables lost rows or are missing.");

            return self::FAILURE;
        }
        $this->info('Import done: OpenBrigade '.DB::table('configuration')->where('NAME', 'version')->value('VALUE').'. Next: reset an admin password (php artisan ob:user:reset-password), then group the main courante (php artisan ob:main-courante:group --dry-run).');

        return self::SUCCESS;
    }
}
