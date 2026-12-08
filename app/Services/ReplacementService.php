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
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Replacements (#120, legacy remplacement_edit.php and fonctions_gardes.php
 * replace_personnel / replace_notify).
 *
 * A participant (or an activity manager for them) asks to be replaced on an
 * activity, for all of it (EH_ID 0) or one part; a substitute may be proposed
 * and accepts or refuses; a manager (permission 15 in the activity's section)
 * approves or rejects. Approval swaps them on the activity: the replaced
 * person is marked absent and excused, the substitute takes their places and
 * crew seats. Each step is notified.
 */
class ReplacementService
{
    public const WHOLE = 0;

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly EventNotificationService $eventNotifications,
        private readonly NotificationEngine $engine,
    ) {}

    public function replacement(int $id): ?stdClass
    {
        return DB::table('remplacement')->where('R_ID', $id)->first();
    }

    public function event(int $code): ?stdClass
    {
        return DB::table('evenement')->where('E_CODE', $code)->first();
    }

    public function isManager(User $user, stdClass $event): bool
    {
        return $user->hasPermissionInSection(15, (int) $event->S_ID);
    }

    /** pending | accepted | approved | rejected */
    public function status(stdClass $r): string
    {
        return match (true) {
            (int) $r->REJECTED === 1 => 'rejected',
            (int) $r->APPROVED === 1 => 'approved',
            (int) $r->ACCEPTED === 1 => 'accepted',
            default => 'pending',
        };
    }

    /** @return list<string> */
    public function actions(User $user, stdClass $r, stdClass $event): array
    {
        $me = (int) $user->P_ID;
        $manager = $this->isManager($user, $event);
        $open = ! (int) $r->APPROVED && ! (int) $r->REJECTED;
        $isSubstitute = (int) $r->SUBSTITUTE > 0 && (int) $r->SUBSTITUTE === $me;

        return array_values(array_filter([
            $open && ($manager || (int) $r->REPLACED === $me) ? 'update' : null,
            $open && $isSubstitute && ! (int) $r->ACCEPTED ? 'accept' : null,
            $open && $isSubstitute ? 'refuse' : null,
            $open && $manager && (int) $r->SUBSTITUTE > 0 ? 'approve' : null,
            $open && $manager ? 'reject' : null,
            $manager && $user->hasPermissionInSection(19, (int) $event->S_ID) ? 'delete' : null,
        ]));
    }

    /** Upcoming activities the user can ask a replacement on: theirs, or those they manage. @return Collection<int, stdClass> */
    public function eventsFor(User $user): Collection
    {
        $visible = $this->scope->visibleSectionIds();
        $today = now()->toDateString();

        // Activities not over yet (one running since yesterday still has slots to replace), dated by their first slot.
        $dates = DB::table('evenement_horaire')->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as EH_DATE_DEBUT'))
            ->groupBy('E_CODE')->havingRaw('MAX(COALESCE(EH_DATE_FIN, EH_DATE_DEBUT)) >= ?', [$today]);

        return DB::table('evenement as e')->joinSub($dates, 'eh', 'eh.E_CODE', '=', 'e.E_CODE')
            ->where('e.E_CANCELED', 0)
            ->where(fn ($q) => $q->whereExists(fn ($s) => $s->from('evenement_participation as ep')->whereColumn('ep.E_CODE', 'e.E_CODE')
                ->where('ep.P_ID', $user->P_ID)->where('ep.EP_ABSENT', 0))
                ->orWhereIn('e.S_ID', collect($visible ?? DB::table('section')->pluck('S_ID')->all())->filter(fn ($sid) => $user->hasPermissionInSection(15, (int) $sid))->all()))
            ->orderBy('eh.EH_DATE_DEBUT')->limit(200)->get(['e.E_CODE', 'e.E_LIBELLE', 'e.S_ID', 'eh.EH_DATE_DEBUT']);
    }

    /** @return Collection<int, stdClass> */
    public function shifts(int $code): Collection
    {
        return DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')->get(['EH_ID', 'EH_DATE_DEBUT', 'EH_DEBUT', 'EH_FIN', 'EH_DESCRIPTION']);
    }

    /** Present participants of the activity. @return Collection<int, stdClass> */
    public function participants(int $code): Collection
    {
        return DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->where('ep.E_CODE', $code)->where('ep.EP_ABSENT', 0)->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->distinct()->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM']);
    }

    /**
     * Who can replace: active internal members of the organising section, its
     * sub-sections and the main activity's section, not already on the activity
     * for that period (legacy).
     *
     * @return Collection<int, stdClass>
     */
    public function candidates(stdClass $event, int $period, int $replaced): Collection
    {
        $sections = $this->scope->descendantIds((int) $event->S_ID);
        if ((int) ($event->E_PARENT ?? 0) > 0) {
            $sections[] = (int) DB::table('evenement')->where('E_CODE', $event->E_PARENT)->value('S_ID');
        }
        $busy = DB::table('evenement_participation')->where('E_CODE', $event->E_CODE)->where('EP_ABSENT', 0)
            ->when($period !== self::WHOLE, fn ($q) => $q->where('EH_ID', $period))->pluck('P_ID')->all();

        return DB::table('pompier')->where('P_OLD_MEMBER', 0)->where('P_STATUT', '<>', 'EXT')
            ->whereIn('P_SECTION', $sections)->whereNotIn('P_ID', array_merge($busy, [$replaced]))
            ->orderBy('P_NOM')->orderBy('P_PRENOM')->get(['P_ID', 'P_NOM', 'P_PRENOM']);
    }

    /** New request; a manager may approve it at once (legacy create_validate). */
    public function create(stdClass $event, int $replaced, ?int $substitute, int $period, User $by, bool $approve = false): int
    {
        $id = (int) DB::table('remplacement')->insertGetId([
            'E_CODE' => (int) $event->E_CODE, 'EH_ID' => $period, 'REPLACED' => $replaced, 'SUBSTITUTE' => $substitute ?: 0,
            'REQUEST_DATE' => now(), 'REQUEST_BY' => (int) $by->P_ID,
        ], 'R_ID');
        Audit::activity('replacement.requested', ['replacement' => $id, 'event' => (int) $event->E_CODE]);
        if ($approve) {
            $this->approve($this->replacement($id), $by);
        } else {
            $this->notify($id, 'requested', $by);
        }

        return $id;
    }

    /** Change the substitute or the period while open; a new substitute must accept again. */
    public function update(stdClass $r, ?int $substitute, int $period, User $by): void
    {
        $changed = (int) $r->SUBSTITUTE !== (int) $substitute;
        DB::table('remplacement')->where('R_ID', $r->R_ID)->update(['SUBSTITUTE' => $substitute ?: 0, 'EH_ID' => $period]
            + ($changed ? ['ACCEPTED' => 0, 'ACCEPT_DATE' => null, 'ACCEPT_BY' => null] : []));
        Audit::activity('replacement.updated', ['replacement' => (int) $r->R_ID]);
        if ($changed && $substitute) {
            $this->notify((int) $r->R_ID, 'requested', $by);
        }
    }

    public function accept(stdClass $r, User $by): void
    {
        DB::table('remplacement')->where('R_ID', $r->R_ID)->update(['ACCEPTED' => 1, 'ACCEPT_DATE' => now(), 'ACCEPT_BY' => (int) $by->P_ID]);
        $this->notify((int) $r->R_ID, 'accepted', $by);
    }

    public function refuse(stdClass $r, User $by): void
    {
        DB::table('remplacement')->where('R_ID', $r->R_ID)->update(['ACCEPTED' => 0, 'ACCEPT_DATE' => null, 'ACCEPT_BY' => null, 'SUBSTITUTE' => 0]);
        $this->notify((int) $r->R_ID, 'refused', $by, (int) $r->SUBSTITUTE);
    }

    public function reject(stdClass $r, User $by): void
    {
        DB::table('remplacement')->where('R_ID', $r->R_ID)->update(['REJECTED' => 1, 'REJECT_DATE' => now(), 'REJECT_BY' => (int) $by->P_ID]);
        $this->notify((int) $r->R_ID, 'rejected', $by);
    }

    /** Approve and swap the two people on the activity (legacy replace_personnel). */
    public function approve(stdClass $r, User $by): void
    {
        DB::transaction(function () use ($r, $by): void {
            DB::table('remplacement')->where('R_ID', $r->R_ID)->update(['APPROVED' => 1, 'APPROVED_DATE' => now(), 'APPROVED_BY' => (int) $by->P_ID]);
            $this->swap($r, $by);
        });
        Audit::activity('replacement.approved', ['replacement' => (int) $r->R_ID]);
        $this->notify((int) $r->R_ID, 'approved', $by);
    }

    public function delete(stdClass $r): void
    {
        DB::table('remplacement')->where('R_ID', $r->R_ID)->delete();
        Audit::activity('replacement.deleted', ['replacement' => (int) $r->R_ID]);
    }

    /** Readable period of a request. */
    public function periodLabel(stdClass $r): string
    {
        if ((int) $r->EH_ID === self::WHOLE) {
            return __('replacement.period_whole');
        }
        $h = DB::table('evenement_horaire')->where(['E_CODE' => $r->E_CODE, 'EH_ID' => $r->EH_ID])->first();

        return $h ? $this->shiftLabel($h) : (string) $r->EH_ID;
    }

    public function shiftLabel(stdClass $h): string
    {
        return trim(Carbon::parse($h->EH_DATE_DEBUT)->format('d/m/Y').' '.($h->EH_DEBUT ? Typography::range(substr((string) $h->EH_DEBUT, 0, 5), substr((string) $h->EH_FIN, 0, 5)) : '')
            .($h->EH_DESCRIPTION ? ' · '.$h->EH_DESCRIPTION : ''));
    }

    private function swap(stdClass $r, User $by): void
    {
        $rows = DB::table('evenement_participation')->where(['E_CODE' => $r->E_CODE, 'P_ID' => $r->REPLACED])
            ->when((int) $r->EH_ID !== self::WHOLE, fn ($q) => $q->where('EH_ID', $r->EH_ID))->get();
        $substitute = DB::table('pompier')->where('P_ID', $r->SUBSTITUTE)->first(['P_NOM', 'P_PRENOM']);
        $replaced = DB::table('pompier')->where('P_ID', $r->REPLACED)->first(['P_NOM', 'P_PRENOM']);
        foreach ($rows as $row) {
            DB::table('evenement_participation')->where(['E_CODE' => $r->E_CODE, 'P_ID' => $r->REPLACED, 'EH_ID' => $row->EH_ID])
                ->update(['EP_ABSENT' => 1, 'EP_EXCUSE' => 1, 'EP_COMMENT' => mb_substr(__('replacement.comment_replaced', ['name' => trim(($substitute->P_PRENOM ?? '').' '.mb_strtoupper((string) ($substitute->P_NOM ?? '')))]), 0, 150)]);
            $exists = DB::table('evenement_participation')->where(['E_CODE' => $r->E_CODE, 'P_ID' => $r->SUBSTITUTE, 'EH_ID' => $row->EH_ID]);
            $copy = ['TP_ID' => $row->TP_ID, 'EP_DATE_DEBUT' => $row->EP_DATE_DEBUT, 'EP_DATE_FIN' => $row->EP_DATE_FIN, 'EP_DEBUT' => $row->EP_DEBUT,
                'EP_FIN' => $row->EP_FIN, 'EP_DUREE' => $row->EP_DUREE, 'EP_ABSENT' => 0, 'EP_EXCUSE' => 0, 'EP_BY' => (int) $by->P_ID, 'EP_DATE' => now(),
                'EP_COMMENT' => mb_substr(__('replacement.comment_substitute', ['name' => trim(($replaced->P_PRENOM ?? '').' '.mb_strtoupper((string) ($replaced->P_NOM ?? '')))]), 0, 150)];
            if ($exists->exists()) {
                $exists->update($copy);
            } else {
                DB::table('evenement_participation')->insert($copy + ['E_CODE' => $r->E_CODE, 'P_ID' => $r->SUBSTITUTE, 'EH_ID' => $row->EH_ID]);
            }
            DB::table('evenement_piquets_feu')->where(['E_CODE' => $r->E_CODE, 'EH_ID' => $row->EH_ID, 'P_ID' => $r->REPLACED])->update(['P_ID' => $r->SUBSTITUTE]);
        }
    }

    /** Notification activite.remplacement (legacy replace_notify). */
    private function notify(int $id, string $status, User $by, ?int $formerSubstitute = null): void
    {
        $r = $this->replacement($id);
        $event = $r !== null ? $this->event((int) $r->E_CODE) : null;
        if ($r === null || $event === null) {
            return;
        }
        $name = function ($pid): string {
            $p = $pid ? DB::table('pompier')->where('P_ID', $pid)->first(['P_NOM', 'P_PRENOM']) : null;

            return $p ? trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)) : '';
        };
        $context = $this->eventNotifications->context($event, $by)
            ->tags([
                'remplacement.statut' => __('replacement.status.'.$status),
                'remplacement.remplace' => $name($r->REPLACED),
                'remplacement.remplacant' => $name($r->SUBSTITUTE ?: $formerSubstitute),
                'remplacement.periode' => $this->periodLabel($r),
                'remplacement.lien' => route('replacement.show', $id),
            ])
            ->role('remplace', [(int) $r->REPLACED])
            ->role('remplacant', array_filter([(int) $r->SUBSTITUTE, (int) $formerSubstitute]));
        $this->engine->raise('activite.remplacement', $context);
    }
}
