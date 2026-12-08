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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\Section;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\SectionScopeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GeolocationController extends Controller
{
    /**
     * Géolocalisation: a tab of the activities in progress (legacy
     * gmaps_evenement.php) and a tab of the members, at their home address
     * (geocoded) or their last shared position (legacy gmaps_personnel.php).
     */
    /** Old URL (?tab=): each map is now its own page (one menu item = one page). */

    /** Opérations ▸ Carte des activités. */
    public function activities(Request $request): View
    {
        return $this->map($request, 'activities');
    }

    /** Personnel ▸ Géolocalisation (members' positions). */
    public function members(Request $request): View
    {
        return $this->map($request, 'members');
    }

    private function map(Request $request, string $tab): View
    {
        $user = $request->user();
        $scope = app(SectionScopeService::class);
        $sectionId = $scope->sectionFilter($request);
        $canActivities = $user->hasPermission(41);
        $day = fn (string $key) => is_string($request->query($key)) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query($key)) === 1 ? (string) $request->query($key) : null;
        $from = $day('from') ?? now()->toDateString();
        $to = max($from, $day('to') ?? $from);
        $type = $request->filled('type') ? (string) $request->query('type') : null;

        $markers = $tab === 'activities' ? $this->activityMarkers($from, $to, $type, $sectionId) : $this->memberMarkers($sectionId);

        return view('personnel.geolocation', [
            'tab' => $tab,
            'canActivities' => $canActivities,
            'markers' => $markers,
            'sections' => Section::query()->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']),
            'sectionId' => $sectionId,
            'from' => $from,
            'to' => $to,
            'type' => $type,
            'types' => DB::table('type_evenement as te')->leftJoin('categorie_evenement as ce', 'ce.CEV_CODE', '=', 'te.CEV_CODE')
                ->where('te.TE_CODE', '<>', 'MC')->orderBy('ce.CEV_DESCRIPTION')->orderBy('te.TE_LIBELLE')
                ->get(['te.TE_CODE', 'te.TE_LIBELLE', 'ce.CEV_CODE', 'ce.CEV_DESCRIPTION'])->groupBy('CEV_DESCRIPTION'),
            'count' => count($markers),
            'geocoding' => app(GeocodingService::class)->enabled(),
            // Locate on request: members of the sections one may ask in, reachable by SMS or e-mail.
            'locatable' => $tab === 'members' ? $this->locatable($user) : collect(),
        ]);
    }

    /** Activities that overlap $from..$to (Y-m-d) with a known position. @return list<array<string, mixed>> */
    private function activityMarkers(string $from, string $to, ?string $type, ?int $sectionId): array
    {
        $query = DB::table('evenement as e')
            ->joinSub(DB::table('evenement_horaire')->groupBy('E_CODE')
                ->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as d1'), DB::raw('MAX(COALESCE(EH_DATE_FIN, EH_DATE_DEBUT)) as d2')), 'hh', 'hh.E_CODE', '=', 'e.E_CODE')
            ->join('geolocalisation as g', fn ($j) => $j->on('g.CODE', '=', 'e.E_CODE')->where('g.TYPE', 'E')->where('g.CODE2', 0))
            ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')
            ->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')
            ->where('hh.d1', '<=', $to.' 23:59:59')->where('hh.d2', '>=', $from)
            ->when($type !== null, fn ($q) => $q->where(fn ($w) => $w->where('e.TE_CODE', $type)->orWhere('te.CEV_CODE', $type)))
            ->select('e.E_CODE', 'e.E_LIBELLE', 'e.E_LIEU', 'te.TE_LIBELLE', 'te.CEV_CODE', 's.S_CODE', 'hh.d1', 'hh.d2', 'g.LAT', 'g.LNG');
        app(SectionScopeService::class)->apply($query, 'e.S_ID', $sectionId);

        return $query->orderBy('hh.d1')->get()->map(fn ($e) => [
            'kind' => 'activity', 'category' => (string) $e->CEV_CODE,
            'lat' => (float) $e->LAT, 'lng' => (float) $e->LNG,
            'title' => (string) $e->E_LIBELLE,
            'lines' => array_values(array_filter([
                trim($e->TE_LIBELLE.' · '.$e->S_CODE, ' ·'), (string) $e->E_LIEU,
                Carbon::parse($e->d1)->format('d/m/Y').($e->d2 !== $e->d1 ? ' → '.Carbon::parse($e->d2)->format('d/m/Y') : ''),
            ])),
            'url' => route('event.show', $e->E_CODE),
        ])->values()->all();
    }

    /** @return Collection<int, \stdClass> */
    private function locatable(User $user): Collection
    {
        if (! $user->hasPermission(41)) {
            return collect();
        }
        $query = DB::table('pompier')->where('P_OLD_MEMBER', 0)->where('GP_ID', '<>', -1)->where('P_ID', '<>', $user->P_ID)
            ->where(fn ($q) => $q->where('P_PHONE', '<>', '')->orWhere('P_EMAIL', '<>', ''))
            ->orderBy('P_NOM')->orderBy('P_PRENOM');
        app(SectionScopeService::class)->apply($query, 'P_SECTION', null);

        return $query->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_SECTION'])
            ->filter(fn ($p) => $user->hasPermissionInSection(41, (int) $p->P_SECTION))->values();
    }

    /** Members at their shared position (newer) or geocoded home. @return list<array<string, mixed>> */
    private function memberMarkers(?int $sectionId): array
    {
        $query = DB::table('pompier as p')
            ->leftJoin('gps as gp', 'gp.P_ID', '=', 'p.P_ID')
            ->leftJoin('geolocalisation as g', fn ($j) => $j->on('g.CODE', '=', 'p.P_ID')->where('g.TYPE', 'P')->where('g.CODE2', 0))
            ->leftJoin('section as s', 'p.P_SECTION', '=', 's.S_ID')
            ->where('p.P_OLD_MEMBER', 0)->where('p.GP_ID', '<>', -1)
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('gp.LAT')->where('gp.LAT', '<>', 0))->orWhere(fn ($w) => $w->whereNotNull('g.LAT')->where('g.LAT', '<>', 0)))
            ->select('p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_PHONE', 'p.P_GRADE', 's.S_CODE',
                'gp.LAT as GPS_LAT', 'gp.LNG as GPS_LNG', 'gp.ADDRESS as GPS_ADDRESS', 'gp.DATE_LOC', 'g.LAT', 'g.LNG', 'g.COMMENT');
        app(SectionScopeService::class)->apply($query, 'p.P_SECTION', $sectionId);

        return $query->orderBy('p.P_NOM')->get()->map(function ($m) {
            $shared = $m->GPS_LAT !== null && (float) $m->GPS_LAT !== 0.0;

            return [
                'kind' => $shared ? 'shared' : 'home',
                'lat' => (float) ($shared ? $m->GPS_LAT : $m->LAT), 'lng' => (float) ($shared ? $m->GPS_LNG : $m->LNG),
                'title' => mb_strtoupper((string) $m->P_NOM).' '.$m->P_PRENOM,
                'lines' => array_values(array_filter([
                    trim(($m->P_GRADE ?? '').' · '.($m->S_CODE ?? ''), ' ·'), (string) $m->P_PHONE,
                    $shared ? __('personnel.geo_shared_at', ['date' => Carbon::parse($m->DATE_LOC)->format('d/m/Y H:i')]) : (string) $m->COMMENT,
                ])),
                'photo' => route('personnel.photo', $m->P_ID),
                'url' => route('personnel.show', $m->P_ID),
            ];
        })->values()->all();
    }

    /**
     * Update (or create) the GPS position for a personnel member.
     */
    public function updateGps(Request $request, Personnel $personnel)
    {
        // One's own position, or a member one may edit.
        abort_unless((int) $request->user()->P_ID === (int) $personnel->P_ID
            || $request->user()->hasPermissionInSection(2, (int) $personnel->P_SECTION), 403);
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:200'],
        ]);

        DB::table('gps')->updateOrInsert(
            ['P_ID' => $personnel->P_ID],
            [
                'LAT' => $validated['lat'],
                'LNG' => $validated['lng'],
                'ADDRESS' => $validated['address'] ?? null,
                'DATE_LOC' => now(),
            ]
        );

        return back()->with('success', __('messages.geolocation.position_gps_mise_jour'));
    }
}
