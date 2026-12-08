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

use App\Jobs\SendQueuedMail;
use App\Models\User;
use App\Support\Notifications\NotificationContext;
use App\Support\Notifications\TemplateRenderer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * HTML notification engine (GLPI-style). A sender raises an event with a
 * context; every active notification of that event resolves its targets,
 * renders its template for each recipient and writes the mail to
 * ob_mail_queue, from where SendQueuedMail delivers it.
 *
 * Targets (ob_notification_target.type / value):
 *   item_role    role key from the context (participants, responsables…)
 *   item_address address key from the context (secretariat…)
 *   permission   "F_ID@scope": holders of the permission; they may opt out
 *   role         "group_id@scope": holders of an organigramme role
 *   group        global group id
 *   member       P_ID
 *   address      fixed e-mail address
 */
class NotificationEngine
{
    /** Queue event key of messages written in Communication ▸ Écrire un message. */
    public const COMPOSED = 'message.libre';

    /** Queue event key of Communication ▸ Alerte. */
    public const ALERT = 'message.alerte';

    public function __construct(
        private readonly NotificationService $mail,
        private readonly NotificationSubscriptionService $subscriptions,
        private readonly PermissionResolver $permissions,
    ) {}

    /** Raise an event. Returns the number of mails queued. */
    public function raise(string $event, NotificationContext $context): int
    {
        if (! $this->mail->isMailAllowed()) {
            return 0;
        }

        $notifications = DB::table('ob_notification as n')
            ->join('ob_notification_template as t', 't.id', '=', 'n.template_id')
            ->where('n.event_key', $event)->where('n.is_active', true)
            ->get(['n.id', 't.subject', 't.body_html', 't.body_text']);

        $queued = 0;
        foreach ($notifications as $notification) {
            foreach ($this->recipients((int) $notification->id, $context) as $recipient) {
                $this->queue($event, $notification, $context, $recipient);
                $queued++;
            }
        }

        return $queued;
    }

    /**
     * A message written by a member (Communication ▸ Écrire un message): the
     * body is used as a template (##destinataire.prenom## etc. work), wrapped
     * in the layout and queued like any notification. Returns mails queued.
     *
     * @param  list<int>  $personIds
     */
    public function compose(array $personIds, string $subject, string $bodyHtml, User $sender, string $event = self::COMPOSED): int
    {
        if (! $this->mail->isMailAllowed() || $personIds === []) {
            return 0;
        }

        $context = new NotificationContext($sender, 'message', null);
        $template = (object) ['id' => null, 'subject' => $subject, 'body_html' => $bodyHtml, 'body_text' => null];
        $queued = 0;
        $seen = [];
        $people = DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->whereIn('p.P_ID', $personIds)->whereNotNull('p.P_EMAIL')->where('p.P_EMAIL', '<>', '')
            ->orderBy('p.P_NOM')->get(['p.P_ID', 'p.P_EMAIL', 'p.P_PRENOM', 'p.P_NOM', 's.S_CODE']);
        foreach ($people as $p) {
            $email = strtolower(trim((string) $p->P_EMAIL));
            if (isset($seen[$email])) {
                continue;
            }
            $seen[$email] = true;
            $this->queue($event, $template, $context, ['person_id' => (int) $p->P_ID, 'email' => trim((string) $p->P_EMAIL),
                'first_name' => (string) $p->P_PRENOM, 'last_name' => mb_strtoupper((string) $p->P_NOM), 'section' => (string) $p->S_CODE]);
            $queued++;
        }

        return $queued;
    }

