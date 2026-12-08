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

namespace App\Http\Controllers;

use App\Services\MessageComposerService;
use App\Services\NotificationService;
use App\Support\Notifications\EmailHtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Communication ▸ Écrire un message (legacy mail_create.php, mail_send.php,
 * mail_create_input.php). Permission 43; SMS also needs 23.
 */
class MessageComposeController extends Controller
{
    public function __construct(private readonly MessageComposerService $composer) {}

    /**
     * The compose page. Pre-filled from a selection: legacy forms post
     * SelectionMail (comma-separated P_IDs); links pass ?to=1,2,3 or ?event=.
     */
    public function create(Request $request, NotificationService $notifications): View
    {
        $raw = (string) ($request->input('SelectionMail') ?? $request->query('to', ''));
        $ids = array_values(array_filter(array_map('intval', explode(',', $raw))));

        $subject = '';
        if ($request->filled('event')) {
            $event = DB::table('evenement')->where('E_CODE', (int) $request->query('event'))->first(['E_CODE', 'E_LIBELLE']);
            if ($event !== null) {
                $ids = DB::table('evenement_participation')->where('E_CODE', $event->E_CODE)->distinct()->pluck('P_ID')->map(fn ($v) => (int) $v)->all();
                $subject = (string) $event->E_LIBELLE;
            }
        }

        $user = $request->user();

        return view('communication.compose', [
            'recipients' => $ids !== [] ? $this->composer->members(ids: $ids) : collect(),
            'subject' => $subject,
            'body' => '<p>Bonjour ##destinataire.prenom##,</p><p></p><p>'
                .e(__('message.compose_signature', ['name' => trim($user->P_PRENOM.' '.mb_strtoupper((string) $user->P_NOM))])).'</p>',
            'canSms' => $user->hasPermission(23) && $notifications->isSmsAllowed(),
            'mailAllowed' => $notifications->isMailAllowed(),
            'limits' => [
                'mail' => MessageComposerService::MAX_MAIL_RECIPIENTS,
                'sms' => MessageComposerService::MAX_SMS_RECIPIENTS,
                'smsChars' => MessageComposerService::MAX_SMS_CHARS,
                'confirm' => MessageComposerService::CONFIRM_ABOVE,
            ],
        ]);
    }

    /** Recipient autocomplete (JSON). */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json($this->composer->members($q)->values());
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['mail', 'sms'])],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['integer'],
            'subject' => ['required_if:mode,mail', 'nullable', 'string', 'max:255'],
            'body_html' => ['required_if:mode,mail', 'nullable', 'string', 'max:200000'],
            'sms_text' => ['required_if:mode,sms', 'nullable', 'string', 'max:'.MessageComposerService::MAX_SMS_CHARS],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['recipients'])));
        $user = $request->user();

        if ($data['mode'] === 'sms') {
            abort_unless($user->hasPermission(23), 403);
            if (count($ids) > MessageComposerService::MAX_SMS_RECIPIENTS) {
                return back()->withInput()->with('error', __('message.compose_too_many', ['max' => MessageComposerService::MAX_SMS_RECIPIENTS]));
            }
            $result = $this->composer->sendSms($ids, (string) $data['sms_text'], $user);
            $key = 'message.compose_sms_sent';
        } else {
            if (count($ids) > MessageComposerService::MAX_MAIL_RECIPIENTS) {
                return back()->withInput()->with('error', __('message.compose_too_many', ['max' => MessageComposerService::MAX_MAIL_RECIPIENTS]));
            }
            $result = $this->composer->sendMail($ids, (string) $data['subject'], EmailHtmlSanitizer::clean((string) $data['body_html']), $user);
            $key = 'message.compose_mail_sent';
        }

        $message = trans_choice($key, $result['sent'], ['count' => $result['sent']]);
        if ($result['skipped'] > 0) {
            $message .= ' '.trans_choice('message.compose_skipped', $result['skipped'], ['count' => $result['skipped']]);
        }

        return redirect()->route('communication.compose')->with($result['sent'] > 0 ? 'success' : 'warning', $message);
    }
}
