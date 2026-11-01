<?php

// project: OpenBrigade

namespace App\Http\Controllers;

use App\Services\SectionScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Navbar quick member search (#126, legacy livesearch.php): members of the
 * visible sections whose surname, first name or login starts with the text.
 * Former members last; externals only with permission 37 (legacy).
 */
class QuickSearchController extends Controller
{
    public function __invoke(Request $request, SectionScopeService $scope): JsonResponse
    {
        $q = str_replace(['%', '_'], '', trim($request->string('q')->toString()));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $visible = $scope->visibleSectionIds();
        $rows = DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where(fn ($w) => $w->where('p.P_NOM', 'like', $q.'%')->orWhere('p.P_PRENOM', 'like', $q.'%')->orWhere('p.P_CODE', 'like', $q.'%'))
            ->where('p.GP_ID', '<>', -1)
            ->when(! $request->user()->hasPermission(37), fn ($w) => $w->where('p.P_STATUT', '<>', 'EXT'))
            ->when($visible !== null, fn ($w) => $w->whereIn('p.P_SECTION', $visible))
            ->orderByRaw('CASE WHEN p.P_OLD_MEMBER > 0 THEN 1 ELSE 0 END')->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->limit(15)->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_OLD_MEMBER', 's.S_CODE']);

        return response()->json($rows->map(fn ($p) => [
            'name' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM,
            'section' => (string) $p->S_CODE,
            'former' => (int) $p->P_OLD_MEMBER > 0,
            'url' => route('personnel.show', $p->P_ID),
        ])->values());
    }
}
