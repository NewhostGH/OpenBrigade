<?php

use App\Models\User;
use App\Services\ChatService;
use App\Services\NotificationEngine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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
    });
    (require database_path('migrations/2026_11_01_001200_create_chat_read_table.php'))->up();
    DB::table('pompier')->insert([['P_ID' => 1, 'P_NOM' => 'Faure', 'P_PRENOM' => 'Léa'], ['P_ID' => 2, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Julien']]);

    $engine = Mockery::mock(NotificationEngine::class);
    $engine->shouldReceive('raise')->andReturn(0);
    app()->instance(NotificationEngine::class, $engine);
    Cache::flush();
});

afterEach(function () {
    foreach (['chat', 'pompier', 'ob_chat_read'] as $table) {
        Schema::dropIfExists($table);
    }
});

function chatUser(int $pid): User
{
    return (new User)->forceFill(['P_ID' => $pid, 'P_NOM' => $pid === 1 ? 'Faure' : 'Roux', 'P_PRENOM' => $pid === 1 ? 'Léa' : 'Julien']);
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
        DB::table('chat')->insert(['P_ID' => 1, 'C_MSG' => "m{$i}", 'C_DATE' => now(), 'C_COLOR' => '#000000']);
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

test('chat routes exist, need a login, and the legacy pages redirect', function () {
    foreach (['chat.index', 'chat.messages', 'chat.store', 'chat.destroy'] as $name) {
        expect(Route::has($name))->toBeTrue("missing route {$name}");
    }
    $this->get('/chat')->assertRedirect('/login');
    expect(collect(config('navigation'))->flatten()->contains('/legacy/chat.php'))->toBeFalse();
});
