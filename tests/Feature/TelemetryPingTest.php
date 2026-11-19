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

use App\Models\User;
use App\Services\GeneralSettingService;
use App\Services\TelemetryService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

function telemetrySetting(bool $on): void
{
    $general = Mockery::mock(GeneralSettingService::class)->makePartial();
    $general->shouldReceive('get')->andReturnUsing(
        fn (string $name) => $name === 'ameliorations' ? ($on ? '1' : '0') : '0'
    );
    app()->instance(GeneralSettingService::class, $general);
}

test('sends nothing when the opt-in is off', function () {
    Http::fake();
    telemetrySetting(false);

    $this->artisan('ob:telemetry:ping')->assertExitCode(0);

    Http::assertNothingSent();
});

test('sends a strictly anonymous payload when opted in', function () {
    Http::fake(['telemetry.openbrigade.fr/*' => Http::response(['ok' => true])]);
    telemetrySetting(true);

    $this->artisan('ob:telemetry:ping')->assertExitCode(0);

    Http::assertSent(function ($request) {
        $data = $request->data();

        // Exactly the documented keys: nothing else may ever leave.
        expect(array_keys($data))->toBe([
            'instance', 'app_version', 'php_version', 'laravel_version', 'org_type', 'members_rounded',
        ])
            ->and($data['instance'])->toHaveLength(16)
            ->and($data['instance'])->not->toBe((string) config('app.key'))
            ->and($data['members_rounded'] % 10)->toBe(0);

        return str_starts_with($request->url(), 'https://telemetry.openbrigade.fr');
    });
});

test('an unreachable endpoint never surfaces as an error', function () {
    Http::fake(fn () => throw new ConnectionException('unreachable'));
    telemetrySetting(true);

    $this->artisan('ob:telemetry:ping')->assertExitCode(0);
});

test('the member count covers active internal members, rounded to ten', function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
    });
    foreach (range(1, 17) as $i) {
        DB::table('pompier')->insert(['P_ID' => $i, 'P_OLD_MEMBER' => $i > 15 ? 1 : 0, 'P_STATUT' => $i === 1 ? 'EXT' : 'BEN']);
    }
    telemetrySetting(true);

    // 14 active internal members (2 former, 1 external) → 10.
    expect(app(TelemetryService::class)->payload()['members_rounded'])->toBe(10);

    Schema::dropIfExists('pompier');
});

test('a send records when it happened and whether it was accepted', function () {
    Http::fake(['telemetry.openbrigade.fr*' => Http::sequence()->push(null, 500)->push(['ok' => true])]);
    telemetrySetting(true);
    $telemetry = app(TelemetryService::class);

    expect($telemetry->send())->toBeFalse()
        ->and($telemetry->last()['ok'])->toBeFalse();

    expect($telemetry->send())->toBeTrue()
        ->and($telemetry->last()['ok'])->toBeTrue();
});

test('the maintenance button sends only when opted in', function () {
    Http::fake(['telemetry.openbrigade.fr*' => Http::response(['ok' => true])]);
    /** @var User&MockInterface $admin */
    $admin = Mockery::mock(User::class)->makePartial();
    $admin->forceFill(['P_ID' => 1, 'P_SECTION' => 0, 'P_ACTIF' => 1]);
    $admin->shouldReceive('hasPermission')->andReturn(true);

    telemetrySetting(false);
    $this->actingAs($admin)->post(route('admin.maintenance.telemetry'))->assertSessionHas('error');
    Http::assertNothingSent();

    telemetrySetting(true);
    $response = $this->post(route('admin.maintenance.telemetry'));
    expect(session('error'))->toBeNull();
    $response->assertSessionHas('success');
    Http::assertSentCount(1);
});
