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

use App\Http\Controllers\LocationShareController;
use App\Mail\LocateMessage;
use App\Models\User;
use App\Services\LocationShareService;
use App\Services\NotificationService;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Locate a member on request through OwnTracks (#122): the ask and its two messages, consent,
 * positions kept inside the window only, the stop order once the consent is gone, the 24-hour purge.
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->nullable();
        $t->string('P_PHONE')->nullable();
    });
    Schema::create('gps', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->dateTime('DATE_LOC');
        $t->float('LAT');
        $t->float('LNG');
        $t->string('ADDRESS');
    });
    (require database_path('migrations/6.0.0/2026_11_18_000100_create_ob_location_request.php'))->up();
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Ana', 'P_EMAIL' => 'ana@example.test', 'P_PHONE' => '0601020304'],
        ['P_ID' => 2, 'P_NOM' => 'Blanc', 'P_PRENOM' => 'Léo', 'P_EMAIL' => null, 'P_PHONE' => null],
    ]);

    /** @var ArrayObject<int, array{0: string, 1: string, 2: string}> $sent */
    $sent = new ArrayObject;
    app()->instance('test.sent', $sent);
    $notify = Mockery::mock(NotificationService::class);
    $notify->shouldReceive('sendSms')->andReturnUsing(function ($to, $body) use ($sent) {
        $sent[] = ['sms', (string) $to, (string) $body];

        return SmsResult::ok('log');
    });
    $notify->shouldReceive('isMailAllowed')->andReturn(true);
    Mail::fake();
    app()->instance(NotificationService::class, $notify);
});

afterEach(function () {
    Carbon::setTestNow();
    foreach (['pompier', 'gps', 'ob_location_request'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @return list<array{0: string, 1: string, 2: string}> the messages sent so far: channel, to, body */
function sentMessages(): array
{
    // SMS through the mocked NotificationService; e-mails are LocateMessage (link + QR code each).
    $emails = Mail::queued(LocateMessage::class)->map(fn (LocateMessage $m) => [
        'email', (string) ($m->to[0]['address'] ?? ''), $m->bodyText.' '.implode(' ', array_column($m->links, 'url')),
    ])->all();

    return array_merge(app('test.sent')->getArrayCopy(), $emails);
}

/** @return array{0: object, 1: string} the request row and its consent token */
function askRequest(LocationShareService $locate, string $channel = 'sms'): array
{
    $locate->ask(1, 2, now(), now()->addHours(4), $channel, 'Poste de secours');
    $sent = sentMessages();
    preg_match('#/locate/([A-Za-z0-9]{40})#', $sent[count($sent) - 1][2], $m);

    return [$locate->byToken($m[1]), $m[1]];
}

test('the ask sends the install message with the consent link, accepting sends the setup', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    [$share, $token] = askRequest($locate);

    expect($share->state)->toBe('asked')
        ->and(sentMessages()[0][0])->toBe('sms')
        ->and(sentMessages()[0][1])->toBe('0601020304')
        ->and(sentMessages()[0][2])->toContain('OwnTracks')->toContain('Poste de secours')->toContain('/locate/'.$token)
        ->and($locate->devicePassword($share))->toBeNull();

    $locate->accept($share, $token);
    $share = $locate->byToken($token);
    $config = json_decode(base64_decode(substr($locate->setupLink($share), strlen('owntracks:///config?inline='))), true);

    expect($share->state)->toBe('accepted')
        ->and(sentMessages())->toHaveCount(2)
        ->and(sentMessages()[1][2])->toContain('/locate/'.$token)
        ->and($config)->toMatchArray(['mode' => 3, 'auth' => true, 'username' => 'ob-'.$share->id, 'remoteConfiguration' => true, 'cmd' => true])
        ->and($config['password'])->toBe($locate->devicePassword($share));
});

test('positions are kept inside the accepted window only; afterwards the app gets the stop order', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    [$share, $token] = askRequest($locate);
    $locate->accept($share, $token);
    $share = $locate->byToken($token);

    expect($locate->authenticate('ob-'.$share->id, 'wrong'))->toBeNull();
    $device = $locate->authenticate('ob-'.$share->id, $locate->devicePassword($share));
    expect($device)->not->toBeNull();

    $answer = $locate->report($device, ['_type' => 'location', 'lat' => 44.93, 'lon' => 4.89, 'tst' => now()->timestamp]);
    expect($answer)->toBe([])
        ->and((float) DB::table('gps')->where('P_ID', 1)->value('LAT'))->toBe(44.93);

    Carbon::setTestNow('2026-11-20 15:00:00'); // window over
    $answer = $locate->report($locate->byToken($token), ['_type' => 'location', 'lat' => 45.0, 'lon' => 5.0]);
    expect($answer)->toBe([$locate->stopOrder()])
        ->and($answer[0]['configuration']['monitoring'])->toBe(-1)
        ->and((float) DB::table('gps')->where('P_ID', 1)->value('LAT'))->toBe(44.93)
        ->and($locate->byToken($token)->state)->toBe('expired');
});

test('the e-mail carries a QR code under each link: the two stores and the consent page', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    $locate->ask(1, 2, now(), now()->addHours(4), 'email', 'Poste');

    Mail::assertQueued(LocateMessage::class, function (LocateMessage $m) {
        return $m->hasTo('ana@example.test') && count($m->links) === 3
            && str_contains($m->links[0]['url'], 'apps.apple.com') && str_contains($m->links[2]['url'], '/locate/')
            && str_starts_with((string) base64_decode($m->links[2]['qr']), "\x89PNG");
    });
});

test('a withdrawn consent drops the position and stops the app', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    [$share, $token] = askRequest($locate, 'email');
    $locate->accept($share, $token);
    $locate->report($locate->byToken($token), ['_type' => 'location', 'lat' => 44.9, 'lon' => 4.8]);

    $locate->withdraw($locate->byToken($token));
    expect(DB::table('gps')->count())->toBe(0)
        ->and($locate->report($locate->byToken($token), ['_type' => 'location', 'lat' => 44.9, 'lon' => 4.8]))->toBe([$locate->stopOrder()])
        ->and($locate->byToken($token)->stop_sent_at)->not->toBeNull()
        ->and(DB::table('gps')->count())->toBe(0);
});

