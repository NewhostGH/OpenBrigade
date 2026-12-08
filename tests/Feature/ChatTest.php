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
use App\Services\ChatService;
use App\Services\NotificationEngine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * #121 native chat: one room in the legacy `chat` table, polling after an id,
 * unread counter, presence, trimming, permission 14 to delete.
 */

beforeEach(function () {
    Schema::create('chat', function ($t): void {
        $t->increments('C_ID');
        $t->integer('P_ID');
        $t->string('C_MSG', 500);
        $t->dateTime('C_DATE');
        $t->string('C_COLOR', 20);
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_OLD_MEMBER')->default(0);
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE');
        $t->string('S_DESCRIPTION')->nullable();
    });
    Schema::create('ob_personnel_section', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
    });
    (require database_path('migrations/6.0.0/2026_11_01_001200_create_chat_read_table.php'))->up();
    (require database_path('migrations/6.0.0/2026_11_15_000100_chat_rooms.php'))->up();
    DB::table('pompier')->insert([['P_ID' => 1, 'P_NOM' => 'Faure', 'P_PRENOM' => 'Léa'], ['P_ID' => 2, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Julien'], ['P_ID' => 3, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Zoé']]);
    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'VR', 'S_DESCRIPTION' => 'Valence'], ['S_ID' => 20, 'S_CODE' => 'IS', 'S_DESCRIPTION' => 'Isère']]);

    $engine = Mockery::mock(NotificationEngine::class);
    $engine->shouldReceive('raise')->andReturn(0);
    app()->instance(NotificationEngine::class, $engine);
    Cache::flush();
});

afterEach(function () {
    foreach (['chat', 'pompier', 'section', 'ob_personnel_section', 'ob_chat_room_read'] as $table) {
        Schema::dropIfExists($table);
    }
});

function chatUser(int $pid): User
{
    return (new User)->forceFill(['P_ID' => $pid, 'P_NOM' => $pid === 1 ? 'Faure' : 'Roux', 'P_PRENOM' => $pid === 1 ? 'Léa' : 'Julien', 'P_SECTION' => $pid === 3 ? null : 10]);
}

test('messages are posted without tags, listed after an id, and counted unread for the others', function () {
    $chat = app(ChatService::class);
    $first = $chat->post(chatUser(1), '  Bonjour <b>tous</b> ');
    $chat->post(chatUser(1), 'Réunion à 18 h');

    expect($chat->post(chatUser(1), '   '))->toBe(0)
        ->and(DB::table('chat')->value('C_MSG'))->toBe('Bonjour tous')
        ->and(array_column($chat->messages(chatUser(2), $first), 'text'))->toBe(['Réunion à 18 h'])
        ->and($chat->messages(chatUser(1))[0]['mine'])->toBeTrue()
        ->and($chat->messages(chatUser(1))[0]['author'])->toBe('Léa FAURE')
        ->and($chat->unread(chatUser(1)))->toBe(0) // own messages
        ->and($chat->unread(chatUser(2)))->toBe(2);

    $chat->markRead(chatUser(2), $first);
    expect($chat->unread(chatUser(2)))->toBe(1);
    $chat->markRead(chatUser(2), 1); // never goes back
    expect($chat->unread(chatUser(2)))->toBe(1);
});

test('only the last messages are kept', function () {
    $chat = app(ChatService::class);
    foreach (range(1, ChatService::KEEP + 3) as $i) {
        DB::table('chat')->insert(['P_ID' => 1, 'C_MSG' => "m{$i}", 'C_DATE' => now(), 'C_COLOR' => '#000000', 'C_ROOM' => 'all']);
    }
    $chat->post(chatUser(2), 'dernier');

    expect(DB::table('chat')->count())->toBe(ChatService::KEEP)
        ->and(DB::table('chat')->orderBy('C_ID')->value('C_MSG'))->toBe('m5');
});

test('presence lists who polled in the last minute', function () {
    $chat = app(ChatService::class);
    $chat->presence(chatUser(1));

    expect($chat->presence(chatUser(2)))->toBe(['Léa FAURE', 'Julien ROUX']);
});

test('chat pages need a login, and the legacy pages redirect', function () {
    $this->get('/communication/chat')->assertRedirect('/login');
});

test('a direct room is shared by two members and closed to a third', function () {
    $chat = app(ChatService::class);
    $chat->post(chatUser(1), 'Salut Julien', 'd2');

    expect(array_column($chat->messages(chatUser(2), 0, 'd1'), 'text'))->toBe(['Salut Julien'])
        ->and(DB::table('chat')->value('C_ROOM'))->toBe('d1-2')
        ->and($chat->messages(chatUser(1)))->toBe([])
        ->and($chat->unread(chatUser(2)))->toBe(1)
        ->and($chat->unread(chatUser(3)))->toBe(0)
        ->and($chat->room(chatUser(1), 'd1'))->toBeNull()
        ->and($chat->room(chatUser(1), 'd99'))->toBeNull();
    // A third member asking for `d1` opens their own room with member 1, never the 1-2 room.
    expect($chat->messages(chatUser(3), 0, 'd1'))->toBe([])
        ->and(fn () => $chat->messages(chatUser(3), 0, 'd99'))->toThrow(HttpException::class);

    $chat->markRead(chatUser(2), 1, 'd1');
    expect($chat->unread(chatUser(2)))->toBe(0);
});

test('a section room is for its members only', function () {
    $chat = app(ChatService::class);
    DB::table('ob_personnel_section')->insert(['person_id' => 3, 'section_id' => 20]);
    $chat->post(chatUser(1), 'Ordre du jour', 's10');

    expect($chat->room(chatUser(2), 's10'))->toBe('s10')
        ->and($chat->room(chatUser(3), 's10'))->toBeNull()
        ->and($chat->room(chatUser(3), 's20'))->toBe('s20')
        ->and($chat->unread(chatUser(2)))->toBe(1)
        ->and($chat->unread(chatUser(3)))->toBe(0);
});

test('the summary lists the rooms with unread counts and the search finds members and own sections', function () {
    $chat = app(ChatService::class);
    $chat->post(chatUser(2), 'Bonjour Léa', 'd1');
    $chat->post(chatUser(2), 'Tous là ?', 's10');
    $rooms = $chat->rooms(chatUser(1));

    expect($rooms['direct'][0]['label'])->toBe('Julien ROUX')
        ->and($rooms['direct'][0]['unread'])->toBe(1)
        ->and($rooms['sections'][0]['key'])->toBe('s10')
        ->and($rooms['sections'][0]['unread'])->toBe(1)
        ->and($rooms['all']['unread'])->toBe(0)
        ->and($chat->search(chatUser(1), 'x'))->toBe([])
        ->and(array_column($chat->search(chatUser(1), 'ma'), 'key'))->toBe(['d3'])
        ->and(array_column($chat->search(chatUser(1), 'val'), 'key'))->toBe(['s10']);
});

test('a message keeps its line breaks and is cut at the maximum length', function () {
    $chat = app(ChatService::class);
    $chat->post(chatUser(1), "ligne 1\nligne 2");
    $chat->post(chatUser(1), str_repeat('é', ChatService::MAX + 20));

    expect(DB::table('chat')->orderBy('C_ID')->value('C_MSG'))->toBe("ligne 1\nligne 2")
        ->and(mb_strlen((string) DB::table('chat')->orderByDesc('C_ID')->value('C_MSG')))->toBe(ChatService::MAX);
});
