<?php

namespace App\Http\Middleware;

use App\Routing\TabbedPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tabbed pages (routes/redirects.php): the bare page URL redirects to ?tab=<default>, the only redirect
 * of the app outside the legacy bridge; a tab key the page does not have is a 404.
 */
class DefaultTab
{
    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route()?->getName();
        $keys = TabbedPages::keys($page);
        if ($keys === null || ! $request->isMethod('GET') || $request->expectsJson() || $request->user() === null) {
            return $next($request);
        }
        $open = TabbedPages::requested($request);
        if ($open === []) {
            $default = TabbedPages::default((string) $page, $request);
            if ($default !== '' && $request->hasSession()) {
                $request->session()->reflash(); // the « saved » message of a form redirect survives this hop
            }

            return $default === '' ? $next($request) : redirect()->to($request->fullUrlWithQuery(['tab' => $default]));
        }
        abort_if(array_diff($open, $keys) !== [], 404);

        return $next($request);
    }
}
