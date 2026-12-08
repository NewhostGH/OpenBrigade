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

use App\Models\User;
use App\Services\EventNotificationService;
use App\Services\NotificationEngine;
use App\Services\TrainingResultService;
use App\Support\Notifications\NotificationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Training results (#119, legacy evenement_display.php tab 5 / evenement_diplome.php).
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('PS_ID')->nullable();
        $t->string('TF_CODE')->nullable();
        $t->integer('E_CHEF')->nullable();
        $t->integer('E_CLOSED')->default(0);
        $t->string('E_LIEU')->default('');
        $t->string('F_COMMENT')->nullable();
    });
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID')]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('P_ID'), $t->integer('TP_ID')->nullable(), $t->integer('EP_ABSENT')->default(0)]);
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID'), $t->integer('INSTRUCTOR')->default(0)]);
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_STATUT')->default('BEN');
        $t->date('P_BIRTHDATE')->nullable();
        $t->integer('P_SECTION')->default(10);
    });
    Schema::create('section', fn ($t) => [$t->integer('S_ID'), $t->string('S_CODE')]);
    Schema::create('type_formation', fn ($t) => [$t->string('TF_CODE'), $t->string('TF_LIBELLE')]);
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->string('TYPE');
        $t->string('DESCRIPTION');
        foreach (['PS_EXPIRABLE', 'PS_DIPLOMA', 'PS_NUMERO', 'PS_NATIONAL', 'PS_PRINTABLE', 'PH_LEVEL'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->string('PH_CODE')->nullable();
    });
    Schema::create('poste_hierarchie', fn ($t) => [$t->string('PH_CODE'), $t->integer('PH_UPDATE_LOWER_EXPIRY')->default(0), $t->integer('PH_UPDATE_MANDATORY')->default(0)]);
    Schema::create('personnel_formation', function ($t): void {
        $t->increments('PF_ID');
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('TF_CODE');
        $t->string('PF_DIPLOME')->nullable();
        $t->string('PF_COMMENT')->nullable();
        $t->integer('PF_ADMIS')->default(1);
        $t->date('PF_DATE')->nullable();
        $t->string('PF_RESPONSABLE')->nullable();
        $t->string('PF_LIEU')->nullable();
        $t->integer('E_CODE')->nullable();
        $t->integer('PF_UPDATE_BY')->nullable();
        $t->dateTime('PF_UPDATE_DATE')->nullable();
        $t->date('PF_EXPIRATION')->nullable();
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
        $t->integer('Q_UPDATED_BY')->nullable();
        $t->dateTime('Q_UPDATE_DATE')->nullable();
    });

    DB::table('section')->insert(['S_ID' => 10, 'S_CODE' => 'D26']);
    DB::table('type_formation')->insert([['TF_CODE' => 'I', 'TF_LIBELLE' => 'formation initiale'], ['TF_CODE' => 'R', 'TF_LIBELLE' => 'formation continue']]);
    DB::table('poste_hierarchie')->insert(['PH_CODE' => 'SEC', 'PH_UPDATE_LOWER_EXPIRY' => 1, 'PH_UPDATE_MANDATORY' => 0]);
    DB::table('poste')->insert([
        ['PS_ID' => 101, 'TYPE' => 'PSC1', 'DESCRIPTION' => 'Prévention et secours civiques', 'PS_EXPIRABLE' => 0, 'PS_DIPLOMA' => 1, 'PS_NUMERO' => 1, 'PS_NATIONAL' => 1, 'PS_PRINTABLE' => 1, 'PH_CODE' => null, 'PH_LEVEL' => 0],
        ['PS_ID' => 102, 'TYPE' => 'PSE1', 'DESCRIPTION' => 'Premiers secours en équipe 1', 'PS_EXPIRABLE' => 1, 'PS_DIPLOMA' => 1, 'PS_NUMERO' => 1, 'PS_NATIONAL' => 1, 'PS_PRINTABLE' => 0, 'PH_CODE' => 'SEC', 'PH_LEVEL' => 1],
        ['PS_ID' => 103, 'TYPE' => 'PSE2', 'DESCRIPTION' => 'Premiers secours en équipe 2', 'PS_EXPIRABLE' => 1, 'PS_DIPLOMA' => 1, 'PS_NUMERO' => 1, 'PS_NATIONAL' => 1, 'PS_PRINTABLE' => 0, 'PH_CODE' => 'SEC', 'PH_LEVEL' => 2],
    ]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Chef', 'P_PRENOM' => 'Jean', 'P_BIRTHDATE' => null],
        ['P_ID' => 2, 'P_NOM' => 'Admis', 'P_PRENOM' => 'Léa', 'P_BIRTHDATE' => '1990-01-01'],
        ['P_ID' => 3, 'P_NOM' => 'Recale', 'P_PRENOM' => 'Tom', 'P_BIRTHDATE' => now()->subYears(16)->toDateString()],
        ['P_ID' => 4, 'P_NOM' => 'Formateur', 'P_PRENOM' => 'Max', 'P_BIRTHDATE' => null],
        ['P_ID' => 5, 'P_NOM' => 'Absent', 'P_PRENOM' => 'Eva', 'P_BIRTHDATE' => null],
    ]);
    DB::table('type_participation')->insert(['TP_ID' => 7, 'INSTRUCTOR' => 1]);
    DB::table('evenement')->insert([
        ['E_CODE' => 50, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'PS_ID' => 101, 'TF_CODE' => 'I', 'E_CHEF' => 1, 'E_CLOSED' => 1, 'E_LIEU' => 'Valence'],
        ['E_CODE' => 51, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'PS_ID' => 103, 'TF_CODE' => 'R', 'E_CHEF' => 1, 'E_CLOSED' => 1, 'E_LIEU' => 'Valence'],
    ]);
    foreach ([50, 51] as $code) {
        DB::table('evenement_horaire')->insert([['E_CODE' => $code, 'EH_ID' => 1], ['E_CODE' => $code, 'EH_ID' => 2]]);
        DB::table('evenement_participation')->insert([
            ['E_CODE' => $code, 'EH_ID' => 1, 'P_ID' => 2, 'TP_ID' => null, 'EP_ABSENT' => 0],
            ['E_CODE' => $code, 'EH_ID' => 2, 'P_ID' => 2, 'TP_ID' => null, 'EP_ABSENT' => 0],
            ['E_CODE' => $code, 'EH_ID' => 1, 'P_ID' => 3, 'TP_ID' => 0, 'EP_ABSENT' => 0],
            ['E_CODE' => $code, 'EH_ID' => 1, 'P_ID' => 4, 'TP_ID' => 7, 'EP_ABSENT' => 0],
            ['E_CODE' => $code, 'EH_ID' => 1, 'P_ID' => 5, 'TP_ID' => 0, 'EP_ABSENT' => 1],
        ]);
    }

    $context = Mockery::mock(EventNotificationService::class);
    $context->shouldReceive('context')->andReturnUsing(fn () => new NotificationContext(null, 'evenement', 50));
    app()->instance(EventNotificationService::class, $context);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_participation', 'evenement_chef', 'type_participation', 'pompier', 'section',
        'type_formation', 'poste', 'poste_hierarchie', 'personnel_formation', 'qualification'] as $table) {
        Schema::dropIfExists($table);
    }
});

