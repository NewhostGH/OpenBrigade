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

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\ListSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * D2.1 list search: criteria rows → query clauses, sort, stored columns and
 * saved searches.
 */

function lsList(): ListDefinition
{
    return new class implements ListDefinition
    {
        public function key(): string
        {
            return 'ls_test';
        }

        public function fields(): array
        {
            return [
                new ListField('name', 'ls_item.name', 'common.name'),
                new ListField('year', 'ls_item.year', 'common.year', ListField::NUMBER),
                new ListField('seen', 'ls_item.seen', 'common.date', ListField::DATE),
                new ListField('kind', 'ls_item.kind', 'common.type', ListField::ENUM, ['A' => 'x', 'B' => 'y']),
                new ListField('active', 'ls_item.active', 'common.active', ListField::BOOL),
                ListField::sections('site', 'ls_item.site', 'common.section', [
                    ['S_ID' => 1, 'S_PARENT' => 0, 'S_CODE' => 'D26', 'depth' => 0],
                    ['S_ID' => 2, 'S_PARENT' => 1, 'S_CODE' => 'VAL', 'depth' => 1],
                    ['S_ID' => 3, 'S_PARENT' => 2, 'S_CODE' => 'VAL-N', 'depth' => 2],
                    ['S_ID' => 4, 'S_PARENT' => 1, 'S_CODE' => 'DIE', 'depth' => 1],
                ]),
            ];
        }

        public function defaultColumns(): array
        {
            return ['name', 'year'];
        }
    };
}

/** @param array<string, mixed> $query */
function lsNames(array $query): array
{
    $q = DB::table('ls_item')->select('name');
    app(ListSearchService::class)->apply($q, lsList(), Request::create('/', 'GET', $query));
    if (! isset($query['sort'])) {
        $q->orderBy('name');
    }

    return $q->pluck('name')->all();
}

