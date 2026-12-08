<?php

use App\Http\Controllers\PersonnelController;
use App\Models\Personnel;
use App\Models\User;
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
        $t->string('S_PDF_BADGE')->nullable();
    });
    DB::table('section')->insert([['S_ID' => 10, 'S_DESCRIPTION' => 'Valence'], ['S_ID' => 20, 'S_DESCRIPTION' => 'Grenoble']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Moi', 'P_PRENOM' => 'Même', 'P_CODE' => 'moi', 'P_SECTION' => 20],
        ['P_ID' => 2, 'P_NOM' => 'Durand', 'P_PRENOM' => 'anne', 'P_CODE' => 'adurand', 'P_SECTION' => 10],
        ['P_ID' => 3, 'P_NOM' => 'Bernard', 'P_PRENOM' => 'Luc', 'P_CODE' => 'lbernard', 'P_SECTION' => 10],
        ['P_ID' => 4, 'P_NOM' => 'Ailleurs', 'P_PRENOM' => 'Zoé', 'P_CODE' => 'zailleurs', 'P_SECTION' => 20],
    ]);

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

test('badges are made for the selected members of the visible sections, sorted by name', function () {
    $response = app(PersonnelController::class)->badgesData(Request::create('/', 'POST', ['ids' => ['2', '3', '4', '1', 'x']]));
    $data = $response->getData(true);

    expect(array_column($data['cards'], 'nom'))->toBe(['BERNARD', 'DURAND', 'MOI']) // 4 is outside the user's sections
        ->and($data['cards'][1]['prenom'])->toBe('Anne')
        ->and($data['cards'][1]['section'])->toBe('Valence')
        ->and($data['filename'])->toEndWith('-badges.pdf');
});

test('a member card is refused outside the visible sections', function () {
    $controller = app(PersonnelController::class);

    expect($controller->cardData(Personnel::find(2))->getData(true)['nom'])->toBe('DURAND')
        ->and(fn () => $controller->cardData(Personnel::find(4)))->toThrow(HttpException::class);
});

test('the badges route is registered', function () {
    expect(route('personnel.badges'))->toEndWith('/personnel/badges-data');
});