test('positions older than 24 hours are purged and finished requests expire', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    askRequest($locate);
    DB::table('gps')->insert([
        ['P_ID' => 1, 'DATE_LOC' => '2026-11-19 09:00:00', 'LAT' => 1, 'LNG' => 1, 'ADDRESS' => ''],
        ['P_ID' => 2, 'DATE_LOC' => '2026-11-20 09:00:00', 'LAT' => 1, 'LNG' => 1, 'ADDRESS' => ''],
    ]);

    Carbon::setTestNow('2026-11-20 15:00:00');
    expect($locate->purge())->toBe([1, 1])
        ->and(DB::table('gps')->pluck('P_ID')->all())->toBe([2])
        ->and(DB::table('ob_location_request')->value('state'))->toBe('expired');
});

test('the OwnTracks endpoint needs the request login and answers a JSON array', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    $locate = app(LocationShareService::class);
    [$share, $token] = askRequest($locate);
    $locate->accept($share, $token);
    $share = $locate->byToken($token);

    $this->postJson('/api/owntracks', ['_type' => 'location', 'lat' => 44.9, 'lon' => 4.8])->assertStatus(401);
    $this->withHeaders(['Authorization' => 'Basic '.base64_encode('ob-'.$share->id.':'.$locate->devicePassword($share))])
        ->postJson('/api/owntracks', ['_type' => 'location', 'lat' => 44.9, 'lon' => 4.8, 'tst' => now()->timestamp])
        ->assertOk()->assertExactJson([]);
    expect(DB::table('gps')->count())->toBe(1);
});

test('from the members map the member is chosen in the dialog; permission 41 is checked in their section', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    Schema::table('pompier', fn ($t) => $t->integer('P_SECTION')->default(10));
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 2]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid, int $sid) => $fid === 41 && $sid === 10);
    $controller = app(LocationShareController::class);
    $ask = fn (int $person) => tap(Request::create('/personnel/location-requests', 'POST', [
        'person_id' => $person, 'starts_at' => '2026-11-20 10:00', 'ends_at' => '2026-11-20 14:00', 'channel' => 'sms',
    ]), fn ($r) => $r->setUserResolver(fn () => $user));

    $controller->storeChosen($ask(1));
    expect(DB::table('ob_location_request')->where('person_id', 1)->count())->toBe(1);

    DB::table('pompier')->where('P_ID', 1)->update(['P_SECTION' => 20]);
    expect(fn () => $controller->storeChosen($ask(1)))->toThrow(HttpException::class);
});
