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
use App\Services\MessageBoardService;
use App\Services\NotificationEngine;
use App\Services\SectionScopeService;
use App\Support\Notifications\NotificationContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/*
 * #124 news and instructions board: write rights per kind and section,
 * create / edit / delete, attachment, duration, e-mail notification.
 */

beforeEach(function () {
    Schema::create('message', function ($t): void {
        $t->integer('M_ID')->primary();
        $t->integer('S_ID')->default(0);
        $t->dateTime('M_DATE');
        $t->integer('P_ID')->default(0);
        $t->string('M_TEXTE', 2000)->nullable();
        $t->string('M_OBJET', 50);
        $t->integer('M_DUREE')->nullable();
        $t->string('M_TYPE', 10)->default('consigne');
        $t->string('M_FILE', 200)->nullable();
        $t->integer('TM_ID')->default(0);
    });
    Schema::create('type_message', function ($t): void {
        $t->integer('TM_ID')->primary();
        $t->string('TM_LIBELLE');
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->default('');
        $t->string('S_DESCRIPTION')->default('');
    });
    DB::table('type_message')->insert([['TM_ID' => 0, 'TM_LIBELLE' => 'information'], ['TM_ID' => 2, 'TM_LIBELLE' => 'urgent']]);
    DB::table('section')->insert([['S_ID' => 30, 'S_PARENT' => 0, 'S_CODE' => 'D26', 'S_DESCRIPTION' => 'Drôme']]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->andReturnUsing(fn (int $id) => $id === 30 ? [30, 31] : [$id]);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn([30]);
    $scope->shouldReceive('options')->andReturn([['S_ID' => 30, 'S_CODE' => 'D26', 'depth' => 0], ['S_ID' => 40, 'S_CODE' => 'D07', 'depth' => 0]]);
    app()->instance(SectionScopeService::class, $scope);

    /** @var ArrayObject<int, array{0: string, 1: NotificationContext}> $raised */
    $raised = new ArrayObject;
    app()->instance('test.raised', $raised);
    $engine = Mockery::mock(NotificationEngine::class);
    $engine->shouldReceive('raise')->andReturnUsing(function (string $event, NotificationContext $c) use ($raised) {
        $raised[] = [$event, $c];

        return 1;
    });
    app()->instance(NotificationEngine::class, $engine);
    Storage::fake('local');
});

afterEach(function () {
    foreach (['message', 'type_message', 'section'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** News writer (16) in section 30, instructions writer (8) nowhere. */
function boardUser(array $permissions = [16]): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 5, 'P_SECTION' => 31]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $p) => in_array($p, $permissions, true));

    return $user;
}

test('writers are checked per kind and section', function () {
    $board = app(MessageBoardService::class);

    expect($board->writableKinds(boardUser()))->toBe(['amicale'])
        ->and($board->canWrite(boardUser(), 'amicale', 30))->toBeTrue()
        ->and($board->canWrite(boardUser(), 'consigne', 30))->toBeFalse()
        ->and($board->canWrite(boardUser(), 'amicale', 40))->toBeFalse()
        ->and(array_column($board->sections(boardUser(), 'amicale'), 'S_ID'))->toBe([30]);
});

test('a message is created as escaped HTML with its attachment, edited, then deleted with its file', function () {
    $board = app(MessageBoardService::class);
    $file = UploadedFile::fake()->create('plan crue.pdf', 20, 'application/pdf');

    $id = $board->save(null, ['kind' => 'amicale', 'section' => 30, 'title' => 'Crue "Drôme"', 'text' => "Ligne 1\n<script>x</script>", 'duration' => 5, 'type' => 2, 'notify' => true],
        $file, boardUser());
    $m = $board->message($id);

    expect($id)->toBe(1)
        ->and($m->M_OBJET)->toBe('Crue Drôme')
        ->and($m->M_TEXTE)->toBe('Ligne 1<br>'."\n".'&lt;script&gt;x&lt;/script&gt;')
        ->and(MessageBoardService::toText($m->M_TEXTE))->toBe("Ligne 1\n<script>x</script>")
        ->and($m->M_FILE)->toBe('plan_crue.pdf')
        ->and($board->filePath($m))->not->toBeNull()
        ->and(app('test.raised')[0][0])->toBe('information.publiee')
        ->and(app('test.raised')[0][1]->scopes['section_arbre']['sections'])->toBe([30, 31]);

    $board->save($m, ['title' => 'Crue', 'text' => 'Nouveau', 'duration' => 0, 'type' => 9, 'remove_file' => true], null, boardUser());
    $m = $board->message($id);
    expect($m->M_TEXTE)->toBe('Nouveau')
        ->and((int) $m->TM_ID)->toBe(0) // unknown type falls back to "information"
        ->and($m->M_FILE)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(count(app('test.raised')))->toBe(1); // no e-mail on edit

    $board->delete($m);
    expect(DB::table('message')->count())->toBe(0);
});

test('a message is current for its duration, forever with 0, and readable below its section', function () {
    $board = app(MessageBoardService::class);
    $old = (object) ['M_DATE' => now()->subDays(10)->toDateTimeString(), 'M_DUREE' => 5, 'S_ID' => 30];
    $forever = (object) ['M_DATE' => now()->subYear()->toDateTimeString(), 'M_DUREE' => 0, 'S_ID' => 99];
    $today = (object) ['M_DATE' => now()->subDays(5)->toDateTimeString(), 'M_DUREE' => 5, 'S_ID' => 30];

    expect($board->isCurrent($old))->toBeFalse()
        ->and($board->isCurrent($forever))->toBeTrue()
        ->and($board->isCurrent($today))->toBeTrue()
        ->and($board->canRead(boardUser(), $old))->toBeTrue()
        ->and($board->canRead(boardUser(), $forever))->toBeFalse();
});

test('the board pages require a login', function () {
    $this->get('/communication/news?modal=add')->assertRedirect('/login');
});
