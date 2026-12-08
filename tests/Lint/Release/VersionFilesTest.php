<?php

use App\Services\VersionService;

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
