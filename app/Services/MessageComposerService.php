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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Communication ▸ Écrire un message (legacy mail_create.php / mail_send.php):
 * an e-mail or SMS written by a member (permission 43; SMS also needs 23) to
 * members of the sections they can see. E-mails go through the notification
 * engine (layout, mail queue); SMS through the SMS layer, logged in smslog.
 */
class MessageComposerService
{
    public const MAX_MAIL_RECIPIENTS = 400;

    public const MAX_SMS_RECIPIENTS = 200;

    public const MAX_SMS_CHARS = 160;

    /** Above this many recipients the page asks for confirmation. */
    public const CONFIRM_ABOVE = 10;

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly NotificationEngine $engine,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Members the viewer may write to, matching $query (name start) or $ids.
     *
     * @param  list<int>|null  $ids
     * @return Collection<int, \stdClass> P_ID, label, has_email, has_phone
     */
    public function members(?string $query = null, ?array $ids = null, int $limit = 20): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        /** @var Collection<int, \stdClass> $members */
        $members = DB::table('pompier as p')
            ->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.P_STATUT', '<>', 'EXT')
            ->where(fn ($q) => $q->where('p.P_EMAIL', '<>', '')->orWhere('p.P_PHONE', '<>', ''))
            ->when($visible !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('p.P_SECTION', $visible)
                ->orWhereExists(fn ($e) => $e->from('ob_personnel_section as ps')
                    ->whereColumn('ps.person_id', 'p.P_ID')->whereIn('ps.section_id', $visible))))
            ->when($query !== null && $query !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('p.P_NOM', 'like', $query.'%')->orWhere('p.P_PRENOM', 'like', $query.'%')))
            ->when($ids !== null, fn ($q) => $q->whereIn('p.P_ID', $ids))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->limit($ids !== null ? max(count($ids), 1) : $limit)
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 's.S_CODE', 'p.P_EMAIL', 'p.P_PHONE'])
            ->map(fn ($p) => (object) [
                'P_ID' => (int) $p->P_ID,
                'label' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM.($p->S_CODE ? ' ('.$p->S_CODE.')' : ''),
                'has_email' => trim((string) $p->P_EMAIL) !== '',
                'has_phone' => trim((string) $p->P_PHONE) !== '',
            ]);

        return $members;
    }

    /**
     * Communication ▸ Alerte (legacy alerte_create.php): active internal members
     * of a section and its subsections (home section, secondary membership or
     * organigramme role), optionally holding a competence that has not expired
     * and/or available on a date.
     *
     * @return list<int>
     */
    public function alertRecipients(int $sectionId, ?int $competence = null, ?string $date = null): array
    {
        $family = $this->scope->descendantIds($sectionId);
        $visible = $this->scope->visibleSectionIds();
        if ($visible !== null && ! in_array($sectionId, $visible, true)) {
            return [];
        }

        return DB::table('pompier as p')
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.P_STATUT', '<>', 'EXT')
            ->where(fn ($q) => $q->whereIn('p.P_SECTION', $family)
                ->orWhereExists(fn ($e) => $e->from('ob_personnel_section as ps')
                    ->whereColumn('ps.person_id', 'p.P_ID')->whereIn('ps.section_id', $family))
                ->orWhereExists(fn ($e) => $e->from('ob_user_assignment as ua')
                    ->whereColumn('ua.person_id', 'p.P_ID')->whereIn('ua.section_id', $family)))
            ->when($competence !== null, fn ($q) => $q->whereExists(fn ($e) => $e->from('qualification as q')
                ->whereColumn('q.P_ID', 'p.P_ID')->where('q.PS_ID', $competence)->where('q.Q_VAL', '>', 0)
                ->where(fn ($x) => $x->whereNull('q.Q_EXPIRATION')->orWhere('q.Q_EXPIRATION', '>=', now()->toDateString()))))
            ->when($date !== null, fn ($q) => $q->whereExists(fn ($e) => $e->from('disponibilite as d')
                ->whereColumn('d.P_ID', 'p.P_ID')->where('d.D_DATE', $date)))
            ->distinct()->pluck('p.P_ID')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * @param  list<int>  $ids  already restricted to members(ids:)
     * @return array{sent: int, skipped: int}
     */
    public function sendMail(array $ids, string $subject, string $bodyHtml, User $sender, string $event = NotificationEngine::COMPOSED): array
    {
        $members = $this->members(ids: $ids);
        $withEmail = $members->where('has_email', true)->pluck('P_ID')->all();
        $sent = $this->engine->compose($withEmail, $subject, $bodyHtml, $sender, $event);
        Audit::activity('message.mail_sent', ['recipients' => $sent, 'event' => $event]);

        return ['sent' => $sent, 'skipped' => $members->count() - count($withEmail)];
    }

    /**
     * @param  list<int>  $ids
     * @return array{sent: int, skipped: int}
     */
    public function sendSms(array $ids, string $text, User $sender): array
    {
        $members = $this->members(ids: $ids);
        $phones = DB::table('pompier')->whereIn('P_ID', $members->where('has_phone', true)->pluck('P_ID'))
            ->pluck('P_PHONE', 'P_ID');

        $sent = 0;
        $provider = '';
        foreach ($phones as $phone) {
            $result = $this->notifications->sendSms((string) $phone, $text);
            $provider = $result->driver;
            if ($result->success) {
                $sent++;
            }
        }

        if ($sent > 0) {
            DB::table('smslog')->insert([
                'P_ID' => (int) $sender->P_ID, 'S_DATE' => now(), 'S_NB' => $sent,
                'S_TEXTE' => mb_substr($text, 0, 200), 'S_ID' => (int) ($sender->P_SECTION ?? 0), 'S_PROVIDER' => mb_substr($provider, 0, 100),
            ]);
        }
        Audit::activity('message.sms_sent', ['recipients' => $sent]);

        return ['sent' => $sent, 'skipped' => $members->count() - $phones->count()];
    }
}
