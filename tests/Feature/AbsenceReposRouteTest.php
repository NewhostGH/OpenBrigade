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

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

beforeEach(function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

test('the absence declaration + validation routes are registered', function () {
    expect(route('unavailability.index', ['modal' => 'add']))->toContain('/planning/absences?modal=add');
    expect(route('unavailability.store'))->toContain('/planning/absences');
    expect(route('unavailability.decide', 1))->toContain('/planning/absences/1/decide');
    expect(route('unavailability.cancel', 1))->toContain('/planning/absences/1/cancel');
});

test('the repos routes are registered', function () {
    expect(route('repos.index'))->toContain('/planning/rest');
    expect(route('repos.save'))->toContain('/planning/rest');
});

test('unauthenticated users are redirected from the new planning screens to login', function () {
    $this->get('/planning/absences?modal=add')->assertRedirect('/login');
    $this->post('/planning/absences')->assertRedirect('/login');
    $this->post('/planning/absences/1/decide')->assertRedirect('/login');
    $this->get('/planning/rest')->assertRedirect('/login');
    $this->post('/planning/rest')->assertRedirect('/login');
});
