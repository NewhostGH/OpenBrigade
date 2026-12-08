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

namespace App\Http\Controllers\Concerns;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View as ViewFacade;

/**
 * A form is a modal of its screen, never a page (docs/dev/conventions.md §11 URLs): the list or
 * record page answers ?modal=add / ?modal=edit[&item=<id>] by rendering the form view inside a
 * modal that opens on load (layout/app.blade.php, layout/form-modal.blade.php). The form keeps the
 * middleware its own route had (permissions, features); the form view extends
 * `$obLayout ?? 'layout.app'`; its POST routes do not change.
 */
trait FormModals
{
    /**
     * A form callback may also answer something else than a view (no right, nothing to edit): no modal then.
     *
     * @param  array{0: Closure(): mixed, 1?: list<string>}|null  $add  the « new » form, with its middleware
     * @param  array{0: Closure(string): mixed, 1?: list<string>}|null  $edit  the form of the row ?item=<id>
     *                                                                         (of the record, on its own page)
     * @param  array<string, array{0: Closure(string): mixed, 1?: list<string>}>  $more  other forms of the
     *                                                                                   screen, by modal name (add-intervention…)
     */
    protected function formModal(Request $request, ?array $add = null, ?array $edit = null, array $more = []): void
    {
        $modal = (string) $request->query('modal');
        $item = (string) $request->query('item');
        $form = match ($modal) {
            'add' => $add,
            'edit' => $edit,
            default => $more[$modal] ?? null,
        };
        if ($form === null) {
            return;
        }

        /** @var Router $router */
        $router = app('router');
        $html = (new Pipeline(app()))->send($request)
            ->through($router->resolveMiddleware($form[1] ?? []))
            ->then(function () use ($form, $item) {
                $view = $form[0]($item);

                return response($view instanceof View ? $view->with('obLayout', 'layout.form-modal')->render() : '');
            })
            ->getContent();
        if ($html === '' || $html === false) {
            return;
        }
        ViewFacade::share('obFormModal', ['spec' => http_build_query(array_filter(['modal' => $modal, 'item' => $item])), 'html' => $html]);
    }
}
