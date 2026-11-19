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
use App\Services\LoginBannerService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Login banner: admin form (Sécurité ▸ Bandeau de connexion) and the read-once
 * notice page members land on when acknowledgement is required. Legacy:
 * specific_info.php.
 */
class LoginBannerController extends Controller
{
    public function __construct(private LoginBannerService $banner) {}

    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'text' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->boolean('active'))],
            'level' => ['required', Rule::in(LoginBannerService::LEVELS)],
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
        ]);

        $this->banner->save([
            'active' => $request->boolean('active'),
            'text' => (string) ($validated['text'] ?? ''),
            'level' => $validated['level'],
            'start' => $validated['start'] ?? null,
            'end' => $validated['end'] ?? null,
            'acknowledge' => $request->boolean('acknowledge'),
        ], $request->boolean('force_reread'));

        Audit::activity('BANNER_EDIT');

        return redirect()->route('admin.security', ['tab' => 'banner'])
            ->with('success', __('admin.security.banner_saved'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $visible = $this->banner->visible();
        if ($visible === null) {
            return redirect()->route('dashboard');
        }

        /** @var User $user */
        $user = $request->user();
        $readAt = DB::table('pompier')->where('P_ID', $user->P_ID)->value('P_ACCEPT_DATE2');
        $mustRead = $this->banner->needsAcknowledgement((int) $user->P_ID);

        return view('auth.notice', ['banner' => $visible, 'readAt' => $mustRead ? null : $readAt]);
    }

    public function accept(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->banner->acknowledge((int) $user->P_ID);
        Audit::activity('BANNER_ACCEPT');

        return redirect()->route('dashboard');
    }
}
