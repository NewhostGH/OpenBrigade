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

/*
 * Sécurité ▸ Réseau lists every outbound flow (review 2026-11-19): maps, geocoding, SMS, SMTP,
 * telemetry… not only HIBP, LDAP and ClamAV.
 */

function networkInventory(string $smsDriver = 'log', bool $telemetry = false): NetworkInventoryService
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

    return new NetworkInventoryService($security, $sms, $general, $maps);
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