function resultsUser(int $pid, array $perms = []): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));

    return $user;
}

function resultsEvent(int $code): stdClass
{
    return DB::table('evenement')->where('E_CODE', $code)->first();
}

/** @return ArrayObject<int, string> raised events */
function resultsEngineSpy(): ArrayObject
{
    /** @var ArrayObject<int, string> $raised */
    $raised = new ArrayObject([]);
    $engine = Mockery::mock(NotificationEngine::class);
    $engine->shouldReceive('raise')->andReturnUsing(function (string $event) use ($raised) {
        $raised[] = $event;

        return 1;
    });
    app()->instance(NotificationEngine::class, $engine);

    return $raised;
}

test('trainees are the participants without a function, present at least once', function () {
    $trainees = collect(app(TrainingResultService::class)->trainees(resultsEvent(50)))->keyBy('id');

    expect($trainees->keys()->all())->toBe([2, 3])           // not the trainer (4), not the absent (5)
        ->and($trainees[2]['partial'])->toBeFalse()
        ->and($trainees[3]['partial'])->toBeTrue()            // only one part of two
        ->and($trainees[3]['minor'])->toBeTrue();
});

test('an initial training grants the competence with the diploma number and notifies, national diplomas to print included', function () {
    $raised = resultsEngineSpy();
    $service = app(TrainingResultService::class);

    $count = $service->save(resultsEvent(50), [2 => ['passed' => true, 'number' => 'PSC1-2026-07', 'expiry' => null]], 'Bonne session', false, resultsUser(1));

    expect($count)->toBe(1)
        ->and(DB::table('personnel_formation')->where(['E_CODE' => 50, 'P_ID' => 2])->value('PF_DIPLOME'))->toBe('PSC1-2026-07')
        ->and(DB::table('personnel_formation')->where(['E_CODE' => 50, 'P_ID' => 2])->value('PF_RESPONSABLE'))->toBe('Jean CHEF')
        ->and(DB::table('qualification')->where(['P_ID' => 2, 'PS_ID' => 101])->exists())->toBeTrue()
        ->and(DB::table('qualification')->where(['P_ID' => 3])->exists())->toBeFalse()
        ->and(DB::table('evenement')->where('E_CODE', 50)->value('F_COMMENT'))->toBe('Bonne session')
        ->and($raised->getArrayCopy())->toBe(['activite.formation_resultats', 'activite.diplomes_a_imprimer']);

    // Unchecking a trainee removes their training record, the competence is kept.
    $service->save(resultsEvent(50), [], null, false, resultsUser(1));
    expect(DB::table('personnel_formation')->where('E_CODE', 50)->count())->toBe(0)
        ->and(DB::table('qualification')->where(['P_ID' => 2, 'PS_ID' => 101])->exists())->toBeTrue();
});

