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

use App\Http\Controllers\EventController;
use App\Models\User;
use App\Services\GeneralSettingService;
use Mockery\MockInterface;

/** Invoke the private guard on a container-built controller. */
function photoGuardBlocks(int $targetPid): bool
{
    $method = new ReflectionMethod(EventController::class, 'selfRegistrationBlockedByPhoto');

    return (bool) $method->invoke(app(EventController::class), $targetPid);
}

function photoGuardUser(?string $photo): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 7, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_PHOTO' => $photo,
        'P_MDP' => bcrypt('secret'),
    ]);

    return $user;
}

function photoRequiredSetting(bool $on): void
{
    $general = Mockery::mock(GeneralSettingService::class)->makePartial();
    $general->shouldReceive('get')->andReturnUsing(
        fn (string $name) => $name === 'photo_obligatoire' ? ($on ? '1' : '0') : '0'
    );
    app()->instance(GeneralSettingService::class, $general);
}

test('blocks a self-registration without a photo when the setting is on', function () {
    photoRequiredSetting(true);
    $this->actingAs(photoGuardUser(null));

    expect(photoGuardBlocks(7))->toBeTrue();
});

test('never blocks registering someone else', function () {
    photoRequiredSetting(true);
    $this->actingAs(photoGuardUser(null));

    expect(photoGuardBlocks(42))->toBeFalse();
});

test('does not block when the member has a photo', function () {
    photoRequiredSetting(true);
    $this->actingAs(photoGuardUser('photos/7.jpg'));

    expect(photoGuardBlocks(7))->toBeFalse();
});

test('does not block when the setting is off', function () {
    photoRequiredSetting(false);
    $this->actingAs(photoGuardUser(null));

    expect(photoGuardBlocks(7))->toBeFalse();
});
