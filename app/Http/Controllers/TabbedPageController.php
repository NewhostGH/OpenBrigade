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

use App\Routing\TabbedPages;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A tabbed page whose tabs have their own controller actions (routes/redirects.php): ?tab=<key>
 * runs that action, through its extra middleware (permissions, features). The tab has no route.
 */
class TabbedPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $action = TabbedPages::action((string) $request->route()?->getName(), TabbedPages::requested($request)[0] ?? '');
        abort_if($action === null, 404);

        return TabbedPages::run($request, $action);
    }
}
