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

use App\Models\Personnel;
use App\Models\User;
use App\Services\CustomFieldService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Custom member fields (#9): admin CRUD and the legacy see/edit rules.
 * The suite runs on a schemaless :memory: database, so each test creates the
 * two legacy tables and drops them afterwards.
 */

beforeEach(function () {
    Schema::create('custom_field', function ($table): void {
        $table->increments('CF_ID');
        $table->string('CF_ENTITY', 30)->default('personnel');
        $table->string('CF_TITLE', 30);
        $table->string('CF_COMMENT', 60)->nullable();
        $table->tinyInteger('CF_USER_VISIBLE')->default(1);
        $table->tinyInteger('CF_USER_MODIFIABLE')->default(1);
        $table->string('CF_TYPE', 15);
        $table->smallInteger('CF_MAXLENGTH')->default(0)->nullable();
        $table->tinyInteger('CF_NUMERIC')->default(0);
        $table->smallInteger('CF_ORDER')->nullable();
    });
    Schema::create('custom_field_personnel', function ($table): void {
        $table->integer('P_ID');
        $table->integer('CF_ID');
        $table->string('CFP_VALUE', 1000);
        $table->dateTime('CFP_DATE');
        $table->primary(['P_ID', 'CF_ID']);
    });
});

afterEach(function () {
    Schema::dropIfExists('custom_field_personnel');
    Schema::dropIfExists('custom_field');
});

function cfUser(int $id, bool $manager): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => $id, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn($manager);

    return $user;
}

function cfMember(int $id): Personnel
{
    return (new Personnel)->forceFill(['P_ID' => $id]);
}

/** visible + modifiable, visible read-only, hidden */
function cfSeedFields(): void
{
    DB::table('custom_field')->insert([
        ['CF_TITLE' => 'Pointure', 'CF_TYPE' => 'text', 'CF_USER_VISIBLE' => 1, 'CF_USER_MODIFIABLE' => 1, 'CF_NUMERIC' => 1, 'CF_ORDER' => 10],
        ['CF_TITLE' => 'Code conducteur', 'CF_TYPE' => 'text', 'CF_USER_VISIBLE' => 1, 'CF_USER_MODIFIABLE' => 0, 'CF_NUMERIC' => 0, 'CF_ORDER' => 20],
        ['CF_TITLE' => 'Remarque RH', 'CF_TYPE' => 'textarea', 'CF_USER_VISIBLE' => 0, 'CF_USER_MODIFIABLE' => 0, 'CF_NUMERIC' => 0, 'CF_ORDER' => 30],
    ]);
}

test('admin creates, updates and deletes a field; deleting removes its values', function () {
    $admin = cfUser(1, true);

    $this->actingAs($admin)->post('/admin/references/custom-field', [
        'CF_ENTITY' => 'personnel', 'CF_TITLE' => 'Groupe sanguin', 'CF_TYPE' => 'text', 'CF_MAXLENGTH' => 3,
        'CF_USER_VISIBLE' => 1, 'CF_USER_MODIFIABLE' => 1, 'CF_ORDER' => 10,
    ])->assertRedirect(route('admin.references.custom-field'));

    $id = (int) DB::table('custom_field')->value('CF_ID');
    expect(DB::table('custom_field')->value('CF_ENTITY'))->toBe('personnel');

    // Unticking "visible" also clears "modifiable".
    $this->actingAs($admin)->patch("/admin/references/custom-field/{$id}", [
        'CF_ENTITY' => 'personnel', 'CF_TITLE' => 'Groupe sanguin', 'CF_TYPE' => 'text', 'CF_MAXLENGTH' => 3,
        'CF_USER_VISIBLE' => 0, 'CF_USER_MODIFIABLE' => 1,
    ])->assertRedirect(route('admin.references.custom-field'));

    expect((array) DB::table('custom_field')->first(['CF_USER_VISIBLE', 'CF_USER_MODIFIABLE']))
        ->toBe(['CF_USER_VISIBLE' => 0, 'CF_USER_MODIFIABLE' => 0]);

    DB::table('custom_field_personnel')->insert(['P_ID' => 5, 'CF_ID' => $id, 'CFP_VALUE' => 'O+', 'CFP_DATE' => now()]);

    $this->actingAs($admin)->delete("/admin/references/custom-field/{$id}")
        ->assertRedirect(route('admin.references.custom-field'));

    expect(DB::table('custom_field')->count())->toBe(0)
        ->and(DB::table('custom_field_personnel')->count())->toBe(0);
});

