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

use App\Http\Controllers\GeolocationController;
use App\Jobs\GeocodeAddress;
use App\Models\Personnel;
use App\Models\User;
use App\Services\GeneralSettingService;
use App\Services\GeocodingService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Geolocation (#60): Nominatim geocoding, activities and members maps.
 */

beforeEach(function () {
    Schema::create('configuration', fn ($t) => [$t->string('NAME'), $t->string('VALUE')->nullable()]);
    Schema::create('geolocalisation', function ($t): void {
        $t->increments('ID');
        $t->string('TYPE', 1);
        $t->integer('CODE');
        $t->integer('CODE2')->default(0);
        $t->float('LAT')->nullable();
        $t->float('LNG')->nullable();
        $t->string('COMMENT')->nullable();
    });
    Schema::create('gps', fn ($t) => [$t->integer('P_ID'), $t->dateTime('DATE_LOC')->nullable(), $t->float('LAT')->nullable(), $t->float('LNG')->nullable(), $t->string('ADDRESS')->nullable()]);
    Schema::create('section', fn ($t) => [$t->integer('S_ID'), $t->string('S_CODE')->nullable(), $t->string('S_DESCRIPTION')->nullable(), $t->string('S_ADDRESS')->nullable(), $t->string('S_ZIP_CODE')->nullable(), $t->string('S_CITY')->nullable()]);
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        foreach (['P_NOM', 'P_PRENOM', 'P_ADDRESS', 'P_ZIP_CODE', 'P_CITY', 'P_PHONE', 'P_GRADE'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('P_SECTION')->default(10);
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('GP_ID')->default(6);
    });
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->string('TE_CODE'), $t->integer('S_ID'), $t->string('E_LIBELLE'), $t->string('E_LIEU')->nullable(), $t->string('E_ADDRESS')->nullable(), $t->integer('E_CANCELED')->default(0)]);
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->date('EH_DATE_DEBUT'), $t->date('EH_DATE_FIN')->nullable()]);
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE'), $t->string('TE_LIBELLE'), $t->string('CEV_CODE')]);
    Schema::create('categorie_evenement', fn ($t) => [$t->string('CEV_CODE'), $t->string('CEV_DESCRIPTION')]);

    DB::table('section')->insert(['S_ID' => 10, 'S_CODE' => 'D26', 'S_CITY' => 'Valence']);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Ana', 'P_ADDRESS' => '1 rue Victor Hugo', 'P_ZIP_CODE' => '26000', 'P_CITY' => 'Valence'],
        ['P_ID' => 2, 'P_NOM' => 'Blanc', 'P_PRENOM' => 'Léo', 'P_ADDRESS' => null, 'P_ZIP_CODE' => null, 'P_CITY' => null],
    ]);
    DB::table('type_evenement')->insert(['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Poste de secours', 'CEV_CODE' => 'C_OPE']);
    DB::table('categorie_evenement')->insert(['CEV_CODE' => 'C_OPE', 'CEV_DESCRIPTION' => 'Opérations']);
    DB::table('evenement')->insert([
        ['E_CODE' => 5, 'TE_CODE' => 'DPS', 'S_ID' => 10, 'E_LIBELLE' => 'Trail', 'E_LIEU' => 'Col de l\'Escrinet', 'E_ADDRESS' => null, 'E_CANCELED' => 0],
        ['E_CODE' => 6, 'TE_CODE' => 'DPS', 'S_ID' => 10, 'E_LIBELLE' => 'Fête', 'E_LIEU' => 'Parc', 'E_ADDRESS' => 'Parc Jouvet, Valence', 'E_CANCELED' => 0],
    ]);
    DB::table('evenement_horaire')->insert([['E_CODE' => 5, 'EH_DATE_DEBUT' => '2026-11-21', 'EH_DATE_FIN' => '2026-11-21'], ['E_CODE' => 6, 'EH_DATE_DEBUT' => '2026-12-01', 'EH_DATE_FIN' => null]]);

    // TestCase mocks every setting to '0'; read this test's configuration table.
    app()->instance(GeneralSettingService::class, new GeneralSettingService);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('sectionFilter')->andReturn(null);
    $scope->shouldReceive('apply')->andReturnUsing(fn ($q) => $q);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['configuration', 'geolocalisation', 'gps', 'section', 'pompier', 'evenement', 'evenement_horaire', 'type_evenement', 'categorie_evenement'] as $table) {
        Schema::dropIfExists($table);
    }
});

