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

use App\Support\ReleaseFiles;
use Illuminate\Support\Facades\File;

/*
 * ob:version:set: VERSION, the CHANGELOG and the release migration move together.
 */

/** A scratch repository: VERSION, CHANGELOG.md and the 6.0.0 release migration. */
function releaseRoot(): string
{
    static $root = null;

    return $root ??= storage_path('framework/testing/release-'.uniqid());
}

beforeEach(function () {
    File::ensureDirectoryExists(releaseRoot().'/database/migrations/6.0.0');
    File::put(releaseRoot().'/VERSION', "6.0.0-rc.1\n");
    File::put(releaseRoot().'/CHANGELOG.md', <<<'MD'
        # Changelog

        ## [Unreleased]

        ### Fixed

        - A fix after the rc.

        ## [6.0.0-rc.1] - 2026-12-05

        First release candidate.

        [Unreleased]: https://github.com/example/OpenBrigade/compare/v6.0.0-rc.1...HEAD
        [6.0.0-rc.1]: https://github.com/example/OpenBrigade/releases/tag/v6.0.0-rc.1

        MD);
    File::copy(base_path('database/migrations/2026_11_19_000000_openbrigade_6_0_0.php'), releaseRoot().'/database/migrations/2026_11_19_000000_openbrigade_6_0_0.php');
});

afterEach(fn () => File::deleteDirectory(releaseRoot()));

test('the final version takes the Unreleased notes and the rc migration', function () {
    $files = new ReleaseFiles(releaseRoot());
    $migration = $files->setVersion('6.0.0', '2027-01-15');
    $changelog = File::get(releaseRoot().'/CHANGELOG.md');

    expect($files->version())->toBe('6.0.0')
        ->and($files->changelogVersion())->toBe('6.0.0')
        ->and($migration)->toEndWith('2026_11_19_000000_openbrigade_6_0_0.php')
        ->and($files->stamped($migration))->toBe('6.0.0')
        ->and($changelog)->toContain("## [Unreleased]\n\n_Nothing yet._\n\n## [6.0.0] - 2027-01-15\n\n### Fixed\n\n- A fix after the rc.\n\n## [6.0.0-rc.1]")
        ->and($changelog)->toContain("[Unreleased]: https://github.com/example/OpenBrigade/compare/v6.0.0...HEAD\n[6.0.0]: https://github.com/example/OpenBrigade/compare/v6.0.0-rc.1...v6.0.0\n[6.0.0-rc.1]:");
});

test('a new release gets its own migration and steps folder; running it twice changes nothing', function () {
    $files = new ReleaseFiles(releaseRoot());
    $files->setVersion('6.0.1', '2027-02-01');
    $once = File::get(releaseRoot().'/CHANGELOG.md');
    $migration = $files->setVersion('6.0.1', '2027-02-01');

    expect($migration)->toEndWith('2027_02_01_000000_openbrigade_6_0_1.php')
        ->and($files->stamped($migration))->toBe('6.0.1')
        ->and(File::exists(releaseRoot().'/database/migrations/6.0.1/.gitkeep'))->toBeTrue()
        ->and(File::get($migration))->toStartWith("<?php\n\n/*\n * OpenBrigade")
        ->and(File::get(releaseRoot().'/CHANGELOG.md'))->toBe($once)
        ->and(substr_count($once, '## [6.0.1]'))->toBe(1);
    exec('php -l '.escapeshellarg($migration), $out, $code);
    expect($code)->toBe(0);
});

test('the Quick start of the READMEs downloads the new release', function () {
    File::put(releaseRoot().'/README.md', "release=https://github.com/example/OpenBrigade/releases/download/v6.0.0-rc.1\ncurl -LO \$release/compose.yml\n");

    (new ReleaseFiles(releaseRoot()))->setVersion('6.0.0', '2027-01-15');

    expect(File::get(releaseRoot().'/README.md'))
        ->toBe("release=https://github.com/example/OpenBrigade/releases/download/v6.0.0\ncurl -LO \$release/compose.yml\n");
});

test('a version that is not SemVer is refused', function () {
    expect(ReleaseFiles::valid('6.0'))->toBeFalse()
        ->and(ReleaseFiles::valid('6.1.0-rc.2'))->toBeTrue();
    $this->artisan('ob:version:set', ['version' => 'v6'])->assertFailed();
});
