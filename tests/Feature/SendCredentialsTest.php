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

use App\Mail\PlainMessage;
use App\Models\Personnel;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/*
 * Personnel ▸ Envoyer identifiants, « Envoi automatique »: the member receives their login and the
 * temporary password by e-mail; nothing is sent without an address or with mail switched off.
 */

beforeEach(function () {
    Schema::create('configuration', function ($t): void {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->string('VALUE')->nullable();
    });
    DB::table('configuration')->insert(['ID' => 1, 'NAME' => 'mail_allowed', 'VALUE' => '1']);
    Mail::fake();
});

function credentialsMember(?string $email): Personnel
{
    return (new Personnel)->forceFill(['P_ID' => 7, 'P_CODE' => 'jdupont', 'P_PRENOM' => 'jeanne', 'P_NOM' => 'Dupont', 'P_EMAIL' => $email]);
}

test('the login and the temporary password are mailed to the member', function () {
    expect(app(NotificationService::class)->sendCredentials(credentialsMember('jeanne@example.test'), 'Tmp-1234'))->toBeTrue();

    Mail::assertQueued(PlainMessage::class, function (PlainMessage $mail) {
        return $mail->hasTo('jeanne@example.test')
            && str_contains($mail->bodyText, 'Bonjour Jeanne')
            && str_contains($mail->bodyText, 'Identifiant : jdupont')
            && str_contains($mail->bodyText, 'Mot de passe temporaire : Tmp-1234');
    });
});

test('nothing is sent to a member without an e-mail address', function () {
    expect(app(NotificationService::class)->sendCredentials(credentialsMember(null), 'Tmp-1234'))->toBeFalse();

    Mail::assertNothingOutgoing();
});

test('nothing is sent while mail is switched off', function () {
    DB::table('configuration')->where('NAME', 'mail_allowed')->update(['VALUE' => '0']);

    expect(app(NotificationService::class)->sendCredentials(credentialsMember('jeanne@example.test'), 'Tmp-1234'))->toBeFalse();

    Mail::assertNothingOutgoing();
});
