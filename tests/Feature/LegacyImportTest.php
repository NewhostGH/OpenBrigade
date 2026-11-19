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

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

afterEach(function (): void {
    Schema::dropIfExists('migrations');
    Schema::dropIfExists('pompier');
});

it('refuses a dump it cannot read', function (): void {
    $this->artisan('ob:legacy:import', ['dump' => '/nowhere/ebrigade.sql', '--force' => true])
        ->expectsOutputToContain('Cannot read')
        ->assertFailed();
});

it('refuses a database that already has tables', function (): void {
    Schema::create('pompier', fn ($t) => $t->id());
    $dump = tempnam(sys_get_temp_dir(), 'ebrigade');

    $this->artisan('ob:legacy:import', ['dump' => $dump, '--force' => true])
        ->expectsOutputToContain('not empty')
        ->assertFailed();

    unlink($dump);
});

it('only tidies the migrations table of a database built before the squash', function (): void {
    Schema::create('migrations', function ($t) {
        $t->id();
        $t->string('migration');
        $t->integer('batch');
    });
    DB::table('migrations')->insert([
        ['migration' => '2026_05_06_000000_migrate_legacy_5_5_to_openbrigade_6_0_0', 'batch' => 1],
        ['migration' => '2026_11_18_000600_copy_section_badges_to_models', 'batch' => 9],
    ]);

    (require database_path('migrations/2026_11_19_000000_openbrigade_6_0_0.php'))->up();

    expect(DB::table('migrations')->count())->toBe(0)
        ->and(Schema::hasTable('pompier'))->toBeFalse();
});

it('keeps one migration per release at the top of database/migrations', function (): void {
    $files = array_map('basename', File::files(database_path('migrations')));

    expect($files)->each->toMatch('/^\d{4}_\d{2}_\d{2}_\d{6}_openbrigade_\d+_\d+_\d+\.php$/');
    foreach ($files as $file) {
        preg_match('/openbrigade_(\d+)_(\d+)_(\d+)\.php$/', $file, $m);
        expect(is_dir(database_path("migrations/$m[1].$m[2].$m[3]")))->toBeTrue();
    }
});
