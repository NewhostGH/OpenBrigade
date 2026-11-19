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
use App\Services\ConsumableService;
use App\Services\EquipmentService;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Equipment and consumable add / edit / delete (#120, legacy ins_materiel.php,
 * upd_materiel.php, upd_consommable.php).
 */

beforeEach(function () {
    Schema::create('materiel', function ($t): void {
        $t->increments('MA_ID');
        $t->integer('TM_ID');
        $t->integer('S_ID')->default(0);
        $t->string('VP_ID')->default('OP');
        foreach (['MA_MODELE', 'MA_NUMERO_SERIE', 'MA_COMMENT', 'MA_INVENTAIRE', 'MA_LIEU_STOCKAGE'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['MA_NB', 'MA_ANNEE', 'TV_ID', 'AFFECTED_TO', 'V_ID', 'MA_PARENT', 'MA_UPDATE_BY', 'MA_EXTERNE'] as $c) {
            $t->integer($c)->nullable();
        }
        $t->date('MA_REV_DATE')->nullable();
        $t->dateTime('MA_UPDATE_DATE')->nullable();
        $t->dateTime('MA_ADDED')->nullable();
    });
    Schema::create('type_materiel', fn ($t) => [$t->integer('TM_ID'), $t->string('TM_CODE'), $t->string('TM_DESCRIPTION'), $t->string('TM_USAGE'), $t->integer('TM_LOT')->default(0), $t->string('TT_CODE')->nullable()]);
    Schema::create('vehicule_position', fn ($t) => [$t->string('VP_ID'), $t->string('VP_LIBELLE'), $t->integer('VP_OPERATIONNEL')]);
    Schema::create('consommable', function ($t): void {
        $t->increments('C_ID');
        $t->integer('S_ID');
        $t->integer('TC_ID');
        $t->string('C_DESCRIPTION')->default('');
        $t->integer('C_NOMBRE')->default(0);
        $t->integer('C_MINIMUM')->nullable();
        $t->date('C_DATE_ACHAT')->nullable();
        $t->date('C_DATE_PEREMPTION')->nullable();
        $t->string('C_LIEU_STOCKAGE')->nullable();
        $t->integer('MA_PARENT')->nullable();
    });
    Schema::create('type_consommable', fn ($t) => [$t->integer('TC_ID'), $t->string('TC_DESCRIPTION'), $t->integer('TC_PEREMPTION')->default(0)]);
    Schema::create('evenement_materiel', fn ($t) => [$t->integer('E_CODE'), $t->integer('MA_ID')]);
    Schema::create('evenement_consommable', fn ($t) => [$t->integer('E_CODE'), $t->integer('C_ID'), $t->integer('TC_ID')]);
    Schema::create('document', fn ($t) => [$t->increments('D_ID'), $t->integer('M_ID')->nullable()]);

    DB::table('vehicule_position')->insert([['VP_ID' => 'OP', 'VP_LIBELLE' => 'opérationnel', 'VP_OPERATIONNEL' => 3], ['VP_ID' => 'REF', 'VP_LIBELLE' => 'réformé', 'VP_OPERATIONNEL' => -1]]);
    DB::table('type_materiel')->insert([
        ['TM_ID' => 1, 'TM_CODE' => 'SAC', 'TM_DESCRIPTION' => 'Sac de secours', 'TM_USAGE' => 'Secourisme', 'TM_LOT' => 1, 'TT_CODE' => null],
        ['TM_ID' => 2, 'TM_CODE' => 'DAE', 'TM_DESCRIPTION' => 'Défibrillateur', 'TM_USAGE' => 'Secourisme', 'TM_LOT' => 0, 'TT_CODE' => null],
        ['TM_ID' => 3, 'TM_CODE' => 'VES', 'TM_DESCRIPTION' => 'Veste', 'TM_USAGE' => 'Habillement', 'TM_LOT' => 0, 'TT_CODE' => 'HAUT'],
    ]);
    DB::table('type_consommable')->insert([['TC_ID' => 10, 'TC_DESCRIPTION' => 'Compresses', 'TC_PEREMPTION' => 1], ['TC_ID' => 11, 'TC_DESCRIPTION' => 'Gants', 'TC_PEREMPTION' => 0]]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['materiel', 'type_materiel', 'vehicule_position', 'consommable', 'type_consommable', 'evenement_materiel', 'evenement_consommable', 'document'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @param  list<int>  $perms */
function assetUser(array $perms, int $pid = 1): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));

    return $user;
}

function equipmentData(array $over = []): array
{
    return array_merge(['TM_ID' => 2, 'MA_MODELE' => 'Zoll AED 3', 'S_ID' => 10, 'MA_NB' => 1, 'VP_ID' => 'OP'], $over);
}

test('a lot keeps its contents, an item goes into a lot but a lot only into a vehicle', function () {
    $service = app(EquipmentService::class);
    $lot = $service->save(null, equipmentData(['TM_ID' => 1, 'MA_MODELE' => 'Sac A', 'container' => 'V7']), assetUser([70]));
    $dae = $service->save(null, equipmentData(['container' => 'M'.$lot]), assetUser([70]));
    $lot2 = $service->save(null, equipmentData(['TM_ID' => 1, 'MA_MODELE' => 'Sac B', 'container' => 'M'.$lot]), assetUser([70]));

    expect((int) DB::table('materiel')->where('MA_ID', $dae)->value('MA_PARENT'))->toBe($lot)
        ->and(DB::table('materiel')->where('MA_ID', $lot)->value('V_ID'))->toBe(7)
        ->and(DB::table('materiel')->where('MA_ID', $lot2)->value('MA_PARENT'))->toBeNull()   // no lot in a lot
        ->and($service->contents($lot)['items']->pluck('MA_ID')->all())->toBe([$dae])
        ->and(DB::table('materiel')->where('MA_ID', $dae)->value('MA_ADDED'))->not->toBeNull();

    // The lot becomes an ordinary item: its contents leave it.
    $service->save($service->item($lot), equipmentData(['TM_ID' => 2, 'MA_MODELE' => 'Sac A']), assetUser([70]));
    expect(DB::table('materiel')->where('MA_ID', $dae)->value('MA_PARENT'))->toBeNull();
});

test('reforming an item records who and when; sizes only for clothing', function () {
    $service = app(EquipmentService::class);
    $id = $service->save(null, equipmentData(['TV_ID' => 4]), assetUser([70]));
    expect(DB::table('materiel')->where('MA_ID', $id)->value('TV_ID'))->toBeNull();

    $service->save($service->item($id), equipmentData(['VP_ID' => 'REF']), assetUser([70], 5));
    expect(DB::table('materiel')->where('MA_ID', $id)->value('MA_UPDATE_BY'))->toBe(5);

    $service->save($service->item($id), equipmentData(['VP_ID' => 'OP']), assetUser([70], 5));
    expect(DB::table('materiel')->where('MA_ID', $id)->value('MA_UPDATE_BY'))->toBeNull();

    $jacket = $service->save(null, equipmentData(['TM_ID' => 3, 'TV_ID' => 4]), assetUser([70]));
    expect(DB::table('materiel')->where('MA_ID', $jacket)->value('TV_ID'))->toBe(4);
});

test('rights: 70 to edit, 24 for lent equipment, 19 to delete after the first day', function () {
    $service = app(EquipmentService::class);
    $id = $service->save(null, equipmentData(), assetUser([70]));
    DB::table('evenement_materiel')->insert(['E_CODE' => 1, 'MA_ID' => $id]);
    DB::table('document')->insert(['M_ID' => $id]);
    $item = $service->item($id);

    expect($service->canEdit(assetUser([42]), $item))->toBeFalse()
        ->and($service->canDelete(assetUser([70]), $item))->toBeTrue();          // added just now

    DB::table('materiel')->where('MA_ID', $id)->update(['MA_ADDED' => now()->subDays(2), 'MA_EXTERNE' => 1]);
    $item = $service->item($id);
    expect($service->canEdit(assetUser([70]), $item))->toBeFalse()
        ->and($service->canDelete(assetUser([24, 19]), $item))->toBeTrue()
        ->and($service->canDelete(assetUser([24]), $item))->toBeFalse();

    $service->delete($item);
    expect(DB::table('materiel')->count())->toBe(0)
        ->and(DB::table('evenement_materiel')->count())->toBe(0)
        ->and(DB::table('document')->count())->toBe(0);
});

test('consumables: best-before date only for expiring types, movements follow and survive the stock', function () {
    $service = app(ConsumableService::class);
    $data = ['TC_ID' => 11, 'S_ID' => 10, 'C_NOMBRE' => 40, 'C_MINIMUM' => 50, 'C_DATE_PEREMPTION' => '2027-01-01', 'C_DESCRIPTION' => 'Taille M'];
    $id = $service->save(null, $data);
    expect(DB::table('consommable')->where('C_ID', $id)->value('C_DATE_PEREMPTION'))->toBeNull();

    DB::table('evenement_consommable')->insert(['E_CODE' => 1, 'C_ID' => $id, 'TC_ID' => 11]);
    $service->save($service->stock($id), ['TC_ID' => 10] + $data);
    expect(DB::table('consommable')->where('C_ID', $id)->value('C_DATE_PEREMPTION'))->toStartWith('2027-01-01')
        ->and(DB::table('evenement_consommable')->value('TC_ID'))->toBe(10)
        ->and($service->movements($id))->toBe(1)
        ->and($service->canEdit(assetUser([42]), $service->stock($id)))->toBeFalse();

    $service->delete($service->stock($id));
    expect(DB::table('consommable')->count())->toBe(0)
        ->and(DB::table('evenement_consommable')->value('C_ID'))->toBe(0);
});
