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

use App\Exceptions\UploadRejectedException;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Files attached to members, vehicles, equipment and activities (#125). */
class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function store(Request $request, string $kind, int $id): RedirectResponse
    {
        abort_unless($this->attachments->canManage($request->user(), $kind, $id), 403);
        $request->validate(['files' => ['required', 'array', 'max:10'], 'files.*' => ['file'], 'security' => ['nullable', 'integer']]);

        try {
            $count = $this->attachments->upload($kind, $id, $request->file('files'), (int) $request->input('security', 1), $request->user());
        } catch (UploadRejectedException $e) {
            return redirect()->to($this->attachments->recordUrl($kind, $id))->with('error', $e->getMessage());
        }

        return redirect()->to($this->attachments->recordUrl($kind, $id))->with('success', trans_choice('attachments.uploaded', $count, ['count' => $count]));
    }

    public function download(Request $request, int $doc): BinaryFileResponse
    {
        $document = $this->attachments->document($doc);
        abort_if($document === null || ! $this->attachments->canDownload($request->user(), $document), 404);
        $path = $this->attachments->path($document);
        abort_if($path === null, 404, __('attachments.missing'));

        // PDFs and images open in the browser, the rest downloads (legacy showfile.php).
        $inline = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);

        return response()->file($path, ['Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.addslashes((string) $document->D_NAME).'"']);
    }

    /** Old showfile.php links (e-mails, bookmarks): find the file and send to its native URL. */
    public function legacy(Request $request): RedirectResponse
    {
        $file = basename((string) $request->query('file', ''));
        foreach (['pompier' => 'personnel', 'vehicule' => 'vehicule', 'materiel' => 'materiel', 'evenement' => 'evenement', 'victime' => 'victime'] as $param => $kind) {
            $id = (int) $request->query($param, 0);
            if ($id > 0 && $file !== '') {
                $docId = DB::table('document')->where(AttachmentService::KINDS[$kind]['column'], $id)->where('D_NAME', $file)->value('D_ID');

                return $docId ? redirect()->route('attachment.download', (int) $docId) : redirect()->to($this->attachments->recordUrl($kind, $id));
            }
        }
        if ((int) $request->query('message', 0) > 0) {
            return redirect()->route('message.file', (int) $request->query('message'));
        }

        return redirect()->route('document.index');
    }

    public function update(Request $request, int $doc): RedirectResponse
    {
        [$document, $kind, $id] = $this->managed($request, $doc);
        $this->attachments->setSecurity($document, (int) $request->validate(['security' => ['required', 'integer']])['security']);

        return redirect()->to($this->attachments->recordUrl($kind, $id))->with('success', __('attachments.updated'));
    }

    public function destroy(Request $request, int $doc): RedirectResponse
    {
        [$document, $kind, $id] = $this->managed($request, $doc);
        $this->attachments->delete($document);

        return redirect()->to($this->attachments->recordUrl($kind, $id))->with('success', __('attachments.deleted'));
    }

    /** @return array{0: stdClass, 1: string, 2: int} */
    private function managed(Request $request, int $doc): array
    {
        $document = $this->attachments->document($doc);
        abort_if($document === null, 404);
        [$kind, $id] = $this->attachments->owner($document);
        abort_if($kind === null, 404);
        abort_unless($this->attachments->canManage($request->user(), $kind, $id), 403);

        return [$document, $kind, $id];
    }
}
