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

use App\Services\GeneralSettingService;
use App\Services\MapSourceService;
use App\Services\NetworkInventoryService;
use App\Services\SecuritySettingService;
use App\Services\SmsSettingService;
use Illuminate\Support\Facades\Http;

/*
 * Sécurité ▸ Réseau lists every outbound flow (review 2026-11-19): maps, geocoding, SMS, SMTP,
 * telemetry… not only HIBP, LDAP and ClamAV.
 */

function networkInventory(string $smsDriver = 'log', bool $telemetry = false): NetworkInventoryService
{
    return new NetworkInventoryService(...networkInventoryArgs($smsDriver, $telemetry));
}

/** @return array{0: SecuritySettingService, 1: SmsSettingService, 2: GeneralSettingService, 3: MapSourceService} */
function networkInventoryArgs(string $smsDriver = 'log', bool $telemetry = false): array
{
    $security = Mockery::mock(SecuritySettingService::class);
    $security->allows('bool')->andReturn(true);
    $security->allows('string')->andReturn('clamav');
    $security->allows('int')->andReturn(3310);
    $sms = Mockery::mock(SmsSettingService::class);
    $sms->allows('driver')->andReturn($smsDriver);
    $sms->allows('smsModeOptions')->andReturn(['api_key' => 'k', 'endpoint' => 'https://rest.smsmode.com']);
    $general = Mockery::mock(GeneralSettingService::class);
    $general->allows('telemetryEnabled')->andReturn($telemetry);
    $maps = Mockery::mock(MapSourceService::class);
    $maps->allows('sources')->andReturn(collect([
        (object) ['name' => 'Plan IGN', 'url' => 'https://data.geopf.fr/tms/{z}/{x}/{y}.pbf', 'cache' => true],
        (object) ['name' => 'OSM', 'url' => 'http://tile.example.org:8080/{z}.png', 'cache' => false],
    ]));

    return [$security, $sms, $general, $maps];
}

it('lists maps, geocoding, mail, SMS and telemetry flows', function () {
    $flows = collect(networkInventory('smsmode', true)->flows())->keyBy('service');

    expect($flows->keys()->implode('|'))
        ->toContain('Have I Been Pwned')->toContain('ClamAV')->toContain('SMTP')->toContain('SMS · smsmode')
        ->toContain('Carte : Plan IGN')->toContain('Géocodage')->toContain('GeoNames')->toContain('Statistiques d\'usage');
    expect($flows['SMS · smsmode']['destinations'])->toBe(['rest.smsmode.com:443'])
        ->and($flows['Carte : Plan IGN']['from'])->toBe('Serveur')
        ->and($flows['Carte : OSM']['from'])->toBe('Navigateur des utilisateurs')
        ->and($flows['Carte : OSM']['destinations'])->toBe(['tile.example.org:8080'])
        ->and($flows['Statistiques d\'usage anonymes']['active'])->toBeTrue();
});

it('marks the SMS flow off when no provider is set', function () {
    $sms = collect(networkInventory()->flows())->firstWhere('service', 'SMS · log');

    expect($sms['active'])->toBeFalse()->and($sms['destinations'])->toBe(['Non configuré']);
});

it('turns a URL into host and port', function () {
    expect(NetworkInventoryService::host('https://a.example/x'))->toBe('a.example:443')
        ->and(NetworkInventoryService::host('http://b.example/'))->toBe('b.example:80')
        ->and(NetworkInventoryService::host('smseagle.lan'))->toBe('smseagle.lan');
});

it('offers a test for every flow that has a destination', function () {
    $flows = collect(networkInventory('smsmode', true)->flows())->keyBy('service');

    foreach (['Have I Been Pwned', 'ClamAV', 'SMS · smsmode', 'Carte : Plan IGN', 'Carte : OSM', 'Statistiques d\'usage anonymes'] as $service) {
        expect($flows[$service]['test'])->not->toBeNull($service);
    }
    expect(collect(networkInventory()->flows())->firstWhere('service', 'SMS · log')['test'])->toBeNull();
});

it('tests an HTTP flow with a GET: any answer proves the way out', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response('OK', 200), 'data.geopf.fr/*' => Http::response('', 404)]);
    $network = networkInventory();

    expect($network->test('geocoding'))->toMatchArray(['ok' => true])
        ->and($network->test('map-0'))->toMatchArray(['ok' => true])
        ->and($network->test('nope'))->toBeNull();
    Http::assertSent(fn ($request) => $request->url() === 'https://data.geopf.fr/tms/0/0/0.pbf');
});

it('only opens a connection to the SMS gateway, never a request', function () {
    Http::fake();
    $network = new class(...networkInventoryArgs('smsmode')) extends NetworkInventoryService
    {
        /** @var list<string> */
        public array $opened = [];

        /** @param-out string $error */
        protected function connect(string $host, int $port, ?string &$error = null)
        {
            $this->opened[] = $host.':'.$port;
            $error = 'refused';

            return null;
        }
    };

    expect($network->test('sms'))->toMatchArray(['ok' => false])
        ->and($network->opened)->toBe(['rest.smsmode.com:443']);
    Http::assertNothingSent();
});

it('lists the offsite backup disk and tests it with a connection only', function () {
    config(['backup.offsite_disk' => 'offsite', 'filesystems.disks.offsite' => ['driver' => 's3', 'bucket' => 'ob', 'region' => 'eu-west-3']]);
    $flow = collect(networkInventory()->flows())->firstWhere('service', 'Copie externe des sauvegardes');

    expect($flow['active'])->toBeTrue()
        ->and($flow['destinations'])->toBe(['ob.s3.eu-west-3.amazonaws.com:443'])
        ->and($flow['test']['id'])->toBe('backup-offsite');
});
