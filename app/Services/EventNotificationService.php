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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Activity notifications (legacy evenement_notify.php).
 *
 * Automatic: created, participant added (special cases only), removed, absent.
 * Sent from the activity's "Notifier" menu: enroll (registrations open),
 * closed (validation, with the participant list), canceled.
 *
 * Recipients chosen through a permission (21 Notifications activités,
 * 39 S'inscrire, 13 Horaires et congés) honour the member's opt-outs
 * (NotificationSubscriptionService::wants); participants, responsables and
 * the person concerned always receive the mail, as in legacy.
 */
class EventNotificationService
{
    public const ACTIVITY_NOTIFICATIONS = 21;

    public const ENROLL_PERMISSION = 39;

    public const STAFF_SCHEDULES = 13;

    /** Manual actions and the evenement flag each one sets. */
    public const MANUAL = ['enroll' => 'E_MAIL1', 'closed' => 'E_MAIL2', 'canceled' => 'E_MAIL3'];

    /** @var array<int, ?int> P_ID => opt-out type (null: always sent) */
    private array $to = [];

    public function __construct(
        private readonly NotificationService $mailer,
        private readonly NotificationSubscriptionService $subscriptions,
        private readonly PermissionResolver $permissions,
    ) {}

    // ── Triggers ──────────────────────────────────────────────────────────────

    public function created(int $code, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null || ! $e->E_VISIBLE_INSIDE) {
            return 0;
        }

        $sid = (int) $e->S_ID;
        $this->reset();
        $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [$sid], $sid);
        $this->add($this->chiefs($code));
        if (! $this->hasChildren($sid) && ($parent = $this->parentSection($sid)) !== null) {
            $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [$parent], $parent);
        }
        if ($e->E_PARENT) {
            $this->add($this->chiefs((int) $e->E_PARENT));
            $mainSection = (int) DB::table('evenement')->where('E_CODE', $e->E_PARENT)->value('S_ID');
            $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [$mainSection], $mainSection);
        }
        if ($e->E_EXTERIEUR) {
            $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [0], 0);
        }

        $intro = __($e->E_EXTERIEUR ? 'event.notify_created_body_outside' : 'event.notify_created_body');

        return $this->send($e, 'created', $intro."\n\n".$this->describe($e), $sender, sectionMail: true);
    }

    /** Manual send from the "Notifier" menu. Returns the number of mails handed to the mailer. */
    public function manual(int $code, string $action, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null || ! array_key_exists($action, self::MANUAL)) {
            return 0;
        }

        $this->reset();
        $sid = (int) $e->S_ID;
        $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [$sid], $sid);
        $count = 0;

        if ($action === 'enroll') {
            $this->addHolders(self::ENROLL_PERMISSION, app(SectionScopeService::class)->descendantIds($sid), $sid);
            $body = __('event.notify_enroll_body')."\n\n".$this->describe($e);
            $count = $this->send($e, 'enroll', $body, $sender);
        } elseif ($action === 'closed') {
            $this->add($this->participants($code, withAbsent: false));
            $this->add($this->chiefs($code));
            $this->add([(int) $sender->P_ID]);
            $body = __('event.notify_closed_body')."\n".$this->participantNames($code)."\n\n"
                .__('event.notify_closed_for')."\n".$this->describe($e).$this->vehicleLines($code);
            if ($e->E_WHATSAPP) {
                $body .= "\n\n".__('event.notify_whatsapp', ['group' => $e->E_WHATSAPP]);
            }
            $count = $this->send($e, 'closed', $body, $sender, sectionMail: true);
            $count += $this->reinforcementChiefs($e, $sender);
        } else {
            $this->add($this->participants($code, withAbsent: true));
            $this->add($this->chiefs($code));
            $reason = trim((string) $e->E_CANCEL_DETAIL);
            $intro = $reason !== '' ? __('event.notify_canceled_body_reason', ['reason' => $reason]) : __('event.notify_canceled_body');
            $count = $this->send($e, 'canceled', $intro."\n\n".$this->describe($e), $sender, sectionMail: true);
        }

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

        $this->reset();
        $this->add([$personId]);
        if ($e->E_CLOSED) {
            $this->add($this->chiefs($code));
            if ($e->E_PARENT) {
                $this->add($this->chiefs((int) $e->E_PARENT));
            }
        }

        $body = __('event.notify_removed_body', ['name' => $this->name($personId)])."\n\n".$this->describe($e);

        return $this->send($e, 'removed', $body, $sender);
    }

    /** A participant was reported absent on one or more shifts. */
    public function absent(int $code, int $personId, User $sender): int
    {
        $e = $this->event($code);
        if ($e === null) {
            return 0;
        }

        $this->reset();
        $this->add([$personId]);
        $this->add($this->chiefs($code));
        if ($e->E_PARENT) {
            $this->add($this->chiefs((int) $e->E_PARENT));
        }

        $shifts = DB::table('evenement_participation')->where(['E_CODE' => $code, 'P_ID' => $personId, 'EP_ABSENT' => 1])
            ->pluck('EH_ID')->map(fn ($v) => (int) $v)->all();
        $person = DB::table('pompier')->where('P_ID', $personId)->first(['P_PRENOM', 'P_NOM', 'P_SEXE']);
        $body = __($person?->P_SEXE === 'F' ? 'event.notify_absent_body_f' : 'event.notify_absent_body', ['name' => $this->name($personId)])
            ."\n\n".$this->describe($e, onlyShifts: $shifts);

        return $this->send($e, 'absent', $body, $sender);
    }

    /**
     * A participant was registered. Only the legacy special cases mail anyone:
     * a salaried member (their section's schedule managers), a reinforcement
     * whose main activity is already closed (its responsables), and a member
     * from outside the organising branch (their section's notification holders).
     */
    public function added(int $code, int $personId, User $sender): int
    {
        $e = $this->event($code);
        $p = DB::table('pompier')->where('P_ID', $personId)->first(['P_STATUT', 'P_SECTION']);
        if ($e === null || $p === null) {
            return 0;
        }

        $name = $this->name($personId);
        $home = (int) $p->P_SECTION;
        $sid = (int) $e->S_ID;
        $count = 0;

        if ($p->P_STATUT === 'SAL') {
            $this->reset();
            $this->addHolders(self::STAFF_SCHEDULES, [$home], $home);
            $count += $this->send($e, 'added', __('event.notify_added_salaried_body', ['name' => $name])."\n\n".$this->describe($e), $sender);
        }

        if ($e->E_PARENT && DB::table('evenement')->where('E_CODE', $e->E_PARENT)->value('E_CLOSED')) {
            $this->reset();
            $this->add($this->chiefs((int) $e->E_PARENT));
            $count += $this->send($e, 'added', __('event.notify_added_closed_main_body', ['name' => $name])."\n\n".$this->describe($e), $sender);
        }

        if ($home !== $sid && $this->parentSection($home) !== $sid && $this->depth($home) >= $this->depth($sid)) {
            $this->reset();
            $this->addHolders(self::ACTIVITY_NOTIFICATIONS, [$home], $home);
            $homeCode = (string) DB::table('section')->where('S_ID', $home)->value('S_CODE');
            $count += $this->send($e, 'added', __('event.notify_added_outside_body', ['name' => $name, 'section' => $homeCode])."\n\n".$this->describe($e), $sender);
        }

        return $count;
    }

    // ── Recipients ────────────────────────────────────────────────────────────

    private function reset(): void
    {
        $this->to = [];
    }

    /** @param  iterable<int>  $ids  always notified (no opt-out) */
    private function add(iterable $ids): void
    {
        foreach ($ids as $id) {
            $this->to[(int) $id] = null;
        }
    }

    /**
     * Active internal members attached to $sections (home, secondary membership
     * or role) who hold $fid in section $at; they may opt out of type $fid.
     *
     * @param  list<int>  $sections
     */
    private function addHolders(int $fid, array $sections, int $at): void
    {
        $ids = DB::table('pompier as p')
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.P_STATUT', '<>', 'EXT')
            ->where(fn ($q) => $q->whereIn('p.P_SECTION', $sections)
                ->orWhereExists(fn ($s) => $s->from('ob_personnel_section as ps')
                    ->whereColumn('ps.person_id', 'p.P_ID')->whereIn('ps.section_id', $sections))
                ->orWhereExists(fn ($s) => $s->from('ob_user_assignment as ua')
                    ->whereColumn('ua.person_id', 'p.P_ID')->whereIn('ua.section_id', $sections)))
            ->pluck('p.P_ID');

        foreach (User::whereIn('P_ID', $ids)->get() as $user) {
            if (! array_key_exists((int) $user->P_ID, $this->to) && $this->permissions->allows($user, $fid, $at)) {
                $this->to[(int) $user->P_ID] = $fid;
            }
        }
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

    /** @return list<int> */
    private function participants(int $code, bool $withAbsent): array
    {
        return DB::table('evenement_participation')->where('E_CODE', $code)
            ->when(! $withAbsent, fn ($q) => $q->where(fn ($w) => $w->where('EP_ABSENT', 0)->orWhereNull('EP_ABSENT')))
            ->distinct()->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
    }

    /** Separate mail to the responsables of the reinforcements attached to $e. */
    private function reinforcementChiefs(stdClass $e, User $sender): int
    {
        $this->reset();
        foreach (DB::table('evenement')->where('E_PARENT', $e->E_CODE)->where('E_CANCELED', 0)->pluck('E_CODE') as $child) {
            $this->add($this->chiefs((int) $child));
        }

        return $this->send($e, 'closed', __('event.notify_closed_reinforcement_body')."\n\n".$this->describe($e), $sender);
    }

    // ── Sending ───────────────────────────────────────────────────────────────

    private function send(stdClass $e, string $kind, string $body, User $sender, bool $sectionMail = false): int
    {
        $type = (string) DB::table('type_evenement')->where('TE_CODE', $e->TE_CODE)->value('TE_LIBELLE');
        $subject = __('event.notify_subject_'.$kind, ['event' => ($type !== '' ? $type.' : ' : '').$e->E_LIBELLE]);
        $body = __('event.notify_greeting')."\n\n".$body."\n\n".__('event.notify_link', ['url' => route('event.show', $e->E_CODE)]);
        $fromName = trim($sender->P_PRENOM.' '.mb_strtoupper((string) $sender->P_NOM));
        $fromMail = $sender->P_EMAIL ?: null;

        $people = DB::table('pompier')->whereIn('P_ID', array_keys($this->to))
            ->whereNotNull('P_EMAIL')->where('P_EMAIL', '<>', '')
            ->pluck('P_EMAIL', 'P_ID');

        $count = 0;
        $sent = [];
        foreach ($people as $pid => $email) {
            $optOut = $this->to[(int) $pid] ?? null;
            if ($optOut !== null && ! $this->subscriptions->wants((int) $pid, $optOut)) {
                continue;
            }
            $sent[strtolower($email)] = true;
            if ($this->mailer->sendEmail($email, $subject, $body, $fromName, $fromMail)) {
                $count++;
            }
        }

        if ($sectionMail) {
            $s = DB::table('section')->where('S_ID', $e->S_ID)->first(['S_EMAIL', 'S_EMAIL2', 'S_EMAIL3']);
            // Secretariat always; training desk for trainings; watch desk for public-event first aid.
            $extra = [$s->S_EMAIL2 ?? null];
            if ($e->TE_CODE === 'FOR') {
                $extra[] = $s->S_EMAIL3 ?? null;
            }
            if ($e->TE_CODE === 'DPS') {
                $extra[] = $s->S_EMAIL ?? null;
            }
            foreach (array_filter($extra) as $address) {
                if (! isset($sent[strtolower($address)]) && $this->mailer->sendEmail($address, $subject, $body, $fromName, $fromMail)) {
                    $sent[strtolower($address)] = true;
                    $count++;
                }
            }
        }

        $this->reset();

        return $count;
    }

    // ── Message content ───────────────────────────────────────────────────────

    /** @param  list<int>|null  $onlyShifts */
    private function describe(stdClass $e, ?array $onlyShifts = null): string
    {
        $type = (string) DB::table('type_evenement')->where('TE_CODE', $e->TE_CODE)->value('TE_LIBELLE');
        $section = DB::table('section')->where('S_ID', $e->S_ID)->first(['S_CODE', 'S_DESCRIPTION']);
        $lines = [
            ($type !== '' ? $type.' : ' : '').$e->E_LIBELLE,
            __('event.notify_line_section', ['section' => trim(($section->S_CODE ?? '').' - '.($section->S_DESCRIPTION ?? ''), ' -')]),
        ];
        if ($e->E_LIEU) {
            $lines[] = __('event.notify_line_place', ['place' => $e->E_LIEU]);
        }
        if ($e->E_PARENT) {
            $main = DB::table('evenement as m')->join('section as s', 's.S_ID', '=', 'm.S_ID')
                ->where('m.E_CODE', $e->E_PARENT)->first(['m.E_LIBELLE', 's.S_CODE']);
            if ($main !== null) {
                $lines[] = __('event.notify_line_reinforcement', ['event' => $main->E_LIBELLE, 'section' => $main->S_CODE]);
            }
        }

        $shifts = DB::table('evenement_horaire')->where('E_CODE', $e->E_CODE)
            ->when($onlyShifts !== null, fn ($q) => $q->whereIn('EH_ID', $onlyShifts))
            ->orderBy('EH_ID')->get();
        foreach ($shifts as $h) {
            $from = Carbon::parse($h->EH_DATE_DEBUT);
            $to = Carbon::parse($h->EH_DATE_FIN ?: $h->EH_DATE_DEBUT);
            $start = substr((string) $h->EH_DEBUT, 0, 5);
            $end = substr((string) $h->EH_FIN, 0, 5);
            $lines[] = $from->isSameDay($to)
                ? __('event.notify_line_date_day', ['date' => $from->translatedFormat('l j F Y'), 'start' => $start, 'end' => $end])
                : __('event.notify_line_date_range', ['from' => $from->translatedFormat('l j F Y'), 'start' => $start, 'to' => $to->translatedFormat('l j F Y'), 'end' => $end]);
        }

        $lines[] = (int) $e->E_NB > 0
            ? __('event.notify_line_required', ['count' => (int) $e->E_NB])
            : __('event.notify_line_required_none');
        if ($e->E_HEURE_RDV) {
            $lines[] = __('event.notify_line_rdv_time', ['time' => substr((string) $e->E_HEURE_RDV, 0, 5)]);
        }
        if ($e->E_LIEU_RDV) {
            $lines[] = __('event.notify_line_rdv_place', ['place' => $e->E_LIEU_RDV]);
        }
        if ($e->E_COMMENT) {
            $lines[] = __('event.notify_line_comment', ['comment' => $e->E_COMMENT]);
        }

        return implode("\n", $lines);
    }

    private function participantNames(int $code): string
    {
        return DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->where('ep.E_CODE', $code)->where(fn ($w) => $w->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->distinct()->get(['p.P_NOM', 'p.P_PRENOM'])
            ->map(fn ($p) => '- '.mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM)
            ->implode("\n");
    }

    private function vehicleLines(int $code): string
    {
        $vehicles = DB::table('evenement_vehicule as ev')->join('vehicule as v', 'v.V_ID', '=', 'ev.V_ID')
            ->where('ev.E_CODE', $code)->distinct()->orderBy('v.TV_CODE')
            ->get(['v.TV_CODE', 'v.V_INDICATIF', 'v.V_IMMATRICULATION']);
        if ($vehicles->isEmpty()) {
            return '';
        }

        return "\n\n".__('event.notify_vehicles')."\n".$vehicles
            ->map(fn ($v) => '- '.trim(($v->V_INDICATIF ?: $v->TV_CODE).' '.($v->V_IMMATRICULATION ? '('.$v->V_IMMATRICULATION.')' : '')))
            ->implode("\n");
    }

    private function name(int $personId): string
    {
        $p = DB::table('pompier')->where('P_ID', $personId)->first(['P_PRENOM', 'P_NOM']);

        return $p === null ? '' : trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM));
    }

    // ── Org tree ──────────────────────────────────────────────────────────────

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
