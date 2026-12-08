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

namespace App\Services;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;

/**
 * SITAC tactical board of an activity (#55, legacy sitac.php /
 * sitac_save.php / sitac_options.php), on Leaflet + OpenStreetMap instead of
 * Google Maps.
 *
 * Everything lives in eBrigade's `geolocalisation` table, keyed by TYPE and
 * CODE (the activity):
 *  - E: the activity's own position (geocoding), whose ZOOMLEVEL is the
 *    board's zoom; the board never moves it (legacy kept the centre in the
 *    session, the page keeps it in the browser);
 *  - F: flags with a text (COMMENT), numbered CODE2;
 *  - 1 to 4: points of four coloured traces, numbered CODE2 across the four;
 *  - Q: team positions (CODE2 = EE_ID), with the team status in evenement_equipe.IS_ID;
 *  - I: intervention positions (CODE2 = EL_ID of the main courante);
 *  - C: victim reception centres (CODE2 = CAV_ID), when that module exists.
 *
 * Seen with permission 76 or by the activity managers; edited by managers
 * (15 in the organising section) and chiefs. Types flagged TE_MAP.
 */
class SitacService
{
    public const TRACES = [1 => 'red', 2 => 'blue', 3 => 'green', 4 => 'yellow'];

    public function event(int $code): ?stdClass
    {
        return DB::table('evenement as e')->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->where('e.E_CODE', $code)->first(['e.*', 'te.TE_MAP', 'te.TE_LIBELLE']);
    }

    public function applies(stdClass $event): bool
    {
        return (int) ($event->TE_MAP ?? 0) === 1;
    }

