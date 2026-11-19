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

use App\Http\Middleware\CloseModalAfterSave;
use App\Http\Middleware\DefaultTab;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
 * URL behaviour: default tabs, unknown tabs, modals closing after a save.
 */
test('a bare tabbed page opens its default tab, an unknown tab is a 404', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->P_ID = 1;
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('getAuthIdentifier')->andReturn(1);

    $request = Request::create('/statistics/annual-report');
    $request->setUserResolver(fn () => $user);
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
    $next = fn () => response('page');

    expect((new DefaultTab)->handle($request, $next)->headers->get('Location'))->toEndWith('/statistics/annual-report?tab=overview');

    $unknown = Request::create('/statistics/annual-report?tab=generalites');
    $unknown->setUserResolver(fn () => $user);
    $unknown->setRouteResolver(fn () => app('router')->getRoutes()->match($unknown));
    expect(fn () => (new DefaultTab)->handle($unknown, $next))->toThrow(NotFoundHttpException::class);
});

test('a saved dialog form closes its dialog; a refused one reopens it with its errors', function () {
    $from = 'http://ob.test/operations/events/1?tab=options&modal=add-option&item=4';
    app('session.store')->setPreviousUrl($from);
    $saved = Request::create('/operations/events/1/options', 'POST');
    $saved->setLaravelSession(app('session.store'));
    $back = fn () => redirect()->to($from);

    expect((new CloseModalAfterSave)->handle($saved, $back)->headers->get('Location'))
        ->toBe('http://ob.test/operations/events/1?tab=options');

    $refused = Request::create('/operations/events/1/options', 'POST');
    $refused->setLaravelSession(app('session.store'));
    $refused->session()->put('errors', new ViewErrorBag);

    expect((new CloseModalAfterSave)->handle($refused, $back)->headers->get('Location'))
        ->toBe($from);

    // A redirect naming a dialog on purpose (not back()) keeps it.
    $chosen = fn () => redirect()->to('http://ob.test/admin/notifications?tab=templates&modal=edit&item=3');
    expect((new CloseModalAfterSave)->handle($saved, $chosen)->headers->get('Location'))
        ->toEndWith('modal=edit&item=3');
});

test('the « saved » message survives the redirect to the default tab', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->P_ID = 1;
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('getAuthIdentifier')->andReturn(1);

    $session = app('session.store');
    $session->flash('success', 'Fiche personnel mise à jour.');
    $session->ageFlashData(); // the request that set it is over: this hop is the one that would drop it
    $request = Request::create('/statistics/annual-report');
    $request->setLaravelSession($session);
    $request->setUserResolver(fn () => $user);
    $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

    (new DefaultTab)->handle($request, fn () => response('page'));

    expect($session->get('_flash.new'))->toContain('success');
});
