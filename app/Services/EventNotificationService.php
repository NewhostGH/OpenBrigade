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
use App\Support\Notifications\NotificationContext;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Activity notifications (legacy evenement_notify.php), sent through the
 * NotificationEngine: this class decides WHEN an event is raised (the legacy
 * conditions) and builds its context; recipients and wording come from the
 * admin-editable notifications (Administration ▸ Notifications).
 *
 * Automatic: created, participant added (special cases only), removed, absent.
 * Manual, from the activity's "Notifier" menu: enroll, closed, canceled.
 */
class EventNotificationService
{
    /** Notification type "Notification participation": the day-before reminder. */
    public const PARTICIPATION_REMINDER = 72;

    /** Manual actions and the evenement flag each one sets. */
    public const MANUAL = ['enroll' => 'E_MAIL1', 'closed' => 'E_MAIL2', 'canceled' => 'E_MAIL3'];

    public function __construct(
        private readonly NotificationEngine $engine,
        private readonly SectionScopeService $scope,
    ) {}

    public function created(int $code, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null || ! $e->E_VISIBLE_INSIDE) {
            return 0;
        }

        return $this->engine->raise('activite.creee', $this->context($e, $sender));
    }

    /** Manual send from the "Notifier" menu. Returns the number of mails queued. */
    public function manual(int $code, string $action, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null || ! array_key_exists($action, self::MANUAL)) {
            return 0;
        }

        $context = $this->context($e, $sender);
        $count = match ($action) {
            'enroll' => $this->engine->raise('activite.inscriptions', $context),
            'closed' => $this->engine->raise('activite.validation', $context)
                + $this->engine->raise('activite.validation_renfort', $context),
            default => $this->engine->raise('activite.annulation', $context),
        };

        DB::table('evenement')->where('E_CODE', $code)->update([self::MANUAL[$action] => 1]);

        return $count;
    }

    /** A participant was removed from the activity. */
    public function removed(int $code, int $personId, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null || ! $e->E_VISIBLE_INSIDE) {
            return 0;
        }

        return $this->engine->raise('activite.desinscription', $this->context($e, $sender, $personId));
    }

    /** A participant was reported absent on one or more shifts. */
    public function absent(int $code, int $personId, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null) {
            return 0;
        }

        $shifts = DB::table('evenement_participation')->where(['E_CODE' => $code, 'P_ID' => $personId, 'EP_ABSENT' => 1])
            ->pluck('EH_ID')->map(fn ($v) => (int) $v)->all();

        return $this->engine->raise('activite.absence', $this->context($e, $sender, $personId, $shifts));
    }

    /**
     * A participant was registered. Only the legacy special cases mail anyone:
     * a salaried member, a reinforcement whose main activity is already
     * closed, and a member from outside the organising branch.
     */
    public function added(int $code, int $personId, User $sender): int
    {
        $e = $this->event($code);
        $p = DB::table('pompier')->where('P_ID', $personId)->first(['P_STATUT', 'P_SECTION']);
        if ($e === null || $p === null) {
            return 0;
        }

        $context = $this->context($e, $sender, $personId);
        $home = (int) $p->P_SECTION;
        $sid = (int) $e->S_ID;
        $count = 0;

        if ($p->P_STATUT === 'SAL') {
            $count += $this->engine->raise('activite.inscription_salarie', $context);
        }
        if ($e->E_PARENT && DB::table('evenement')->where('E_CODE', $e->E_PARENT)->value('E_CLOSED')) {
            $count += $this->engine->raise('activite.inscription_renfort_cloture', $context);
        }
        if ($home !== $sid && $this->parentSection($home) !== $sid && $this->depth($home) >= $this->depth($sid)) {
            $count += $this->engine->raise('activite.inscription_exterieure', $context);
        }

        return $count;
    }

    /** Default of a new participation's "rappel la veille" (legacy get_reminder, F_ID 72). */
    public function wantsReminder(int $personId): bool
    {
        $user = User::find($personId);

        return $user !== null
            && $user->hasPermission(self::PARTICIPATION_REMINDER)
            && app(NotificationSubscriptionService::class)->wants($personId, self::PARTICIPATION_REMINDER);
    }

    /**
     * Day-before reminders (legacy reminder.php): every participation flagged
     * EP_REMINDER on a shift starting on $day. One mail per person and activity.
     *
     * @return int mails queued
     */
    public function dayBeforeReminders(Carbon $day): int
    {
        $rows = DB::table('evenement_participation as ep')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->where('ep.EP_REMINDER', 1)
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->where('e.E_CANCELED', 0)
            ->where('p.P_OLD_MEMBER', 0)
            ->whereDate('eh.EH_DATE_DEBUT', $day->toDateString())
            ->get(['ep.E_CODE', 'ep.P_ID', 'ep.EH_ID', 'ep.EP_COMMENT'])
            ->groupBy(fn ($r) => $r->E_CODE.'-'.$r->P_ID);

        $count = 0;
        foreach ($rows as $group) {
            $first = $group->first();
            $e = $this->event((int) $first->E_CODE);
            if ($e === null) {
                continue;
            }
            $context = $this->context($e, null, (int) $first->P_ID, $group->pluck('EH_ID')->map(fn ($v) => (int) $v)->all())
                ->tags(['participation.commentaire' => (string) ($first->EP_COMMENT ?? '')]);
            $count += $this->engine->raise('activite.rappel', $context);
        }

        return $count;
    }

    /**
     * Missing statistics (legacy reminder.php): main activities of a type that
     * has statistics (type_bilan), ended on $endDay, with none entered yet.
     *
     * @return int mails queued
     */
    public function missingStatistics(Carbon $endDay): int
    {
        $codes = DB::table('evenement as e')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'e.E_CODE')->where('eh.EH_ID', 1))
            ->whereNull('e.E_PARENT')
            ->where('e.E_CANCELED', 0)
            ->whereDate('eh.EH_DATE_FIN', $endDay->toDateString())
            ->whereExists(fn ($q) => $q->from('type_bilan as tb')->whereColumn('tb.TE_CODE', 'e.TE_CODE'))
            ->whereNotExists(fn ($q) => $q->from('bilan_evenement as be')->whereColumn('be.E_CODE', 'e.E_CODE'))
            ->pluck('e.E_CODE');

        $count = 0;
        foreach ($codes as $code) {
            $e = $this->event((int) $code);
            if ($e !== null) {
                $count += $this->engine->raise('activite.statistiques_manquantes', $this->context($e, null));
            }
        }

        return $count;
    }

    // ── Context ───────────────────────────────────────────────────────────────

    /** @param  list<int>|null  $onlyShifts */
    public function context(stdClass $e, ?User $sender, ?int $personId = null, ?array $onlyShifts = null): NotificationContext
    {
        $code = (int) $e->E_CODE;
        $sid = (int) $e->S_ID;
        $section = DB::table('section')->where('S_ID', $sid)->first(['S_CODE', 'S_DESCRIPTION', 'S_EMAIL', 'S_EMAIL2', 'S_EMAIL3']);
        $main = $e->E_PARENT ? DB::table('evenement')->where('E_CODE', $e->E_PARENT)->first(['E_CODE', 'E_LIBELLE', 'S_ID']) : null;
        $mainCode = $main !== null ? (string) DB::table('section')->where('S_ID', $main->S_ID)->value('S_CODE') : '';
        $closed = (bool) $e->E_CLOSED;

        $context = (new NotificationContext($sender, 'evenement', $code))->tags([
            'activite.type' => (string) DB::table('type_evenement')->where('TE_CODE', $e->TE_CODE)->value('TE_LIBELLE'),
            'activite.libelle' => (string) $e->E_LIBELLE,
            'activite.section' => Typography::join($section->S_CODE ?? '', $section->S_DESCRIPTION ?? ''),
            'activite.lieu' => (string) $e->E_LIEU,
            'activite.principale' => $main !== null ? trim($main->E_LIBELLE.' ('.$mainCode.')') : '',
            'activite.personnes_requises' => (int) $e->E_NB > 0 ? (string) $e->E_NB : __('notification.no_limit'),
            'activite.rdv_heure' => $e->E_HEURE_RDV ? substr((string) $e->E_HEURE_RDV, 0, 5) : '',
            'activite.rdv_lieu' => (string) $e->E_LIEU_RDV,
            'activite.commentaire' => (string) $e->E_COMMENT,
            'activite.whatsapp' => (string) $e->E_WHATSAPP,
            'activite.exterieur' => $e->E_EXTERIEUR ? __('notification.outside_department') : '',
            'activite.motif' => (string) ($e->E_CANCEL_DETAIL ?? ''),
            'activite.lien' => route('event.show', $code),
        ]);

        $context->list('horaires', $this->shifts($code, $onlyShifts))
            ->list('participants', DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
                ->where('ep.E_CODE', $code)->where(fn ($w) => $w->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
                ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')->distinct()->get(['p.P_NOM', 'p.P_PRENOM'])
                ->map(fn ($p) => ['participant.nom' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM])->all())
            ->list('vehicules', DB::table('evenement_vehicule as ev')->join('vehicule as v', 'v.V_ID', '=', 'ev.V_ID')
                ->where('ev.E_CODE', $code)->distinct()->orderBy('v.TV_CODE')->get(['v.TV_CODE', 'v.V_INDICATIF', 'v.V_IMMATRICULATION'])
                ->map(fn ($v) => ['vehicule.nom' => trim(($v->V_INDICATIF ?: $v->TV_CODE).($v->V_IMMATRICULATION ? ' ('.$v->V_IMMATRICULATION.')' : ''))])->all());

        $chiefs = $this->chiefs($code);
        $mainChiefs = $main !== null ? $this->chiefs((int) $main->E_CODE) : [];
        $context->role('responsables', $chiefs)
            ->role('responsables_principale', $mainChiefs)
            ->role('responsables_si_cloturee', $closed ? $chiefs : [])
            ->role('responsables_principale_si_cloturee', $closed ? $mainChiefs : [])
            ->role('participants', DB::table('evenement_participation')->where('E_CODE', $code)
                ->where(fn ($w) => $w->where('EP_ABSENT', 0)->orWhereNull('EP_ABSENT'))->distinct()->pluck('P_ID'))
            ->role('inscrits', DB::table('evenement_participation')->where('E_CODE', $code)->distinct()->pluck('P_ID'))
            ->role('emetteur', $sender !== null ? [(int) $sender->P_ID] : []);

        $reinforcementChiefs = [];
        foreach (DB::table('evenement')->where('E_PARENT', $code)->where('E_CANCELED', 0)->pluck('E_CODE') as $child) {
            array_push($reinforcementChiefs, ...$this->chiefs((int) $child));
        }
        $context->role('responsables_renforts', $reinforcementChiefs);

        $context->address('secretariat', $section->S_EMAIL2 ?? null);
        if ($e->TE_CODE === 'FOR') {
            $context->address('formation', $section->S_EMAIL3 ?? null);
        }
        if ($e->TE_CODE === 'DPS') {
            $context->address('veille', $section->S_EMAIL ?? null);
        }

        $context->scope('section', [$sid])
            ->scope('section_arbre', $this->scope->descendantIds($sid), $sid)
            ->scope('section_parente_antenne', ! $this->hasChildren($sid) && ($parent = $this->parentSection($sid)) !== null ? [$parent] : [])
            ->scope('section_principale', $main !== null ? [(int) $main->S_ID] : [])
            ->scope('racine_exterieur', $e->E_EXTERIEUR ? [0] : []);

        if ($personId !== null) {
            $person = DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
                ->where('p.P_ID', $personId)->first(['p.P_PRENOM', 'p.P_NOM', 'p.P_SEXE', 'p.P_SECTION', 's.S_CODE']);
            if ($person !== null) {
                $context->tags([
                    'personne.nom' => trim($person->P_PRENOM.' '.mb_strtoupper((string) $person->P_NOM)),
                    'personne.section' => (string) $person->S_CODE,
                    'personne.e' => $person->P_SEXE === 'F' ? 'e' : '',
                ])->role('personne', [$personId])
                    ->scope('section_personne', [(int) $person->P_SECTION]);
            }
        }

        return $context;
    }

    /**
     * @param  list<int>|null  $only
     * @return list<array<string, string>>
     */
    private function shifts(int $code, ?array $only): array
    {
        return DB::table('evenement_horaire')->where('E_CODE', $code)
            ->when($only !== null, fn ($q) => $q->whereIn('EH_ID', $only))
            ->orderBy('EH_ID')->get()
            ->map(function ($h) {
                $from = Carbon::parse($h->EH_DATE_DEBUT);
                $to = Carbon::parse($h->EH_DATE_FIN ?: $h->EH_DATE_DEBUT);
                $start = substr((string) $h->EH_DEBUT, 0, 5);
                $end = substr((string) $h->EH_FIN, 0, 5);

                return ['horaire.texte' => $from->isSameDay($to)
                    ? __('event.notify_line_date_day', ['date' => $from->translatedFormat('l j F Y'), 'start' => $start, 'end' => $end])
                    : __('event.notify_line_date_range', ['from' => $from->translatedFormat('l j F Y'), 'start' => $start, 'to' => $to->translatedFormat('l j F Y'), 'end' => $end])];
            })->values()->all();
    }

    /** @return list<int> */
    private function chiefs(int $code): array
    {
        $ids = DB::table('evenement_chef')->where('E_CODE', $code)->pluck('E_CHEF')->all();
        $main = DB::table('evenement')->where('E_CODE', $code)->value('E_CHEF');
        if ($main) {
            $ids[] = $main;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function event(int $code): ?stdClass
    {
        return DB::table('evenement')->where('E_CODE', $code)->first();
    }

    private function parentSection(int $sid): ?int
    {
        $parent = DB::table('section')->where('S_ID', $sid)->value('S_PARENT');

        return $parent === null || (int) $parent < 0 ? null : (int) $parent;
    }

    private function hasChildren(int $sid): bool
    {
        return DB::table('section')->where('S_PARENT', $sid)->where('S_ID', '<>', $sid)->exists();
    }

    private function depth(int $sid): int
    {
        $depth = 0;
        $seen = [];
        while (($parent = $this->parentSection($sid)) !== null && ! isset($seen[$sid]) && $depth < 20) {
            $seen[$sid] = true;
            $sid = $parent;
            $depth++;
        }

        return $depth;
    }
}
