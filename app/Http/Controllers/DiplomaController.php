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

use App\Services\DiplomaService;
use App\Services\PdfService;
use App\Services\TrainingResultService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Diplomas (#8): printing from a training activity and a member's duplicata (legacy
 * pdf_diplome.php), drawn from the competence's model of Modèles de documents (#118).
 */
class DiplomaController extends Controller
{
    public function __construct(
        private readonly DiplomaService $diplomas,
    ) {}

    // ── Printing ─────────────────────────────────────────────────────────────

    /** Diplomas of a training activity (legacy pdf_diplome.php modes 1 to 4). */
    public function print(Request $request, int $code, string $mode, PdfService $pdf): Response
    {
        $event = $this->event($code);
        abort_unless(in_array($mode, $this->diplomas->modes($event), true), 404);
        abort_unless($this->diplomas->canPrint($request->user(), $event), 403);
        $document = $this->diplomas->pdf($event, $mode, null, $request->user());

        return $pdf->download($document['bytes'], $document['filename']);
    }

    /** A member's duplicata (preview mode): their own, or with the print permission. */
    public function duplicata(Request $request, int $personnel, int $code, PdfService $pdf): Response
    {
        $event = $this->event($code);
        $user = $request->user();
        abort_unless(in_array('preview', $this->diplomas->modes($event), true) || in_array('full', $this->diplomas->modes($event), true), 404);
        abort_unless($personnel === (int) $user->P_ID || $this->diplomas->canPrint($user, $event), 403);
        $document = $this->diplomas->pdf($event, 'preview', $personnel, $user);

        return $pdf->download($document['bytes'], $document['filename']);
    }

    private function event(int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null || ! app(TrainingResultService::class)->applies($event), 404);

        return $event;
    }

    /**
     * Levels the user may edit: national (permission 54 at the root), and the
     * sections where they hold 54, for a competence that is not national.
     *
     * @return array<int, string>
     */
}
