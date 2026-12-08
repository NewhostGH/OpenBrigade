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

namespace App\Providers;

use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Services\AppIdentityService;
use App\Services\Auth\AuthService;
use App\Services\BrigadeService;
use App\Services\FeatureService;
use App\Services\GeneralSettingService;
use App\Services\LoggingSettingService;
use App\Services\LoginBannerService;
use App\Services\MailSettingService;
use App\Services\NavigationService;
use App\Services\PermissionResolver;
use App\Services\Plugins\PluginLoader;
use App\Services\Plugins\PluginStateService;
use App\Services\PreferenceService;
use App\Services\SectionScopeService;
use App\Services\SecuritySettingService;
use App\Services\Sms\SmsManager;
use App\Services\SmsSettingService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuthService::class, function ($app) {
            return new AuthService;
        });

        $this->app->singleton(AppIdentityService::class);

        // Provider-agnostic SMS layer: driver resolved at send time from the
        // administrable settings (memoised per request).
        $this->app->singleton(SmsManager::class);
        $this->app->singleton(SmsSettingService::class);
        $this->app->singleton(MailSettingService::class);

        // Plugin runtime singletons. The actual boot(): reading the ob_plugin
        // table and registering each enabled plugin's provider/routes: runs in
        // this provider's boot(), NOT here: called during register(), the very
        // first enabledPlugins() read runs before Eloquent is ready, hits the
        // service's Throwable guard and memoises an empty enabled-set, leaving
        // every enabled plugin silently un-booted (routes 404) for the request.
        $this->app->singleton(PluginStateService::class);
        $this->app->singleton(PluginLoader::class);

        // Register singleton services (instantiated once per container)
        $this->app->singleton(BrigadeService::class, function ($app) {
            return new BrigadeService;
        });

        // Per-request memoized feature/module flags (the ob_feature registry).
        $this->app->singleton(FeatureService::class, function ($app) {
            return new FeatureService;
        });

        // Per-request memoized observability settings: resolved on every logged
        // record for per-canal level checks, so it must be a singleton.
        $this->app->singleton(LoggingSettingService::class);

        $this->app->singleton(NavigationService::class, function ($app) {
            return new NavigationService($app->make(FeatureService::class));
        });

        // Per-request memoized permission resolution (section ceilings + grants).
        $this->app->singleton(PermissionResolver::class, function ($app) {
            return new PermissionResolver;
        });

        // Per-request memoized section data isolation (visible-section set).
        $this->app->singleton(SectionScopeService::class, function ($app) {
            return new SectionScopeService(
                $app->make(FeatureService::class),
                $app->make(PermissionResolver::class),
            );
        });

        // Resolve the Sentry/GlitchTip DSN from the admin setting in the REGISTER
        // phase. The Sentry service provider boots *before* this provider (package
        // providers boot before app providers) and there it eagerly builds its
        // hub and gates event capture on config('sentry.dsn') being set. All
        // register() calls run before any boot(), so setting it here lands before
        // Sentry boots: doing it in boot() would be too late and silently drop
        // every event.
        $this->configureErrorTracking();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Plugin runtime: register every enabled plugin's autoloader and
        // service provider (routes, views, migrations, nav). Runs here: with
        // Eloquent and the database ready: so enabled plugins actually boot.
        // Fully guarded: a broken plugin (or a missing ob_plugin table) is
        // logged and surfaced on the admin page, never breaking the app.
        try {
            $this->app->make(PluginLoader::class)->boot($this->app);
        } catch (\Throwable) {
            // No plugins load; the marketplace page reports the failure.
        }

        // Apply the administrable timezone (configuration row `timezone`),
        // falling back to the config/env default.
        $this->configureTimezone();
        $this->configureSessionLifetime();

        // Application name (38) and public site URL (7): instantiated from
        // APP_NAME / APP_URL, overridden by the stored rows (Organisation tab).
        // Must run before the URL::forceRootUrl block below, which reads
        // config('app.url').
        $this->configureAppIdentity();

        // Overlay the administrable mail transport settings (Administration ▸
        // Notifications) onto config('mail.*'). The .env stays the default for
        // anything left empty; a stored row is the source of truth. Guarded:
        // a missing table must never break boot (or mail entirely).
        try {
            app(MailSettingService::class)->apply();
        } catch (\Throwable) {
            // Keep the shipped .env config.
        }

        // Register the "sms" notification channel (provider-agnostic: the
        // active gateway is picked by config('sms.driver')).
        Notification::extend('sms', function ($app) {
            return $app->make(SmsChannel::class);
        });

        // This is a Bootstrap 5 app: render paginators with the Bootstrap view
        // so `$paginator->links()` matches the UI instead of the unstyled
        // Tailwind default (which renders oversized SVG arrows without Tailwind).
        Paginator::useBootstrapFive();

        // Reconcile the logging pipeline with the administrable observability
        // settings (Monitoring ▸ Paramètres) before anything logs.
        $this->configureObservability();

        // Force URL root so redirects include the correct host:port when running
        // behind Docker port mappings where internal port differs from external.
        if ($url = config('app.url')) {
            URL::forceRootUrl($url);
            if (str_starts_with($url, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Gate for legacy permission IDs: Gate::allows('feature', 52)
        Gate::define('feature', function (User $user, int $fid): bool {
            return $user->hasPermission($fid);
        });

        // Named 'auth' rate limiter for the login / password-reset routes. The
        // limit (and whether it applies) is administrable from Sécurité ▸
        // Renforcement, so it is resolved per request. Keyed by client IP.
        RateLimiter::for('auth', function (Request $request) {
            $settings = app(SecuritySettingService::class);

            if (! $settings->bool('sec_ratelimit_auth_enabled')) {
                return Limit::none();
            }

            return Limit::perMinutes(
                max(1, $settings->int('sec_ratelimit_auth_window')),
                max(1, $settings->int('sec_ratelimit_auth_max')),
            )->by($request->ip());
        });

        // Named 'api' rate limiter for the /api/v1 webservices (docs/admin/api.md):
        // 60 calls per minute per client IP, enough for a nightly sync script.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        // Nominatim usage policy: one request per second.
        RateLimiter::for('geocoding', fn () => Limit::perSecond(1));

        // @feature('multi_site') … @endfeature: hide UI tied to a disabled
        // feature flag. Fails open (enabled) so a missing ob_feature table
        // never blanks a page (e.g. tests without a database).
        Blade::if('feature', function (string $key): bool {
            try {
                return app(FeatureService::class)->isEnabled($key);
            } catch (\Throwable) {
                return true;
            }
        });

        View::composer('layout.navbar', function ($view): void {
            $nav = app(NavigationService::class);
            $user = auth()->user();
            $view->with('pinnedShortcuts', $nav->getPinnedShortcuts($user));

            // Active section / role context switchers. Non-critical navbar
            // enhancement: never let it break a page render (e.g. before the
            // ob_ tables exist, or in tests without a database).
            $ctx = ['ctxSections' => collect(), 'ctxActiveSection' => null, 'ctxRoles' => collect(), 'ctxActiveRole' => null];
            if ($user !== null) {
                try {
                    $resolver = app(PermissionResolver::class);
                    // The switcher reflects the EXPLICIT navbar choice (null = "Toutes
                    // mes sections"), not activeSectionId() which falls back to the
                    // home section for permission evaluation.
                    $ctx['ctxActiveSection'] = $resolver->chosenSectionId();
                    $ctx['ctxSections'] = app(SectionScopeService::class)->switcherSections();
                    $ctx['ctxRoles'] = $resolver->userRoles($user, $ctx['ctxActiveSection']);
                    $ctx['ctxActiveRole'] = $resolver->activeRoleId($user);
                } catch (\Throwable $e) {
                    // keep defaults
                }
            }
            $view->with($ctx);
        });

        // Theme and sidebar rail on <html> before first paint.
        View::composer(['layout.app', 'layout.popup', 'auth.*', 'errors.standalone', 'setup.wizard'], function ($view): void {
            $user = auth()->user();
            if ($user === null) {
                return;
            }
            try {
                $prefs = app(PreferenceService::class);
                $view->with('themePref', $prefs->theme((int) $user->P_ID));
                $view->with('railPref', $prefs->sidebarRail((int) $user->P_ID));
            } catch (\Throwable) {
                // no preferences table yet: defaults
            }
        });

        // Icon of the page, for its window: the highlighted menu entry's.
        View::composer('layout.app', function ($view): void {
            try {
                $view->with('pageIcon', app(NavigationService::class)->activeItem(auth()->user())['icon'] ?? 'file-alt');
            } catch (\Throwable) {
                $view->with('pageIcon', 'file-alt');
            }
        });

        View::composer('layout.sidebar', function ($view): void {
            $nav = app(NavigationService::class);
            $user = auth()->user();
            $view->with('navGroups', $nav->getNavGroups($user));
            $view->with('appIdentity', app(AppIdentityService::class));
        });

        View::composer('auth.login', function ($view): void {
            $view->with('appIdentity', app(AppIdentityService::class));
        });

        View::composer(['auth.login', 'dashboard.index'], function ($view): void {
            $view->with('loginBanner', app(LoginBannerService::class)->visible());
        });
    }

    /**
     * Overlay the stored application name / site URL onto config('app.*').
     * Empty rows keep APP_NAME / APP_URL; a malformed URL is ignored so a typo
     * can never take every absolute link down. Guarded: no DB, no override.
     */
    private function configureAppIdentity(): void
    {
        try {
            $general = app(GeneralSettingService::class);

            // Installed version (row 1) is the SSOT, stamped by the release
            // migrations; the VERSION file is only the DB-less fallback.
            if (($version = $general->appVersion()) !== '') {
                Config::set('brigade.version', $version);
            }

            if (($name = $general->appName()) !== '') {
                Config::set('app.name', $name);
            }

            $url = $general->siteUrl();
            if ($url !== '' && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'))) {
                Config::set('app.url', rtrim($url, '/'));
            }
        } catch (\Throwable) {
            // Keep APP_NAME / APP_URL.
        }
    }

    /**
     * Apply the administrable timezone (Administration ▸ Options,
     * row `timezone`) to the runtime. Invalid or unreadable values leave the
     * shipped config('app.timezone') default in place: a bad setting must
     * never break boot.
     */
    private function configureTimezone(): void
    {
        $timezone = (string) config('app.timezone');

        try {
            $stored = app(GeneralSettingService::class)->timezone();
            if (in_array($stored, timezone_identifiers_list(), true)) {
                $timezone = $stored;
            }
        } catch (\Throwable) {
            // Keep the config default.
        }

        Config::set('app.timezone', $timezone);
        date_default_timezone_set($timezone);
    }

    /**
     * Apply the session timeout of Administration ▸ Sécurité (row `session_expiration`) before
     * the session starts. Out-of-range or unreadable values keep SESSION_LIFETIME.
     */
    private function configureSessionLifetime(): void
    {
        try {
            $minutes = app(GeneralSettingService::class)->sessionMinutes();
            if ($minutes >= 5 && $minutes <= 1440) {
                Config::set('session.lifetime', $minutes);
            }
        } catch (\Throwable) {
            // Keep the config default.
        }
    }

    /**
     * Apply the runtime observability settings to the log channels and the
     * Sentry/GlitchTip client.
     *
     * Wholly guarded: if the settings can't be read (no DB, fresh install,
     * tests) the shipped config/env defaults stand and logging keeps working.
     */
    private function configureObservability(): void
    {
        try {
            $obs = app(LoggingSettingService::class);

            // The database store keeps records per-canal (filtered in
            // DatabaseLogHandler), so the channel itself accepts everything; the
            // file mirrors at least the lowest canal threshold.
            $fileLevel = $obs->lowestCanalLevel();
            Config::set('logging.channels.daily.level', $fileLevel);
            Config::set('logging.channels.single.level', $fileLevel);
            Config::set('logging.channels.daily.days', max(1, $obs->int('obs_file_retention_days')));

            // Compose the active stack from the output toggles. Falling back to
            // the file leg guarantees we never end up with a no-op logger.
            $stack = [];
            if ($obs->bool('obs_log_to_file')) {
                $stack[] = $obs->string('obs_file_channel') === 'single' ? 'single' : 'daily';
            }
            if ($obs->bool('obs_log_to_db')) {
                $stack[] = 'database';
            }
            Config::set('logging.channels.stack.channels', $stack !== [] ? $stack : ['daily']);
        } catch (\Throwable) {
            // Keep shipped defaults: logging must never break boot.
        }
    }

    /**
     * Resolve the effective Sentry/GlitchTip DSN from the admin settings.
     *
     * Error tracking is opt-in: report only when the `obs_error_tracking` toggle
     * is on AND a DSN is set. The DSN is an admin setting (`obs_sentry_dsn`).
     * When disabled, the DSN stays empty so Sentry stays silent.
     *
     * Must run in register(): see the call site for why.
     */
    private function configureErrorTracking(): void
    {
        try {
            $obs = $this->app->make(LoggingSettingService::class);

            $dsn = $obs->string('obs_sentry_dsn');

            Config::set('sentry.dsn', $obs->bool('obs_error_tracking') && $dsn !== '' ? $dsn : null);

            // Release = the installed version (configuration row 1, the SSOT).
            // Must also happen here: the Sentry provider boots before ours, so
            // a boot()-time override would be too late (like the DSN above).
            $version = $this->app->make(GeneralSettingService::class)->appVersion();
            if ($version !== '') {
                Config::set('sentry.release', $version);
            }
        } catch (\Throwable) {
            // Keep the shipped config/env DSN: never break boot over a setting.
        }
    }
}
