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

namespace App\Console\Commands;

use App\Routing\TabbedPages;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route as RouteFacade;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Strict URL linter (docs/dev/conventions.md §11 URLs). A screen has one path; its tabs are
 * ?tab=<key>[,<key>], its modals ?modal=<verb>[-<thing>], the row they are about &item=<id>.
 * No hashes, no create/edit pages, no redirect routes (the only ones are in routes/redirects.php:
 * the site root, and a bare tabbed page to its first tab), English words only (config/urls.php).
 * Run by tests/Feature/UrlLintTest.php.
 */
class UrlsLint extends Command
{
    protected $signature = 'ob:urls:lint';

    protected $description = 'Check routes, links, tabs and modal URLs against the URL conventions';

    /** @var list<string> */
    private array $errors = [];

    /** @var array<string, true> */
    private array $words = [];

    public function handle(): int
    {
        $this->words = array_fill_keys(config('urls.words', []), true);
        $this->lintRoutes();
        $this->lintTabTable();
        $this->lintSources();

        foreach ($this->errors as $error) {
            $this->line($error);
        }
        if ($this->errors !== []) {
            $this->error(count($this->errors).' URL convention error(s)');

            return self::FAILURE;
        }
        $this->info('URLs follow the conventions.');

        return self::SUCCESS;
    }

