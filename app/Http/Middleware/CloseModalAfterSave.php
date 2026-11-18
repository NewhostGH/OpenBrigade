<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A form sent from a dialog (?modal=, docs/dev/conventions.md §11) usually ends in back(), whose URL
 * still names the dialog. Saved: the dialog closes (modal and item leave the URL). Refused with
 * validation errors: the URL is kept so the dialog opens again with its errors. A redirect that names
 * a dialog on purpose (not back()) is left alone: the template editor stays open after a save.
 */
class CloseModalAfterSave
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->isMethod('GET') || ! $response instanceof RedirectResponse) {
            return $response;
        }
        if ($request->hasSession() && $request->session()->has('errors')) {
            return $response;
        }

        $target = $response->getTargetUrl();
        if ($target !== url()->previous()) {
            return $response;
        }
        $parts = parse_url($target);
        if (! isset($parts['query'])) {
            return $response;
        }
        parse_str($parts['query'], $query);
        if (! isset($query['modal'])) {
            return $response;
        }
        unset($query['modal'], $query['item']);
        $base = strtok($target, '?');

        return $response->setTargetUrl($base.($query === [] ? '' : '?'.http_build_query($query)));
    }
}