test('field type must be checkbox, text or textarea, and the object type a known one', function () {
    $this->actingAs(cfUser(1, true))
        ->post('/admin/references/custom-field', ['CF_ENTITY' => 'spaceship', 'CF_TITLE' => 'X', 'CF_TYPE' => 'select'])
        ->assertSessionHasErrors(['CF_TYPE', 'CF_ENTITY']);
});

test('fields of another object type never show on a member profile', function () {
    cfSeedFields();
    DB::table('custom_field')->insert(['CF_ENTITY' => 'vehicle', 'CF_TITLE' => 'Kilométrage', 'CF_TYPE' => 'text', 'CF_ORDER' => 5]);

    $fields = app(CustomFieldService::class)->forProfile(cfMember(7), cfUser(1, true));

    expect($fields->pluck('CF_TITLE')->all())->toBe(['Pointure', 'Code conducteur', 'Remarque RH']);
});

test('a member sees visible fields and edits only modifiable ones on their own profile', function () {
    cfSeedFields();
    $fields = app(CustomFieldService::class)->forProfile(cfMember(7), cfUser(7, false));

    expect($fields->pluck('editable', 'CF_TITLE')->all())
        ->toBe(['Pointure' => true, 'Code conducteur' => false]);
});

test('another member only reads the visible fields', function () {
    cfSeedFields();
    $fields = app(CustomFieldService::class)->forProfile(cfMember(7), cfUser(8, false));

    expect($fields->pluck('editable', 'CF_TITLE')->all())
        ->toBe(['Pointure' => false, 'Code conducteur' => false]);
});

test('a personnel manager sees and edits every field, hidden ones included', function () {
    cfSeedFields();
    $fields = app(CustomFieldService::class)->forProfile(cfMember(7), cfUser(1, true));

    expect($fields->pluck('editable', 'CF_TITLE')->all())
        ->toBe(['Pointure' => true, 'Code conducteur' => true, 'Remarque RH' => true]);
});

test('saving ignores read-only fields and deletes emptied values', function () {
    cfSeedFields();
    $ids = DB::table('custom_field')->pluck('CF_ID', 'CF_TITLE');
    DB::table('custom_field_personnel')->insert([
        ['P_ID' => 7, 'CF_ID' => $ids['Code conducteur'], 'CFP_VALUE' => 'ABC', 'CFP_DATE' => now()],
        ['P_ID' => 7, 'CF_ID' => $ids['Remarque RH'], 'CFP_VALUE' => 'note', 'CFP_DATE' => now()],
    ]);

    $service = app(CustomFieldService::class);
    $service->save(cfMember(7), cfUser(7, false), [
        'cf'.$ids['Pointure'] => ' 42 ',
        'cf'.$ids['Code conducteur'] => 'HACK',
        'cf'.$ids['Remarque RH'] => '',
    ]);

    expect(DB::table('custom_field_personnel')->where('P_ID', 7)->orderBy('CF_ID')->pluck('CFP_VALUE', 'CF_ID')->all())
        ->toBe([$ids['Pointure'] => '42', $ids['Code conducteur'] => 'ABC', $ids['Remarque RH'] => 'note']);

    // The member clears their own modifiable value.
    $service->save(cfMember(7), cfUser(7, false), ['cf'.$ids['Pointure'] => '']);
    expect(DB::table('custom_field_personnel')->where('CF_ID', $ids['Pointure'])->exists())->toBeFalse();
});

test('numeric fields reject text and their max length counts characters, not the value', function () {
    cfSeedFields();
    $id = DB::table('custom_field')->where('CF_TITLE', 'Pointure')->value('CF_ID');
    DB::table('custom_field')->where('CF_ID', $id)->update(['CF_MAXLENGTH' => 2]);
    $rules = app(CustomFieldService::class)->rules(cfMember(7), cfUser(7, false));

    expect(validator(['cf'.$id => 'grand'], $rules)->fails())->toBeTrue()
        ->and(validator(['cf'.$id => '42'], $rules)->fails())->toBeFalse()
        ->and(validator(['cf'.$id => '420'], $rules)->fails())->toBeTrue();
});
