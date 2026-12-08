<?php

use App\Models\User;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\Lists\GalleryList;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * D2.2 list search UI: the component renders criteria, columns and saved
 * searches; the controller saves columns and searches for their owner only
 * and never redirects off the site.
 */

beforeEach(function () {
    (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn([1]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});

function lsUser(int $id = 7): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $id, 'P_SECTION' => 1, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);

    return $user;
}

test('the component renders criteria cards, column tabs and markers', function () {
    $this->actingAs(lsUser());
    app(ListPreferenceService::class)->saveSearch(new GalleryList, 7, ['name' => 'Villes en V', 'criteria' => []]);
    request()->merge(['c' => [['f' => 'city', 'o' => 'contains', 'v' => 'Val']]]);

    $html = Blade::render('<x-ob-list-search :list="$l" action="/dev/gallery" />', ['l' => new GalleryList]);

    expect($html)->toContain('data-ob-ls="gallery"')
        ->toContain('name="c[0][v]" value="Val"')
        ->toContain('<template data-ob-ls-field="since">')
        ->toContain('type="date"')
        ->toContain('Villes en V')
        ->toContain(route('list-search.columns', 'gallery'))
        ->and(substr_count($html, 'name="show[]"'))->toBe(5)
        ->and(substr_count($html, 'name="show[]" value="name" checked'))->toBe(1)
        ->and(substr_count($html, 'name="show[]" value="since" checked'))->toBe(0);
});

test('export tabs carry the current search and sort', function () {
    $this->actingAs(lsUser());
    request()->merge(['c' => [['f' => 'city', 'o' => 'contains', 'v' => 'Val']], 'sort' => 'name']);

    $html = Blade::render('<x-ob-list-search :list="$l" action="/x" export-xls-url="/x/export/xls" export-csv-url="/x/export/csv?y=1" />', ['l' => new GalleryList]);

    $q = e(http_build_query(['c' => [['f' => 'city', 'o' => 'contains', 'v' => 'Val']], 'sort' => 'name']));
    expect($html)->toContain('href="/x/export/xls?'.$q.'"')
        ->toContain('href="/x/export/csv?y=1&amp;'.$q.'"')
        ->toContain('Exporter en CSV')
        ->and(str_contains($html, 'fa-file-pdf'))->toBeFalse();
});

test('columns are saved in order, then reset', function () {
    $this->actingAs(lsUser())
        ->post(route('list-search.columns', 'gallery'), ['order' => ['count', 'name', 'city'], 'show' => ['name', 'count'], 'back' => '/dev/gallery'])
        ->assertRedirect('/dev/gallery');
    expect(app(ListPreferenceService::class)->columns(new GalleryList, 7))->toBe(['count', 'name']);

    $this->post(route('list-search.columns', 'gallery'), ['reset' => 1, 'back' => '/dev/gallery']);
    expect(app(ListPreferenceService::class)->columns(new GalleryList, 7))->toBe(['name', 'city', 'state']);
});

test('a search is saved, applied with its columns, and deleted by its owner only', function () {
    $this->actingAs(lsUser())
        ->post(route('list-search.store', 'gallery'), [
            'name' => 'Récent', 'share' => 'section', 'with_columns' => 1, 'sort' => 'since', 'dir' => 'desc',
            'c' => [['f' => 'since', 'o' => 'after', 'v' => '2026-01-01']], 'back' => '/dev/gallery?x=1',
        ])->assertRedirect('/dev/gallery?x=1');
    $row = DB::table('ob_saved_search')->first();
    expect($row->S_ID)->toBe(1)->and($row->share)->toBe('section');

    $this->get(route('list-search.apply', ['gallery', $row->id, 'back' => '/dev/gallery?x=1']))
        ->assertRedirect('/dev/gallery?'.http_build_query(['cs' => 1, 'c' => [['f' => 'since', 'o' => 'after', 'v' => '2026-01-01', 'l' => 'and']], 'sort' => 'since', 'dir' => 'desc']));

    $this->actingAs(lsUser(8))->post(route('list-search.star', ['gallery', $row->id]))->assertNotFound();
    $this->actingAs(lsUser(7))->post(route('list-search.star', ['gallery', $row->id]), ['back' => '/dev/gallery'])->assertRedirect('/dev/gallery');
    expect(app(ListPreferenceService::class)->defaultSearch(new GalleryList, 7)?->name)->toBe('Récent');
    $this->post(route('list-search.star', ['gallery', $row->id]));
    expect(app(ListPreferenceService::class)->defaultSearch(new GalleryList, 7))->toBeNull();

    $this->actingAs(lsUser(8))->delete(route('list-search.destroy', ['gallery', $row->id]))->assertNotFound();
    $this->actingAs(lsUser(7))->delete(route('list-search.destroy', ['gallery', $row->id]), ['back' => '/dev/gallery'])->assertRedirect('/dev/gallery');
    expect(DB::table('ob_saved_search')->count())->toBe(0);
});

test('unknown lists are 404 and back never leaves the site', function () {
    $this->actingAs(lsUser())->post(route('list-search.columns', 'nope'), ['show' => ['x']])->assertNotFound();
    foreach (['https://evil.test/', '//evil.test', '/\\evil.test'] as $back) {
        $this->post(route('list-search.columns', 'gallery'), ['reset' => 1, 'back' => $back])->assertRedirect('/');
    }
    $this->get(route('list-search.apply', ['gallery', 999]))->assertNotFound();
});
