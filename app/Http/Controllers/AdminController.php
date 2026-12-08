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

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FormModals;
use App\Http\Controllers\Concerns\UsesListSearch;
use App\Models\LdapAttributeMap;
use App\Models\LdapDomain;
use App\Models\LdapOuRule;
use App\Models\ObGroup;
use App\Models\ObLogEntry;
use App\Models\ObPasswordPolicy;
use App\Models\Section;
use App\Services\Auth\LdapAuthService;
use App\Services\FeatureService;
use App\Services\HealthCheckService;
use App\Services\ListSearch\Lists\MonitoringLogList;
use App\Services\LoggingSettingService;
use App\Services\LoginBannerService;
use App\Services\MailSettingService;
use App\Services\MapSourceService;
use App\Services\NetworkInventoryService;
use App\Services\OrganisationSetupService;
use App\Services\SecuritySettingService;
use App\Services\SmsSettingService;
use App\Services\UploadSecurityService;
use App\Support\Audit;
use App\Support\ClamavScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Settings holding a number, with their bounds.
     *
     * @var array<string, array{0: int, 1: int}>
     */
    private const NUMBER_SETTINGS = ['session_expiration' => [5, 1440], 'days_audit' => [1, 365]];

    /**
     * eBrigade settings that no longer do anything, kept in the table but not shown on the Options
     * page: maps without API keys, the fixed login URLs, bcrypt hashing, the scheduler and queues,
     * the logo-derived icons, the security rows of Administration ▸ Sécurité, the import API (it
     * receives data on /api/v1, it never fetches from a URL), eBrigade's WhatsApp switch (the
     * feature is not ported), and the like.
     *
     * @var list<int>
     */
    private const RETIRED_SETTINGS = [2, 13, 15, 16, 17, 20, 21, 25, 26, 33, 34, 36, 42, 43, 44, 48, 49, 50, 51, 54, 55, 57, 60, 63, 65, 67, 70, 73, 74, 79, 88, 94, 96, 97, 102, 103, 104, 105, 106, 107];

    use FormModals;
    use UsesListSearch;

    private const MONITORING_TABS = ['logs', 'health', 'settings', 'connected-users'];

    public function monitoring(Request $request, LoggingSettingService $obs, HealthCheckService $health): View
    {
        // The menu entry is shared by the log tabs (permission 49) and « Connexions » (permission 20).
        $user = $request->user();
        $tab = (string) $request->string('tab', $user->hasPermission(49) ? 'logs' : 'connected-users');
        if (! in_array($tab, self::MONITORING_TABS, true)) {
            $tab = 'logs';
        }
        abort_unless($user->hasPermission($tab === 'connected-users' ? 20 : 49), 403);

        $data = ['tab' => $tab] + match ($tab) {
            'health' => $this->monitoringHealthTab($health),
            'settings' => $this->monitoringSettingsTab($obs),
            'connected-users' => ['connected' => $this->connectedUsers()],
            default => $this->monitoringLogsTab($request),
        };

        return view('admin.monitoring', $data);
    }

    /**
     * Deliberately trigger an issue so an admin can verify the observability
     * pipeline (error tracking + the error/performance canaux) works end to end.
     */
    public function simulateIssue(Request $request, LoggingSettingService $obs): RedirectResponse
    {
        switch ((string) $request->string('type')) {
            case 'exception':
                // Uncaught on purpose: reported to Sentry/GlitchTip (when enabled)
                // and logged to the `error` canal. Returns a 500 to the caller.
                throw new \RuntimeException(
                    __('messages.admin.simulated_incident', ['time' => now()->toIso8601String()])
                );

            case 'log':
                Audit::write('error', 'simulated.error', [
                    'source' => 'diagnostics',
                    'note' => __('messages.admin.entree_test_generee_manuellement'),
                ], 'error');
                break;

            case 'slow':
                // Block past the slow-request threshold so TrackPerformance
                // records a `performance` entry for this request.
                usleep((max(1000, $obs->int('obs_perf_slow_ms')) + 250) * 1000);
                break;

            default:
                return back()->with('error', __('admin.monitoring.diag.unknown'));
        }

        return redirect()
            ->route('admin.monitoring', ['tab' => 'logs'])
            ->with('success', __('admin.monitoring.diag.done'));
    }

    /** Unified structured log / activity viewer (ob_log_entry). */
    /** @return Collection<int, \stdClass> Sessions seen in the last minutes (table `audit`). */
    private function connectedUsers(): Collection
    {
        $daysAudit = (int) (DB::table('configuration')->where('NAME', 'days_audit')->value('VALUE') ?? 100);

        $connected = DB::table('audit as a')
            ->join('pompier as p', 'p.P_ID', '=', 'a.P_ID')
            ->join('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->select([
                'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_PHOTO', 'p.P_SEXE',
                's.S_CODE', 's.S_ID as sect_id',
                'a.A_DEBUT', 'a.A_FIN', 'a.A_OS', 'a.A_BROWSER', 'a.A_IP',
            ])
            ->where(function ($q) {
                $q->where('a.A_DEBUT', '>', now()->subMinutes(10))
                    ->orWhere('a.A_FIN', '>', now()->subMinutes(3));
            })
            ->whereNotNull('a.A_FIN')
            ->whereRaw('TIME_TO_SEC(TIMEDIFF(NOW(), a.A_DEBUT)) < ?', [24 * 3600 * $daysAudit])
            ->orderByDesc('a.A_DEBUT')
            ->get();

        return $connected;
    }

    private function monitoringLogsTab(Request $request): array
    {
        $list = app(MonitoringLogList::class);
        $query = ObLogEntry::query()->with('actor:P_ID,P_NOM,P_PRENOM');
        $items = $this->listSearch($query, $list, $request, fn ($q) => $q->orderByDesc('created_at'))
            ->paginate($this->perPage($request))->withQueryString();

        return [
            'items' => $items,
            'perPage' => $this->perPage($request),
            'searchList' => $list,
            'columns' => $this->shownColumns($list, $this->logColumns()),
        ];
    }

    /** Health probes + basic performance metrics. */
    private function monitoringHealthTab(HealthCheckService $health): array
    {
        $report = $health->report();

        // Recent performance snapshot from the structured log.
        $perf = ['count' => 0, 'avg_ms' => null, 'max_ms' => null, 'slow' => collect()];
        try {
            $since = now()->subDay();
            $base = ObLogEntry::query()
                ->where('channel', 'performance')
                ->where('created_at', '>=', $since);

            $perf['count'] = (clone $base)->count();
            $perf['avg_ms'] = (int) round((float) (clone $base)->avg('duration_ms'));
            $perf['max_ms'] = (int) (clone $base)->max('duration_ms');
            $perf['slow'] = (clone $base)->orderByDesc('duration_ms')->limit(10)->get();
        } catch (\Throwable) {
            // ob_log_entry not migrated yet: leave the empty snapshot.
        }

        return ['report' => $report, 'perf' => $perf];
    }

    /** Observability settings rows for the Paramètres tab. */
    private function monitoringSettingsTab(LoggingSettingService $obs): array
    {
        // Self-heal: ensure every setting has a row (and thus an ID to PATCH).
        $obs->ensureSeeded();

        $settings = DB::table('configuration')
            ->whereIn('NAME', LoggingSettingService::keys())
            ->get()
            ->keyBy('NAME');

        return [
            'obsSettings' => $settings,
            'levels' => ObLogEntry::LEVELS,
            'canals' => array_keys(LoggingSettingService::CANALS),
            'canalLevelKey' => fn (string $canal) => LoggingSettingService::canalLevelKey($canal),
        ];
    }

    // ── Security settings ─────────────────────────────────────────────────────

    /** IDs that live on the dedicated security page, not on the generic settings page. */
    private const SECURITY_IDS = [48, 34, 36, 49, 25, 33, 69];

    private const SECURITY_TABS = ['passwords', 'charter', 'banner', 'sessions', 'authentication', 'network', 'hardening'];

    public function security(Request $request, SecuritySettingService $hardeningSvc): View
    {
        // Password policies (tab passwords) and LDAP domains (tab authentication) are edited in a modal.
        $this->formModal($request, add: [fn () => $this->policyCreate(), ['permission:14']], edit: [fn (string $id) => $request->query('tab') === 'authentication' ? $this->ldapEdit((int) $id) : $this->policyEdit((int) $id), ['permission:14']]);
        $tab = $request->input('tab', 'passwords');
        if (! in_array($tab, self::SECURITY_TABS, true)) {
            $tab = 'passwords';
        }

        if ($tab === 'hardening') {
            // Self-heal: make sure every hardening setting has a row (and thus an ID
            // the per-row save forms can target) even before the seeding migration runs.
            $hardeningSvc->ensureSeeded();
        }

        $settings = DB::table('configuration')
            ->whereIn('ID', self::SECURITY_IDS)
            ->get()
            ->keyBy('ID');

        $charterUpdatedAt = DB::table('configuration')
            ->where('NAME', 'charte_updated_at')
            ->value('VALUE');

        $policies = $tab === 'passwords'
            ? ObPasswordPolicy::withCount('groups')->orderByDesc('is_default')->orderBy('name')->get()
            : collect();

        $ldapDomains = $tab === 'authentication'
            ? LdapDomain::orderBy('priority')->get()
            : collect();

        // Hardening rows (CSP/HSTS, auth throttling, upload safety) keyed by NAME so
        // the blade reuses the same per-row save plumbing as the other tabs (each
        // row posts its ID to admin.settings.save), without hard-coding IDs.
        $hardening = $tab === 'hardening'
            ? DB::table('configuration')->whereIn('NAME', SecuritySettingService::keys())->get()->keyBy('NAME')
            : collect();

        // Every outbound flow, for the firewall rules of the Réseau tab.
        $flows = $tab === 'network' ? app(NetworkInventoryService::class)->flows() : [];

        $banner = app(LoginBannerService::class)->settings();

        return view('admin.security', compact(
            'settings', 'charterUpdatedAt', 'tab', 'policies', 'ldapDomains', 'hardening', 'flows', 'banner',
        ));
    }

    // ── Security hardening (Renforcement tab) ─────────────────────────────────

    public function testClamav(Request $request, SecuritySettingService $hardening): JsonResponse
    {
        $scanner = new ClamavScanner(
            (string) $request->input('host', $hardening->string('sec_clamav_host')),
            (int) $request->input('port', $hardening->int('sec_clamav_port')),
            5,
        );

        try {
            return $scanner->ping()
                ? response()->json(['ok' => true, 'message' => __('admin.security.clamav_reachable')])
                : response()->json(['ok' => false, 'message' => __('admin.security.clamav_unreachable')]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    // ── LDAP domain management ────────────────────────────────────────────────

    public function ldapStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'enabled' => 'boolean',
            'priority' => 'integer|min:0|max:999',
            'host' => 'required|string|max:255',
            'port' => 'integer|min:1|max:65535',
            'base_dn' => 'required|string|max:500',
            'username' => 'nullable|string|max:500',
            'password' => 'nullable|string|max:500',
            'timeout' => 'integer|min:1|max:60',
            'use_tls' => 'boolean',
            'use_starttls' => 'boolean',
            'auth_method' => 'required|in:bind,upn',
            'upn_suffix' => 'nullable|string|max:200',
            'user_filter' => 'nullable|string|max:500',
            'restrict_to_ou' => 'boolean',
        ]);

        $data['enabled'] = (bool) ($data['enabled'] ?? false);
        $data['use_tls'] = (bool) ($data['use_tls'] ?? false);
        $data['use_starttls'] = (bool) ($data['use_starttls'] ?? false);
        $data['restrict_to_ou'] = (bool) ($data['restrict_to_ou'] ?? false);
        $data['user_filter'] ??= '(&(objectClass=person)(|(uid={login})(mail={login})))';

        $domain = LdapDomain::create($data);

        return redirect()->route('admin.security', ['tab' => 'authentication', 'modal' => 'edit', 'item' => $domain->id])->with('success', __('messages.admin.domaine_ldap_cree'));
    }

    public function ldapEdit(int $id): View
    {
        $domain = LdapDomain::with(['attributeMaps', 'ouRules.group', 'ouRules.role', 'ouRules.section'])->findOrFail($id);
        $groups = ObGroup::groups()->orderBy('name')->get();
        $roles = ObGroup::roles()->orderBy('name')->get();
        $multiSite = app(FeatureService::class)->isEnabled('multi_site');
        $sections = $multiSite
            ? Section::where('S_INACTIVE', false)->orderBy('S_CODE')->get()
            : collect();

        $localFields = [
            'P_NOM' => __('messages.admin.nom'),
            'P_PRENOM' => __('messages.admin.prenom'),
            'P_EMAIL' => 'Email',
            'P_CODE' => 'Matricule / Identifiant',
            'P_GRADE' => 'Grade',
        ];

        return view('admin.ldap-domain-edit', compact('domain', 'groups', 'roles', 'sections', 'multiSite', 'localFields'));
    }

    public function ldapUpdate(Request $request, int $id): RedirectResponse
    {
        $domain = LdapDomain::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'enabled' => 'boolean',
            'priority' => 'integer|min:0|max:999',
            'host' => 'required|string|max:255',
            'port' => 'integer|min:1|max:65535',
            'base_dn' => 'required|string|max:500',
            'username' => 'nullable|string|max:500',
            'password' => 'nullable|string|max:500',
            'timeout' => 'integer|min:1|max:60',
            'use_tls' => 'boolean',
            'use_starttls' => 'boolean',
            'auth_method' => 'required|in:bind,upn',
            'upn_suffix' => 'nullable|string|max:200',
            'user_filter' => 'nullable|string|max:500',
            'restrict_to_ou' => 'boolean',
        ]);

        $data['enabled'] = (bool) ($data['enabled'] ?? false);
        $data['use_tls'] = (bool) ($data['use_tls'] ?? false);
        $data['use_starttls'] = (bool) ($data['use_starttls'] ?? false);
        $data['restrict_to_ou'] = (bool) ($data['restrict_to_ou'] ?? false);

        // Keep existing password if not changed.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $domain->update($data);

        return back()->with('success', __('messages.admin.domaine_mis_jour'));
    }

    public function ldapDestroy(int $id): RedirectResponse
    {
        LdapDomain::findOrFail($id)->delete();

        return redirect()->route('admin.security', ['tab' => 'authentication'])->with('success', __('messages.admin.domaine_ldap_supprime'));
    }

    public function ldapTest(int $id): JsonResponse
    {
        $domain = LdapDomain::findOrFail($id);
        $error = app(LdapAuthService::class)->testDomain($domain);

        return $error === null
            ? response()->json(['ok' => true,  'message' => __('messages.admin.connexion_reussie')])
            : response()->json(['ok' => false, 'message' => $error]);
    }

    public function ldapAttrStore(Request $request, int $id): RedirectResponse
    {
        $domain = LdapDomain::findOrFail($id);

        $data = $request->validate([
            'ldap_attr' => 'required|string|max:100',
            'local_field' => 'required|string|max:50',
            'overwrite' => 'boolean',
        ]);

        $data['overwrite'] = (bool) ($data['overwrite'] ?? false);

        $domain->attributeMaps()->create($data);

        return back()->with('success', __('messages.admin.correspondance_ajoutee'));
    }

    public function ldapAttrDestroy(int $id, int $attrId): RedirectResponse
    {
        LdapAttributeMap::where('ldap_domain_id', $id)->findOrFail($attrId)->delete();

        return back()->with('success', __('messages.admin.correspondance_supprimee'));
    }

    public function ldapOuStore(Request $request, int $id): RedirectResponse
    {
        $domain = LdapDomain::findOrFail($id);

        $data = $request->validate([
            'ou_dn' => 'required|string|max:500',
            'extra_filter' => 'nullable|string|max:500',
            'action' => 'required|in:allow,deny,assign',
            'group_id' => 'nullable|integer|exists:ob_group,id',
            'role_id' => 'nullable|integer|exists:ob_group,id',
            'section_id' => 'nullable|integer|exists:section,S_ID',
            'priority' => 'integer|min:0|max:999',
        ]);

        $domain->ouRules()->create($data);

        return back()->with('success', __('messages.admin.regle_ou_ajoutee'));
    }

    public function ldapOuDestroy(int $id, int $ruleId): RedirectResponse
    {
        LdapOuRule::where('ldap_domain_id', $id)->findOrFail($ruleId)->delete();

        return back()->with('success', __('messages.admin.regle_supprimee'));
    }

    /** « Tester » of one outbound flow of Sécurité ▸ Réseau (map tiles, geocoding, SMTP, SMS…). */
    public function testFlow(string $flow, NetworkInventoryService $network): JsonResponse
    {
        $result = $network->test($flow);
        abort_if($result === null, 404);

        return response()->json($result);
    }

    public function testHibp(): JsonResponse
    {
        try {
            $response = Http::timeout(5)->withHeaders(['Add-Padding' => 'true'])->get('https://api.pwnedpasswords.com/range/00000');

            return $response->successful()
                ? response()->json(['ok' => true,  'message' => __('messages.admin.connection_ok', ['status' => $response->status()])])
                : response()->json(['ok' => false, 'message' => __('messages.admin.http_response', ['status' => $response->status()])]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    // ── Application settings ──────────────────────────────────────────────────

    public function settings(): View
    {
        // Settings that only make sense while their feature is enabled.
        // 47 = "Période de disponibilité" (depends on the disponibilites feature).
        $features = app(FeatureService::class);
        // Availability + repos settings (dispo periods and the repos engine)
        // only make sense while the disponibilités feature is enabled.
        $featureDependent = $features->isEnabled('disponibilites') ? [] : [47, 144, 145, 146, 147, 148, 149, 150];
        // SEPA bank file settings belong to the Cotisations exports.
        // Geocoding settings belong to the geolocation feature.
        if (! $features->isEnabled('geolocalize_enabled')) {
            $featureDependent = [...$featureDependent, 171, 172, 173];
        }
        // Expense-note settings belong to the Notes de frais feature.
        if (! $features->isEnabled('notes')) {
            $featureDependent = [...$featureDependent, 170];
        }
        if (! $features->isEnabled('cotisations')) {
            $featureDependent = [...$featureDependent, 151, 152, 153, 154];
        }

        $rows = DB::table('configuration')
            ->where('HIDDEN', 0)
            ->whereNotIn('ID', DB::table('ob_feature')->whereNotNull('legacy_config_id')->pluck('legacy_config_id'))
            ->whereNotIn('ID', self::SECURITY_IDS)
            ->whereNotIn('ID', $featureDependent)
            ->orderBy('TAB')
            ->orderBy('ORDERING')
            ->get();

        $tabs = [
            // TAB 2 (the legacy « Options ») is gone: every remaining row in it
            // is obsolete-filtered, moved or hidden: tab 1 takes the name over.
            1 => ['label' => 'Options',          'icon' => 'sliders-h'],
            3 => ['label' => 'Technique',         'icon' => 'shield-alt'],
            4 => ['label' => 'Organisation',      'icon' => 'building'],
            5 => ['label' => __('messages.admin.avance'),            'icon' => 'wrench'],
            6 => ['label' => 'Localisation',      'icon' => 'globe'],
        ];

        $grouped = $rows->groupBy('TAB');
        $activeTab = (int) session('_settings_tab', 0);

        $grouped = $rows->reject(fn ($r) => in_array((int) $r->ID, self::RETIRED_SETTINGS, true))->groupBy('TAB');

        $orgTypeLabel = app(OrganisationSetupService::class)->typeLabel();

        $maps = app(MapSourceService::class);
        $mapSources = $maps->sources(null, false)->groupBy('type');
        $mapCache = $maps->cacheSize();

        return view('admin.settings', compact('grouped', 'tabs', 'activeTab', 'orgTypeLabel', 'mapSources', 'mapCache'));
    }

    /**
     * Administration ▸ Notifications: email + SMS gateway settings, rendered
     * from the hidden configuration rows (mail_allowed, mail_*, sms_*).
     */
    public function notifications(): View
    {
        // The config instantiates the visible values: mail rows are created from
        // the effective config on first render, empty SMS rows are filled from
        // it. From then on the stored rows are the source of truth.
        app(MailSettingService::class)->ensureSeeded();
        app(SmsSettingService::class)->seedFromEnv();

        $rows = DB::table('configuration')
            ->whereIn('NAME', array_merge(
                ['mail_allowed', 'sms_allowed', 'sms_provider', 'sms_user', 'sms_password', 'sms_api_id'],
                MailSettingService::keys(),
            ))
            ->get()
            ->keyBy('NAME');

        return view('admin.notifications', [
            'rows' => $rows,
            'envDriver' => (string) config('sms.driver', 'log'),
        ]);
    }

    public function saveSetting(Request $request, int $id): RedirectResponse
    {
        $row = DB::table('configuration')->where('ID', $id)->first();
        abort_if($row === null, 404);

        $tab = (int) $request->input('_tab', $row->TAB ?? 0);

        $value = $request->boolean('toggle')
            ? ($request->input('VALUE', '0') === '1' ? '1' : '0')
            : $request->input('VALUE', '');
        if (isset(self::NUMBER_SETTINGS[$row->NAME])) {
            [$min, $max] = self::NUMBER_SETTINGS[$row->NAME];
            $value = (string) $request->validate(['VALUE' => ['required', 'integer', "min:{$min}", "max:{$max}"]])['VALUE'];
        }

        DB::table('configuration')
            ->where('ID', $id)
            ->update(['VALUE' => $value]);

        if ($request->input('_back') === 'security') {
            $secTab = $request->input('_tab', 'passwords');

            return redirect()->route('admin.security', ['tab' => $secTab])->with('success', __('messages.admin.parametre_mis_jour'));
        }

        if ($request->input('_back') === 'monitoring') {
            return redirect()->route('admin.monitoring', ['tab' => 'settings'])->with('success', __('messages.admin.parametre_mis_jour'));
        }

        if ($request->input('_back') === 'notifications') {
            return redirect()->route('admin.notifications')->with('success', __('messages.admin.parametre_mis_jour'));
        }

        if ($request->input('_back') === 'maintenance') {
            return redirect()->route('admin.maintenance')->with('success', __('messages.admin.parametre_mis_jour'));
        }

        return redirect()->route('admin.settings')
            ->with('success', __('messages.admin.parametre_mis_jour'))
            ->with('_settings_tab', $tab);
    }

    public function uploadSetting(Request $request, int $id): RedirectResponse
    {
        $row = DB::table('configuration')->where('ID', $id)->where('IS_FILE', 1)->first();
        abort_if($row === null, 404);

        $tab = (int) $request->input('_tab', $row->TAB ?? 0);

        $request->validate([
            'file' => ['required', 'file', 'mimes:jpeg,png,gif,ico,webp', 'max:4096'],
        ]);

        app(UploadSecurityService::class)->assertSafe(
            $request->file('file'),
            ['jpeg', 'jpg', 'png', 'gif', 'ico', 'webp'],
            4096,
            'file',
        );

        // Remove old file from storage
        $old = $row->VALUE ?? '';
        if ($old && str_starts_with($old, 'theme/') && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        $path = $request->file('file')->store('theme', 'public');

        DB::table('configuration')->where('ID', $id)->update(['VALUE' => $path]);

        return redirect()->route('admin.settings')
            ->with('success', __('messages.admin.image_mise_jour'))
            ->with('_settings_tab', $tab);
    }

    public function deleteSetting(Request $request, int $id): RedirectResponse
    {
        $row = DB::table('configuration')->where('ID', $id)->where('IS_FILE', 1)->first();
        abort_if($row === null, 404);

        $tab = (int) $request->input('_tab', $row->TAB ?? 0);

        $path = $row->VALUE ?? '';
        if ($path && str_starts_with($path, 'theme/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        DB::table('configuration')->where('ID', $id)->update(['VALUE' => '']);

        return redirect()->route('admin.settings')
            ->with('success', __('messages.admin.image_supprimee'))
            ->with('_settings_tab', $tab);
    }

    // ── Password policy CRUD ──────────────────────────────────────────────────

    public function policyCreate(): View
    {
        $groups = ObGroup::orderBy('name')->get();

        return view('admin.password-policy-edit', [
            'policy' => null,
            'groups' => $groups,
        ]);
    }

    public function policyStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'min_length' => ['required', 'integer', 'min:6', 'max:128'],
            'expiry_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'require_uppercase' => ['sometimes', 'boolean'],
            'require_lowercase' => ['sometimes', 'boolean'],
            'require_digits' => ['sometimes', 'boolean'],
            'require_special' => ['sometimes', 'boolean'],
            'blocklist_check' => ['sometimes', 'boolean'],
            'require_2fa' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $validated['require_uppercase'] = $request->boolean('require_uppercase');
        $validated['require_lowercase'] = $request->boolean('require_lowercase');
        $validated['require_digits'] = $request->boolean('require_digits');
        $validated['require_special'] = $request->boolean('require_special');
        $validated['blocklist_check'] = $request->boolean('blocklist_check');
        $validated['require_2fa'] = $request->boolean('require_2fa');
        $validated['is_default'] = $request->boolean('is_default');

        if ($validated['is_default']) {
            ObPasswordPolicy::where('is_default', true)->update(['is_default' => false]);
        }

        $policy = ObPasswordPolicy::create($validated);
        $this->syncPolicyGroups($policy, $request->input('group_ids', []));

        return redirect()->route('admin.security', ['tab' => 'passwords'])
            ->with('success', __('messages.admin.politique_creee'));
    }

    public function policyEdit(int $id): View
    {
        $policy = ObPasswordPolicy::findOrFail($id);
        $groups = ObGroup::orderBy('name')->get();

        return view('admin.password-policy-edit', compact('policy', 'groups'));
    }

    public function policyUpdate(Request $request, int $id): RedirectResponse
    {
        $policy = ObPasswordPolicy::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'min_length' => ['required', 'integer', 'min:6', 'max:128'],
            'expiry_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'require_uppercase' => ['sometimes', 'boolean'],
            'require_lowercase' => ['sometimes', 'boolean'],
            'require_digits' => ['sometimes', 'boolean'],
            'require_special' => ['sometimes', 'boolean'],
            'blocklist_check' => ['sometimes', 'boolean'],
            'require_2fa' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $validated['require_uppercase'] = $request->boolean('require_uppercase');
        $validated['require_lowercase'] = $request->boolean('require_lowercase');
        $validated['require_digits'] = $request->boolean('require_digits');
        $validated['require_special'] = $request->boolean('require_special');
        $validated['blocklist_check'] = $request->boolean('blocklist_check');
        $validated['require_2fa'] = $request->boolean('require_2fa');
        $validated['is_default'] = $request->boolean('is_default');

        if ($validated['is_default']) {
            ObPasswordPolicy::where('id', '!=', $id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        $policy->update($validated);
        $this->syncPolicyGroups($policy, $request->input('group_ids', []));

        return redirect()->route('admin.security', ['tab' => 'passwords'])
            ->with('success', __('messages.admin.politique_mise_jour'));
    }

    public function policyDestroy(int $id): RedirectResponse
    {
        $policy = ObPasswordPolicy::findOrFail($id);
        abort_if($policy->is_default, 422, __('messages.admin.politique_par_defaut_ne_peut'));

        // Detach groups before deleting (nullOnDelete FK handles it, but be explicit).
        ObGroup::where('password_policy_id', $id)->update(['password_policy_id' => null]);
        $policy->delete();

        return redirect()->route('admin.security', ['tab' => 'passwords'])
            ->with('success', __('messages.admin.politique_supprimee'));
    }

    // ── LDAP ─────────────────────────────────────────────────────────────────

    /** @param string[] $groupIds */
    private function syncPolicyGroups(ObPasswordPolicy $policy, array $groupIds): void
    {
        $ids = array_map('intval', $groupIds);

        // Clear existing assignments for this policy, then re-assign selected groups.
        ObGroup::where('password_policy_id', $policy->id)
            ->whereNotIn('id', $ids)
            ->update(['password_policy_id' => null]);

        if ($ids !== []) {
            ObGroup::whereIn('id', $ids)
                ->update(['password_policy_id' => $policy->id]);
        }
    }

    /** Column definitions for the unified log table (ob_log_entry). */
    private function logColumns(): array
    {
        $levelBadge = [
            'debug' => 'ob-badge-archive', 'info' => 'ob-badge-int', 'notice' => 'ob-badge-int',
            'warning' => 'ob-badge-ben', 'error' => 'ob-badge-bloqued', 'critical' => 'ob-badge-bloqued',
            'alert' => 'ob-badge-bloqued', 'emergency' => 'ob-badge-bloqued',
        ];
        $levelMap = [];
        foreach ($levelBadge as $lvl => $css) {
            $levelMap[$lvl] = [ucfirst($lvl), $css];
        }
        $canalMap = [];
        foreach (array_keys(LoggingSettingService::CANALS) as $canal) {
            $canalMap[$canal] = [$canal, 'ob-badge-ext'];
        }

        return [
            ['key' => 'date', 'sortField' => 'date', 'label' => __('admin.monitoring.col_date'), 'type' => 'html', 'exportable' => true,
                'value' => fn ($log) => $log->created_at ? '<span style="white-space:nowrap">'.e($log->created_at->format('d/m/Y H:i:s')).'</span>' : __('common.empty_value'),
                'exportValue' => fn ($log) => $log->created_at?->format('d/m/Y H:i:s') ?? ''],
            ['key' => 'canal', 'sortField' => 'canal', 'label' => __('admin.monitoring.col_channel'), 'type' => 'badge', 'exportable' => true,
                'value' => fn ($log) => $log->channel, 'badgeMap' => $canalMap,
                'exportValue' => fn ($log) => $log->channel],
            ['key' => 'level', 'sortField' => 'level', 'label' => __('admin.monitoring.col_level'), 'type' => 'badge', 'exportable' => true,
                'value' => fn ($log) => $log->level, 'badgeMap' => $levelMap,
                'exportValue' => fn ($log) => $log->level],
            ['key' => 'message', 'sortField' => 'message', 'label' => __('admin.monitoring.col_message'), 'type' => 'html', 'alwaysVisible' => true, 'exportable' => true,
                'value' => function ($log) {
                    $html = e(Str::limit($log->message, 160));
                    if ($log->exception_class) {
                        $html .= '<div class="text-muted" style="font-size:var(--font-size-xs);">'.e($log->exception_class).'</div>';
                    }
                    if ($log->url) {
                        $html .= '<div class="text-muted" style="font-size:var(--font-size-xs);">'.e($log->method.' '.Str::limit($log->url, 80)).'</div>';
                    }

                    return $html;
                },
                'exportValue' => fn ($log) => $log->message],
            ['key' => 'url', 'sortField' => 'url', 'label' => __('admin.monitoring.col_route'), 'type' => 'text', 'exportable' => true,
                'value' => fn ($log) => $log->url ? $log->method.' '.Str::limit($log->url, 80) : __('common.empty_value'),
                'exportValue' => fn ($log) => $log->url ?? ''],
            ['key' => 'user', 'label' => __('admin.monitoring.col_user'), 'type' => 'text', 'exportable' => true,
                'value' => fn ($log) => $log->actor ? $log->actor->P_PRENOM.' '.$log->actor->P_NOM : __('common.empty_value'),
                'exportValue' => fn ($log) => $log->actor ? $log->actor->P_PRENOM.' '.$log->actor->P_NOM : ''],
            ['key' => 'details', 'label' => __('admin.monitoring.col_context'), 'type' => 'html', 'default' => false, 'exportable' => false,
                'value' => function ($log) {
                    $parts = '';
                    if (! empty($log->context)) {
                        $parts .= '<pre class="mb-1" style="font-size:var(--font-size-xs);white-space:pre-wrap;">'.e(json_encode($log->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'</pre>';
                    }
                    if ($log->exception_trace) {
                        $parts .= '<pre class="mb-0" style="font-size:var(--font-size-xs);white-space:pre-wrap;max-height:280px;overflow:auto;">'.e($log->exception_message."\n\n".$log->exception_trace).'</pre>';
                    }
                    if ($parts === '') {
                        return __('common.empty_value');
                    }

                    return '<details><summary style="cursor:pointer;"><i class="fas fa-code" aria-hidden="true"></i><span class="visually-hidden">'.e(__('admin.monitoring_details')).'</span></summary>'.$parts.'</details>';
                }],
        ];
    }
}
