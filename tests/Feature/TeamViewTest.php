<?php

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
        ->and(TeamView::team(teamRequest(['vue' => 'equipe']), true))->toBeTrue()
        ->and(TeamView::team(teamRequest(['week' => 1]), true))->toBeTrue() // kept while paging weeks
        ->and(TeamView::team(teamRequest(['vue' => 'moi']), true))->toBeFalse()
        ->and(TeamView::team(teamRequest(), true))->toBeFalse();
});

test('without the right, the team is never shown', function () {
    expect(TeamView::team(teamRequest(['vue' => 'equipe']), false))->toBeFalse();
});
