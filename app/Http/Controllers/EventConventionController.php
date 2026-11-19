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
use App\Services\ConventionService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/**
 * Activité ▸ Convention (#14, legacy pdf_document.php modes 6 and 26): the
 * activity's editable convention text and its PDF, unsigned or signed.
 */
class EventConventionController extends Controller
{
    public function __construct(private readonly ConventionService $conventions) {}

    /** Whether the activity prints a convention and $user may prepare it (legacy granted_event). */
    public static function allowed(User $user, stdClass $event): bool
    {
        if (! app(ConventionService::class)->applies($event)) {
            return false;
        }
        $chief = (int) $event->E_CHEF === (int) $user->P_ID
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $user->P_ID])->exists();

        return $chief || $user->hasPermissionInSection(15, (int) $event->S_ID);
    }

    public function show(Request $request, int $code): View
    {
        $event = $this->event($request, $code);
        $key = $this->conventions->templateKey($event);

        return view('convention.show', [
            'event' => $event,
            'body' => $this->conventions->body($event),
            'saved' => $this->conventions->saved($code),
            'templateName' => $this->conventions->template($key, (int) $event->S_ID)->name ?? $key,
            'hasSignature' => $this->conventions->hasSignature((int) $event->S_ID),
        ]);
    }

    public function update(Request $request, int $code): RedirectResponse
    {
        $this->event($request, $code);
        $data = $request->validate(['body_html' => ['required', 'string', 'max:200000']]);
        $this->conventions->save($code, $data['body_html'], $request->user());

        return redirect()->route('event.convention', $code)->with('success', __('convention.saved'));
    }

    public function reset(Request $request, int $code): RedirectResponse
    {
        $this->event($request, $code);
        $this->conventions->reset($code);

        return redirect()->route('event.convention', $code)->with('success', __('convention.reset_done'));
    }

    public function pdf(Request $request, int $code, PdfService $pdf): Response
    {
        $document = $this->conventions->pdf($this->event($request, $code), $request->boolean('signed'));

        return $pdf->download($document['bytes'], $document['filename']);
    }

    private function event(Request $request, int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null, 404);
        abort_unless(self::allowed($request->user(), $event), 403);

        return $event;
    }
}
