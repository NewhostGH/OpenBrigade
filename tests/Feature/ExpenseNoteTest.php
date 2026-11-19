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

use App\Http\Controllers\ExpenseTypeController;
use App\Models\User;
use App\Services\ExpenseNoteService;
use App\Services\GeneralSettingService;
use App\Services\NotificationService;
use App\Services\PermissionResolver;
use App\Services\UploadSecurityService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Expense notes (#34, legacy note_frais_edit.php / note_frais_save.php).
 */

beforeEach(function () {
    Schema::create('note_de_frais', function ($t): void {
        $t->increments('NF_ID');
        foreach (['NF_CODE1', 'NF_CODE2', 'NF_CODE3', 'NF_CREATE_BY', 'P_ID', 'S_ID', 'E_CODE', 'NF_NATIONAL', 'NF_DEPARTEMENTAL', 'NF_STATUT_BY',
            'NF_VALIDATED_BY', 'NF_VALIDATED2_BY', 'NF_REMBOURSE_BY', 'NF_DON', 'NF_FRAIS_DEP', 'NF_JUSTIF_RECUS', 'NF_VERIFIED', 'NF_VERIFIED_BY'] as $c) {
            $t->integer($c)->nullable();
        }
        foreach (['NF_CREATE_DATE', 'NF_STATUT_DATE', 'NF_VALIDATED_DATE', 'NF_VALIDATED2_DATE', 'NF_REMBOURSE_DATE', 'NF_VERIFIED_DATE'] as $c) {
            $t->dateTime($c)->nullable();
        }
        $t->float('TOTAL_AMOUNT')->default(0);
        $t->string('FS_CODE', 5)->nullable();
        $t->string('TM_CODE', 5); // NOT NULL, as in the legacy schema
        $t->string('COMMENT')->nullable();
    });
    Schema::create('note_de_frais_detail', function ($t): void {
        $t->increments('NFD_ID');
        $t->integer('NF_ID');
        $t->integer('QUANTITE')->nullable();
        $t->float('AMOUNT');
        $t->string('LIEU');
        $t->date('NFD_DATE_FRAIS')->nullable();
        $t->string('TF_CODE');
        $t->string('NFD_DESCRIPTION');
        $t->integer('NFD_ORDER');
    });
    Schema::create('note_de_frais_type_frais', function ($t): void {
        $t->string('TF_CODE')->primary();
        $t->string('TF_DESCRIPTION');
        $t->string('TF_CATEGORIE')->default('');
        $t->float('TF_PRIX_UNITAIRE')->nullable();
        $t->string('TF_UNITE')->nullable();
    });
    Schema::create('note_de_frais_type_statut', function ($t): void {
        $t->string('FS_CODE')->primary();
        $t->string('FS_DESCRIPTION');
        $t->integer('FS_ORDER')->default(0);
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->nullable();
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
        $t->string('P_ADDRESS')->nullable();
        $t->string('P_ZIP_CODE')->nullable();
        $t->string('P_CITY')->nullable();
        $t->string('P_PHONE')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->nullable();
        $t->string('S_DESCRIPTION')->nullable();
        $t->string('S_PDF_PAGE')->nullable();
    });
    Schema::create('note_de_frais_type_motif', function ($t): void {
        $t->string('TM_CODE')->primary();
        $t->string('TM_DESCRIPTION');
    });
    foreach (['ob_personnel_section', 'ob_user_assignment'] as $table) {
        Schema::create($table, fn ($t) => [$t->integer('person_id'), $t->integer('section_id')]);
    }
    Schema::create('configuration', fn ($t) => [$t->string('NAME'), $t->string('VALUE')->nullable()]);
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->string('TE_CODE')]);
    Schema::create('notification_block', fn ($t) => [$t->integer('P_ID'), $t->integer('F_ID')]);

    DB::table('section')->insert(['S_ID' => 10, 'S_PARENT' => 0, 'S_CODE' => 'VAL', 'S_DESCRIPTION' => 'Valence']);
    DB::table('note_de_frais_type_motif')->insert(['TM_CODE' => 'AUT', 'TM_DESCRIPTION' => 'Autre']);
    DB::table('note_de_frais_type_frais')->insert([
        ['TF_CODE' => 'KM', 'TF_DESCRIPTION' => 'Kilomètres', 'TF_PRIX_UNITAIRE' => 0.32, 'TF_UNITE' => 'km'],
        ['TF_CODE' => 'REPAS', 'TF_DESCRIPTION' => 'Repas', 'TF_PRIX_UNITAIRE' => null, 'TF_UNITE' => null],
    ]);
    foreach (['CRE' => 'en cours', 'ATTV' => 'en attente', 'VAL' => 'validée', 'VAL1' => 'validée', 'VAL2' => 'validée deux fois', 'REMB' => 'remboursée', 'REJ' => 'rejetée', 'ANN' => 'annulée'] as $code => $label) {
        DB::table('note_de_frais_type_statut')->insert(['FS_CODE' => $code, 'FS_DESCRIPTION' => $label]);
    }
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Girard', 'P_PRENOM' => 'Thomas', 'P_EMAIL' => 'thomas@brigade.test', 'P_SECTION' => 10],
        ['P_ID' => 2, 'P_NOM' => 'Valide', 'P_PRENOM' => 'Un', 'P_EMAIL' => 'v1@brigade.test', 'P_SECTION' => 10],
        ['P_ID' => 3, 'P_NOM' => 'Valide', 'P_PRENOM' => 'Deux', 'P_EMAIL' => 'v2@brigade.test', 'P_SECTION' => 10],
        ['P_ID' => 4, 'P_NOM' => 'Tresor', 'P_PRENOM' => 'Ier', 'P_EMAIL' => 'tresor@brigade.test', 'P_SECTION' => 10],
    ]);

    // 2 holds 73, 3 holds 74, 4 holds 75.
    $resolver = Mockery::mock(PermissionResolver::class);
    $resolver->shouldReceive('allows')->andReturnUsing(fn (User $u, int $fid) => [2 => [73], 3 => [74], 4 => [75]][(int) $u->P_ID] ?? [] ? in_array($fid, [2 => [73], 3 => [74], 4 => [75]][(int) $u->P_ID], true) : false);
    app()->instance(PermissionResolver::class, $resolver);
    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true);
    app()->instance(NotificationService::class, $mailer);
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    // TestCase mocks every general setting to '0'; read this test's configuration table instead.
    app()->instance(GeneralSettingService::class, new GeneralSettingService);
    Bus::fake();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['note_de_frais', 'note_de_frais_detail', 'note_de_frais_type_frais', 'note_de_frais_type_statut', 'note_de_frais_type_motif',
        'pompier', 'section', 'configuration', 'evenement', 'ob_personnel_section', 'ob_user_assignment', 'notification_block'] as $table) {
        Schema::dropIfExists($table);
    }
});

