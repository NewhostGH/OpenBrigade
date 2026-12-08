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

use App\Models\User;
use App\Services\DashboardService;
use App\Services\GeneralSettingService;
use App\Services\PreferenceService;
use App\Services\StatisticsDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dash): View
    {
        $user = auth()->user();
        $prefs = app(PreferenceService::class);
        $limit = (int) $request->query('number_events', $prefs->activitiesCount((int) $user->P_ID));
        $layout = $dash->getWidgetLayout($user);

        return view('dashboard.index', [
            'stats' => $dash->getStats($user),
            'showStats' => $prefs->showStats((int) $user->P_ID),
            'passwordExpiry' => $dash->getPasswordExpiry($user),
            'competenceAlerts' => $dash->getCompetenceWarnings($user),
            'welcome' => $dash->getWelcome($user),
            'myActivities' => $this->cap($dash->getMyActivities($user), ['events'], $limit),
            'events' => $dash->getEvents($user, $limit),
            'duty' => $this->cap($dash->getDuty($user), ['duty'], $limit),
            'infos' => $this->cap($dash->getInfos($user), ['consignes', 'actualites'], $limit),
            'birthdays' => $this->capBirthdays($dash->getBirthdays($user), $limit),
            'vehicles' => $this->cap($dash->getVehiclesAlerts($user), ['items'], $limit),
            'consumables' => $this->cap($dash->getConsumablesAlerts($user), ['items'], $limit),
            'cp' => $this->cap($dash->getCpAlerts($user), ['items'], $limit),
            'horaires' => $this->cap($dash->getHorairesAlerts($user), ['rows'], $limit),
            'remplacements' => $dash->getReplacementsAlerts($user),
            'replacementRequests' => $dash->getReplacementRequests($user),
            'unpaidActivities' => $this->cap($dash->getUnpaidActivities($user), ['rows'], $limit),
            'missingStats' => $this->cap($dash->getMissingStats($user), ['rows'], $limit),
            'expenses' => $dash->getExpenses($user, $limit),
            'training' => $this->cap($dash->getTraining($user), ['asTrainee', 'asTrainer'], $limit),
            'mc' => $this->cap($dash->getMcEvents($user), ['events'], $limit),
            'sectionLinks' => $dash->getSectionLinks($user),
            'about' => $dash->getAbout($user),
            'napkin' => $user->hasPermission(27)
                ? app(StatisticsDashboardService::class)->forSection((int) $user->P_SECTION, now()->year, $limit)
                : null,
            'numberEvents' => $limit,
            'activitiesCount' => $prefs->get((int) $user->P_ID, PreferenceService::ACTIVITIES_COUNT),
            'widgetsByColumn' => $layout['columns'],
            'hiddenWidgets' => $layout['hidden'],
            'photoNag' => $this->photoNag(),
        ]);
    }

    /**
     * Keep the first $limit items of each listed key: the « number of items » choice of the
     * dashboard (très peu … tout) applies to every list widget.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function cap(array $payload, array $keys, int $limit): array
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && is_countable($payload[$key]) && count($payload[$key]) > $limit) {
                $items = $payload[$key];
                $payload[$key] = $items instanceof Collection ? $items->take($limit) : array_slice($items, 0, $limit);
            }
        }

        return $payload;
    }

    /**
     * Birthdays come grouped by day: keep the first $limit people over all the days.
     *
     * @param  array<string, mixed>  $birthdays
     * @return array<string, mixed>
     */
    private function capBirthdays(array $birthdays, int $limit): array
    {
        $left = $limit;
        foreach ($birthdays['days'] ?? [] as $i => $day) {
            $rows = $day['rows'] ?? [];
            $birthdays['days'][$i]['rows'] = array_slice($rows, 0, max(0, $left));
            $left -= count($birthdays['days'][$i]['rows']);
        }
        $birthdays['days'] = array_values(array_filter($birthdays['days'] ?? [], fn ($d) => ! empty($d['rows'])));

        return $birthdays;
    }

    /**
     * True when the mandatory-photo setting (68) is on and the connected
     * member has no profile photo: surfaces the dashboard nag banner.
     * Guarded: an unreadable setting must never break the dashboard.
     */
    private function photoNag(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        try {
            return app(GeneralSettingService::class)->photoRequired()
                && trim((string) ($user->P_PHOTO ?? '')) === '';
        } catch (\Throwable) {
            return false;
        }
    }

    public function saveLayout(Request $request): JsonResponse
    {
        $pid = (int) auth()->user()->P_ID;
        $layout = $request->input('layout', []);
        $allowed = array_column(DashboardService::WIDGET_DEFAULTS, 'key');

        DB::transaction(function () use ($pid, $layout, $allowed) {
            DB::table('ob_dashboard_layout')->where('P_ID', $pid)->delete();
            foreach ($layout as $i => $item) {
                $key = $item['key'] ?? '';
                $col = (int) ($item['col'] ?? 1);
                if (! in_array($key, $allowed, true) || $col < 1 || $col > 3) {
                    continue;
                }
                DB::table('ob_dashboard_layout')->insert([
                    'P_ID' => $pid,
                    'widget_key' => $key,
                    'col' => $col,
                    'position' => (int) ($item['position'] ?? $i),
                    'visible' => isset($item['visible']) ? (int) (bool) $item['visible'] : 1,
                ]);
            }
        });

        $prefs = [];
        if ($request->has('show_stats')) {
            $prefs[PreferenceService::SHOW_STATS] = $request->boolean('show_stats') ? '1' : '0';
        }
        if (in_array((string) $request->input('activities_count'), PreferenceService::ACTIVITIES_COUNTS, true)) {
            $prefs[PreferenceService::ACTIVITIES_COUNT] = (string) $request->input('activities_count');
        }
        app(PreferenceService::class)->save($pid, $prefs);

        return response()->json(['ok' => true]);
    }
}
