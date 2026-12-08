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

namespace App\Http\Controllers;

use App\Services\ContextStore;
use App\Services\PermissionResolver;
use App\Services\SectionScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Switches the active section / role context used by the section-scoped
 * permission resolver ({@see PermissionResolver}) and the data isolation
 * layer ({@see SectionScopeService}). Stored in {@see ContextStore}.
 */
class ContextController extends Controller
{
    public function __construct(
        private readonly PermissionResolver $resolver,
        private readonly SectionScopeService $sectionScope,
        private readonly ContextStore $context,
    ) {}

    /** Set the active section; '' or 'home' clears it back to the home section. */
    public function section(Request $request): RedirectResponse
    {
        $sId = $request->string('s')->toString();

        if ($sId === '' || $sId === 'home' || $sId === 'all') {
            $this->context->forget(ContextStore::SECTION);
        } else {
            abort_unless($this->sectionScope->canChoose((int) $sId), 403);
            $this->context->put(ContextStore::SECTION, (int) $sId);
        }

        // Changing the section invalidates a role filter scoped to the old one.
        $this->context->forget(ContextStore::ROLE);

        return back();
    }

    /** Set the active role filter; '' or 'all' clears it (all roles). */
    public function role(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rId = $request->string('r')->toString();

        if ($rId === '' || $rId === 'all') {
            $this->context->forget(ContextStore::ROLE);
        } else {
            $allowed = $this->resolver->userRoles($user, $this->resolver->activeSectionId($user))
                ->pluck('id')->map(fn ($v) => (int) $v)->all();
            abort_unless(in_array((int) $rId, $allowed, true), 403);
            $this->context->put(ContextStore::ROLE, (int) $rId);
        }

        return back();
    }
}
