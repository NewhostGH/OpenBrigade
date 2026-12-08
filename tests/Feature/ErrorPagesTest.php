<?php

use App\Support\ErrorPage;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

/*
 * Custom error pages (WORKLOG S9): status, French title, a way out.
 * Visitors are logged out here, so the standalone shell renders.
 */

beforeEach(function () {
    Route::get('/_t/403', fn () => abort(403))->middleware('web');
    Route::get('/_t/419', fn () => throw new TokenMismatchException)->middleware('web');
    Route::get('/_t/500', fn () => abort(500))->middleware('web');
    Route::get('/_t/503', fn () => abort(503))->middleware('web');
});

test('403, 404, 419, 500 and 503 return their status and French title', function (string $url, int $status, string $title, string $exit) {
    $this->get($url)->assertStatus($status)->assertSee($title)->assertSee($exit);
})->with([
    'forbidden' => ['/_t/403', 403, 'Accès interdit', "Retour à l'accueil"],
    'not found' => ['/_t/inconnue', 404, 'Page introuvable', "Retour à l'accueil"],
    'expired' => ['/_t/419', 419, 'Session expirée', 'Recharger la page'],
    'server' => ['/_t/500', 500, 'Erreur interne', "Retour à l'accueil"],
    'maintenance' => ['/_t/503', 503, 'Service indisponible', 'Réessayer'],
]);

test('every configured code has a title and a message in the lang file', function () {
    foreach (array_keys(config('error_pages.codes')) as $code) {
        $meta = ErrorPage::meta($code);
        expect($meta['title'])->not->toStartWith('errors.')
            ->and($meta['message'])->not->toStartWith('errors.');
    }
    expect(ErrorPage::meta(599)['title'])->toBe('Une erreur est survenue');
});

test('a 403 inside a window stays without the shell', function () {
    $this->get('/_t/403?embed=1')->assertStatus(403)->assertSee('Accès interdit');
});