    private function lintRoutes(): void
    {
        /** @var Route $route */
        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || $this->isExempt($route)) {
                continue;
            }
            $where = 'route /'.ltrim($route->uri(), '/').' ('.($route->getName() ?? 'unnamed').')';
            foreach (explode('/', $route->uri()) as $segment) {
                if ($segment === '') {
                    continue;
                }
                $param = preg_match('/^\{(\w+)\??\}$/', $segment, $m) === 1;
                $words = $param ? $this->splitIdentifier($m[1]) : explode('-', $segment);
                foreach ($words as $word) {
                    if (! isset($this->words[$word])) {
                        $this->errors[] = "$where: « $word » is not in the English URL vocabulary (config/urls.php)";
                    }
                }
                if (! $param && in_array($segment, ['create', 'edit', 'new'], true)) {
                    $this->errors[] = "$where: a form is a modal of its screen (?modal=add / ?modal=edit&item=<id>), not a page";
                }
            }
            if (collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'tab-of'))) {
                $this->errors[] = "$where: a tab has no path of its own, it is ?tab=<key> of its page";
            }
            $action = $route->getAction('uses');
            if ($action instanceof Closure) {
                $this->errors[] = "$where: a closure route (redirects included) is not allowed, use a controller";
            } elseif (is_string($action) && str_contains($action, '@')) {
                [$class, $method] = explode('@', $action, 2);
                if ($class === RedirectController::class) {
                    $this->errors[] = "$where: redirect routes are not allowed (moved URLs return 404)";
                } elseif (method_exists($class, $method)) {
                    $type = (new ReflectionMethod($class, $method))->getReturnType();
                    if ($type instanceof ReflectionNamedType && str_ends_with($type->getName(), 'RedirectResponse')) {
                        $this->errors[] = "$where: a GET action that only redirects is an alias, remove it";
                    }
                }
            }
        }
    }

    /** Every tabbed page of routes/redirects.php is a GET route, its tab keys English words. */
    private function lintTabTable(): void
    {
        foreach (TabbedPages::table() as $page => $entry) {
            $route = RouteFacade::getRoutes()->getByName($page);
            if ($route === null || ! in_array('GET', $route->methods(), true)) {
                $this->errors[] = "routes/redirects.php: « $page » is not a GET route";
            }
            foreach (TabbedPages::keys($page) ?? [] as $key) {
                foreach (explode('-', $key) as $word) {
                    if (! isset($this->words[$word])) {
                        $this->errors[] = "routes/redirects.php: tab « $key » of « $page »: « $word » is not in the English URL vocabulary (config/urls.php)";
                    }
                }
            }
        }
    }

    /** Routes of the framework and its packages, the eBrigade bookmarks and the fallback. */
    private function isExempt(Route $route): bool
    {
        $name = (string) $route->getName();
        // The site root is the one redirect besides the tab ones (routes/redirects.php).
        if (str_starts_with($name, 'ebrigade.') || $route->isFallback || $name === 'home') {
            return true;
        }
        $action = $route->getAction('uses');
        if (is_string($action) && str_contains($action, '@')) {
            return ! str_starts_with($action, 'App\\') && ! str_starts_with($action, 'Plugins\\') && $action !== RedirectController::class.'@__invoke';
        }

        return $action instanceof Closure
            && ! str_starts_with((string) (new ReflectionFunction($action))->getFileName(), base_path('routes'));
    }

    /** @return list<string> */
    private function splitIdentifier(string $name): array
    {
        $snake = strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $name));

        return array_values(array_filter(explode('_', $snake), fn ($w) => $w !== ''));
    }

    private function lintSources(): void
    {
        $files = collect([resource_path('views'), resource_path('js'), app_path(), base_path('routes'), base_path('plugins')])
            ->filter(fn ($dir) => is_dir($dir))
            ->flatMap(fn ($dir) => File::allFiles($dir))
            ->filter(fn (SplFileInfo $f) => in_array($f->getExtension(), ['php', 'js'], true))
            ->reject(fn (SplFileInfo $f) => $f->getPathname() === __FILE__ || str_ends_with($f->getPathname(), 'config/urls.php'));

        foreach ($files as $file) {
            $path = str_replace(base_path().'/', '', $file->getPathname());
            foreach (preg_split('/\R/', $file->getContents()) ?: [] as $i => $line) {
                $this->lintLine("$path:".($i + 1), $line);
            }
            if (str_ends_with($path, '.blade.php')) {
                $this->lintModals($path, $file->getContents());
            }
        }
    }

    private function lintLine(string $where, string $line): void
    {
        foreach (['location.hash', 'hashParts', 'setHashParts', 'hashModal', 'setHashModal'] as $hash) {
            if (str_contains($line, $hash)) {
                $this->errors[] = "$where: URLs carry no hash state ($hash), use ?tab= / ?modal= (js/ob-url-state.js)";
            }
        }
        if (preg_match('/route\([^;]*\)\s*\.\s*[\'"]#[a-z]|href="[^"#\s]*\/[^"#\s]*#[a-z]/i', $line) === 1) {
            $this->errors[] = "$where: a link to a part of a page is ?tab=<key>, not #<key>";
        }
        foreach (['requireTab(' => 'the first-tab redirect lives in routes/redirects.php', 'Tabs::page(' => 'tabs have no paths of their own'] as $needle => $why) {
            if (str_contains($line, $needle)) {
                $this->errors[] = "$where: $needle is gone, $why";
            }
        }
        if (preg_match('/[?&](vue|add|edit)=|[\'"]vue[\'"]\s*=>/', $line) === 1) {
            $this->errors[] = "$where: URL keys are tab, modal, item, view, mode (and list filters), in English";
        }

        $values = [];
        preg_match_all('/[\'"](tab|view|mode)[\'"]\s*=>\s*[\'"]([^\'"$]+)[\'"]/', $line, $m, PREG_SET_ORDER);
        foreach ($m as $hit) {
            $values[] = $hit[2];
        }
        preg_match_all('/(?:request|query|string|input)\(\s*[\'"]tab[\'"]\s*,\s*[\'"]([^\'"$]+)[\'"]/', $line, $m, PREG_SET_ORDER);
        foreach ($m as $hit) {
            $values[] = $hit[1];
        }
        preg_match_all('/[?&](tab|view|mode)=([A-Za-z0-9,_-]+)/', $line, $m, PREG_SET_ORDER);
        foreach ($m as $hit) {
            $values[] = $hit[2];
        }
        preg_match_all('/data-(?:folder-pane|desk-pane|desk-doc|desk-open|folder)="([A-Za-z0-9,_-]+)"/', $line, $m, PREG_SET_ORDER);
        foreach ($m as $hit) {
            $values[] = $hit[1];
        }
        foreach ($values as $value) {
            foreach (preg_split('/[,_-]/', strtolower($value)) ?: [] as $word) {
                if ($word !== '' && ! ctype_digit($word) && ! isset($this->words[$word])) {
                    $this->errors[] = "$where: « $word » (in « $value ») is not in the English URL vocabulary (config/urls.php)";
                }
            }
        }

        preg_match_all('/data-ob-url="([^"]*)"|[?&]modal=([A-Za-z0-9_{}$-]+)/', $line, $m, PREG_SET_ORDER);
        foreach ($m as $hit) {
            $spec = $hit[1] !== '' ? $hit[1] : 'modal='.$hit[2];
            if (str_starts_with($spec, 'modal={{') || str_starts_with($spec, '{{')) {
                continue; // built by Blade: checked where it is rendered (e2e), not here
            }
            parse_str(str_replace('{{', '', $spec), $q);
            $modal = is_string($q['modal'] ?? null) ? $q['modal'] : null;
            if ($modal === null || array_diff(array_keys($q), ['modal', 'item', 'tab']) !== []) {
                $this->errors[] = "$where: a modal URL is modal=<verb>[-<thing>] with an optional item=<id> (« $spec »)";

                continue;
            }
            $words = explode('-', $modal);
            if (! in_array($words[0], config('urls.modal_verbs', []), true)) {
                $this->errors[] = "$where: modal « $modal » must start with a verb (".implode(', ', config('urls.modal_verbs', [])).')';
            }
            foreach ($words as $word) {
                if (! isset($this->words[$word])) {
                    $this->errors[] = "$where: « $word » (in modal « $modal ») is not in the English URL vocabulary (config/urls.php)";
                }
            }
        }
    }

    /** Every Bootstrap modal names its URL: data-ob-url="modal=<verb>[-<thing>]". */
    private function lintModals(string $path, string $source): void
    {
        // Blade echoes ({{ $row->id }}) hold a '>': blank them out, same length, before matching tags.
        $blanked = (string) preg_replace_callback('/\{\{.*?\}\}/s', fn ($e) => str_repeat('x', strlen($e[0])), $source);
        preg_match_all('/<div\b[^>]*class="(?:[^"]*\s)?modal(?:\s[^"]*)?"[^>]*>/s', $blanked, $m, PREG_OFFSET_CAPTURE);
        foreach ($m[0] as [$tag, $offset]) {
            if (! str_contains($tag, 'data-ob-url=') && ! str_contains($tag, 'data-ob-url-off')) {
                $line = substr_count(substr($source, 0, $offset), "\n") + 1;
                $this->errors[] = "$path:$line: a modal needs data-ob-url=\"modal=<verb>[-<thing>]\"";
            }
        }
    }
}