    /**
     * Render a template with sample or real data, wrapped in the layout.
     *
     * @param  array{person_id: ?int, email: string, first_name: string, last_name: string, section?: string}|null  $recipient
     * @return array{subject: string, html: string, text: string}
     */
    public function render(string $subject, string $bodyHtml, ?string $bodyText, NotificationContext $context, ?array $recipient = null, ?stdClass $layout = null): array
    {
        $tags = array_merge($this->commonTags($context), $context->tags, [
            'destinataire.prenom' => $recipient['first_name'] ?? '',
            'destinataire.nom' => $recipient['last_name'] ?? '',
            'destinataire.section' => $recipient['section'] ?? '',
            'destinataire.email' => $recipient['email'] ?? '',
        ]);

        $body = TemplateRenderer::render($bodyHtml, $tags, $context->lists, html: true);
        $text = trim((string) $bodyText) !== ''
            ? TemplateRenderer::render((string) $bodyText, $tags, $context->lists, html: false)
            : TemplateRenderer::toText($body);
        $layout = clone ($layout ?? $this->layout());

        // Layout parts may use the common tags too.
        foreach (['header_html', 'signature_html', 'footer_html'] as $part) {
            $layout->{$part} = filled($layout->{$part} ?? null) ? TemplateRenderer::render((string) $layout->{$part}, $tags, [], html: true) : null;
        }

        $html = view('mail.notification', [
            'body' => $body,
            'layout' => $layout,
            'logo' => $this->logoUrl($layout),
            'organisation' => $tags['organisation.nom'],
        ])->render();

        $footer = TemplateRenderer::toText((string) ($layout->signature_html ?? '').'<br>'.(string) ($layout->footer_html ?? ''));

        return [
            'subject' => trim(str_replace(["\r", "\n"], ' ', TemplateRenderer::render($subject, $tags, $context->lists, html: false))),
            'html' => $html,
            'text' => trim($text."\n\n".$footer),
        ];
    }

    public function layout(): stdClass
    {
        return DB::table('ob_notification_layout')->orderBy('id')->first()
            ?? (object) ['header_html' => null, 'footer_html' => null, 'signature_html' => null, 'accent_color' => '#2B2350', 'show_logo' => true];
    }

    // ── Recipients ────────────────────────────────────────────────────────────

    /**
     * @return list<array{person_id: ?int, email: string, first_name: string, last_name: string, section?: string}>
     */
    public function recipients(int $notificationId, NotificationContext $context): array
    {
        /** @var array<int, ?int> $people P_ID => opt-out type (null: always) */
        $people = [];
        $addresses = [];
        $always = function (iterable $ids) use (&$people): void {
            foreach ($ids as $id) {
                $people[(int) $id] = null;
            }
        };

        foreach (DB::table('ob_notification_target')->where('notification_id', $notificationId)->get() as $target) {
            $value = (string) $target->value;
            switch ($target->type) {
                case 'item_role':
                    $always($context->roles[$value] ?? []);
                    break;
                case 'item_address':
                    array_push($addresses, ...($context->addresses[$value] ?? []));
                    break;
                case 'member':
                    $always([(int) $value]);
                    break;
                case 'address':
                    $addresses[] = $value;
                    break;
                case 'group':
                    $always(DB::table('pompier')->where('P_OLD_MEMBER', 0)
                        ->where(fn ($q) => $q->where('GP_ID', (int) $value)->orWhere('GP_ID2', (int) $value)
                            ->orWhereExists(fn ($s) => $s->from('ob_personnel_group as g')->whereColumn('g.person_id', 'pompier.P_ID')->where('g.group_id', (int) $value)))
                        ->pluck('P_ID'));
                    break;
                case 'role':
                    [$roleId, $scope] = array_pad(explode('@', $value, 2), 2, 'section');
                    $sections = $context->scopes[$scope]['sections'] ?? [];
                    if ($sections !== []) {
                        $always(DB::table('ob_user_assignment')->where('group_id', (int) $roleId)->whereIn('section_id', $sections)->pluck('person_id'));
                    }
                    break;
                case 'permission':
                    [$fid, $scope] = array_pad(explode('@', $value, 2), 2, 'section');
                    if (isset($context->scopes[$scope]) && $context->scopes[$scope]['sections'] !== []) {
                        foreach ($this->holders((int) $fid, $context->scopes[$scope]['sections'], $context->scopes[$scope]['at']) as $pid) {
                            if (! array_key_exists($pid, $people)) {
                                $people[$pid] = (int) $fid;
                            }
                        }
                    }
                    break;
            }
        }

        $out = [];
        $seen = [];
        $rows = DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->whereIn('p.P_ID', array_keys($people))
            ->whereNotNull('p.P_EMAIL')->where('p.P_EMAIL', '<>', '')
            ->get(['p.P_ID', 'p.P_EMAIL', 'p.P_PRENOM', 'p.P_NOM', 's.S_CODE']);
        foreach ($rows as $p) {
            $optOut = $people[(int) $p->P_ID] ?? null;
            $email = strtolower(trim((string) $p->P_EMAIL));
            if (isset($seen[$email]) || ($optOut !== null && ! $this->subscriptions->wants((int) $p->P_ID, $optOut))) {
                continue;
            }
            $seen[$email] = true;
            $out[] = ['person_id' => (int) $p->P_ID, 'email' => trim((string) $p->P_EMAIL),
                'first_name' => (string) $p->P_PRENOM, 'last_name' => mb_strtoupper((string) $p->P_NOM), 'section' => (string) $p->S_CODE];
        }
        foreach ($addresses as $address) {
            $email = strtolower(trim($address));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && ! isset($seen[$email])) {
                $seen[$email] = true;
                $out[] = ['person_id' => null, 'email' => trim($address), 'first_name' => '', 'last_name' => ''];
            }
        }

