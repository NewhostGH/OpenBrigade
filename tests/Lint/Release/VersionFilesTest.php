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

use App\Services\VersionService;
use App\Support\ReleaseFiles;

/*
 * The release files agree: VERSION holds a semantic version, the config reads it, and the CHANGELOG
 * keeps an Unreleased section above the latest release, which is that version.
 */

test('VERSION holds a semantic version that the config reads', function () {
    $version = trim((string) file_get_contents(base_path('VERSION')));

    expect(VersionService::isValidSemver($version))->toBeTrue()
        ->and((string) config('brigade.version'))->toBe($version);
});

test('CHANGELOG.md keeps an Unreleased section and its latest release is VERSION', function () {
    $version = trim((string) file_get_contents(base_path('VERSION')));

    expect((string) file_get_contents(base_path('CHANGELOG.md')))->toContain('## [Unreleased]')
        ->and(app(VersionService::class)->changelogLatest())->toBe($version);
});

test('the release migration stamps VERSION', function () {
    $files = new ReleaseFiles(base_path());
    $migration = $files->migration($files->version());

    expect($migration)->not->toBeNull('no database/migrations/*_openbrigade_x_y_z.php for '.$files->version())
        ->and($files->stamped((string) $migration))->toBe($files->version());
});

test('the Quick start of both READMEs downloads the release of VERSION', function () {
    $version = (new ReleaseFiles(base_path()))->version();
    foreach (ReleaseFiles::READMES as $readme) {
        preg_match_all('#/releases/download/v(\d[^/\s]*)#', (string) file_get_contents(base_path($readme)), $m);

        expect($m[1])->not->toBeEmpty("{$readme} names no release to download")
            ->and(array_unique($m[1]))->toBe([$version]);
    }
});
