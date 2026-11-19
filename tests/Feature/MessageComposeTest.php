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

use App\Http\Controllers\MessageComposeController;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SectionScopeService;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Communication ▸ Écrire un message (#25, legacy mail_create.php): recipients
 * limited to visible sections, e-mails through the notification engine,
 * SMS with permission 23 and an smslog entry.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE')->default('');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->default('');
        $t->string('P_PHONE')->default('');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
    });
    Schema::create('ob_personnel_section', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
    });
    Schema::create('smslog', function ($t): void {
        $t->integer('P_ID');
        $t->dateTime('S_DATE');
        $t->string('S_TEXTE', 200);
        $t->integer('S_NB');
        $t->integer('S_ID');
        $t->string('S_PROVIDER', 100);
    });
    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'VAL'], ['S_ID' => 20, 'S_CODE' => 'AUB']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne', 'P_EMAIL' => 'anne@brigade.test', 'P_PHONE' => '0600000001', 'P_SECTION' => 10],
        ['P_ID' => 2, 'P_NOM' => 'Mathieu', 'P_PRENOM' => 'Luc', 'P_EMAIL' => '', 'P_PHONE' => '0600000002', 'P_SECTION' => 10],
        ['P_ID' => 3, 'P_NOM' => 'Masson', 'P_PRENOM' => 'Eva', 'P_EMAIL' => 'eva@brigade.test', 'P_PHONE' => '', 'P_SECTION' => 20],
    ]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);

    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    Bus::fake();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['section', 'pompier', 'ob_personnel_section', 'smslog'] as $table) {
        Schema::dropIfExists($table);
    }
});

function composer(bool $sms = false): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 9, 'P_PRENOM' => 'Julien', 'P_NOM' => 'Roux', 'P_SECTION' => 10, 'P_ACTIF' => 1, 'P_EMAIL' => 'julien@brigade.test']);
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => $fid !== 23 || $sms);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);

    return $user;
}

function mailer(bool $mail = true, bool $sms = true): NotificationService&MockInterface
{
    $mock = Mockery::mock(NotificationService::class);
    $mock->shouldReceive('isMailAllowed')->andReturn($mail);
    $mock->shouldReceive('isSmsAllowed')->andReturn($sms);
    app()->instance(NotificationService::class, $mock);

    return $mock;
}

test('the search only offers members of visible sections', function () {
    mailer();
    $this->actingAs(composer())->getJson(route('communication.compose.search', ['q' => 'Ma']))
        ->assertOk()->assertJsonCount(2)->assertJsonPath('0.label', 'MARTIN Anne (VAL)')->assertJsonPath('1.has_email', false);

    $this->getJson(route('communication.compose.search', ['q' => 'M']))->assertOk()->assertJsonCount(0);
});

test('the page is pre-filled from a selection', function () {
    $this->actingAs($user = composer());
    $request = Request::create('/communication/compose', 'GET', ['to' => '1,3']);
    $request->setUserResolver(fn () => $user);

    $view = app(MessageComposeController::class)->create($request, mailer());

    // Eva (section 20) is outside the viewer's sections.
    expect($view->getData()['recipients']->pluck('label')->all())->toBe(['MARTIN Anne (VAL)']);
});

test('an e-mail is queued through the engine for members with an address', function () {
    mailer();
    $this->actingAs(composer())->post(route('communication.compose.send'), [
        'mode' => 'mail', 'recipients' => [1, 2, 3], 'subject' => 'Réunion',
        'body_html' => '<p>Bonjour ##destinataire.prenom##</p><script>x</script>',
    ])->assertRedirect(route('communication.compose'))->assertSessionHas('success');

    $rows = DB::table('ob_mail_queue')->get();
    expect($rows)->toHaveCount(1)
        ->and($rows[0]->recipient)->toBe('anne@brigade.test')
        ->and($rows[0]->event_key)->toBe('message.libre')
        ->and($rows[0]->body_html)->toContain('Bonjour Anne')
        ->and(str_contains($rows[0]->body_html, '<script>'))->toBeFalse()
        ->and(session('success'))->toContain('1 personne')->toContain('ignoré');
});

test('SMS needs permission 23 and is logged', function () {
    $mock = mailer();
    $this->actingAs(composer(sms: false))->post(route('communication.compose.send'), [
        'mode' => 'sms', 'recipients' => [1, 2], 'sms_text' => 'Rassemblement 18 h',
    ])->assertForbidden();

    $mock->shouldReceive('sendSms')->twice()->andReturn(SmsResult::ok('log'));
    $this->actingAs(composer(sms: true))->post(route('communication.compose.send'), [
        'mode' => 'sms', 'recipients' => [1, 2], 'sms_text' => 'Rassemblement 18 h',
    ])->assertRedirect();

    expect(DB::table('smslog')->value('S_NB'))->toBe(2)
        ->and(DB::table('smslog')->value('S_TEXTE'))->toBe('Rassemblement 18 h');
});

test('a message over the recipient limit is refused', function () {
    mailer();
    $this->actingAs(composer())->post(route('communication.compose.send'), [
        'mode' => 'mail', 'recipients' => range(1, 401), 'subject' => 'x', 'body_html' => '<p>x</p>',
    ])->assertSessionHas('error');

    expect(DB::table('ob_mail_queue')->count())->toBe(0);
});
