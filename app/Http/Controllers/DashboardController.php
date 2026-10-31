<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use App\Services\GeneralSettingService;
use App\Services\PreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            'myActivities' => $dash->getMyActivities($user),
            'events' => $dash->getEvents($user, $limit),
            'duty' => $dash->getDuty($user),
            'infos' => $dash->getInfos($user),
            'birthdays' => $dash->getBirthdays($user),
            'vehicles' => $dash->getVehiclesAlerts($user),
            'consumables' => $dash->getConsumablesAlerts($user),
            'cp' => $dash->getCpAlerts($user),
            'horaires' => $dash->getHorairesAlerts($user),
            'remplacements' => $dash->getReplacementsAlerts($user),
            'replacementRequests' => $dash->getReplacementRequests($user),
            'unpaidActivities' => $dash->getUnpaidActivities($user),
            'missingStats' => $dash->getMissingStats($user),
            'expenses' => $dash->getExpenses($user),
            'training' => $dash->getTraining($user),
            'mc' => $dash->getMcEvents($user),
            'sectionLinks' => $dash->getSectionLinks($user),
            'about' => $dash->getAbout($user),
            'numberEvents' => $limit,
            'activitiesCount' => $prefs->activitiesCount((int) $user->P_ID),
            'widgetsByColumn' => $layout['columns'],
            'hiddenWidgets' => $layout['hidden'],
            'photoNag' => $this->photoNag(),
        ]);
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
