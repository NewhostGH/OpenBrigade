<?php

use App\Http\Controllers\Legacy\LegacyBridgeController;
use Illuminate\Http\Request;

/*
 * Bridge routes of legacy pages that have a native version redirect to it (#126).
 */

test('the legacy id is carried over, with a fallback when absent', function () {
    $equipment = LegacyBridgeController::to('equipment.edit', ['mid', 'MA_ID'], 'equipment.index');
    $billing = LegacyBridgeController::to('event.show', ['evenement'], 'event.index', ['tab' => 'billing']);

    expect($equipment(Request::create('/legacy/upd_materiel.php', 'GET', ['mid' => 42]))->getTargetUrl())->toEndWith('/logistics/equipment/42')
        ->and($equipment(Request::create('/legacy/upd_materiel.php'))->getTargetUrl())->toEndWith('/logistics/equipment')
        ->and($billing(Request::create('/legacy/evenement_facturation.php', 'POST', ['evenement' => 7]))->getTargetUrl())->toEndWith('/operations/events/7?tab=billing')
        ->and($equipment(Request::create('/legacy/upd_materiel.php', 'GET', ['mid' => 'x']))->getTargetUrl())->toEndWith('/logistics/equipment');
});
