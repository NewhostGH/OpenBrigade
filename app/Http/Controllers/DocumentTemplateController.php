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

namespace App\Http\Controllers;

use App\Services\MemberLetterService;
use App\Support\Audit;
use App\Support\Documents\DefaultDocumentTemplates;
use App\Support\Notifications\EmailHtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/**
 * Administration ▸ Modèles de documents (#14): the convention texts that
 * eBrigade hardcoded in config_doc.php and the letter to a new member (#127),
 * editable with ##tags##.
 */
class DocumentTemplateController extends Controller
{
    /** Conventions tab (permission 14); with diplomas only (54), go to that tab. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission(14)) {
            abort_unless($user->hasPermission(54), 403);

            return redirect()->route('admin.diplomas');
        }

        return view('admin.document-templates.index', [
            'templates' => DB::table('ob_document_template')->orderBy('name')->get(),
        ]);
    }

    public function edit(string $key): View
    {
        return view('admin.document-templates.edit', [
            'template' => $this->template($key),
            // Tags of the editor's picker: the member's for the letter, else the activity's.
            'tags' => $key === MemberLetterService::TEMPLATE ? [MemberLetterService::TAGS, []] : null,
        ]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $this->template($key);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'body_html' => ['required', 'string', 'max:200000'],
        ]);
        DB::table('ob_document_template')->where('key', $key)->update([
            'name' => $data['name'], 'body_html' => EmailHtmlSanitizer::clean($data['body_html']),
            'updated_by' => (int) $request->user()->P_ID, 'updated_at' => now(),
        ]);
        Audit::activity('document_template.updated', ['key' => $key]);

        return redirect()->route('admin.document-templates.edit', $key)->with('success', __('convention.templates.saved'));
    }

    public function reset(Request $request, string $key): RedirectResponse
    {
        $this->template($key);
        $default = DefaultDocumentTemplates::all()[$key] ?? null;
        abort_if($default === null, 404);
        DB::table('ob_document_template')->where('key', $key)->update([
            'name' => $default['name'], 'body_html' => $default['body'], 'updated_by' => (int) $request->user()->P_ID, 'updated_at' => now(),
        ]);
        Audit::activity('document_template.reset', ['key' => $key]);

        return redirect()->route('admin.document-templates.edit', $key)->with('success', __('convention.templates.reset_done'));
    }

    private function template(string $key): stdClass
    {
        $template = DB::table('ob_document_template')->where('key', $key)->first();
        abort_if($template === null, 404);

        return $template;
    }
}