test('a continuing training moves the expiry date and, when asked, the lower competences of the hierarchy', function () {
    resultsEngineSpy();
    DB::table('qualification')->insert([
        ['P_ID' => 2, 'PS_ID' => 103, 'Q_VAL' => '1', 'Q_EXPIRATION' => '2026-12-31', 'Q_UPDATED_BY' => null, 'Q_UPDATE_DATE' => null],
        ['P_ID' => 2, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => '2026-12-31', 'Q_UPDATED_BY' => null, 'Q_UPDATE_DATE' => null],
    ]);

    app(TrainingResultService::class)->save(resultsEvent(51), [2 => ['passed' => true, 'number' => 'ignored', 'expiry' => '2027-12-31']], null, true, resultsUser(1));

    expect(DB::table('qualification')->where(['P_ID' => 2, 'PS_ID' => 103])->value('Q_EXPIRATION'))->toStartWith('2027-12-31')
        ->and(DB::table('qualification')->where(['P_ID' => 2, 'PS_ID' => 102])->value('Q_EXPIRATION'))->toStartWith('2027-12-31')
        ->and(DB::table('personnel_formation')->where('E_CODE', 51)->value('PF_DIPLOME'))->toBeNull(); // numbers only for initial trainings
});

test('results are entered once the activity is closed, by its responsable or permission 4', function () {
    $service = app(TrainingResultService::class);
    $event = resultsEvent(50);

    expect($service->canEdit(resultsUser(1), $event))->toBeTrue()
        ->and($service->canEdit(resultsUser(9), $event))->toBeFalse()
        ->and($service->canEdit(resultsUser(9, [4]), $event))->toBeTrue()
        ->and($service->canView(resultsUser(9, [15]), $event))->toBeTrue();

    DB::table('evenement')->where('E_CODE', 50)->update(['E_CLOSED' => 0]);
    expect($service->canEdit(resultsUser(1), resultsEvent(50)))->toBeFalse();
});
