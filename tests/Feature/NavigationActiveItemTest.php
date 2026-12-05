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
use App\Services\FeatureService;
use App\Services\NavigationService;
use Illuminate\Http\Request;
use Mockery\MockInterface;

/**
 * The highlighted menu entry follows the route name: the most specific
 * `active` pattern wins, so two entries leading to related pages never light
 * up together. Real navigation config, no database.
 */
function navActiveKey(string $routeName): ?string
{
    /** @var FeatureService&MockInterface $features */
    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->andReturn(true);
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasPermission')->andReturn(true);

    return (new NavigationService($features))->activeKey($user, $routeName);
}

test('each duty page lights its own entry', function () {
    expect(navActiveKey('duty.today'))->toBe('duty.today')
        ->and(navActiveKey('duty.index'))->toBe('duty.board')
        ->and(navActiveKey('duty.roster'))->toBe('duty.board')
        ->and(navActiveKey('duty.types.index'))->toBe('admin.references')
        ->and(navActiveKey('admin.backup'))->toBe('admin.maintenance');
});

test('pages under an entry keep it lit', function () {
    expect(navActiveKey('event.show'))->toBe('activities.list')
        ->and(navActiveKey('victim.show'))->toBe('activities.list')
        ->and(navActiveKey('personnel.show'))->toBe('personnel.list')
        ->and(navActiveKey('personnel.photo-directory'))->toBe('personnel.photos')
        ->and(navActiveKey('statistics.financial-report.expenses'))->toBe('stats.dues')
        ->and(navActiveKey('statistics.financial-report.billing'))->toBe('stats.dues')
        ->and(navActiveKey('reports.index'))->toBe('stats.reporting');
});

test('the two maps never light up together', function () {
    expect(navActiveKey('geolocation.activities'))->toBe('activities.map')
        ->and(navActiveKey('geolocation.members'))->toBe('personnel.geolocation');
});

test('an unknown route lights nothing', function () {
    expect(navActiveKey('login'))->toBeNull();
});

test('a plugin item with a plain url instead of a route neither crashes nor lights wrongly', function () {
    $groups = config('navigation.top');
    $groups[1]['items'][] = ['key' => 'plugin.animal', 'label' => 'Animaux', 'url' => '/plugins/animal', 'icon' => 'paw'];
    config(['navigation.top' => $groups]);

    expect(navActiveKey('login'))->toBeNull();

    app()->instance('request', Request::create('/plugins/animal/3'));
    expect(navActiveKey('plugin.animal.show'))->toBe('plugin.animal');
});

test('a menu label is a nav key, a plugin key, or a plugin plain text shown as written', function () {
    /** @var FeatureService&MockInterface $features */
    $features = Mockery::mock(FeatureService::class);
    $label = new ReflectionMethod(NavigationService::class, 'label');
    $nav = new NavigationService($features);

    expect($label->invoke($nav, ['label' => 'items.calendar']))->toBe('Calendrier')
        ->and($label->invoke($nav, ['label' => 'Animaux']))->toBe('Animaux');
});
