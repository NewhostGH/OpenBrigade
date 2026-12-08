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
use App\Models\User;
use App\Services\OrganisationSetupService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Administration ▸ Notifications (#116): templates are sanitised, targets
 * validated against the catalogue, preview, reset and the mail queue.
 */

beforeEach(function () {
    Schema::create('ob_group', function ($t): void {
        $t->smallInteger('id')->primary();
        $t->string('name');
        $t->string('kind');
        $t->integer('org_type')->nullable();
        $t->integer('ordering')->default(50);
    });
    Schema::create('fonctionnalite', function ($t): void {
        $t->integer('F_ID')->primary();
        $t->string('F_LIBELLE');
    });
    DB::table('ob_group')->insert([
        ['id' => 6, 'name' => 'User', 'kind' => 'group', 'org_type' => null],
        ['id' => 1020, 'name' => 'Chef de section', 'kind' => 'role', 'org_type' => 1],
    ]);
    DB::table('fonctionnalite')->insert([['F_ID' => 21, 'F_LIBELLE' => 'Notifications activités']]);

    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('activeRoleOrgTypes')->andReturn([1, null]);
    $setup->shouldReceive('isCompleted')->andReturn(true);
    $setup->shouldReceive('identity')->andReturn(['organisation_name' => 'Brigade test']);
    app()->instance(OrganisationSetupService::class, $setup);

    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    Schema::dropIfExists('ob_group');
    Schema::dropIfExists('fonctionnalite');
});

function notifAdmin(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1, 'P_PRENOM' => 'Anne', 'P_NOM' => 'Martin', 'P_SECTION' => 0, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);

    return $user;
}

function validationNotification(): object
{
    return DB::table('ob_notification')->where('event_key', 'activite.validation')->first();
}

test('saving a template strips scripts and handlers', function () {
    $tpl = (int) validationNotification()->template_id;

    $this->actingAs(notifAdmin())->put(route('admin.notifications.templates.update', $tpl), [
        'name' => 'Validation', 'subject' => 'Validation : ##activite.libelle##',
        'body_html' => '<p onmouseover="x()">Bonjour<script>alert(1)</script></p><p><a href="##activite.lien##">Voir</a></p>',
    ])->assertRedirect(route('admin.notifications', ['tab' => 'templates', 'modal' => 'edit', 'item' => $tpl]));

    $html = (string) DB::table('ob_notification_template')->where('id', $tpl)->value('body_html');
    expect($html)->toContain('href="##activite.lien##"')
        ->and(preg_match('/script|onmouseover/', $html))->toBe(0);
});

test('targets are kept only when the catalogue allows them for the event', function () {
    $n = validationNotification();

    $this->actingAs(notifAdmin())->put(route('admin.notifications.update', $n->id), [
        'name' => 'Validation', 'event_key' => 'activite.validation', 'template_id' => $n->template_id, 'is_active' => '1',
        'item_role' => ['participants', 'inconnu'],
        'item_address' => ['secretariat'],
        'permission' => ['21@section', '21@section_cible', 'x@section'],
        'role' => ['1020@section_arbre'],
        'group' => ['6', '999'],
        'addresses' => "bureau@brigade.test\npas-une-adresse",
    ])->assertRedirect();

    $targets = DB::table('ob_notification_target')->where('notification_id', $n->id)->orderBy('type')->orderBy('value')
        ->get()->map(fn ($t) => $t->type.':'.$t->value)->all();
    expect($targets)->toBe(['address:bureau@brigade.test', 'group:6', 'item_address:secretariat', 'item_role:participants', 'permission:21@section', 'role:1020@section_arbre']);
});

test('the preview renders the sample data', function () {
    $this->actingAs(notifAdmin())->postJson(route('admin.notifications.preview'), [
        'subject' => 'Validation : ##activite.libelle##',
        'body_html' => '<p>Bonjour ##destinataire.prenom##</p><ul>##FOREACH participants##<li>##participant.nom##</li>##ENDFOREACH participants##</ul>',
    ])->assertOk()
        ->assertJsonPath('subject', 'Validation : Crue de la Drôme : dispositif régional')
        ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'Bonjour Anne') && substr_count($html, '<li>') === 2)->etc());
});

test('resetting restores the factory template and targets', function () {
    $n = validationNotification();
    DB::table('ob_notification_target')->where('notification_id', $n->id)->delete();
    DB::table('ob_notification_template')->where('id', $n->template_id)->update(['subject' => 'Modifié']);

    $this->actingAs(notifAdmin())->post(route('admin.notifications.reset', $n->id))->assertRedirect();

    $fresh = validationNotification();
    expect(DB::table('ob_notification_template')->where('id', $fresh->template_id)->value('subject'))->toStartWith('Validation :')
        ->and(DB::table('ob_notification_target')->where('notification_id', $fresh->id)->count())->toBeGreaterThan(0);
});

test('failed mails can be retried and old sent mails purged', function () {
    Bus::fake();
    $row = fn (string $status, $sentAt = null) => DB::table('ob_mail_queue')->insertGetId([
        'recipient' => 'a@brigade.test', 'subject' => 's', 'body_html' => '<p>x</p>', 'body_text' => 'x',
        'status' => $status, 'sent_at' => $sentAt, 'last_error' => $status === 'failed' ? 'SMTP down' : null,
    ]);
    $failed = $row('failed');
    $row('sent', now()->subDays(40));
    $recent = $row('sent', now()->subDay());

    $this->actingAs(notifAdmin())->post(route('admin.notifications.queue.retry-failed'))->assertRedirect();
    expect(DB::table('ob_mail_queue')->where('id', $failed)->value('status'))->toBe('pending');
    Bus::assertDispatched(SendQueuedMail::class, fn ($job) => $job->queueId === $failed);

    $this->post(route('admin.notifications.queue.purge'))->assertRedirect();
    expect(DB::table('ob_mail_queue')->pluck('id')->sort()->values()->all())->toBe([$failed, $recent]);

    $this->get(route('admin.notifications.queue.show', $recent))->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; img-src * data:; style-src 'unsafe-inline'; sandbox");
});
