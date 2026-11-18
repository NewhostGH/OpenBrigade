<?php

namespace App\Routing;

use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * One URL for a page whose tabs were separate paths (docs/dev/conventions.md §11 URLs).
 * GET <uri>?tab=<key> runs the action of that tab's named route, through that route's own
 * middleware (permissions, features); the bare URL redirects to the first tab. The tab routes
 * stay registered as the handlers; a direct GET on one of their paths redirects to <uri>?tab=<key>
 * (middleware « tab-of »).
 */
final class Tabs
{
    /** @param array<string, string> $tabs tab key => route name of the tab */
    public static function page(string $uri, string $name, array $tabs): LaravelRoute
    {
        return Route::get($uri, fn (Request $request) => self::dispatch($request, $tabs))->name($name);
    }

    /** @param array<string, string> $tabs */
    private static function dispatch(Request $request, array $tabs): Response
    {
        $key = (string) $request->query('tab');
        if (! isset($tabs[$key])) {
            return redirect()->to($request->fullUrlWithQuery(['tab' => array_key_first($tabs)]));
        }

        /** @var Router $router */
        $router = app('router');
        $page = $request->route();
        $route = $router->getRoutes()->getByName($tabs[$key]);
        abort_if($route === null || ! $page instanceof LaravelRoute, 404);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        // The page's own middleware (session, auth…) already ran: only the tab's extra ones run here.
        $middleware = array_values(array_diff($router->gatherRouteMiddleware($route), $router->gatherRouteMiddleware($page)));

        return (new Pipeline(app()))->send($request)->through($middleware)
            ->then(fn (Request $req) => $router->prepareResponse($req, $route->run()));
    }
}
