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

use App\Jobs\SendQueuedMail;
use App\Services\NotificationEngine;
use App\Services\NotificationService;
use App\Support\Notifications\DefaultNotifications;
use App\Support\Notifications\EmailHtmlSanitizer;
use App\Support\Notifications\NotificationCatalogue;
use App\Support\Notifications\NotificationContext;
use App\Support\Notifications\TemplateRenderer;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/*
 * HTML notification engine (#116): tag rendering, sanitising, target
 * resolution and the mail queue.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE')->nullable();
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->nullable();
        $t->integer('P_SECTION')->default(1);
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
        $t->integer('GP_ID')->default(0);
        $t->integer('GP_ID2')->default(0);
    });
    Schema::create('ob_personnel_group', function ($t): void {
        $t->integer('person_id');
        $t->integer('group_id');
    });
    Schema::create('ob_user_assignment', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
        $t->integer('group_id');
    });
    Schema::create('notification_block', function ($t): void {
        $t->integer('P_ID');
        $t->integer('F_ID');
    });
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne', 'P_EMAIL' => 'anne@test', 'GP_ID' => 6],
        ['P_ID' => 2, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Luc', 'P_EMAIL' => 'luc@test', 'GP_ID' => 0],
        ['P_ID' => 3, 'P_NOM' => 'Sans', 'P_PRENOM' => 'Mail', 'P_EMAIL' => '', 'GP_ID' => 6],
    ]);
    DB::table('ob_user_assignment')->insert(['person_id' => 2, 'section_id' => 5, 'group_id' => 1020]);

    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true)->byDefault();
    app()->instance(NotificationService::class, $mailer);

    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    DB::table('ob_notification')->delete();
    $templateId = DB::table('ob_notification_template')->insertGetId([
        'name' => 'Test', 'subject' => 'Bonjour ##destinataire.prenom##', 'body_html' => '<p>Salut ##destinataire.prenom## : ##x.valeur##</p>',
    ]);
    DB::table('ob_notification')->insert([
        'event_key' => 'test.event', 'name' => 'Test', 'is_active' => true, 'template_id' => $templateId,
    ]);
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['section', 'pompier', 'ob_personnel_group', 'ob_user_assignment', 'notification_block'] as $table) {
        Schema::dropIfExists($table);
    }
});

function testNotificationId(): int
{
    return (int) DB::table('ob_notification')->where('event_key', 'test.event')->value('id');
}

test('tags, lists and conditions render, values are escaped', function () {
    $tpl = '<p>##titre##</p><ul>##FOREACH gens##<li>##p.nom##</li>##ENDFOREACH gens##</ul>##IF motif##(##motif##)##ELSE motif##sans motif##ENDIF motif## ##inconnu##';
    $html = TemplateRenderer::render($tpl, ['titre' => 'A & <b>', 'motif' => ''], ['gens' => [['p.nom' => 'Léa'], ['p.nom' => 'Tom']]], html: true);

    expect($html)->toBe('<p>A &amp; &lt;b&gt;</p><ul><li>Léa</li><li>Tom</li></ul>sans motif ##inconnu##')
        ->and(TemplateRenderer::toText('<p>Bonjour</p><ul><li>Un</li></ul><p><a href="https://x.test">Voir</a></p>'))
        ->toBe("Bonjour\n\n- Un\n\nVoir (https://x.test)");
});

test('the sanitiser drops scripts and handlers but keeps tag links and styles', function () {
    $clean = EmailHtmlSanitizer::clean('<p style="text-align:center" onclick="x()">Hi<script>alert(1)</script></p><a href="##activite.lien##">L</a><a href="javascript:alert(1)">J</a>');

    expect($clean)->toContain('style="text-align:center"')->toContain('href="##activite.lien##"')
        ->and(preg_match('/script|onclick|javascript/', $clean))->toBe(0);
});

test('targets resolve to unique recipients with an address, opt-outs apply to permission targets only', function () {
    DB::table('ob_notification_target')->insert([
        ['notification_id' => testNotificationId(), 'type' => 'group', 'value' => '6'],
        ['notification_id' => testNotificationId(), 'type' => 'role', 'value' => '1020@section'],
        ['notification_id' => testNotificationId(), 'type' => 'item_role', 'value' => 'participants'],
        ['notification_id' => testNotificationId(), 'type' => 'address', 'value' => 'ANNE@test'],
        ['notification_id' => testNotificationId(), 'type' => 'address', 'value' => 'bureau@brigade.test'],
    ]);
    $context = (new NotificationContext)->scope('section', [5])->role('participants', [1]);

    $emails = collect(app(NotificationEngine::class)->recipients(testNotificationId(), $context))->pluck('email')->all();
    expect($emails)->toBe(['anne@test', 'luc@test', 'bureau@brigade.test']);
});

test('raising an event queues one personalised mail per recipient and the job sends it', function () {
    Bus::fake();
    DB::table('ob_notification_target')->insert(['notification_id' => testNotificationId(), 'type' => 'member', 'value' => '1']);

    $count = app(NotificationEngine::class)->raise('test.event', (new NotificationContext)->tags(['x.valeur' => '42']));
    $row = DB::table('ob_mail_queue')->first();

    expect($count)->toBe(1)
        ->and($row->subject)->toBe('Bonjour Anne')
        ->and($row->body_html)->toContain('Salut Anne : 42')->toContain('<!DOCTYPE html>')
        ->and($row->body_text)->toContain('Salut Anne : 42')
        ->and($row->status)->toBe('pending');
    Bus::assertDispatched(SendQueuedMail::class);

    Mail::fake();
    (new SendQueuedMail((int) $row->id))->handle();
    expect(DB::table('ob_mail_queue')->value('status'))->toBe('sent');
});

test('nothing is queued when e-mail is disabled or the notification is off', function () {
    DB::table('ob_notification_target')->insert(['notification_id' => testNotificationId(), 'type' => 'member', 'value' => '1']);
    DB::table('ob_notification')->update(['is_active' => false]);
    expect(app(NotificationEngine::class)->raise('test.event', new NotificationContext))->toBe(0);

    DB::table('ob_notification')->update(['is_active' => true]);
    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(false);
    app()->instance(NotificationService::class, $mailer);
    expect(app(NotificationEngine::class)->raise('test.event', new NotificationContext))->toBe(0)
        ->and(DB::table('ob_mail_queue')->count())->toBe(0);
});

test('the factory notifications cover every catalogue event', function () {
    DB::table('ob_notification')->delete();
    DefaultNotifications::install();

    expect(DB::table('ob_notification')->pluck('event_key')->sort()->values()->all())
        ->toBe(collect(array_keys(NotificationCatalogue::events()))->sort()->values()->all());
});

test('the recipient tags give the first name, surname, section and e-mail', function () {
    $mail = app(NotificationEngine::class)->render(
        'Pour ##destinataire.section##',
        '<p>##destinataire.prenom## ##destinataire.nom## ##destinataire.section## ##destinataire.email##</p>',
        null,
        new NotificationContext,
        ['person_id' => 1, 'email' => 'a@b.test', 'first_name' => 'Léa', 'last_name' => 'FAURE', 'section' => 'D26'],
    );

    expect($mail['subject'])->toBe('Pour D26')
        ->and($mail['text'])->toContain('Léa FAURE D26 a@b.test');
});
