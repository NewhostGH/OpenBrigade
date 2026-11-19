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

use App\Services\SmsSettingService;

/** Fake with fixed stored values (bypasses the DB read). */
function smsSettings(array $values): SmsSettingService
{
    return new class($values) extends SmsSettingService
    {
        public function __construct(private array $values) {}

        public function get(string $name): string
        {
            return trim($this->values[$name] ?? '');
        }
    };
}

test('falls back to the env driver when no provider is stored', function () {
    config(['sms.driver' => 'log']);

    // DB-less: the real service reads nothing and must defer to config.
    expect((new SmsSettingService)->driver())->toBe('log')
        ->and(smsSettings([])->driver())->toBe('log');
});

test('maps stored providers onto the driver set', function () {
    expect(smsSettings(['sms_provider' => 'log'])->driver())->toBe('log')
        ->and(smsSettings(['sms_provider' => 'none'])->driver())->toBe('null')
        ->and(smsSettings(['sms_provider' => 'SMSGateway.me'])->driver())->toBe('smsgatewayme')
        ->and(smsSettings(['sms_provider' => 'smsgatewayme'])->driver())->toBe('smsgatewayme')
        ->and(smsSettings(['sms_provider' => 'smsmode'])->driver())->toBe('smsmode')
        ->and(smsSettings(['sms_provider' => 'Clickatell'])->driver())->toBe('clickatell')
        ->and(smsSettings(['sms_provider' => 'SMSEagle'])->driver())->toBe('smseagle')
        ->and(smsSettings(['sms_provider' => 'http'])->driver())->toBe('http');
});

test('an unknown provider disables SMS instead of erroring', function () {
    expect(smsSettings(['sms_provider' => 'carrier-pigeon'])->driver())->toBe('null');
});

test('resolves each gateway credential from settings with env fallback', function () {
    config([
        'sms.drivers.smsmode' => ['api_key' => 'env-mode', 'endpoint' => 'https://rest.smsmode.com'],
        'sms.drivers.clickatell' => ['api_key' => 'env-ck', 'endpoint' => 'https://platform.clickatell.com'],
        'sms.drivers.smseagle' => ['host' => 'env-host', 'token' => 'env-eagle'],
        'sms.drivers.http' => ['url' => 'https://gw/send?to={to}', 'method' => 'GET', 'token' => 'env-http'],
    ]);

    $stored = smsSettings(['sms_password' => 'db-secret', 'sms_api_id' => 'db-host']);
    expect($stored->smsModeOptions())->toMatchArray(['api_key' => 'db-secret'])
        ->and($stored->clickatellOptions())->toMatchArray(['api_key' => 'db-secret'])
        ->and($stored->smsEagleOptions())->toMatchArray(['host' => 'db-host', 'token' => 'db-secret'])
        // http URL comes from the sms_api_id row (settings-first).
        ->and($stored->httpOptions())->toMatchArray(['url' => 'db-host', 'method' => 'GET', 'token' => 'db-secret']);

    $empty = smsSettings([]);
    expect($empty->smsModeOptions())->toMatchArray(['api_key' => 'env-mode'])
        ->and($empty->clickatellOptions())->toMatchArray(['api_key' => 'env-ck'])
        ->and($empty->smsEagleOptions())->toMatchArray(['host' => 'env-host', 'token' => 'env-eagle'])
        ->and($empty->httpOptions())->toMatchArray(['url' => 'https://gw/send?to={to}', 'token' => 'env-http']);
});

test('smsgatewayme credentials come from settings with env fallback', function () {
    config(['sms.drivers.smsgatewayme' => ['token' => 'env-token', 'device_id' => 'env-device', 'endpoint' => 'https://smsgateway.me/api/v4']]);

    $stored = smsSettings(['sms_password' => 'db-token', 'sms_api_id' => 'db-device']);
    expect($stored->smsGatewayMeOptions())->toMatchArray(['token' => 'db-token', 'device_id' => 'db-device']);

    $empty = smsSettings([]);
    expect($empty->smsGatewayMeOptions())->toMatchArray(['token' => 'env-token', 'device_id' => 'env-device']);
});
