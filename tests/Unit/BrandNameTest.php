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

use App\Services\AppIdentityService;
use App\Services\GeneralSettingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('configuration', function ($t): void {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->string('VALUE')->nullable();
    });
    DB::table('configuration')->insert([
        ['ID' => 6, 'NAME' => 'cisname', 'VALUE' => 'CIS Valence'],
        ['ID' => 38, 'NAME' => 'application_title', 'VALUE' => ''],
    ]);
});

test('the side menu and the login page show the application name, else the short organisation name', function () {
    expect(app(AppIdentityService::class)->brandName())->toBe('CIS Valence');

    DB::table('configuration')->where('ID', 38)->update(['VALUE' => 'RZE']);
    app()->forgetInstance(GeneralSettingService::class);
    app()->forgetInstance(AppIdentityService::class);

    expect(app(AppIdentityService::class)->brandName())->toBe('RZE');
});

test('the About page and widget always name the software', function () {
    $widget = (string) file_get_contents(resource_path('views/dashboard/widgets/about.blade.php'));

    expect(config('brigade.product'))->toBe('OpenBrigade')
        ->and(file_get_contents(resource_path('views/about/index.blade.php')))->toContain("config('brigade.product')")
        ->and($widget)->toContain("config('brigade.product')")
        ->and(str_contains($widget, "config('app.name')"))->toBeFalse();
});