function noteUser(int $pid): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid, 'P_PRENOM' => 'X', 'P_NOM' => 'Y']);
    $perms = [2 => [73], 3 => [74], 4 => [75], 5 => [73, 74]][$pid] ?? [];
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => $fid === 77 || in_array($fid, $perms, true));

    return $user;
}

function newNote(bool $don = false): int
{
    return app(ExpenseNoteService::class)->create(1, 10, ['TM_CODE' => null, 'NF_DON' => $don], [
        ['date' => '2026-11-01', 'type' => 'KM', 'qty' => 120, 'amount' => 999, 'place' => 'Valence', 'description' => 'Crue'],
        ['date' => '2026-11-01', 'type' => 'REPAS', 'qty' => null, 'amount' => 18.5, 'place' => null, 'description' => null],
    ], noteUser(1));
}

test('a new note is numbered per month and mileage is priced from the quantity', function () {
    $service = app(ExpenseNoteService::class);
    $id = newNote();
    $second = newNote();

    $note = $service->note($id);
    expect($note->FS_CODE)->toBe('CRE')
        ->and((float) $note->TOTAL_AMOUNT)->toBe(56.9) // 120 km × 0.32 + 18.50
        ->and($service->number($note))->toBe(sprintf('%04d / %02d / 001', now()->year, now()->month))
        ->and($service->number($service->note($second)))->toEndWith('/ 002')
        ->and($note->TM_CODE)->toBe('AUT') // legacy automatic motif without an activity
        ->and(DB::table('note_de_frais_detail')->where('TF_CODE', 'REPAS')->value('LIEU'))->toBe('');
});

