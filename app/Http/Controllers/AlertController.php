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

use App\Services\FeatureService;
use App\Services\MessageComposerService;
use App\Services\NotificationEngine;
use App\Services\NotificationService;
use App\Services\SectionScopeService;
use App\Support\Notifications\EmailHtmlSanitizer;
use App\Support\Typography;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Communication ▸ Alerte (legacy alerte_create.php / alerte_send.php): an
 * e-mail or SMS to every member of a section and its subsections, optionally
 * narrowed to a competence and/or an availability date. No recipient limit.
 * Permission 43; SMS also needs 23.
 */
class AlertController extends Controller
{
    /** Availability dates offered: today and the next 14 days. */
    private const DAYS = 15;

    public function __construct(
        private readonly MessageComposerService $composer,
        private readonly SectionScopeService $scope,
        private readonly FeatureService $features,
    ) {}

    public function create(Request $request, NotificationService $notifications): View
    {
        $user = $request->user();
        $sections = $this->sections();
        $section = (int) ($request->query('section') ?? $user->P_SECTION ?? 0);
        if (! in_array($section, array_column($sections, 'S_ID'), true)) {
            $section = (int) ($sections[0]['S_ID'] ?? 0);
        }

        return view('communication.alert', [
            'sections' => $sections,
            'section' => $section,
            'competences' => $this->features->isEnabled('competences')
                ? DB::table('poste as p')->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
                    ->orderBy('e.EQ_ORDER')->orderBy('p.PS_ORDER')->get(['p.PS_ID', 'p.DESCRIPTION', 'e.EQ_NOM'])->groupBy('EQ_NOM')
                : collect(),
            'dates' => $this->features->isEnabled('disponibilites')
                ? collect(range(0, self::DAYS - 1))->map(fn ($i) => now()->addDays($i))
                : collect(),
            'count' => count($this->composer->alertRecipients($section)),
            'body' => '<p>Bonjour ##destinataire.prenom##,</p><p></p><p>'
                .e(__('message.compose_signature', ['name' => trim($user->P_PRENOM.' '.mb_strtoupper((string) $user->P_NOM))])).'</p>',
            'canSms' => $user->hasPermission(23) && $notifications->isSmsAllowed(),
            'mailAllowed' => $notifications->isMailAllowed(),
            'smsChars' => MessageComposerService::MAX_SMS_CHARS,
        ]);
    }

    /** Live recipient count for the chosen filters (JSON). */
    public function count(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        return response()->json(['count' => count($this->composer->alertRecipients(...$filters))]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['mail', 'sms'])],
            'subject' => ['required_if:mode,mail', 'nullable', 'string', 'max:255'],
            'body_html' => ['required_if:mode,mail', 'nullable', 'string', 'max:200000'],
            'sms_text' => ['required_if:mode,sms', 'nullable', 'string', 'max:'.MessageComposerService::MAX_SMS_CHARS],
        ]);
        $ids = $this->composer->alertRecipients(...$this->filters($request));
        $user = $request->user();

        if ($ids === []) {
            return back()->withInput()->with('error', __('message.alert_nobody'));
        }

        if ($data['mode'] === 'sms') {
            abort_unless($user->hasPermission(23), 403);
            $result = $this->composer->sendSms($ids, (string) $data['sms_text'], $user);
            $key = 'message.compose_sms_sent';
        } else {
            $result = $this->composer->sendMail($ids, (string) $data['subject'], EmailHtmlSanitizer::clean((string) $data['body_html']), $user, NotificationEngine::ALERT);
            $key = 'message.compose_mail_sent';
        }

        $message = trans_choice($key, $result['sent'], ['count' => $result['sent']]);
        if ($result['skipped'] > 0) {
            $message .= ' '.trans_choice('message.compose_skipped', $result['skipped'], ['count' => $result['skipped']]);
        }

        return redirect()->route('communication.alert', ['section' => $request->input('section')])
            ->with($result['sent'] > 0 ? 'success' : 'warning', $message);
    }

    /**
     * Sections the member may alert, in tree order.
     *
     * @return list<array{S_ID: int, label: string, depth: int}>
     */
    private function sections(): array
    {
        $options = $this->scope->options(ignoreChosen: true);
        if ($options === []) {
            $root = DB::table('section')->where('S_ID', 0)->first(['S_ID', 'S_CODE', 'S_DESCRIPTION']);

            return $root === null ? [] : [['S_ID' => 0, 'label' => Typography::join($root->S_CODE, $root->S_DESCRIPTION), 'depth' => 0]];
        }

        return array_map(fn ($o) => [
            'S_ID' => (int) $o['S_ID'],
            'label' => Typography::join($o['S_CODE'], $o['S_DESCRIPTION']),
            'depth' => (int) $o['depth'],
        ], $options);
    }

    /** @return array{0: int, 1: ?int, 2: ?string} section, competence, date */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'section' => ['required', 'integer'],
            'competence' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return [
            (int) $data['section'],
            ! empty($data['competence']) ? (int) $data['competence'] : null,
            ! empty($data['date']) ? $data['date'] : null,
        ];
    }
}
