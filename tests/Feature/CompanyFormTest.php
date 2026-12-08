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
use App\Services\CompanyService;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Clients add / edit / delete and responsables (#120, legacy ins_company.php,
 * upd_company.php, del_company.php, upd_company_role.php).
 */

beforeEach(function () {
    Schema::create('company', function ($t): void {
        $t->integer('C_ID')->primary();
        $t->string('TC_CODE');
        $t->string('C_NAME');
        $t->integer('S_ID');
        foreach (['C_DESCRIPTION', 'C_ADDRESS', 'C_ZIP_CODE', 'C_CITY', 'C_EMAIL', 'C_PHONE', 'C_FAX', 'C_CONTACT_NAME', 'C_SIRET'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('C_CREATED_BY')->nullable();
        $t->date('C_CREATE_DATE')->nullable();
        $t->integer('C_PARENT')->nullable();
    });
    Schema::create('company_role', fn ($t) => [$t->integer('C_ID'), $t->string('TCR_CODE'), $t->integer('P_ID')]);
    Schema::create('type_company_role', fn ($t) => [$t->string('TCR_CODE'), $t->string('TCR_DESCRIPTION'), $t->integer('TCR_FLAG')->nullable()]);
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->integer('C_ID')->default(0), $t->string('P_NOM')->default('X'), $t->string('P_PRENOM')->default('Y'),
        $t->integer('P_OLD_MEMBER')->default(0), $t->integer('P_SECTION')->default(10), $t->string('P_STATUT')->default('BEN')]);
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('C_ID')->nullable()]);
    Schema::create('type_company', fn ($t) => [$t->string('TC_CODE'), $t->string('TC_LIBELLE')]);

    DB::table('company')->insert(['C_ID' => 0, 'TC_CODE' => 'PART', 'C_NAME' => 'Particulier', 'S_ID' => 0]);
    DB::table('type_company_role')->insert([
        ['TCR_CODE' => 'MED', 'TCR_DESCRIPTION' => 'Médecin référent', 'TCR_FLAG' => null],
        ['TCR_CODE' => 'MED2', 'TCR_DESCRIPTION' => 'Médecin supplémentaire', 'TCR_FLAG' => 0],
    ]);
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['company', 'type_company', 'company_role', 'type_company_role', 'pompier', 'evenement'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @param  list<int>  $perms */
function companyUser(array $perms, int $company = 0): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1, 'C_ID' => $company]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));

    return $user;
}

test('clients get the next number and a secondary establishment of an organisation-wide client', function () {
    $service = app(CompanyService::class);
    $head = $service->save(null, ['TC_CODE' => 'ENTPRIV', 'C_NAME' => 'Groupe "Alpha"', 'S_ID' => 0, 'C_SIRET' => '123 456'], companyUser([29]));
    $branch = $service->save(null, ['TC_CODE' => 'ENTPRIV', 'C_NAME' => 'Alpha Valence', 'S_ID' => 10, 'C_PARENT' => $head], companyUser([29]));

    expect($head)->toBe(1)->and($branch)->toBe(2)
        ->and(DB::table('company')->where('C_ID', 1)->value('C_NAME'))->toBe('Groupe Alpha')
        ->and(DB::table('company')->where('C_ID', 2)->value('C_PARENT'))->toBe(1)
        ->and(DB::table('company')->where('C_ID', 1)->value('C_CREATED_BY'))->toBe(1)
        ->and($service->lookups($service->company(2))['parents']->keys()->all())->toBe([1]);
});

test('rights: 29 in the section, 45 for the client one belongs to, 19 and 37 to delete, never Particulier', function () {
    $service = app(CompanyService::class);
    $id = $service->save(null, ['TC_CODE' => 'ENTPRIV', 'C_NAME' => 'Alpha', 'S_ID' => 10], companyUser([29]));
    $company = $service->company($id);

    expect($service->canEdit(companyUser([42]), $company))->toBeFalse()
        ->and($service->canEdit(companyUser([45], $id), $company))->toBeTrue()
        ->and($service->canEdit(companyUser([45], 99), $company))->toBeFalse()
        ->and($service->canDelete(companyUser([19]), $company))->toBeFalse()
        ->and($service->canDelete(companyUser([19, 37]), $company))->toBeTrue()
        ->and($service->canDelete(companyUser([19, 37]), $service->company(0)))->toBeFalse();
});

test('responsables: flagged roles only for organisation-wide clients; deleting releases members, activities and roles', function () {
    $service = app(CompanyService::class);
    $local = $service->company($service->save(null, ['TC_CODE' => 'ENTPRIV', 'C_NAME' => 'Local', 'S_ID' => 10], companyUser([29])));
    $wide = $service->company($service->save(null, ['TC_CODE' => 'ENTPRIV', 'C_NAME' => 'National', 'S_ID' => 0], companyUser([29])));

    expect(array_column($service->roles($local), 'code'))->toBe(['MED'])
        ->and(array_column($service->roles($wide), 'code'))->toBe(['MED', 'MED2']);

    DB::table('pompier')->insert([['P_ID' => 5, 'C_ID' => $local->C_ID], ['P_ID' => 6, 'C_ID' => 0]]);
    DB::table('evenement')->insert(['E_CODE' => 1, 'C_ID' => $local->C_ID]);
    $service->saveRoles($local, ['MED' => 6, 'MED2' => 5]);   // MED2 not allowed for a local client
    expect(DB::table('company_role')->where('C_ID', $local->C_ID)->pluck('P_ID', 'TCR_CODE')->all())->toBe(['MED' => 6]);

    $service->delete($local);
    expect(DB::table('pompier')->where('P_ID', 5)->value('C_ID'))->toBe(0)
        ->and(DB::table('evenement')->value('C_ID'))->toBeNull()
        ->and(DB::table('company_role')->count())->toBe(0);
});
