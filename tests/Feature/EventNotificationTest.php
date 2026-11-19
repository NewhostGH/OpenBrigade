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
use App\Services\NotificationService;
use App\Services\PermissionResolver;
use App\Services\SectionScopeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Activity notifications (#12, legacy evenement_notify.php) through the
 * notification engine (#116) with the factory notifications: who receives
 * each mail, opt-outs on permission-based recipients, and the E_MAIL flags.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->default('');
        $t->string('S_DESCRIPTION')->default('');
        $t->string('S_EMAIL')->nullable();
        $t->string('S_EMAIL2')->nullable();
        $t->string('S_EMAIL3')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_SEXE')->default('M');
        $t->string('P_EMAIL')->nullable();
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
    });
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE')->primary();
        $t->string('TE_LIBELLE');
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_CHEF')->nullable();
        $t->integer('E_PARENT')->nullable();
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->integer('E_NB')->default(0);
        $t->text('E_COMMENT')->nullable();
        $t->time('E_HEURE_RDV')->nullable();
        $t->string('E_LIEU_RDV')->nullable();
        $t->string('E_WHATSAPP')->nullable();
        $t->integer('E_CLOSED')->default(0);
        $t->integer('E_CANCELED')->default(0);
        $t->string('E_CANCEL_DETAIL')->nullable();
        $t->integer('E_VISIBLE_INSIDE')->default(1);
        $t->integer('E_EXTERIEUR')->default(0);
        $t->integer('E_MAIL1')->default(0);
        $t->integer('E_MAIL2')->default(0);
        $t->integer('E_MAIL3')->default(0);
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
        $t->time('EH_DEBUT');
        $t->time('EH_FIN');
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->integer('EP_ABSENT')->default(0);
        $t->integer('EP_REMINDER')->default(0);
        $t->string('EP_COMMENT')->nullable();
    });
    Schema::create('type_bilan', function ($t): void {
        $t->string('TE_CODE');
        $t->integer('TB_NUM');
    });
    Schema::create('bilan_evenement', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('TB_NUM');
    });
    Schema::create('evenement_chef', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('E_CHEF');
    });
    Schema::create('evenement_vehicule', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('V_ID');
    });
    Schema::create('vehicule', function ($t): void {
        $t->integer('V_ID')->primary();
        $t->string('TV_CODE');
        $t->string('V_INDICATIF')->nullable();
        $t->string('V_IMMATRICULATION')->nullable();
    });
    foreach (['ob_personnel_section', 'ob_user_assignment'] as $table) {
        Schema::create($table, function ($t): void {
            $t->integer('person_id');
            $t->integer('section_id');
            $t->integer('group_id')->nullable();
        });
    }
    Schema::create('notification_block', function ($t): void {
        $t->integer('P_ID');
        $t->integer('F_ID');
    });

    DB::table('section')->insert([
        ['S_ID' => 10, 'S_PARENT' => 0, 'S_CODE' => 'D26', 'S_DESCRIPTION' => 'Drôme', 'S_EMAIL2' => 'secretariat@d26.test'],
        ['S_ID' => 11, 'S_PARENT' => 10, 'S_CODE' => 'VAL', 'S_DESCRIPTION' => 'Valence', 'S_EMAIL2' => null],
        ['S_ID' => 20, 'S_PARENT' => 0, 'S_CODE' => 'D07', 'S_DESCRIPTION' => 'Ardèche', 'S_EMAIL2' => null],
    ]);
    $people = [
        [1, 'Garnier', 'Hélène', 10, 'BEN'], // holds 21 in D26
        [2, 'Roux', 'Julien', 10, 'BEN'],    // holds 21 but opted out
        [3, 'Lambert', 'Sophie', 11, 'BEN'], // activity chief
        [4, 'Girard', 'Thomas', 11, 'BEN'],  // participant
        [5, 'Faure', 'Léa', 11, 'BEN'],      // participant, absent (F)
        [6, 'Chabert', 'Laurent', 20, 'BEN'], // reinforcement chief
        [7, 'Vidal', 'Nadia', 11, 'SAL'],    // salaried member
        [8, 'Rey', 'Marc', 11, 'BEN'],       // holds 13 in VAL
    ];
    foreach ($people as [$id, $nom, $prenom, $sid, $statut]) {
        DB::table('pompier')->insert(['P_ID' => $id, 'P_NOM' => $nom, 'P_PRENOM' => $prenom, 'P_SECTION' => $sid,
            'P_STATUT' => $statut, 'P_EMAIL' => "p{$id}@test"]);
    }
    DB::table('pompier')->whereIn('P_ID', [5, 7])->update(['P_SEXE' => 'F']);
    DB::table('notification_block')->insert(['P_ID' => 2, 'F_ID' => 21]);
    DB::table('type_evenement')->insert(['TE_CODE' => 'REN', 'TE_LIBELLE' => 'Renfort']);
    DB::table('evenement')->insert([
        ['E_CODE' => 100, 'TE_CODE' => 'REN', 'S_ID' => 10, 'E_CHEF' => 3, 'E_PARENT' => null, 'E_LIBELLE' => 'Crue de la Drôme', 'E_NB' => 10],
        ['E_CODE' => 101, 'TE_CODE' => 'REN', 'S_ID' => 20, 'E_CHEF' => 6, 'E_PARENT' => 100, 'E_LIBELLE' => 'Renfort Ardèche', 'E_NB' => 0],
    ]);
    DB::table('evenement_horaire')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-02',
        'EH_DATE_FIN' => '2026-11-02', 'EH_DEBUT' => '07:00:00', 'EH_FIN' => '19:00:00']);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 4, 'EP_ABSENT' => 0],
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 5, 'EP_ABSENT' => 1],
    ]);

    // Permission holders: 1 and 2 hold 21 in D26, 8 holds 13; nobody else holds anything.
    $resolver = Mockery::mock(PermissionResolver::class);
    $resolver->shouldReceive('allows')->andReturnUsing(fn (User $u, int $fid) => match ($fid) {
        21 => in_array((int) $u->P_ID, [1, 2], true),
        13 => (int) $u->P_ID === 8,
        default => false,
    });
    app()->instance(PermissionResolver::class, $resolver);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->andReturn([10, 11]);
    app()->instance(SectionScopeService::class, $scope);

    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true);
    app()->instance(NotificationService::class, $mailer);

    Bus::fake();
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['section', 'pompier', 'type_evenement', 'evenement', 'evenement_horaire', 'evenement_participation',
        'evenement_chef', 'evenement_vehicule', 'vehicule', 'ob_personnel_section', 'ob_user_assignment', 'notification_block',
        'type_bilan', 'bilan_evenement'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @return Collection<int, array{to: string, subject: string, body: string}> */
function sentMails(): Collection
{
    return DB::table('ob_mail_queue')->orderBy('id')->get()
        ->map(fn ($m) => ['to' => (string) $m->recipient, 'subject' => (string) $m->subject, 'body' => (string) $m->body_text]);
}

function notifySender(): User
{
    return User::find(3);
}

test('creation mails the section notification holders who did not opt out, the chief and the secretariat', function () {
    $sent = app(EventNotificationService::class)->created(100, notifySender());

    expect(sentMails()->pluck('to')->sort()->values()->all())->toBe(['p1@test', 'p3@test', 'secretariat@d26.test'])
        ->and($sent)->toBe(3)
        ->and(sentMails()->first()['subject'])->toBe('Création : Renfort : Crue de la Drôme')
        ->and(sentMails()->first()['body'])->toContain('Bonjour Hélène,')->toContain('Organisée par : D26 – Drôme');
});

test('a hidden activity is not announced', function () {
    DB::table('evenement')->where('E_CODE', 100)->update(['E_VISIBLE_INSIDE' => 0]);

    expect(app(EventNotificationService::class)->created(100, notifySender()))->toBe(0);
});

test('the validation lists the retained participants and warns reinforcement chiefs separately', function () {
    DB::table('evenement')->where('E_CODE', 100)->update(['E_CLOSED' => 1]);

    app(EventNotificationService::class)->manual(100, 'closed', notifySender());

    $main = sentMails()->filter(fn ($m) => str_contains($m['body'], 'personnes retenues'));
    expect($main->pluck('to')->sort()->values()->all())->toBe(['p1@test', 'p3@test', 'p4@test', 'secretariat@d26.test'])
        ->and($main->first()['body'])->toContain('GIRARD Thomas')
        ->and(str_contains($main->first()['body'], 'FAURE'))->toBeFalse()
        ->and(sentMails()->filter(fn ($m) => str_contains($m['body'], 'votre renfort'))->pluck('to')->all())->toBe(['p6@test'])
        ->and((int) DB::table('evenement')->where('E_CODE', 100)->value('E_MAIL2'))->toBe(1);
});

test('the cancellation reaches every participant and carries the reason', function () {
    DB::table('evenement')->where('E_CODE', 100)->update(['E_CANCELED' => 1, 'E_CANCEL_DETAIL' => 'décrue']);

    app(EventNotificationService::class)->manual(100, 'canceled', notifySender());

    expect(sentMails()->pluck('to')->all())->toContain('p4@test', 'p5@test', 'p3@test')
        ->and(sentMails()->first()['body'])->toContain('annulée (décrue)');
});

test('an absence mails the person and the responsables', function () {
    app(EventNotificationService::class)->absent(100, 5, notifySender());

    expect(sentMails()->pluck('to')->sort()->values()->all())->toBe(['p3@test', 'p5@test'])
        ->and(sentMails()->first()['body'])->toContain('Léa FAURE sera absente');
});

test('a removal warns the chiefs only once the activity is closed', function () {
    $service = app(EventNotificationService::class);
    $service->removed(100, 4, notifySender());
    expect(sentMails()->pluck('to')->all())->toBe(['p4@test']);

    DB::table('ob_mail_queue')->delete();
    DB::table('evenement')->where('E_CODE', 100)->update(['E_CLOSED' => 1]);
    $service->removed(100, 4, notifySender());
    expect(sentMails()->pluck('to')->sort()->values()->all())->toBe(['p3@test', 'p4@test']);
});

test('registering a salaried member warns their section schedule managers', function () {
    app(EventNotificationService::class)->added(100, 7, notifySender());

    expect(sentMails()->pluck('to')->all())->toBe(['p8@test'])
        ->and(sentMails()->first()['body'])->toContain('Nadia VIDAL (salariée)');
});

test('registering on a reinforcement whose main activity is closed warns the main chiefs', function () {
    DB::table('evenement')->where('E_CODE', 100)->update(['E_CLOSED' => 1]);

    app(EventNotificationService::class)->added(101, 6, notifySender());

    expect(sentMails()->pluck('to')->all())->toBe(['p3@test']);
});

test('the day-before reminder goes to flagged participants of shifts starting that day', function () {
    DB::table('evenement_participation')->where('P_ID', 4)->update(['EP_REMINDER' => 1, 'EP_COMMENT' => 'Sac lot A']);
    DB::table('evenement_participation')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 6, 'EP_ABSENT' => 0, 'EP_REMINDER' => 0]);

    $sent = app(EventNotificationService::class)->dayBeforeReminders(Carbon\Carbon::parse('2026-11-02'));

    expect($sent)->toBe(1)
        ->and(sentMails()->pluck('to')->all())->toBe(['p4@test'])
        ->and(sentMails()->first()['subject'])->toBe('Rappel : Renfort : Crue de la Drôme')
        ->and(sentMails()->first()['body'])->toContain('Sac lot A');
    expect(app(EventNotificationService::class)->dayBeforeReminders(Carbon\Carbon::parse('2026-11-03')))->toBe(0);
});

test('missing statistics are reminded to the responsables three days after the end', function () {
    DB::table('type_bilan')->insert(['TE_CODE' => 'REN', 'TB_NUM' => 1]);
    $service = app(EventNotificationService::class);

    expect($service->missingStatistics(Carbon\Carbon::parse('2026-11-02')))->toBe(1)
        ->and(sentMails()->pluck('to')->all())->toBe(['p3@test']);

    DB::table('bilan_evenement')->insert(['E_CODE' => 100, 'TB_NUM' => 1]);
    expect($service->missingStatistics(Carbon\Carbon::parse('2026-11-02')))->toBe(0);
});
