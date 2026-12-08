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

use App\Services\BackupService;
use App\Services\TelemetryService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        $phpVersion = PHP_VERSION;
        $laravelVersion = app()->version();
        $dbVersion = DB::selectOne('SELECT VERSION() as v')->v ?? __('common.empty_value');
        $appVersion = DB::table('configuration')->where('ID', 1)->value('VALUE') ?? __('common.empty_value');
        $env = app()->environment();
        $debugMode = config('app.debug') ? __('messages.maintenance.active') : __('messages.maintenance.desactive');

        $status = $this->migrationStatus();
        $pending = count(array_filter($status, fn ($m) => ! $m['ran']));
        // The VERSION file is the code; configuration row 1 is what the database was migrated to.
        $codeVersion = trim((string) @file_get_contents(base_path('VERSION'))) ?: __('common.empty_value');

        // Maintenance-related configuration rows (hidden from the settings
        // grid: this page is their home), mode, banner text, auto-optimize.
        $maintSettings = DB::table('configuration')
            ->whereIn('NAME', ['maintenance_mode', 'maintenance_text', 'auto_optimize', 'ameliorations'])
            ->get()
            ->keyBy('NAME');

        $telemetry = app(TelemetryService::class);

        return view('admin.maintenance.index', compact(
            'phpVersion', 'laravelVersion', 'dbVersion', 'appVersion', 'env', 'debugMode', 'status', 'maintSettings', 'telemetry', 'pending', 'codeVersion'
        ));
    }

    /** Clear the application/config/route/view caches. */
    public function clearCaches(): RedirectResponse
    {
        foreach (['cache:clear', 'config:clear', 'route:clear', 'view:clear'] as $command) {
            Artisan::call($command);
        }

        Audit::action('maintenance.caches_cleared');

        return redirect()->route('admin.maintenance')
            ->with('success', __('admin.maintenance.caches_cleared'));
    }

    /**
     * Apply the pending migrations from the browser (legacy
     * update_app.php / upgrade.php), after a backup unless unticked.
     */
    public function migrate(Request $request, BackupService $backups): RedirectResponse
    {
        if (collect($this->migrationStatus())->every(fn ($m) => $m['ran'])) {
            return redirect()->route('admin.maintenance')->with('info', __('admin.maintenance.migrate_none'));
        }
        if ($request->boolean('backup', true)) {
            [$file, $error] = $backups->createBackup();
            if ($error !== null) {
                return redirect()->route('admin.maintenance')->with('error', __('admin.maintenance.migrate_backup_failed', ['error' => $error]));
            }
        }

        try {
            $code = Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            Audit::action('maintenance.migrate_failed', ['error' => $e->getMessage()]);

            return redirect()->route('admin.maintenance')->with('error', __('admin.maintenance.migrate_failed', ['error' => $e->getMessage()]));
        }
        Artisan::call('optimize:clear');
        Audit::action('maintenance.migrated', ['code' => $code, 'backup' => $file ?? null]);

        return redirect()->route('admin.maintenance')->with($code === 0 ? 'success' : 'error',
            __($code === 0 ? 'admin.maintenance.migrate_done' : 'admin.maintenance.migrate_failed', ['error' => trim(Artisan::output())]));
    }

    /** Run OPTIMIZE TABLE now (bypasses the auto_optimize gate). */
    public function optimizeDatabase(): RedirectResponse
    {
        $code = Artisan::call('ob:db:optimize', ['--force' => true]);
        $summary = trim(Artisan::output());

        return redirect()->route('admin.maintenance')->with(
            $code === 0 ? 'success' : 'error',
            $summary !== '' ? $summary : __('admin.maintenance.optimize_done'),
        );
    }

    /** Trim the observability log to its retention window now. */
    public function pruneLogs(): RedirectResponse
    {
        Artisan::call('ob:logs:prune');
        Audit::action('maintenance.logs_pruned');

        return redirect()->route('admin.maintenance')
            ->with('success', __('admin.maintenance.logs_pruned'));
    }

    /** Send the anonymous telemetry ping now (legacy "Envoyer feedback"). */
    public function sendTelemetry(TelemetryService $telemetry): RedirectResponse
    {
        if (! $telemetry->enabled()) {
            return redirect()->route('admin.maintenance')->with('error', __('admin.maintenance.telemetry_disabled'));
        }

        $ok = $telemetry->send();
        Audit::action('maintenance.telemetry_sent', ['accepted' => $ok]);

        return redirect()->route('admin.maintenance')
            ->with($ok ? 'success' : 'warning', __($ok ? 'admin.maintenance.telemetry_sent' : 'admin.maintenance.telemetry_failed'));
    }

    private function migrationStatus(): array
    {
        $ran = DB::table('migrations')
            ->pluck('migration')
            ->flip();

        // Release migrations only: their steps (database/migrations/<x.y.z>/) are not migrations.
        $files = collect(File::glob(database_path('migrations/*.php')))
            ->map(fn ($f) => pathinfo($f, PATHINFO_FILENAME))
            ->sort()
            ->values();

        return $files->map(fn ($name) => [
            'ran' => $ran->has($name),
            'name' => $name,
        ])->toArray();
    }
}
