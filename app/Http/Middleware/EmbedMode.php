<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page shown in a window (UI migration plan §4) is requested with
 * ?embed=1: the layout drops the shell, and redirects keep the parameter so a
 * form posted in a window, its errors and its redirect stay in the window.
 * Links and forms rendered inside keep it through resources/js/ob-embed.js.
 * The login page is never embedded: it breaks out to the top window.
 */
class EmbedMode
{
    public const PARAM = 'embed';

    public function handle(Request $request, Closure $next): Response
    {
        $embed = $request->query(self::PARAM) === '1' || $request->input('_'.self::PARAM) === '1';
        View::share('embed', $embed);

        $response = $next($request);

        if ($embed && $response instanceof RedirectResponse) {
            $target = $response->getTargetUrl();
            if (self::sameOrigin($request, $target) && ! str_contains((string) parse_url($target, PHP_URL_PATH), '/login')) {
                $response->setTargetUrl(self::withEmbed($target));
            }
        }

        return $response;
    }

    /**
     * Where to go after the login: a window's page (?embed=1) is not a place for the whole tab
     * (it has no shell), so it gives '' (the caller falls back to the dashboard; the windows of
     * the tab reload on their own).
     */
    public static function afterLogin(string $intended): string
    {
        parse_str((string) parse_url($intended, PHP_URL_QUERY), $query);

        return ($query[self::PARAM] ?? null) === '1' ? '' : $intended;
    }

    public static function withEmbed(string $url): string
    {
        $fragment = '';
        if (($hash = strpos($url, '#')) !== false) {
            [$url, $fragment] = [substr($url, 0, $hash), substr($url, $hash)];
        }
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        if (($query[self::PARAM] ?? null) === '1') {
            return $url.$fragment;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').self::PARAM.'=1'.$fragment;
    }

    private static function sameOrigin(Request $request, string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return $host === null || $host === $request->getHost();
    }
}
