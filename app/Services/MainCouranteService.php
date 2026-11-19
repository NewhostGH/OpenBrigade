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
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Main courante = the log of the day (UI plan item 3, IA §6): one MC activity
 * per section and day, created by its first entry, holding what was done
 * (interventions, TEL_CODE I) and what was received (messages, M). An entry
 * may point to the activity it concerns (ob_log_link). MC activities stay in
 * the activity tables and are left out of the activity list.
 */
class MainCouranteService
{
    /** The MC activity of $section on $date, if one was opened. */
    public function day(int $section, CarbonImmutable $date): ?stdClass
    {
        return DB::table('evenement as e')->join('evenement_horaire as h', 'h.E_CODE', '=', 'e.E_CODE')
            ->where('e.TE_CODE', 'MC')->where('e.S_ID', $section)->where('e.E_CANCELED', 0)
            ->where('h.EH_DATE_DEBUT', $date->toDateString())
            ->where(fn ($q) => $q->whereNull('h.EH_DATE_FIN')->orWhere('h.EH_DATE_FIN', $date->toDateString()))
            // A day log covers that day only (older MC activities may span several).
            ->whereNotExists(fn ($q) => $q->from('evenement_horaire as o')->whereColumn('o.E_CODE', 'e.E_CODE')
                ->where(fn ($w) => $w->where('o.EH_DATE_DEBUT', '<>', $date->toDateString())->orWhere('o.EH_DATE_FIN', '<>', $date->toDateString())))
            ->orderBy('e.E_CODE')->select('e.*')->first();
    }

    /** The day's MC activity, created when the first entry is written. */
    public function open(int $section, CarbonImmutable $date, ?User $by): int
    {
        return DB::transaction(function () use ($section, $date, $by): int {
            $existing = $this->day($section, $date);
            if ($existing !== null) {
                return (int) $existing->E_CODE;
            }

            $code = EventDeletionService::nextCode();
            DB::table('evenement')->insert([
                'E_CODE' => $code, 'TE_CODE' => 'MC', 'S_ID' => $section,
                'E_LIBELLE' => mb_substr(__('main_courante.day_title', ['date' => $date->format('d/m/Y')]), 0, 60), 'E_LIEU' => '',
                'E_NB' => 0, 'E_PARTIES' => 1, 'E_OPEN_TO_EXT' => 0, 'E_CLOSED' => 0, 'E_CANCELED' => 0,
                'E_VISIBLE_INSIDE' => 1, 'E_ALLOW_REINFORCEMENT' => 0, 'E_MAIL1' => 0, 'E_MAIL2' => 0, 'E_MAIL3' => 0,
                'TAV_ID' => 1, 'E_FLAG1' => 0, 'E_VISIBLE_OUTSIDE' => 0, 'E_REPAS' => 0, 'E_TRANSPORT' => 0,
                'E_EXTERIEUR' => 0, 'E_COLONNE_RENFORT' => 0, 'E_ANOMALIE' => 0,
                'E_CREATED_BY' => (int) ($by->P_ID ?? 0), 'E_CREATE_DATE' => now(),
            ]);
            DB::table('evenement_horaire')->insert([
                'E_CODE' => $code, 'EH_ID' => 1, 'EH_DATE_DEBUT' => $date->toDateString(), 'EH_DATE_FIN' => $date->toDateString(),
                'EH_DEBUT' => '00:00:00', 'EH_FIN' => '23:59:00', 'EH_DUREE' => 24, 'EH_DESCRIPTION' => '',
            ]);
            Audit::activity('main_courante.opened', ['event' => $code, 'section' => $section, 'date' => $date->toDateString()]);

            return $code;
        });
    }

    /**
     * Write one entry on the day log of $section (opening it if needed).
     *
     * @param  array{TEL_CODE: string, time: string, EL_TITLE: ?string, EL_COMMENTAIRE: ?string, EL_IMPORTANT: bool, link: ?int}  $data
     */
    public function write(int $section, CarbonImmutable $date, array $data, User $by): int
    {
        return DB::transaction(function () use ($section, $date, $data, $by): int {
            $code = $this->open($section, $date, $by);
            $id = (int) DB::table('evenement_log')->insertGetId([
                'E_CODE' => $code,
                'TEL_CODE' => $data['TEL_CODE'],
                'EL_DEBUT' => $date->toDateString().' '.$data['time'].':00',
                'EL_TITLE' => $data['EL_TITLE'],
                'EL_COMMENTAIRE' => $data['EL_COMMENTAIRE'],
                'EL_IMPORTANT' => $data['EL_IMPORTANT'] ? 1 : 0,
                'EL_AUTHOR' => (int) $by->P_ID,
                'EL_DATE_ADD' => now(),
            ], 'EL_ID');
            if (! empty($data['link'])) {
                DB::table('ob_log_link')->insert(['log_id' => $id, 'event_code' => (int) $data['link']]);
            }

            return $id;
        });
    }

