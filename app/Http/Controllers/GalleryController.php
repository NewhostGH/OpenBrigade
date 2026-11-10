<?php

namespace App\Http\Controllers;

use App\Services\AttestationService;
use App\Services\ListSearch\Lists\GalleryList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Component gallery (UI migration plan phase 4): every component and desk
 * object on one page, to check both variants at three widths. Dev only:
 * shown in debug mode or to a super-admin, otherwise 404.
 */
class GalleryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        abort_unless(config('app.debug') || (bool) ($request->user()->P_SUPERADMIN ?? false), 404);

        // A sample page description for ob-pdf-attestation.js: info lines, a table long enough to
        // run onto a second sheet, signatory.
        if ($request->boolean('document')) {
            $rows = array_map(fn (int $i) => ['MEMBRE '.$i.' Prénom', '0'.(($i % 9) + 1).'/05/1990', '', ''], range(1, 34));

            return response()->json(app(AttestationService::class)->document(null, [[
                'title' => __('gallery.document_title'),
                'subtitle' => __('gallery.document_subtitle'),
                'info' => [[__('event_documents.info_dates'), '14/11/2026 08:00 - 17:00'], [__('event_documents.info_place'), __('gallery.map_section')]],
                'table' => ['headers' => [__('event_documents.col_name'), __('event_documents.col_born'), '14/11', '15/11'], 'widths' => [5, 2.2, 3.5, 3.5], 'rows' => $rows, 'rowHeight' => 24],
                'placeDate' => __('attestation.done_at', ['city' => 'Valence', 'date' => now()->format('d/m/Y')]),
                'signatory' => ['Sophie LAMBERT', __('gallery.map_section')],
                'reference' => __('event_documents.reference', ['code' => 0, 'date' => now()->format('d/m/Y')]),
            ]], 'galerie-document.pdf'));
        }

        return view('dev.gallery', ['searchList' => app(GalleryList::class)]);
    }
}