        return $out;
    }

    /**
     * Active internal members attached to $sections (home section, secondary
     * membership or role) who hold $fid in section $at.
     *
     * @param  list<int>  $sections
     * @return list<int>
     */
    public function holders(int $fid, array $sections, int $at): array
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

        $out = [];
        foreach (User::whereIn('P_ID', $ids)->get() as $user) {
            if ($this->permissions->allows($user, $fid, $at)) {
                $out[] = (int) $user->P_ID;
            }
        }

        return $out;
    }

    // ── Queue ─────────────────────────────────────────────────────────────────

    /** @param  array{person_id: ?int, email: string, first_name: string, last_name: string, section?: string}  $recipient */
    private function queue(string $event, stdClass $notification, NotificationContext $context, array $recipient): void
    {
        $mail = $this->render((string) $notification->subject, (string) $notification->body_html, $notification->body_text, $context, $recipient);
        $sender = $context->sender;

        $id = DB::table('ob_mail_queue')->insertGetId([
            'notification_id' => $notification->id,
            'event_key' => $event,
            'item_type' => $context->itemType,
            'item_id' => $context->itemId,
            'person_id' => $recipient['person_id'],
            'recipient' => $recipient['email'],
            'recipient_name' => trim($recipient['first_name'].' '.$recipient['last_name']) ?: null,
            'from_name' => $sender !== null ? trim($sender->P_PRENOM.' '.mb_strtoupper((string) $sender->P_NOM)) : null,
            'from_email' => $sender !== null && $sender->P_EMAIL ? (string) $sender->P_EMAIL : null,
            'subject' => mb_substr($mail['subject'], 0, 255),
            'body_html' => $mail['html'],
            'body_text' => $mail['text'],
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        SendQueuedMail::dispatch($id)->afterCommit();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return array<string, string> */
    private function commonTags(NotificationContext $context): array
    {
        $organisation = '';
        try {
            $organisation = (string) (app(OrganisationSetupService::class)->identity()['organisation_name'] ?? '');
        } catch (\Throwable) {
            // configuration table unavailable: fall back on the app name
        }
        $sender = $context->sender;

        return [
            'organisation.nom' => $organisation !== '' ? $organisation : (string) config('app.name'),
            'emetteur.nom' => $sender !== null ? trim($sender->P_PRENOM.' '.mb_strtoupper((string) $sender->P_NOM)) : '',
            'date.jour' => now()->format('d/m/Y'),
        ];
    }

    private function logoUrl(stdClass $layout): ?string
    {
        if (! $layout->show_logo) {
            return null;
        }
        try {
            $path = (string) DB::table('configuration')->where('ID', 71)->value('VALUE');
        } catch (\Throwable) {
            return null;
        }

        return $path !== '' && Storage::disk('public')->exists($path) ? url(Storage::disk('public')->url($path)) : null;
    }
}
