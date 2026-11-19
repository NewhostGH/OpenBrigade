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
use App\Services\AttachmentService;
use App\Services\UploadSecurityService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/*
 * #125 files attached to members, vehicles, equipment and activities:
 * rights per kind, security levels, upload / download / delete, legacy links.
 */

const ATT_MEMBER = 990001;
const ATT_VEHICLE = 990002;

beforeEach(function () {
    Schema::create('document', function ($t): void {
        $t->increments('D_ID');
        $t->integer('S_ID');
        foreach (['E_CODE', 'P_ID', 'V_ID', 'M_ID', 'NF_ID', 'VI_ID', 'DF_ID', 'EL_ID'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->string('TD_CODE')->nullable();
        $t->string('D_NAME');
        $t->integer('DS_ID')->default(1);
        $t->integer('D_CREATED_BY');
        $t->dateTime('D_CREATED_DATE')->nullable();
    });
    Schema::create('document_security', function ($t): void {
        $t->integer('DS_ID')->primary();
        $t->string('DS_LIBELLE');
        $t->integer('F_ID');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM')->default('');
        $t->string('P_PRENOM')->default('');
        $t->integer('P_SECTION');
    });
    Schema::create('vehicule', function ($t): void {
        $t->integer('V_ID')->primary();
        $t->integer('S_ID');
    });
    DB::table('document_security')->insert([['DS_ID' => 1, 'DS_LIBELLE' => 'public', 'F_ID' => 0], ['DS_ID' => 9, 'DS_LIBELLE' => 'matériel', 'F_ID' => 70]]);
    DB::table('pompier')->insert([['P_ID' => ATT_MEMBER, 'P_SECTION' => 30], ['P_ID' => 7, 'P_SECTION' => 30]]);
    DB::table('vehicule')->insert(['V_ID' => ATT_VEHICLE, 'S_ID' => 30]);

    $uploads = Mockery::mock(UploadSecurityService::class);
    $uploads->shouldReceive('assertSafe')->andReturnNull();
    app()->instance(UploadSecurityService::class, $uploads);
});

afterEach(function () {
    // Only the folders of the test records.
    File::deleteDirectory(storage_path('app/private/attachments/personnel/'.ATT_MEMBER));
    File::deleteDirectory(storage_path('app/private/attachments/vehicule/'.ATT_VEHICLE));
    foreach (['document', 'document_security', 'pompier', 'vehicule'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** A user with the given permissions in section 30 only. */
function attUser(int $pid, array $permissions): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid, 'P_SECTION' => 30]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);

    return $user;
}

test('rights: members files need permission 2 or the member, vehicles 17 to manage', function () {
    $service = app(AttachmentService::class);

    expect($service->canSeeRecord(attUser(ATT_MEMBER, []), 'personnel', ATT_MEMBER))->toBeTrue()
        ->and($service->canSeeRecord(attUser(7, []), 'personnel', ATT_MEMBER))->toBeFalse()
        ->and($service->canSeeRecord(attUser(7, [2]), 'personnel', ATT_MEMBER))->toBeTrue()
        ->and($service->canManage(attUser(7, [17]), 'vehicule', ATT_VEHICLE))->toBeTrue()
        ->and($service->canManage(attUser(7, [2]), 'vehicule', ATT_VEHICLE))->toBeFalse()
        ->and($service->canManage(attUser(7, [17]), 'vehicule', 123))->toBeFalse(); // unknown record
});

test('files are uploaded with unique names, filtered by security level, and deleted with their file', function () {
    $service = app(AttachmentService::class);
    $manager = attUser(7, [17]);

    $count = $service->upload('vehicule', ATT_VEHICLE, [
        UploadedFile::fake()->create('carte grise.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->create('carte grise.pdf', 10, 'application/pdf'),
    ], 9, $manager);

    $docs = DB::table('document')->orderBy('D_ID')->get();
    expect($count)->toBe(2)
        ->and($docs->pluck('D_NAME')->all())->toBe(['carte_grise.pdf', 'carte_grise-2.pdf'])
        ->and((int) $docs[0]->S_ID)->toBe(30)
        ->and($service->path($docs[0]))->toEndWith('attachments/vehicule/'.ATT_VEHICLE.'/carte_grise.pdf');

    // DS 9 needs permission 70 in the vehicle's section, or the creator, or a manager.
    expect($service->panel(attUser(8, []), 'vehicule', ATT_VEHICLE)['files'])->toHaveCount(0)
        ->and($service->panel(attUser(8, [70]), 'vehicule', ATT_VEHICLE)['files'])->toHaveCount(2)
        ->and($service->panel($manager, 'vehicule', ATT_VEHICLE)['canManage'])->toBeTrue();

    $service->setSecurity($docs[0], 1);
    expect($service->panel(attUser(8, []), 'vehicule', ATT_VEHICLE)['files'])->toHaveCount(1);

    $path = $service->path($docs[0]);
    $service->delete($docs[0]);
    expect(File::exists($path))->toBeFalse()
        ->and(DB::table('document')->count())->toBe(1);
});

test('the owner of a document is found from its legacy column; library documents have none', function () {
    $service = app(AttachmentService::class);

    expect($service->owner((object) ['P_ID' => ATT_MEMBER, 'V_ID' => 0, 'M_ID' => 0, 'E_CODE' => 0]))->toBe(['personnel', ATT_MEMBER])
        ->and($service->owner((object) ['P_ID' => 0, 'V_ID' => 0, 'M_ID' => 0, 'E_CODE' => 0, 'DF_ID' => 3]))->toBe([null, 0]);
});
