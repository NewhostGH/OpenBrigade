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

use App\Services\PostalCodeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/*
 * Postal codes for the postcode → city autocomplete (#60, legacy zipcode.php / buildzipcode.php).
 */

beforeEach(function () {
    (require database_path('migrations/6.0.0/2026_11_01_001000_create_postal_codes_table.php'))->up();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_11_01_001000_create_postal_codes_table.php'))->down();
});

function geonames(): string
{
    return implode("\n", [
        "FR\t26000\tValence\tAuvergne-Rhône-Alpes\t84\tDrôme\t26\t\t\t44.93\t4.89\t5",
        "FR\t26000\tValence\tAuvergne-Rhône-Alpes\t84\tDrôme\t26\t\t\t44.93\t4.89\t5",   // duplicate
        "FR\t07000\tPrivas\tAuvergne-Rhône-Alpes\t84\tArdèche\t07\t\t\t44.73\t4.59\t5",
        "FR\t07000\tCoux\tAuvergne-Rhône-Alpes\t84\tArdèche\t07\t\t\t44.73\t4.62\t5",
        '',
    ]);
}

test('a GeoNames list is imported per country, without duplicates, and replaces the previous one', function () {
    $service = app(PostalCodeService::class);

    expect($service->importText('FR', geonames()))->toBe(3)
        ->and($service->importText('FR', geonames()))->toBe(3)
        ->and($service->countries())->toBe(['FR' => 3])
        ->and(DB::table('ob_postal_code')->where('code', '07000')->value('region'))->toBe('Ardèche');   // leading zero kept
});

test('suggestions by code or by city, from two characters', function () {
    $service = app(PostalCodeService::class);
    $service->importText('FR', geonames());

    expect(array_column($service->suggest('07', null), 'place'))->toBe(['Coux', 'Privas'])
        ->and(array_column($service->suggest(null, 'Val'), 'code'))->toBe(['26000'])
        ->and($service->suggest('0', null))->toBe([])
        ->and($service->suggest('%', null))->toBe([]);
});

test('the download goes to GeoNames for the requested country only', function () {
    $zipPath = tempnam(sys_get_temp_dir(), 'gn');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString('FR.txt', geonames());
    $zip->close();
    Http::fake(['download.geonames.org/export/zip/FR.zip' => Http::response((string) file_get_contents($zipPath))]);
    @unlink($zipPath);

    expect(app(PostalCodeService::class)->import('fr'))->toBe(3);
    Http::assertSent(fn ($r) => $r->url() === 'https://download.geonames.org/export/zip/FR.zip');
    expect(fn () => app(PostalCodeService::class)->import('../x'))->toThrow(RuntimeException::class);
});
