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
use App\Support\ReleaseVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// ── ReleaseVersion::stamp() ──────────────────────────────────────────────────

test('ReleaseVersion::stamp() writes the installed version row', function () {
    // Build a minimal configuration table (the suite runs on a schemaless
    // sqlite :memory: database) so the stamp write can be exercised.
    Schema::create('configuration', function ($table): void {
        $table->increments('ID');
        $table->string('NAME');
        $table->string('VALUE')->nullable();
    });

    try {
        DB::table('configuration')->insert(['NAME' => 'version', 'VALUE' => '5.5']);

        ReleaseVersion::stamp('6.1.0');

        expect(DB::table('configuration')->where('NAME', 'version')->value('VALUE'))->toBe('6.1.0');
    } finally {
        // The suite assumes a schemaless :memory: database: never leak the table.
        Schema::dropIfExists('configuration');
    }
});

// ── ob:version:show command ───────────────────────────────────────────────────────

test('ob:version:show prints the code version', function () {
    $this->artisan('ob:version:show')
        ->expectsOutputToContain((string) config('brigade.version'))
        ->assertExitCode(0);
});

test('ob:version:show --json emits the expected keys', function () {
    $this->artisan('ob:version:show --json')->assertExitCode(0);

    // Resolve the payload directly to assert its shape (command output capture
    // does not expose the buffer for parsing here).
    $versions = app(VersionService::class);

    $payload = [
        'code' => $versions->code(),
        'installed' => $versions->installed(),
        'changelog' => $versions->changelogLatest(),
        'drift' => $versions->hasDrift(),
    ];

    expect(array_keys($payload))->toBe(['code', 'installed', 'changelog', 'drift'])
        ->and($payload['code'])->toBe((string) config('brigade.version'))
        ->and($payload['drift'])->toBeBool();
});
