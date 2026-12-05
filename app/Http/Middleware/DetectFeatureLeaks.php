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

namespace App\Http\Middleware;

use App\Routing\TabbedPages;
use App\Services\FeatureService;
use Closure;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Feature leak check, for requests that carry `X-OB-Feature-Check: 1` (the e2e « features
 * off » run): the response lists in `X-OB-Feature-Leaks` every link of the HTML page to a
 * route of a switched-off feature (href, form action, formaction, data-ob-url), to a tab
 * that needs one (routes/redirects.php), and every marker of one (config/features.php).
 * Other requests are left alone.
 */
class DetectFeatureLeaks
{
    public const HEADER = 'X-OB-Feature-Check';

    /** Response header listing what the page shows of switched-off features. */
    public const LEAKS = 'X-OB-Feature-Leaks';

    /** @var array<string, ?string> */
    private array $seen = [];

    public function __construct(private readonly FeatureService $features, private readonly Router $router) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $html = (string) $response->getContent();
        if ($request->header(self::HEADER) !== '1' || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html') || $html === '') {
            return $response;
        }

        $leaks = [];
        preg_match_all('/\s(?:href|action|formaction|data-ob-url)="([^"#]+)"/', $html, $m);
        foreach (array_unique($m[1]) as $url) {
            $feature = $this->featureOf(html_entity_decode($url), $request);
            if ($feature !== null) {
                $leaks[] = "$url ($feature)";
            }
        }
        $leaks = [...$leaks, ...$this->markers($html)];
        if ($leaks !== []) {
            $response->headers->set(self::LEAKS, implode(', ', array_map(fn ($l) => str_replace($request->getSchemeAndHttpHost(), '', $l), $leaks)));
        }

        return $response;
    }

    /** The switched-off feature a URL of this site belongs to, or null. */
    private function featureOf(string $url, Request $request): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || (isset($parts['host']) && $parts['host'] !== $request->getHost()) || ! isset($parts['path'])) {
            return null;
        }
        if (! array_key_exists($parts['path'], $this->seen)) {
            try {
                $this->seen[$parts['path']] = $this->router->getRoutes()->match(Request::create($parts['path']))->getName();
            } catch (HttpException) {
                $this->seen[$parts['path']] = null;
            }
        }
        $name = $this->seen[$parts['path']];
        $off = $this->features->offFor($name);
        if ($off !== null) {
            return $off;
        }

        parse_str($parts['query'] ?? '', $query);
        foreach (array_filter(explode(',', (string) ($query['tab'] ?? ''))) as $tab) {
            foreach ((TabbedPages::action((string) $name, $tab) ?? [])[2] ?? [] as $middleware) {
                if (str_starts_with($middleware, 'feature:') && ! $this->features->isEnabled(substr($middleware, 8))) {
                    return substr($middleware, 8);
                }
            }
        }

        return null;
    }

    /** @return list<string> The markers of switched-off features found in the page. */
    private function markers(string $html): array
    {
        $off = array_filter((array) config('features.markers', []), fn ($selectors, $key) => ! $this->features->isEnabled((string) $key), ARRAY_FILTER_USE_BOTH);
        if ($off === []) {
            return [];
        }
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $converter = new CssSelectorConverter;
        $found = [];
        foreach ($off as $key => $selectors) {
            foreach ((array) $selectors as $selector) {
                $nodes = $xpath->query($converter->toXPath($selector));
                if ($nodes !== false && $nodes->length > 0) {
                    $found[] = "$selector ($key)";
                }
            }
        }

        return $found;
    }
}
