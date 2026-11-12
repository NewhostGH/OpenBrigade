<?php

use App\Services\VictimService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The intervention sheet lists every team of the activity, each marked engaged
// or not; a team not engaged must not cut the list short.

beforeEach(function () {
    Schema::create('evenement_equipe', fn ($t) => [$t->integer('E_CODE'), $t->integer('EE_ID'), $t->string('EE_NAME'), $t->integer('EE_ORDER')]);
    Schema::create('intervention_equipe', fn ($t) => [$t->integer('EL_ID'), $t->integer('E_CODE'), $t->integer('EE_ID')]);
    DB::table('evenement_equipe')->insert([
        ['E_CODE' => 1, 'EE_ID' => 1, 'EE_NAME' => 'Poste', 'EE_ORDER' => 1],
        ['E_CODE' => 1, 'EE_ID' => 2, 'EE_NAME' => 'Mobile 1', 'EE_ORDER' => 2],
        ['E_CODE' => 1, 'EE_ID' => 3, 'EE_NAME' => 'Mobile 2', 'EE_ORDER' => 3],
    ]);
    DB::table('intervention_equipe')->insert(['EL_ID' => 9, 'E_CODE' => 1, 'EE_ID' => 3]);
});

it('marks every team, engaged or not', function () {
    $teams = app(VictimService::class)->teams(1, 9);

    expect($teams->pluck('engaged', 'EE_ID')->all())->toBe([1 => false, 2 => false, 3 => true]);
});