test('submit, two validations and reimbursement notify the right people', function () {
    $service = app(ExpenseNoteService::class);
    $id = newNote();

    expect($service->actions(noteUser(2), $service->note($id)))->not->toContain('validate'); // not submitted yet
    $service->transition($id, 'submit', noteUser(1));
    expect(DB::table('ob_mail_queue')->pluck('recipient')->sort()->values()->all())->toBe(['v1@brigade.test', 'v2@brigade.test']);

    expect($service->actions(noteUser(1), $service->note($id)))->not->toContain('validate'); // own note
    expect($service->transition($id, 'validate', noteUser(2)))->toBe('VAL')
        ->and($service->transition($id, 'validate1', noteUser(3)))->toBe('VAL2')
        ->and(DB::table('ob_mail_queue')->where('recipient', 'tresor@brigade.test')->exists())->toBeTrue()
        ->and($service->transition($id, 'reimburse', noteUser(4)))->toBe('REMB')
        ->and(DB::table('ob_mail_queue')->where('recipient', 'thomas@brigade.test')->count())->toBe(3);
});

test('a donation is closed at its first validation; a rejection keeps the reason and reopens editing', function () {
    $service = app(ExpenseNoteService::class);
    $don = newNote(don: true);
    $service->transition($don, 'submit', noteUser(1));
    expect($service->transition($don, 'validate', noteUser(2)))->toBe('REMB');

    $id = newNote();
    $service->transition($id, 'submit', noteUser(1));
    $service->transition($id, 'validate', noteUser(2));
    expect($service->transition($id, 'reject', noteUser(3), 'Ticket illisible'))->toBe('REJ');
    $note = $service->note($id);
    expect($note->COMMENT)->toBe('Rejet : Ticket illisible')
        ->and($note->NF_VALIDATED_DATE)->toBeNull()
        ->and($service->canEdit(noteUser(1), $note))->toBeTrue();
});

test('receipts are stored per note and removed with it', function () {
    Storage::fake('local');
    $uploads = Mockery::mock(UploadSecurityService::class);
    $uploads->shouldReceive('assertSafe');
    app()->instance(UploadSecurityService::class, $uploads);
    $service = app(ExpenseNoteService::class);
    $id = newNote();

    $name = $service->storeReceipt($id, UploadedFile::fake()->create('ticket péage.pdf', 20, 'application/pdf'));
    expect($name)->toStartWith('ticket_p')
        ->and($service->receipts($id))->toHaveCount(1)
        ->and((int) $service->note($id)->NF_JUSTIF_RECUS)->toBe(1);

    $service->delete($id);
    expect($service->note($id))->toBeNull()
        ->and(Storage::disk('local')->exists('notes/'.$id))->toBeFalse();
});

test('the mileage rate is set in Paramétrage ▸ Types de frais and a used type cannot be deleted', function () {
    $types = app(ExpenseTypeController::class);
    $types->update(Request::create('/', 'PATCH', ['TF_DESCRIPTION' => 'Kilomètres', 'TF_CATEGORIE' => 'Déplacement', 'TF_PRIX_UNITAIRE' => '0.40', 'TF_UNITE' => 'km']), 'KM');

    $id = newNote();
    expect((float) app(ExpenseNoteService::class)->note($id)->TOTAL_AMOUNT)->toBe(66.5); // 120 × 0.40 + 18.50

    $response = $types->destroy('KM');
    expect($response->getSession()?->get('error'))->toContain('1 ligne')
        ->and(DB::table('note_de_frais_type_frais')->where('TF_CODE', 'KM')->exists())->toBeTrue();
});