function geoOn(): void
{
    DB::table('configuration')->insert([['NAME' => 'geocoding_enabled', 'VALUE' => '1'], ['NAME' => 'geocoding_email', 'VALUE' => 'admin@brigade.test'], ['NAME' => 'geocoding_countries', 'VALUE' => 'fr']]);
}

test('nothing is queued or sent while geocoding is off', function () {
    Bus::fake();
    Http::fake();
    app(GeocodingService::class)->queue('E', 5);

    Bus::assertNotDispatched(GeocodeAddress::class);
    Http::assertNothingSent();
});

test('addresses are geocoded once with Nominatim, only the address text is sent', function () {
    geoOn();
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '44.933', 'lon' => '4.891']])]);
    $service = app(GeocodingService::class);

    expect($service->address('E', 5))->toBe('Col de l\'Escrinet Valence')
        ->and($service->address('E', 6))->toBe('Parc Jouvet, Valence')
        ->and($service->address('P', 2))->toBeNull()
        ->and($service->locate('P', 1))->toBeTrue()
        ->and($service->position('P', 1))->toBe([44.933, 4.891])
        ->and($service->locate('P', 1))->toBeFalse();   // unchanged address: no new request

    Http::assertSentCount(1);
    Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'q=1 rue Victor Hugo 26000 Valence') && str_contains($r->url(), 'countrycodes=fr')
        && str_contains($r->header('User-Agent')[0] ?? '', 'OpenBrigade'));
});

test('the activities tab shows the placed activities of the day, the members tab homes and shared positions', function () {
    DB::table('geolocalisation')->insert([
        ['TYPE' => 'E', 'CODE' => 5, 'CODE2' => 0, 'LAT' => 44.7, 'LNG' => 4.6, 'COMMENT' => 'x'],
        ['TYPE' => 'E', 'CODE' => 6, 'CODE2' => 0, 'LAT' => 44.9, 'LNG' => 4.9, 'COMMENT' => 'y'],
        ['TYPE' => 'P', 'CODE' => 1, 'CODE2' => 0, 'LAT' => 44.93, 'LNG' => 4.89, 'COMMENT' => '1 rue Victor Hugo 26000 Valence'],
    ]);
    DB::table('gps')->insert(['P_ID' => 2, 'DATE_LOC' => '2026-11-01 10:00:00', 'LAT' => 45.0, 'LNG' => 5.0]);
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('hasPermissionInSection')->andReturn(false);
    $controller = app(GeolocationController::class);

    $request = Request::create('/operations/map', 'GET', ['from' => '2026-11-21', 'to' => '2026-11-21']);
    $request->setUserResolver(fn () => $user);
    $data = $controller->activities($request)->getData();
    expect($data['tab'])->toBe('activities')
        ->and(array_column($data['markers'], 'title'))->toBe(['Trail']);

    // A range shows every activity that overlaps it (time picker, WORKLOG G2).
    $request = Request::create('/operations/map', 'GET', ['from' => '2026-11-20', 'to' => '2026-12-05']);
    $request->setUserResolver(fn () => $user);
    expect(array_column($controller->activities($request)->getData()['markers'], 'title'))->toBe(['Trail', 'Fête']);

    $request = Request::create('/personnel/map', 'GET');
    $request->setUserResolver(fn () => $user);
    $markers = collect($controller->members($request)->getData()['markers'])->keyBy('title');
    expect($markers['ROUX Ana']['kind'])->toBe('home')
        ->and($markers['BLANC Léo']['kind'])->toBe('shared');
});

test('a position is set by the member or someone who may edit them', function () {
    $target = Personnel::find(1);
    /** @var User&MockInterface $other */
    $other = Mockery::mock(User::class)->makePartial();
    $other->forceFill(['P_ID' => 2]);
    $other->shouldReceive('hasPermissionInSection')->andReturn(false);
    $request = Request::create('/', 'POST', ['lat' => 45, 'lng' => 5]);
    $request->setUserResolver(fn () => $other);

    expect(fn () => app(GeolocationController::class)->updateGps($request, $target))->toThrow(HttpException::class);
});
