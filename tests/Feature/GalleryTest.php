<?php

use App\Http\Controllers\GalleryController;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/* Component gallery (UI plan phase 4): dev only, debug mode or super-admin. */

function galleryRequest(bool $superadmin): Request
{
    $user = (new User)->forceFill(['P_ID' => 1, 'P_SUPERADMIN' => $superadmin ? 1 : 0]);
    $request = Request::create('/dev/gallery');
    $request->setUserResolver(fn () => $user);

    return $request;
}

it('is hidden from members outside debug mode', function () {
    config(['app.debug' => false]);

    (new GalleryController)->index(galleryRequest(false));
})->throws(NotFoundHttpException::class);

it('opens for a super-admin, or for anyone in debug mode', function () {
    config(['app.debug' => false]);
    expect((new GalleryController)->index(galleryRequest(true))->name())->toBe('dev.gallery');

    config(['app.debug' => true]);
    expect((new GalleryController)->index(galleryRequest(false))->name())->toBe('dev.gallery');
});