beforeEach(function () {
    Schema::create('ls_item', fn ($t) => [$t->string('name')->nullable(), $t->integer('year')->nullable(),
        $t->date('seen')->nullable(), $t->string('kind')->nullable(), $t->boolean('active')->default(false),
        $t->integer('site')->nullable()]);
    DB::table('ls_item')->insert([
        ['name' => 'Alpha', 'year' => 2010, 'seen' => '2026-01-10', 'kind' => 'A', 'active' => true, 'site' => 2],
        ['name' => 'Bravo', 'year' => 2020, 'seen' => '2026-03-01', 'kind' => 'B', 'active' => false, 'site' => 3],
        ['name' => 'Charlie', 'year' => null, 'seen' => null, 'kind' => 'A', 'active' => true, 'site' => 4],
        ['name' => '50%_off', 'year' => 2030, 'seen' => null, 'kind' => null, 'active' => false, 'site' => 1],
    ]);
    (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
});

afterEach(function () {
    foreach (['ls_item', 'ob_list_columns', 'ob_saved_search'] as $t) {
        Schema::dropIfExists($t);
    }
});

it('the search bar looks in the plain text fields and escapes wildcards', function () {
    expect(lsNames(['q' => 'ar']))->toBe(['Charlie'])
        ->and(lsNames(['q' => '%_']))->toBe(['50%_off'])
        ->and(lsNames(['q' => '  ']))->toHaveCount(4)
        ->and(lsNames(['q' => 'a', 'c' => [['f' => 'kind', 'o' => 'is', 'v' => 'A']]]))->toBe(['Alpha', 'Charlie']);
});

it('applies each operator', function (array $row, array $expected) {
    expect(lsNames(['c' => [$row]]))->toBe($expected);
})->with([
    'contains' => [['f' => 'name', 'o' => 'contains', 'v' => 'ar'], ['Charlie']],
    'contains escapes %' => [['f' => 'name', 'o' => 'contains', 'v' => '%_'], ['50%_off']],
    'not contains' => [['f' => 'name', 'o' => 'not_contains', 'v' => 'a'], ['50%_off']],
    'is' => [['f' => 'kind', 'o' => 'is', 'v' => 'A'], ['Alpha', 'Charlie']],
    'is not keeps nulls' => [['f' => 'kind', 'o' => 'is_not', 'v' => 'A'], ['50%_off', 'Bravo']],
    'lt' => [['f' => 'year', 'o' => 'lt', 'v' => '2015'], ['Alpha']],
    'gt' => [['f' => 'year', 'o' => 'gt', 'v' => '2015'], ['50%_off', 'Bravo']],
    'before' => [['f' => 'seen', 'o' => 'before', 'v' => '2026-02-01'], ['Alpha']],
    'after' => [['f' => 'seen', 'o' => 'after', 'v' => '2026-02-01'], ['Bravo']],
    'date is' => [['f' => 'seen', 'o' => 'is', 'v' => '2026-03-01'], ['Bravo']],
    'empty' => [['f' => 'seen', 'o' => 'empty', 'v' => ''], ['50%_off', 'Charlie']],
    'not empty' => [['f' => 'year', 'o' => 'not_empty'], ['50%_off', 'Alpha', 'Bravo']],
    'bool' => [['f' => 'active', 'o' => 'is', 'v' => '1'], ['Alpha', 'Charlie']],
    'under (the section and below)' => [['f' => 'site', 'o' => 'under', 'v' => '2'], ['Alpha', 'Bravo']],
    'child of (direct)' => [['f' => 'site', 'o' => 'child_of', 'v' => '1'], ['Alpha', 'Charlie']],
    'parent of' => [['f' => 'site', 'o' => 'parent_of', 'v' => '3'], ['Alpha']],
    'parent of the root' => [['f' => 'site', 'o' => 'parent_of', 'v' => '1'], []],
    'hierarchy is' => [['f' => 'site', 'o' => 'is', 'v' => '4'], ['Charlie']],
]);

it('binds AND tighter than OR', function () {
    // kind = A AND year < 2015  OR  name = Bravo
    expect(lsNames(['c' => [
        ['f' => 'kind', 'o' => 'is', 'v' => 'A'],
        ['f' => 'year', 'o' => 'lt', 'v' => '2015', 'l' => 'and'],
        ['f' => 'name', 'o' => 'is', 'v' => 'Bravo', 'l' => 'or'],
    ]]))->toBe(['Alpha', 'Bravo']);
});

it('drops unknown fields, wrong operators, bad enum values and empty values', function () {
    $rows = app(ListSearchService::class)->clean(lsList(), [
        ['f' => 'nope', 'o' => 'is', 'v' => 'x'],
        ['f' => 'name', 'o' => 'lt', 'v' => 'x'],
        ['f' => 'kind', 'o' => 'is', 'v' => 'Z'],
        ['f' => 'name', 'o' => 'contains', 'v' => '  '],
        'junk',
        ['f' => 'name', 'o' => 'contains', 'v' => 'a', 'l' => 'xor'],
    ]);
    expect($rows)->toBe([['f' => 'name', 'o' => 'contains', 'v' => 'a', 'l' => 'and']]);
    expect(lsNames(['c' => 'oops']))->toHaveCount(4);
});

it('sorts by a known field only', function () {
    expect(lsNames(['sort' => 'year', 'dir' => 'desc']))->toBe(['50%_off', 'Bravo', 'Alpha', 'Charlie']);
    $q = DB::table('ls_item');
    app(ListSearchService::class)->applySort($q, lsList(), 'name; drop', 'asc');
    expect($q->orders)->toBeNull();
});

it('resolves columns: member, then admin default, then list default', function () {
    $prefs = app(ListPreferenceService::class);
    expect($prefs->columns(lsList(), 7))->toBe(['name', 'year']);
    $prefs->saveColumns(lsList(), null, ['kind', 'name']);
    expect($prefs->columns(lsList(), 7))->toBe(['kind', 'name']);
    expect($prefs->saveColumns(lsList(), 7, ['year', 'bogus', 'year']))->toBe(['year']);
    expect($prefs->columns(lsList(), 7))->toBe(['year']);
    $prefs->saveColumns(lsList(), 7, ['seen']);
    expect($prefs->columns(lsList(), 7))->toBe(['seen']);
    $prefs->resetColumns(lsList(), 7);
    expect($prefs->columns(lsList(), 7))->toBe(['kind', 'name']);
});

it('shares saved searches and keeps one default per member', function () {
    $prefs = app(ListPreferenceService::class);
    $crit = [['f' => 'kind', 'o' => 'is', 'v' => 'A'], ['f' => 'bad', 'o' => 'is', 'v' => '1']];
    $own = $prefs->saveSearch(lsList(), 7, ['name' => 'Mine', 'criteria' => $crit, 'is_default' => true]);
    $prefs->saveSearch(lsList(), 7, ['name' => 'Mine 2', 'criteria' => [], 'is_default' => true]);
    $prefs->saveSearch(lsList(), 8, ['name' => 'All', 'criteria' => [], 'share' => 'all']);
    $prefs->saveSearch(lsList(), 8, ['name' => 'Sec 3', 'criteria' => [], 'share' => 'section', 'S_ID' => 3]);
    $prefs->saveSearch(lsList(), 8, ['name' => 'Private', 'criteria' => []]);

    $names = array_map(fn ($r) => $r->name, $prefs->savedSearches(lsList(), 7, [3]));
    expect($names)->toBe(['Mine 2', 'All', 'Mine', 'Sec 3']);
    expect(array_map(fn ($r) => $r->name, $prefs->savedSearches(lsList(), 7, [4])))->not->toContain('Sec 3');
    expect($prefs->defaultSearch(lsList(), 7)->name)->toBe('Mine 2');
    expect(DB::table('ob_saved_search')->where('id', $own)->value('criteria'))
        ->toBe(json_encode([['f' => 'kind', 'o' => 'is', 'v' => 'A', 'l' => 'and']]));

    // Someone else cannot overwrite or delete it.
    $other = $prefs->saveSearch(lsList(), 8, ['name' => 'Hijack', 'criteria' => []], $own);
    expect($other)->not->toBe($own);
    expect($prefs->deleteSearch(lsList(), 8, $own))->toBeFalse();
    expect($prefs->deleteSearch(lsList(), 7, $own))->toBeTrue();
});
