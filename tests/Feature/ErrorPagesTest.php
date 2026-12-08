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

test('an error raised by plugin code shows a 424 page, never a 500; a core error stays a 500', function () {
    Route::get('/_t/plugin', fn () => throw new RuntimeException('View [x] failed in '.base_path('plugins/demo/resources/views/index.blade.php')))->middleware('web');
    Route::get('/_t/core', fn () => throw new RuntimeException('boom'))->middleware('web');

    $this->get('/_t/plugin')->assertStatus(424)->assertSee('Ce module a rencontré une erreur');
    $this->getJson('/_t/plugin')->assertStatus(424);
    $this->get('/_t/core')->assertStatus(500);
});
