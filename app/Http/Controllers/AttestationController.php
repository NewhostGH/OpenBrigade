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
use App\Services\MemberLetterService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Attestations as PDFs on the section letterhead (legacy pdf_attestation_formation.php, pdf_attestation_fiscale.php,
 * pdf_document.php modes 19 and 20).
 */
class AttestationController extends Controller
{
    public function __construct(private readonly AttestationService $attestations) {}

    /**
     * Training attestations of an activity: all participants (permission 15
     * in its section) or ?pid= one (also the member, or permission 4 / 48 in
     * their section).
     */
    public function event(Request $request, string $code): Response
    {
        $event = DB::table('evenement')->where('E_CODE', (int) $code)->first(['E_CODE', 'S_ID', 'TE_CODE']);
        abort_if($event === null || $event->TE_CODE !== 'FOR', 404);
        $pid = $request->filled('pid') ? (int) $request->query('pid') : null;
        $user = $request->user();

        $allowed = $user->hasPermissionInSection(15, (int) $event->S_ID)
            || ($pid !== null && $this->mayReadTraining($user, $pid));
        abort_unless($allowed, 403);

        return $this->respond($this->attestations->forEvent((int) $code, $pid));
    }

    /** Attestation of a profile training record. */
    public function record(Request $request, int $record): Response
    {
        $pid = DB::table('personnel_formation')->where('PF_ID', $record)->value('P_ID');
        abort_if($pid === null, 404);
        abort_unless($this->mayReadTraining($request->user(), (int) $pid), 403);

        return $this->respond($this->attestations->forRecord($record));
    }

    /**
     * Fiscal attestation of the dues paid in a year: the member, or
     * permission 59 in their section. Blocked by unresolved rejections or for
     * a former member, except with permission 159 (legacy).
     */
    public function fiscal(Request $request, int $personnel): Response|RedirectResponse
    {
        $user = $request->user();
        $section = (int) DB::table('pompier')->where('P_ID', $personnel)->value('P_SECTION');
        abort_unless((int) $user->P_ID === $personnel || $user->hasPermissionInSection(59, $section), 403);
        $year = (int) $request->query('year', now()->year - 1);

        if ($this->attestations->fiscalBlocked($personnel, $year) && ! $user->hasPermissionInSection(159, $section)) {
            return back()->with('error', __('attestation.fiscal_blocked', ['year' => $year]));
        }

        return $this->respond($this->attestations->fiscal($personnel, $year));
    }

    /** Membership receipt: the member, or permission 59 in their section (legacy pdf_document.php mode 19). */
    public function membership(Request $request, int $personnel): Response
    {
        $this->authorizeDues($request->user(), $personnel);

        return $this->respond($this->attestations->membership($personnel));
    }

    /** Invoice of one dues payment, same access (legacy pdf_document.php mode 20). */
    public function duesInvoice(Request $request, int $personnel, int $payment): Response
    {
        $this->authorizeDues($request->user(), $personnel);

        return $this->respond($this->attestations->duesInvoice($personnel, $payment));
    }

    /**
     * The document as a PDF download; nothing to print is a 404.
     *
     * @param  array<string, mixed>  $document
     */
    private function respond(array $document): Response
    {
        abort_if($document['pages'] === [], 404);

        return app(PdfService::class)->download($this->attestations->pdf($document), (string) $document['filename']);
    }

    /** Letter to a new member, from the template of Modèles de documents; same access (legacy pdf_courrier_nouvel_adherent.php). */
    public function welcomeLetter(Request $request, int $personnel, MemberLetterService $letters): Response
    {
        $this->authorizeDues($request->user(), $personnel);
        $document = $letters->pdf($personnel);
        abort_if($document === null, 404);

        return app(PdfService::class)->download($document['bytes'], $document['filename']);
    }

    private function authorizeDues(User $user, int $personId): void
    {
        $section = DB::table('pompier')->where('P_ID', $personId)->value('P_SECTION');
        abort_if($section === null, 404);
        abort_unless((int) $user->P_ID === $personId || $user->hasPermissionInSection(59, (int) $section), 403);
    }

    private function mayReadTraining(User $user, int $personId): bool
    {
        if ((int) $user->P_ID === $personId) {
            return true;
        }
        $section = (int) DB::table('pompier')->where('P_ID', $personId)->value('P_SECTION');

        return $user->hasPermissionInSection(4, $section) || $user->hasPermissionInSection(48, $section);
    }
}