    public function canEdit(User $user, stdClass $event): bool
    {
        $pid = (int) $user->P_ID;

        return $user->hasPermissionInSection(15, (int) $event->S_ID)
            || (int) ($event->E_CHEF ?? 0) === $pid
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $pid])->exists();
    }

    public function canView(User $user, stdClass $event): bool
    {
        return $user->hasPermission(76) || $this->canEdit($user, $event);
    }

    /** Everything the board shows. @return array<string, mixed> */
    public function board(stdClass $event): array
    {
        $code = (int) $event->E_CODE;
        $codes = DB::table('evenement')->where('E_PARENT', $code)->where('E_CANCELED', 0)->pluck('E_CODE')->push($code)->all();
        $geo = DB::table('geolocalisation')->where('CODE', $code)->get()->groupBy('TYPE');
        $view = $geo->get('E')?->firstWhere('CODE2', 0);
        $at = fn (string $type, int $id) => ($p = $geo->get($type)?->firstWhere('CODE2', $id)) ? [(float) $p->LAT, (float) $p->LNG] : null;

        $teams = DB::table('evenement_equipe as ee')->leftJoin('intervention_status as s', 's.IS_ID', '=', 'ee.IS_ID')
            ->whereIn('ee.E_CODE', $codes)->orderBy('ee.EE_ORDER')->orderBy('ee.EE_NAME')
            ->get(['ee.E_CODE', 'ee.EE_ID', 'ee.EE_NAME', 'ee.EE_ADDRESS', 'ee.IS_ID', 's.IS_DESCRIPTION', 's.IS_COLOR']);
        $interventions = DB::table('evenement_log')->whereIn('E_CODE', $codes)->where('TEL_CODE', 'I')->orderByDesc('EL_DEBUT')
            ->get(['EL_ID', 'E_CODE', 'EL_TITLE', 'EL_ADDRESS', 'EL_DEBUT', 'EL_FIN']);
        $cavs = Schema::hasTable('centre_accueil_victime')
            ? DB::table('centre_accueil_victime')->where('E_CODE', $code)->get(['CAV_ID', 'CAV_NAME', 'CAV_ADDRESS', 'CAV_OUVERT'])
            : collect();

        return [
            'view' => $view && (float) $view->LAT !== 0.0
                ? ['center' => [(float) $view->LAT, (float) $view->LNG], 'zoom' => (int) ($view->ZOOMLEVEL ?: 15)]
                : ['center' => null, 'zoom' => 15],
            'flags' => ($geo->get('F') ?? collect())->sortBy('CODE2')->map(fn ($f) => ['id' => (int) $f->CODE2, 'at' => [(float) $f->LAT, (float) $f->LNG], 'text' => (string) $f->COMMENT])->values()->all(),
            'traces' => collect(self::TRACES)->map(fn ($color, $type) => [
                'type' => $type, 'color' => $color,
                'points' => ($geo->get((string) $type) ?? collect())->sortBy('CODE2')->map(fn ($p) => ['id' => (int) $p->CODE2, 'at' => [(float) $p->LAT, (float) $p->LNG]])->values()->all(),
            ])->values()->all(),
            'teams' => $teams->map(fn ($t) => ['id' => (int) $t->EE_ID, 'name' => (string) $t->EE_NAME, 'address' => $t->EE_ADDRESS,
                'status' => (int) $t->IS_ID, 'status_label' => $t->IS_DESCRIPTION, 'color' => $t->IS_COLOR ?: 'gray', 'at' => $at('Q', (int) $t->EE_ID),
                'reinforcement' => (int) $t->E_CODE !== $code])->values()->all(),
            'interventions' => $interventions->map(fn ($i) => ['id' => (int) $i->EL_ID, 'title' => (string) ($i->EL_TITLE ?: '#'.$i->EL_ID),
                'address' => $i->EL_ADDRESS, 'start' => $i->EL_DEBUT, 'closed' => $i->EL_FIN !== null, 'at' => $at('I', (int) $i->EL_ID)])->values()->all(),
            'cavs' => $cavs->map(fn ($c) => ['id' => (int) $c->CAV_ID, 'name' => (string) $c->CAV_NAME, 'open' => (int) $c->CAV_OUVERT === 1, 'at' => $at('C', (int) $c->CAV_ID)])->values()->all(),
            'statuses' => DB::table('intervention_status')->orderBy('IS_ID')->get(['IS_ID', 'IS_DESCRIPTION', 'IS_COLOR'])->all(),
        ];
    }

    /** Remember the zoom on the activity's position row, when it is geocoded. */
    public function saveZoom(int $code, int $zoom): void
    {
        DB::table('geolocalisation')->where(['TYPE' => 'E', 'CODE' => $code, 'CODE2' => 0])->update(['ZOOMLEVEL' => max(1, min(19, $zoom))]);
    }

    /** Add a flag (F) or a trace point (1-4); returns its number. */
    public function add(int $code, string $type, float $lat, float $lng, ?string $text = null): int
    {
        $family = $type === 'F' ? ['F'] : ['1', '2', '3', '4'];

        return DB::transaction(function () use ($code, $type, $family, $lat, $lng, $text): int {
            $next = (int) DB::table('geolocalisation')->where('CODE', $code)->whereIn('TYPE', $family)->lockForUpdate()->max('CODE2') + 1;
            DB::table('geolocalisation')->insert(['TYPE' => $type, 'CODE' => $code, 'CODE2' => $next, 'LAT' => $lat, 'LNG' => $lng,
                'COMMENT' => $text !== null ? mb_substr(str_replace('"', '', trim($text)), 0, 300) : null]);

            return $next;
        });
    }

    /** Move (or place) a flag, trace point, team (Q), intervention (I) or centre (C). */
    public function move(int $code, string $type, int $id, float $lat, float $lng, ?string $address = null): void
    {
        $key = ['TYPE' => $type, 'CODE' => $code, 'CODE2' => $id];
        if (in_array($type, ['Q', 'I', 'C'], true)) {
            $this->assertOwned($code, $type, $id);
            DB::table('geolocalisation')->updateOrInsert($key, ['LAT' => $lat, 'LNG' => $lng]);
            if ($address !== null && $address !== '') {
                $address = mb_substr($address, 0, 150);
                match ($type) {
                    'Q' => DB::table('evenement_equipe')->where('EE_ID', $id)->update(['EE_ADDRESS' => $address]),
                    'I' => DB::table('evenement_log')->where('EL_ID', $id)->update(['EL_ADDRESS' => $address]),
                    default => DB::table('centre_accueil_victime')->where('CAV_ID', $id)->update(['CAV_ADDRESS' => $address]),
                };
            }

            return;
        }
        DB::table('geolocalisation')->where($key)->update(['LAT' => $lat, 'LNG' => $lng]);
    }

    public function rename(int $code, int $flag, string $text): void
    {
        DB::table('geolocalisation')->where(['TYPE' => 'F', 'CODE' => $code, 'CODE2' => $flag])
            ->update(['COMMENT' => mb_substr(str_replace('"', '', trim($text)), 0, 300)]);
    }

    public function remove(int $code, string $type, int $id): void
    {
        DB::table('geolocalisation')->where(['TYPE' => $type, 'CODE' => $code, 'CODE2' => $id])->delete();
    }

    public function setTeamStatus(int $code, int $team, int $status): void
    {
        $this->assertOwned($code, 'Q', $team);
        abort_unless(DB::table('intervention_status')->where('IS_ID', $status)->exists(), 422);
        DB::table('evenement_equipe')->where('EE_ID', $team)->update(['IS_ID' => $status]);
        Audit::activity('sitac.team_status', ['event' => $code, 'team' => $team, 'status' => $status]);
    }

    /** Teams and interventions of the activity or its reinforcements, centres of the activity. */
    private function assertOwned(int $code, string $type, int $id): void
    {
        $codes = DB::table('evenement')->where('E_PARENT', $code)->pluck('E_CODE')->push($code)->all();
        $ok = match ($type) {
            'Q' => DB::table('evenement_equipe')->whereIn('E_CODE', $codes)->where('EE_ID', $id)->exists(),
            'I' => DB::table('evenement_log')->whereIn('E_CODE', $codes)->where('EL_ID', $id)->exists(),
            default => Schema::hasTable('centre_accueil_victime') && DB::table('centre_accueil_victime')->where(['E_CODE' => $code, 'CAV_ID' => $id])->exists(),
        };
        abort_unless($ok, 404);
    }
}
