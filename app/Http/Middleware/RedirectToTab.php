<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * « tab-of:<page route name>,<tab key> » on the route of a tab (App\Routing\Tabs): a direct GET on
 * the tab's own path redirects to the page URL with ?tab=<key>, the other query parameters kept.
 */
class RedirectToTab
{
    public function handle(Request $request, Closure $next, string $page, string $tab): Response
    {
        $route = $request->route();
        if ($request->isMethod('GET') && $route && $request->path() === trim($route->uri(), '/') && $route->getName() !== $page) {
            return redirect()->route($page, ['tab' => $tab] + $request->query());
        }

        return $next($request);
    }
}