test('the reports filter by period, status (validée covers both validators) and national notes', function () {
    $service = app(ExpenseNoteService::class);
    $a = newNote();
    $b = newNote();
    $c = newNote();
    DB::table('note_de_frais')->where('NF_ID', $a)->update(['FS_CODE' => 'VAL', 'NF_CREATE_DATE' => '2026-03-10 10:00:00']);
    DB::table('note_de_frais')->where('NF_ID', $b)->update(['FS_CODE' => 'VAL1', 'NF_CREATE_DATE' => '2026-03-20 10:00:00', 'NF_NATIONAL' => 1]);
    DB::table('note_de_frais')->where('NF_ID', $c)->update(['FS_CODE' => 'VAL1', 'NF_CREATE_DATE' => '2026-05-01 10:00:00']);
    $ids = fn (array $f) => $service->list(noteUser(2), $f)->pluck('NF_ID')->sort()->values()->all();

    expect($ids(['status' => 'VAL']))->toBe([$a, $b, $c])
        ->and($ids(['status' => 'VAL', 'from' => '2026-03-01', 'to' => '2026-03-31']))->toBe([$a, $b])
        ->and($ids(['national' => true]))->toBe([$b])
        ->and($ids(['status' => 'REMB']))->toBe([]);

    $columns = $service->exportColumns();
    $row = $service->list(noteUser(2), ['national' => true])->first();
    $values = array_map(fn ($col) => $col[1]($row), $columns);
    expect($values[0])->toBe($service->number($row))
        ->and($values[1])->toBe('GIRARD Thomas')
        ->and($values[3])->toBe(56.9)
        ->and($values)->toContain('National');
});

test('the PDF data carries the lines, the total and who did each step', function () {
    $service = app(ExpenseNoteService::class);
    $id = newNote();
    $service->transition($id, 'submit', noteUser(1));
    $service->transition($id, 'validate', noteUser(2));

    $d = $service->pdfData($service->note($id));
    expect($d['lines'])->toHaveCount(2)
        ->and($d['lines'][0]['qty'])->toBe('120 km')
        ->and($d['total'])->toBe(56.9)
        ->and($d['rows'][0][1])->toBe('Thomas GIRARD (VAL – Valence)')
        ->and($d['steps'][1][1])->toContain('Un VALIDE')
        ->and($d['steps'][2][0])->toBe('Deuxième validation')
        ->and($d['steps'][3][1])->toBe('')
        ->and($d['filename'])->toEndWith('-001.pdf');
});

test('the first validator cannot give the second validation', function () {
    DB::table('pompier')->insert(['P_ID' => 5, 'P_NOM' => 'Double', 'P_PRENOM' => 'Droit', 'P_SECTION' => 10]);
    $service = app(ExpenseNoteService::class);
    $id = newNote();
    $service->transition($id, 'submit', noteUser(1));

    $first = $service->actions(noteUser(5), $service->note($id)); // one button per step
    expect(in_array('validate', $first, true) && ! in_array('validate1', $first, true))->toBeTrue();
    $service->transition($id, 'validate', noteUser(5));
    expect($service->actions(noteUser(5), $service->note($id)))->not->toContain('validate1')
        ->and(fn () => $service->transition($id, 'validate1', noteUser(5)))->toThrow(HttpException::class);
});

test('without the second validation, the first one completes the note', function () {
    DB::table('configuration')->insert(['NAME' => 'notes_double_validation', 'VALUE' => '0']);
    $service = app(ExpenseNoteService::class);
    $id = newNote();
    $service->transition($id, 'submit', noteUser(1));

    $actions = $service->actions(noteUser(3), $service->note($id)); // 74 alone validates
    expect(in_array('validate', $actions, true) && ! in_array('validate1', $actions, true))->toBeTrue()
        ->and($service->transition($id, 'validate', noteUser(3)))->toBe('VAL2')
        ->and(DB::table('ob_mail_queue')->where('recipient', 'tresor@brigade.test')->exists())->toBeTrue()
        ->and(array_column(app(ExpenseNoteService::class)->pdfData($service->note($id))['steps'], 0))->not->toContain('Deuxième validation');
});
