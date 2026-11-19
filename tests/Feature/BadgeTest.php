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

use App\Http\Controllers\PersonnelController;
use App\Models\Personnel;
use App\Models\User;
use App\Services\DocumentModelService;
use App\Services\OrganisationSetupService;
use App\Services\PdfService;
use App\Services\PersonnelExportService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Personnel ▸ Badges (#10, legacy pdf.php?pdf=badge) and the member card.
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_CODE')->nullable();
        $t->string('P_GRADE')->nullable();
        $t->string('P_PHOTO')->nullable();
        $t->integer('P_SECTION');
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_DESCRIPTION')->nullable();
        $t->integer('S_PARENT')->nullable();
    });
    DB::table('section')->insert([['S_ID' => 10, 'S_DESCRIPTION' => 'Valence'], ['S_ID' => 20, 'S_DESCRIPTION' => 'Grenoble']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Moi', 'P_PRENOM' => 'Même', 'P_CODE' => 'moi', 'P_SECTION' => 20],
        ['P_ID' => 2, 'P_NOM' => 'Durand', 'P_PRENOM' => 'anne', 'P_CODE' => 'adurand', 'P_SECTION' => 10],
        ['P_ID' => 3, 'P_NOM' => 'Bernard', 'P_PRENOM' => 'Luc', 'P_CODE' => 'lbernard', 'P_SECTION' => 10],
        ['P_ID' => 4, 'P_NOM' => 'Ailleurs', 'P_PRENOM' => 'Zoé', 'P_CODE' => 'zailleurs', 'P_SECTION' => 20],
    ]);

    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('identity')->andReturn(['organisation_name' => 'Brigade test']);
    app()->instance(OrganisationSetupService::class, $setup);

    // The user sees section 10 only (and always their own card).
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);
    $user = new User;
    $user->forceFill(['P_ID' => 1]);
    auth()->setUser($user);
});

afterEach(function () {
    Schema::dropIfExists('pompier');
    Schema::dropIfExists('section');
});

test('cards are made for the selected members of the visible sections, sorted by name, ten to a sheet', function () {
    $response = app(PersonnelController::class)->badges(
        Request::create('/', 'POST', ['ids' => ['2', '3', '4', '1', 'x'], 'layout' => 'sheet']),
        app(DocumentModelService::class), app(PdfService::class));

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->headers->get('content-disposition'))->toContain('-badges.pdf')
        ->and((string) $response->getContent())->toStartWith('%PDF')
        ->and(preg_match_all('/\/Type\s*\/Page[^s]/', (string) $response->getContent()))->toBe(1); // three cards on one A4 sheet
});

test('a card carries the member\'s tags, from the badge model of their section', function () {
    $card = (new PersonnelExportService)->cardRecord(Personnel::with('section')->find(2));

    expect($card['tags'])->toMatchArray(['membre.nom' => 'DURAND', 'membre.prenom' => 'Anne', 'membre.numero' => 'adurand', 'membre.section' => 'Valence', 'organisation.nom' => 'Brigade test'])
        ->and($card['model']->type)->toBe('badge')
        ->and(collect($card['model']->items)->pluck('kind')->all())->toContain('photo', 'qr')
        ->and($card['qr'])->toEndWith('/personnel/2')
        ->and($card['photo'])->toBeNull();
});

test('one card per page for card printers; a card is refused outside the visible sections', function () {
    $controller = app(PersonnelController::class);
    $one = $controller->card(Personnel::find(2), app(DocumentModelService::class), app(PdfService::class));

    expect((string) $one->getContent())->toStartWith('%PDF')
        ->and(fn () => $controller->card(Personnel::find(4), app(DocumentModelService::class), app(PdfService::class)))->toThrow(HttpException::class);
});

test('the card routes are registered', function () {
    expect(route('personnel.badges'))->toEndWith('/personnel/badges')
        ->and(route('personnel.card', 2))->toEndWith('/personnel/2/card');
});
