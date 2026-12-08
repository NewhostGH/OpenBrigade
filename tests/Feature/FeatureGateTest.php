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

use App\Http\Middleware\DetectFeatureLeaks;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

function featuresOff(array $off): void
{
    $service = Mockery::mock(FeatureService::class)->makePartial();
    $service->shouldReceive('isEnabled')->andReturnUsing(fn (string $key) => ! in_array($key, $off, true));
    app()->instance(FeatureService::class, $service);
}

it('maps a route to the feature that owns it', function () {
    $features = app(FeatureService::class);

    expect($features->ofRoute('repos.index'))->toBe(['repos'])
        ->and($features->ofRoute('victim.edit'))->toBe(['victime'])
        ->and($features->ofRoute('event.reinforcement.attach'))->toBe(['renfort', 'activités'])
        ->and($features->ofRoute('dashboard'))->toBe([]);
});

it('answers 404 on a route of a switched-off feature', function () {
    featuresOff(['chat']);
    Route::middleware('web')->get('/_test/chat', fn () => 'ok')->name('chat.test-probe');

    $this->get('/_test/chat')->assertNotFound();
});

it('lists the links of a checked page to a switched-off feature', function () {
    featuresOff(['repos']);
    $html = '<a href="'.route('repos.index').'">Repos</a>';
    $middleware = app(DetectFeatureLeaks::class);
    $request = Request::create('/dashboard', server: ['HTTP_X_OB_FEATURE_CHECK' => '1']);

    $response = $middleware->handle($request, fn () => new Response($html, 200, ['Content-Type' => 'text/html']));

    expect($response->headers->get(DetectFeatureLeaks::LEAKS))->toContain('(repos)');
});

it('lets a page through when its links are all on', function () {
    featuresOff([]);
    $middleware = app(DetectFeatureLeaks::class);
    $request = Request::create('/dashboard', server: ['HTTP_X_OB_FEATURE_CHECK' => '1']);
    $response = $middleware->handle($request, fn () => new Response('<a href="/dashboard">x</a>', 200, ['Content-Type' => 'text/html']));

    expect($response->headers->has(DetectFeatureLeaks::LEAKS))->toBeFalse();
});

it('finds the field markers of a switched-off feature', function () {
    featuresOff(['whatsapp']);
    $middleware = app(DetectFeatureLeaks::class);
    $request = Request::create('/dashboard', server: ['HTTP_X_OB_FEATURE_CHECK' => '1']);

    $response = $middleware->handle($request, fn () => new Response('<input name="E_WHATSAPP">', 200, ['Content-Type' => 'text/html']));

    expect($response->headers->get(DetectFeatureLeaks::LEAKS))->toContain('(whatsapp)');
});

it('leaves requests without the check header alone', function () {
    featuresOff(['repos']);
    $response = app(DetectFeatureLeaks::class)->handle(Request::create('/dashboard'), fn () => new Response('<a href="'.route('repos.index').'">x</a>', 200, ['Content-Type' => 'text/html']));

    expect($response->headers->has(DetectFeatureLeaks::LEAKS))->toBeFalse();
});
