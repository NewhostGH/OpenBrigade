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

use App\Support\TeamView;
use Illuminate\Http\Request;

/*
 * « Moi / Mon équipe » on the Mon planning pages: own time by default, the team
 * on request, remembered for the session; never for a member without the right.
 */

function teamRequest(array $query = []): Request
{
    $request = Request::create('/planning/calendar', 'GET', $query);
    $request->setLaravelSession(app('session.store'));

    return $request;
}

test('a manager sees their own time until they choose the team, and the choice is kept', function () {
    expect(TeamView::team(teamRequest(), true))->toBeFalse()
        ->and(TeamView::team(teamRequest(['view' => 'team']), true))->toBeTrue()
        ->and(TeamView::team(teamRequest(['week' => 1]), true))->toBeTrue() // kept while paging weeks
        ->and(TeamView::team(teamRequest(['view' => 'me']), true))->toBeFalse()
        ->and(TeamView::team(teamRequest(), true))->toBeFalse();
});

test('without the right, the team is never shown', function () {
    expect(TeamView::team(teamRequest(['view' => 'team']), false))->toBeFalse();
});
