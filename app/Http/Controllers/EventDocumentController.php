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

use App\Models\User;
use App\Services\AttestationService;
use App\Services\EventDocumentService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Documents of an activity (legacy pdf_document.php) as PDFs on the
 * section letterhead. Kinds and their audience come from
 * EventDocumentService::KINDS.
 */
class EventDocumentController extends Controller
{
    public function __construct(private readonly EventDocumentService $documents) {}

    /**
     * A manager (activity responsable, or permission 15 in its section) gets
     * every page, or ?pid= one; a participant gets their own page of the
     * kinds open to members.
     */
    public function show(Request $request, int $code, string $kind): Response
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null || ! in_array($kind, $this->documents->kinds($event), true), 404);
        $user = $request->user();
        $pid = $request->filled('pid') ? (int) $request->query('pid') : null;

        if (! self::manages($user, $event)) {
            abort_unless(EventDocumentService::KINDS[$kind]['who'] === 'member' && self::participates($user, $event), 403);
            $pid = (int) $user->P_ID;
        }
        $data = $this->documents->document($kind, $event, $pid);
        abort_if($data['pages'] === [], 404);

        return app(PdfService::class)->download(app(AttestationService::class)->pdf($data), (string) $data['filename']);
    }

    /**
     * Entries of the activity's « Documents » menu for this user.
     *
     * @return list<array{kind: string, label: string, url: string, icon: string}>
     */
    public static function menu(User $user, object $event): array
    {
        $manager = self::manages($user, $event);
        $member = ! $manager && self::participates($user, $event);
        $entries = [];
        foreach (app(EventDocumentService::class)->kinds($event) as $kind) {
            $open = EventDocumentService::KINDS[$kind]['who'] === 'member';
            if ($manager || ($member && $open)) {
                $entries[] = [
                    'kind' => $kind,
                    'label' => __('event_documents.'.$kind.($manager ? '.label' : '.label_own')),
                    'url' => route('event.document', [$event->E_CODE, $kind]),
                    'icon' => EventDocumentService::KINDS[$kind]['icon'],
                ];
            }
        }

        return $entries;
    }

    private static function manages(User $user, object $event): bool
    {
        return (int) $event->E_CHEF === (int) $user->P_ID
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $user->P_ID])->exists()
            || $user->hasPermissionInSection(15, (int) $event->S_ID);
    }

    private static function participates(User $user, object $event): bool
    {
        return DB::table('evenement_participation')->where(['E_CODE' => $event->E_CODE, 'P_ID' => $user->P_ID])->exists();
    }
}
