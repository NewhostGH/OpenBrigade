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

namespace App\Support;

use App\Services\VersionService;
use RuntimeException;

/**
 * The three places of a repository that carry the version: VERSION, the top heading of
 * CHANGELOG.md (with its compare / tag links) and the version the release migration stamps
 * (database/migrations/<date>_openbrigade_<x>_<y>_<z>.php, steps in database/migrations/x.y.z/).
 * A pre-release (6.0.0-rc.1) belongs to the migration of its final version (6.0.0).
 */
final class ReleaseFiles
{
    /** READMEs whose Quick start names the release to download. */
    public const READMES = ['README.md', 'README.fr.md'];

    public function __construct(private readonly string $root) {}

    public static function valid(string $version): bool
    {
        return VersionService::isValidSemver($version);
    }

    /** 6.0.0-rc.1 → 6.0.0 */
    public static function core(string $version): string
    {
        return explode('-', $version, 2)[0];
    }

    public function version(): string
    {
        return trim((string) @file_get_contents($this->root.'/VERSION'));
    }

    /** The newest version heading of the CHANGELOG (Unreleased aside). */
    public function changelogVersion(): string
    {
        return preg_match('/^## \[(\d+\.\d+\.\d+[^\]]*)\]/m', $this->changelog(), $m) === 1 ? $m[1] : '';
    }

    /** The release migration of a version (its final version's), or null. */
    public function migration(string $version): ?string
    {
        $files = glob($this->root.'/database/migrations/*_openbrigade_'.str_replace('.', '_', self::core($version)).'.php') ?: [];

        return $files[0] ?? null;
    }

    /** The version a release migration stamps. */
    public function stamped(string $migration): string
    {
        return preg_match("/ReleaseVersion::stamp\\('([^']+)'\\)/", (string) file_get_contents($migration), $m) === 1 ? $m[1] : '';
    }

    /**
     * Write $version to VERSION, roll the CHANGELOG and make the release migration stamp it
     * (writing a new release migration and its steps folder when the version has none).
     *
     * @return string the release migration's path
     */
    public function setVersion(string $version, string $date): string
    {
        if (! self::valid($version)) {
            throw new RuntimeException("Not a SemVer version: {$version}");
        }
        file_put_contents($this->root.'/VERSION', $version."\n");
        file_put_contents($this->root.'/CHANGELOG.md', $this->rolledChangelog($version, $date));

        // The Quick start of both READMEs downloads the release's compose.yml and env.example.
        foreach (self::READMES as $readme) {
            $path = $this->root.'/'.$readme;
            if (is_file($path)) {
                $text = (string) file_get_contents($path);
                file_put_contents($path, (string) preg_replace('#(/releases/download/)v\d[^/\s]*#', '${1}v'.$version, $text));
            }
        }

        $migration = $this->migration($version) ?? $this->newMigration($version, $date);
        $code = (string) file_get_contents($migration);
        file_put_contents($migration, (string) preg_replace("/ReleaseVersion::stamp\\('[^']*'\\)/", "ReleaseVersion::stamp('{$version}')", $code));

        return $migration;
    }

    private function changelog(): string
    {
        return (string) @file_get_contents($this->root.'/CHANGELOG.md');
    }

    /**
     * The Unreleased notes become the version's section under a fresh empty Unreleased; the
     * Unreleased link compares from the new tag, and the version gets its own link.
     */
    private function rolledChangelog(string $version, string $date): string
    {
        $text = $this->changelog();
        $previous = $this->changelogVersion();
        $quoted = preg_quote($version, '/');

        if (preg_match('/^## \['.$quoted.'\]/m', $text) !== 1) {
            $text = (string) preg_replace_callback(
                '/^## \[Unreleased\]\s*\n(.*?)(?=^## \[|^\[Unreleased\]:|\z)/ms',
                function (array $m) use ($version, $date): string {
                    $notes = trim($m[1]);

                    return "## [Unreleased]\n\n_Nothing yet._\n\n## [{$version}] - {$date}\n\n".($notes !== '' ? $notes : '_Nothing yet._')."\n\n";
                },
                $text,
                1,
            );
        }

        $base = preg_match('/^\[[^\]]+\]: (https?:\/\/\S+?)\/(?:compare|releases)\//m', $text, $m) === 1 ? $m[1] : null;
        if ($base === null) {
            return $text;
        }
        $text = (string) preg_replace('/^\[Unreleased\]: .*$/m', "[Unreleased]: {$base}/compare/v{$version}...HEAD", $text);
        if (preg_match('/^\['.$quoted.'\]: /m', $text) !== 1) {
            $link = $previous !== '' && $previous !== $version
                ? "[{$version}]: {$base}/compare/v{$previous}...v{$version}"
                : "[{$version}]: {$base}/releases/tag/v{$version}";
            $text = (string) preg_replace('/^(\[Unreleased\]: .*)$/m', "$1\n{$link}", $text, 1);
        }

        return $text;
    }

    private function newMigration(string $version, string $date): string
    {
        $core = self::core($version);
        $steps = $this->root.'/database/migrations/'.$core;
        if (! is_dir($steps)) {
            mkdir($steps, 0755, true);
            touch($steps.'/.gitkeep');
        }
        $path = $this->root.'/database/migrations/'.str_replace('-', '_', $date).'_000000_openbrigade_'.str_replace('.', '_', $core).'.php';
        $header = preg_match('/^<\?php\s*\n\s*(\/\*.*?\*\/)/s', (string) file_get_contents(__FILE__), $m) === 1 ? $m[1] : '';
        file_put_contents($path, <<<PHP
            <?php

            {$header}

            use App\\Support\\ReleaseVersion;
            use Illuminate\\Database\\Migrations\\Migration;

            /*
            | OpenBrigade {$core}: the release migration (one migration per release, see
            | docs/admin/database-migration.md). Its steps live in database/migrations/{$core}/
            | and run in file-name order.
            */

            return new class extends Migration
            {
                private const STEPS = 'migrations/{$core}';

                public function up(): void
                {
                    foreach (\$this->stepNames() as \$step) {
                        \$migration = require database_path(self::STEPS.'/'.\$step.'.php');
                        if (method_exists(\$migration, 'up')) {
                            \$migration->up();
                        }
                    }

                    ReleaseVersion::stamp('{$version}');
                }

                public function down(): void
                {
                    foreach (array_reverse(\$this->stepNames()) as \$step) {
                        \$migration = require database_path(self::STEPS.'/'.\$step.'.php');
                        if (method_exists(\$migration, 'down')) {
                            \$migration->down();
                        }
                    }
                }

                /** @return list<string> */
                private function stepNames(): array
                {
                    \$files = glob(database_path(self::STEPS.'/*.php')) ?: [];
                    sort(\$files);

                    return array_map(fn (string \$file): string => basename(\$file, '.php'), \$files);
                }
            };

            PHP);

        return $path;
    }
}
