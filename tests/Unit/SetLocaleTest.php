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

use App\Http\Middleware\SetLocale;
use App\Services\PreferenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

function obLocaleFor(?string $acceptLanguage, ?string $chosen = null): string
{
    $prefs = Mockery::mock(PreferenceService::class);
    $prefs->shouldReceive('locale')->andReturn($chosen);

    $request = Request::create('/');
    // Request::create() announces "en-us" unless told otherwise.
    $request->headers->remove('Accept-Language');
    if ($acceptLanguage !== null) {
        $request->headers->set('Accept-Language', $acceptLanguage);
    }
    if ($chosen !== null) {
        $request->setUserResolver(fn () => new class
        {
            public function getAuthIdentifier(): int
            {
                return 7;
            }
        });
    }

    App::setLocale('fr');
    (new SetLocale($prefs))->handle($request, fn () => new Response);

    return App::getLocale();
}

test('the interface follows the browser language among the supported ones, French otherwise', function () {
    expect(obLocaleFor('en-GB,en;q=0.9'))->toBe('en')
        ->and(obLocaleFor('en-US'))->toBe('en')
        ->and(obLocaleFor('fr-FR,fr;q=0.9,en;q=0.8'))->toBe('fr')
        ->and(obLocaleFor('de-DE,es;q=0.8'))->toBe('fr')
        ->and(obLocaleFor('de-DE,en;q=0.5'))->toBe('en')
        ->and(obLocaleFor(null))->toBe('fr');
});

test('the language chosen in Mes préférences wins over the browser', function () {
    expect(obLocaleFor('fr-FR', 'en'))->toBe('en')
        ->and(obLocaleFor('en-US', 'fr'))->toBe('fr');
});
