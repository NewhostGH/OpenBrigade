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

use App\Http\Middleware\EmbedMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/*
 * Pages in a window (?embed=1, UI plan §4): the flag reaches the views and
 * survives redirects, except to the login page or another site.
 */

function embedRun(Request $request, Response $response): Response
{
    return (new EmbedMode)->handle($request, fn () => $response);
}

it('shares the embed flag with the views', function () {
    embedRun(Request::create('http://ob.test/events?embed=1'), new Response('ok'));
    expect(View::shared('embed'))->toBeTrue();

    embedRun(Request::create('http://ob.test/events'), new Response('ok'));
    expect(View::shared('embed'))->toBeFalse();
});

it('keeps embed on same-site redirects, also after a form post', function () {
    $get = embedRun(Request::create('http://ob.test/events?embed=1'), new RedirectResponse('http://ob.test/events/5?tab=2#top'));
    expect($get->headers->get('Location'))->toBe('http://ob.test/events/5?tab=2&embed=1#top');

    $post = embedRun(Request::create('http://ob.test/events/5', 'POST', ['_embed' => '1']), new RedirectResponse('/operations/events/5'));
    expect($post->headers->get('Location'))->toEndWith('/operations/events/5?embed=1');
});

it('lets the login page and other sites leave the window', function () {
    $login = embedRun(Request::create('http://ob.test/events?embed=1'), new RedirectResponse('http://ob.test/login'));
    expect($login->headers->get('Location'))->toBe('http://ob.test/login');

    $away = embedRun(Request::create('http://ob.test/events?embed=1'), new RedirectResponse('https://example.org/'));
    expect($away->headers->get('Location'))->toBe('https://example.org/');
});

it('does not add embed twice', function () {
    expect(EmbedMode::withEmbed('/a?embed=1'))->toBe('/a?embed=1');
});

it('does not land on a window page after the login', function () {
    expect(EmbedMode::afterLogin('http://ob.test/news?embed=1'))->toBe('')
        ->and(EmbedMode::afterLogin('http://ob.test/news?page=2&embed=1'))->toBe('')
        ->and(EmbedMode::afterLogin('http://ob.test/news?page=2'))->toBe('http://ob.test/news?page=2')
        ->and(EmbedMode::afterLogin(''))->toBe('');
});
