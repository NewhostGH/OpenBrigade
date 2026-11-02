<?php

// project: OpenBrigade

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Http\Controllers;

use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Opérations ▸ Main courante: the day logs of the visible sections (MC
 * activities), newest first, with their entry counts. The menu used to open
 * the activity list filtered on MC, which excludes that type.
 */
class MainCouranteController extends Controller
{
    public function index(Request $request, SectionScopeService $scope): View
    {
        $query = DB::table('evenement as e')->join('section as s', 's.S_ID', '=', 'e.S_ID')
            ->leftJoinSub(DB::table('evenement_horaire')->groupBy('E_CODE')->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as d1'), DB::raw('MAX(COALESCE(EH_DATE_FIN, EH_DATE_DEBUT)) as d2')), 'h', 'h.E_CODE', '=', 'e.E_CODE')
            ->leftJoinSub(DB::table('evenement_log')->groupBy('E_CODE')->select('E_CODE', DB::raw("SUM(CASE WHEN TEL_CODE = 'I' THEN 1 ELSE 0 END) as interventions"), DB::raw('COUNT(*) as entries')), 'l', 'l.E_CODE', '=', 'e.E_CODE')
            ->where('e.TE_CODE', 'MC')->where('e.E_CANCELED', 0);
        $scope->apply($query, 'e.S_ID', $scope->sectionFilter($request));
        $logs = $query->orderByDesc('h.d1')->orderByDesc('e.E_CODE')
            ->paginate(30, ['e.E_CODE', 'e.E_LIBELLE', 'e.E_CLOSED', 's.S_CODE', 'h.d1', 'h.d2', 'l.interventions', 'l.entries'])->withQueryString();

        return view('main-courante.index', ['logs' => $logs, 'canCreate' => $request->user()->hasPermission(15)]);
    }
}
