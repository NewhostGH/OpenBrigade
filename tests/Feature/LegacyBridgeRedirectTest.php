<?php

use App\Http\Controllers\Legacy\LegacyBridgeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Bridge routes of legacy pages that have a native version redirect to it (#126).
 */

test('every native target of a legacy redirect exists', function () {
    $source = (string) file_get_contents(base_path('routes/web_legacy_bridge.php'));
    preg_match_all("/LegacyBridgeController::to\\('([a-z0-9_.\\-]+)', \\[[^\\]]*\\](?:, '([a-z0-9_.\\-]+)')?(?:, \\[[^\\]]*\\])?\\)/", $source, $m, PREG_SET_ORDER);

    expect(count($m))->toBeGreaterThan(150);
    foreach ($m as $match) {
        expect(Route::has($match[1]))->toBeTrue("Missing route {$match[1]}");
        if (! empty($match[2])) {
            expect(Route::has($match[2]))->toBeTrue("Missing route {$match[2]}");
        }
    }
});

test('the legacy id is carried over, with a fallback when absent', function () {
    $equipment = LegacyBridgeController::to('equipment.edit', ['mid', 'MA_ID'], 'equipment.index');
    $billing = LegacyBridgeController::to('event.show', ['evenement'], 'event.index', ['tab' => 'billing']);

    expect($equipment(Request::create('/legacy/upd_materiel.php', 'GET', ['mid' => 42]))->getTargetUrl())->toEndWith('/logistics/equipment/42')
        ->and($equipment(Request::create('/legacy/upd_materiel.php'))->getTargetUrl())->toEndWith('/logistics/equipment')
        ->and($billing(Request::create('/legacy/evenement_facturation.php', 'POST', ['evenement' => 7]))->getTargetUrl())->toEndWith('/operations/events/7?tab=billing')
        ->and($equipment(Request::create('/legacy/upd_materiel.php', 'GET', ['mid' => 'x']))->getTargetUrl())->toEndWith('/logistics/equipment');
});
