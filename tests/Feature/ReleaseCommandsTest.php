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

use App\Services\BackupService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function maintenanceRows(): void
{
    Schema::create('configuration', function (Blueprint $t) {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->string('VALUE')->nullable();
    });
    DB::table('configuration')->insert([
        ['ID' => 37, 'NAME' => 'maintenance_mode', 'VALUE' => '0'],
        ['ID' => 41, 'NAME' => 'maintenance_text', 'VALUE' => ''],
    ]);
}

// ── ob:maintenance:set ───────────────────────────────────────────────────────────

test('ob:maintenance:set turns the mode on with a banner, then off', function () {
    maintenanceRows();

    $this->artisan('ob:maintenance:set', ['state' => 'on', '--message' => 'Mise à jour en cours'])->assertSuccessful();

    expect(DB::table('configuration')->where('NAME', 'maintenance_mode')->value('VALUE'))->toBe('1')
        ->and(DB::table('configuration')->where('NAME', 'maintenance_text')->value('VALUE'))->toBe('Mise à jour en cours');

    $this->artisan('ob:maintenance:set', ['state' => 'off'])->assertSuccessful();

    expect(DB::table('configuration')->where('NAME', 'maintenance_mode')->value('VALUE'))->toBe('0');
});

test('ob:maintenance:set rejects an unknown state', function () {
    maintenanceRows();

    $this->artisan('ob:maintenance:set', ['state' => 'maybe'])->assertExitCode(2);
});

test('ob:maintenance:set fails when the setting row is missing', function () {
    Schema::create('configuration', function (Blueprint $t) {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->string('VALUE')->nullable();
    });

    $this->artisan('ob:maintenance:set', ['state' => 'on'])->assertFailed();
});

// ── ob:backup:run ───────────────────────────────────────────────────────────────

test('ob:backup:run reports the created file or the error', function () {
    $service = Mockery::mock(BackupService::class);
    $service->shouldReceive('createBackup')->once()->andReturn(['backup_x.zip', null]);
    app()->instance(BackupService::class, $service);

    $this->artisan('ob:backup:run')->expectsOutputToContain('backup_x.zip')->assertSuccessful();

    $failing = Mockery::mock(BackupService::class);
    $failing->shouldReceive('createBackup')->once()->andReturn(['', 'mysqldump not found']);
    app()->instance(BackupService::class, $failing);

    $this->artisan('ob:backup:run')->expectsOutputToContain('mysqldump not found')->assertFailed();
});
