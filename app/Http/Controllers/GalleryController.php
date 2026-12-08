<?php

namespace App\Http\Controllers;

use App\Services\ListSearch\Lists\GalleryList;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Component gallery (UI migration plan phase 4): every component and desk
 * object on one page, to check both variants at three widths. Dev only:
 * shown in debug mode or to a super-admin, otherwise 404.
 */
class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('app.debug') || (bool) ($request->user()->P_SUPERADMIN ?? false), 404);

        return view('dev.gallery', ['searchList' => app(GalleryList::class)]);
    }
}
