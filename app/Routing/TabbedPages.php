<?php

namespace App\Routing;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;

/**
 * The redirects of routes/redirects.php (docs/dev/conventions.md §11 URLs): the site root, and the
 * tabbed pages with their tab keys, default tab and the controller action of a tab that has its own.
 */
final class TabbedPages
{
    /** @var array{home: Closure, tabs: array<string, array{tabs: array<int|string, mixed>, default?: Closure|string|null}>}|null */
    private static ?array $file = null;

    /** @return array{home: Closure, tabs: array<string, array{tabs: array<int|string, mixed>, default?: Closure|string|null}>} */
    private static function file(): array
    {
        return self::$file ??= require base_path('routes/redirects.php');
    }

    /** @return array<string, array{tabs: array<int|string, mixed>, default?: Closure|string|null}> */
    public static function table(): array
    {
        return self::file()['tabs'];
    }

    /** Where the site root / goes. */
    public static function home(Request $request): string
    {
        return (string) (self::file()['home'])($request);
    }

    /** @return list<string>|null the tab keys of a page, null when the route has no tabs */
    public static function keys(?string $page): ?array
    {
        $tabs = self::table()[(string) $page]['tabs'] ?? null;

        if ($tabs === null) {
            return null;
        }
        $keys = [];
        foreach ($tabs as $key => $value) {
            $keys[] = (string) (is_int($key) ? $value : $key); // a plain key, or key => its action
        }

        return $keys;
    }

    /** The tab a bare page URL opens; '' when the bare URL is a view of its own (a desk, no tab lifted). */
    public static function default(string $page, Request $request): string
    {
        $entry = self::table()[$page] ?? [];
        if (array_key_exists('default', $entry) && $entry['default'] === null) {
            return '';
        }
        $default = $entry['default'] ?? null;

        return $default instanceof Closure ? (string) $default($request) : ($default ?? (self::keys($page) ?? [''])[0]);
    }

    /** @return array{0: class-string, 1: string, 2?: list<string>}|null */
    public static function action(string $page, string $tab): ?array
    {
        $action = self::table()[$page]['tabs'][$tab] ?? null;

        return is_array($action) ? $action : null;
    }

    /** The open tabs of a request, comma-separated in ?tab=. @return list<string> */
    public static function requested(Request $request): array
    {
        return array_values(array_filter(explode(',', (string) $request->query('tab')), fn ($t) => $t !== ''));
    }

    /**
     * Runs the controller action of a tab for the request of its page: the page's route parameters
     * ({code}…), through the tab's extra middleware (permissions, features). The tab has no route.
     *
     * @param  array{0: class-string, 1: string, 2?: list<string>}  $action
     */
    public static function run(Request $request, array $action): Response
    {
        /** @var Router $router */
        $router = app('router');
        $page = $request->route();
        $route = (new Route(['GET'], $page instanceof Route ? $page->uri() : $request->path(), ['uses' => $action[0].'@'.$action[1]]))
            ->setContainer(app())->setRouter($router);
        if ($page instanceof Route) {
            $route->name((string) $page->getName())->setWheres($page->wheres);
        }
        $route->bind($request);

        return (new Pipeline(app()))->send($request)
            ->through($router->resolveMiddleware($action[2] ?? []))
            ->then(fn (Request $req) => $router->prepareResponse($req, $route->run()));
    }
}