    /**
     * Entries of a day log, oldest first, with their author and linked activity.
     *
     * @return list<array{id: int, type: string, time: string, title: string, comment: string, important: bool, author: string, link: ?array{code: int, label: string}}>
     */
    public function entries(int $code): array
    {
        return DB::table('evenement_log as l')
            ->leftJoin('pompier as p', 'p.P_ID', '=', 'l.EL_AUTHOR')
            ->leftJoin('ob_log_link as k', 'k.log_id', '=', 'l.EL_ID')
            ->leftJoin('evenement as e', 'e.E_CODE', '=', 'k.event_code')
            ->where('l.E_CODE', $code)->orderBy('l.EL_DEBUT')->orderBy('l.EL_ID')
            ->get(['l.EL_ID', 'l.TEL_CODE', 'l.EL_DEBUT', 'l.EL_TITLE', 'l.EL_COMMENTAIRE', 'l.EL_IMPORTANT', 'p.P_NOM', 'p.P_PRENOM', 'k.event_code', 'e.E_LIBELLE'])
            ->map(fn ($l) => [
                'id' => (int) $l->EL_ID,
                'type' => (string) $l->TEL_CODE,
                'time' => substr((string) $l->EL_DEBUT, 11, 5),
                'title' => (string) ($l->EL_TITLE ?? ''),
                'comment' => (string) ($l->EL_COMMENTAIRE ?? ''),
                'important' => (int) $l->EL_IMPORTANT === 1,
                'author' => trim(($l->P_PRENOM ?? '').' '.mb_strtoupper((string) ($l->P_NOM ?? ''))),
                'link' => $l->event_code ? ['code' => (int) $l->event_code, 'label' => (string) ($l->E_LIBELLE ?? '#'.$l->event_code)] : null,
            ])->all();
    }

    /**
     * Activities of the section running on $date (not day logs), for the
     * entry form's "Activité concernée" and the side list.
     *
     * @return list<array{code: int, label: string, type: string}>
     */
    public function activities(int $section, CarbonImmutable $date): array
    {
        return DB::table('evenement as e')->join('evenement_horaire as h', 'h.E_CODE', '=', 'e.E_CODE')
            ->leftJoin('type_evenement as t', 't.TE_CODE', '=', 'e.TE_CODE')
            ->where('e.S_ID', $section)->where('e.TE_CODE', '<>', 'MC')->where('e.E_CANCELED', 0)
            ->where('h.EH_DATE_DEBUT', '<=', $date->toDateString())
            ->where(fn ($q) => $q->where('h.EH_DATE_FIN', '>=', $date->toDateString())->orWhere(fn ($q) => $q->whereNull('h.EH_DATE_FIN')->where('h.EH_DATE_DEBUT', $date->toDateString())))
            ->groupBy('e.E_CODE', 'e.E_LIBELLE', 't.TE_LIBELLE')->orderBy('e.E_LIBELLE')
            ->get(['e.E_CODE', 'e.E_LIBELLE', 't.TE_LIBELLE'])
            ->map(fn ($e) => ['code' => (int) $e->E_CODE, 'label' => (string) $e->E_LIBELLE, 'type' => (string) ($e->TE_LIBELLE ?? '')])
            ->all();
    }

    /** @return array<string, int> entries per type code (I, M…) */
    public function counts(array $entries): array
    {
        return collect($entries)->countBy('type')->all();
    }

    /**
     * A day log exists through its entries: once the last one is gone, the
     * day's MC activity goes too (nothing else hangs off it).
     */
    public function dropIfEmpty(int $code): bool
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first(['TE_CODE']);
        if ($event === null || $event->TE_CODE !== 'MC' || DB::table('evenement_log')->where('E_CODE', $code)->exists()
            || DB::table('evenement_participation')->where('E_CODE', $code)->exists()
            || DB::table('evenement_horaire')->where('E_CODE', $code)->count() !== 1) {
            return false;
        }
        app(EventDeletionService::class)->delete($code);
        Audit::activity('main_courante.dropped', ['event' => $code]);

        return true;
    }

    public function close(int $code, bool $closed): void
    {
        DB::table('evenement')->where('E_CODE', $code)->where('TE_CODE', 'MC')->update(['E_CLOSED' => $closed ? 1 : 0]);
        Audit::activity($closed ? 'main_courante.closed' : 'main_courante.reopened', ['event' => $code]);
    }
}
