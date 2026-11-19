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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
 * Equipment categories (#36, legacy edit_categorie*.php): names like the
 * seeded ones, column lengths, rename carried over to the types and
 * reinforcement requests, delete refused while used, "ALL" protected.
 */

beforeEach(function () {
    Schema::create('categorie_materiel', function ($t): void {
        $t->string('TM_USAGE', 15)->primary();
        $t->string('CM_DESCRIPTION', 50);
        $t->string('PICTURE', 30)->default('cog');
    });
    Schema::create('type_materiel', function ($t): void {
        $t->increments('TM_ID');
        $t->string('TM_CODE', 25);
        $t->string('TM_USAGE', 15);
    });
    Schema::create('demande_renfort_materiel', function ($t): void {
        $t->integer('E_CODE');
        $t->string('TYPE_MATERIEL', 15);
    });
    DB::table('categorie_materiel')->insert([
        ['TM_USAGE' => 'ALL', 'CM_DESCRIPTION' => 'Toutes catégories', 'PICTURE' => 'cog'],
        ['TM_USAGE' => 'Incendie', 'CM_DESCRIPTION' => 'Matériel incendie', 'PICTURE' => 'fire'],
    ]);
});

afterEach(function () {
    foreach (['categorie_materiel', 'type_materiel', 'demande_renfort_materiel'] as $table) {
        Schema::dropIfExists($table);
    }
});

function eqAdmin(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'Admin', 'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2, 'P_MDP' => bcrypt('x')]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

test('a category can be named like the seeded ones (accents, dash, space)', function () {
    $this->actingAs(eqAdmin())->post('/admin/references/equipment-category', [
        'TM_USAGE' => 'Déblais-Sol', 'CM_DESCRIPTION' => 'Déblaiement', 'PICTURE' => 'tools',
    ])->assertRedirect(route('admin.references.equipment-category'))->assertSessionHasNoErrors();

    expect(DB::table('categorie_materiel')->where('TM_USAGE', 'Déblais-Sol')->value('PICTURE'))->toBe('tools');
});

test('lengths follow the columns and ALL or a duplicate name is refused', function () {
    $this->actingAs(eqAdmin())->post('/admin/references/equipment-category', [
        'TM_USAGE' => 'ALL', 'CM_DESCRIPTION' => str_repeat('x', 51), 'PICTURE' => 'Bad Icon!',
    ])->assertSessionHasErrors(['TM_USAGE', 'CM_DESCRIPTION', 'PICTURE']);

    $this->actingAs(eqAdmin())->post('/admin/references/equipment-category', [
        'TM_USAGE' => 'Incendie', 'CM_DESCRIPTION' => 'Doublon',
    ])->assertSessionHasErrors('TM_USAGE');
});

test('renaming carries the new name over to the types and reinforcement requests', function () {
    DB::table('type_materiel')->insert(['TM_CODE' => 'LANCE', 'TM_USAGE' => 'Incendie']);
    DB::table('demande_renfort_materiel')->insert(['E_CODE' => 7, 'TYPE_MATERIEL' => 'Incendie']);

    $this->actingAs(eqAdmin())->patch('/admin/references/equipment-category/Incendie', [
        'TM_USAGE' => 'Feu', 'CM_DESCRIPTION' => 'Lutte contre le feu', 'PICTURE' => 'fire',
    ])->assertRedirect(route('admin.references.equipment-category'))->assertSessionHasNoErrors();

    expect(DB::table('categorie_materiel')->pluck('TM_USAGE')->sort()->values()->all())->toBe(['ALL', 'Feu'])
        ->and(DB::table('type_materiel')->value('TM_USAGE'))->toBe('Feu')
        ->and(DB::table('demande_renfort_materiel')->value('TYPE_MATERIEL'))->toBe('Feu');
});

test('a category used by equipment types cannot be deleted; an unused one can', function () {
    DB::table('type_materiel')->insert(['TM_CODE' => 'LANCE', 'TM_USAGE' => 'Incendie']);

    $this->actingAs(eqAdmin())->delete('/admin/references/equipment-category/Incendie')
        ->assertSessionHas('error');
    expect(DB::table('categorie_materiel')->where('TM_USAGE', 'Incendie')->exists())->toBeTrue();

    DB::table('type_materiel')->delete();
    $this->actingAs(eqAdmin())->delete('/admin/references/equipment-category/Incendie')
        ->assertSessionHas('success');
    expect(DB::table('categorie_materiel')->where('TM_USAGE', 'Incendie')->exists())->toBeFalse();
});

test('the ALL pseudo-category cannot be edited or deleted', function () {
    // Without exception handling: the rendered 404 page needs the full layout schema.
    $this->withoutExceptionHandling()->actingAs(eqAdmin());

    $notFound = 0;
    try {
        $this->patch('/admin/references/equipment-category/ALL', ['TM_USAGE' => 'TOUT', 'CM_DESCRIPTION' => 'x']);
    } catch (NotFoundHttpException) {
        $notFound++;
    }
    try {
        $this->delete('/admin/references/equipment-category/ALL');
    } catch (NotFoundHttpException) {
        $notFound++;
    }
    expect($notFound)->toBe(2);

    expect(DB::table('categorie_materiel')->where('TM_USAGE', 'ALL')->exists())->toBeTrue();
});
