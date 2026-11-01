<?php

use App\Models\User;
use App\Services\AttestationService;
use App\Services\DiplomaService;
use App\Services\NavigationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Diplomas (#8, legacy diplome_edit.php and pdf_diplome.php).
 */

beforeEach(function () {
    Schema::create('diplome_param', function ($t): void {
        $t->integer('PS_ID');
        $t->integer('S_ID');
        $t->integer('FIELD');
        $t->integer('AFFICHAGE');
        $t->integer('ACTIF');
        $t->integer('TAILLE');
        $t->integer('STYLE');
        $t->integer('POLICE');
        $t->float('POS_X');
        $t->float('POS_Y');
        $t->string('ANNEXE')->nullable();
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->string('TYPE');
        $t->string('DESCRIPTION');
        foreach (['PS_DIPLOMA', 'PS_PRINTABLE', 'PS_PRINT_IMAGE', 'PS_NUMERO', 'PS_NATIONAL', 'PS_SECOURISME'] as $c) {
            $t->integer($c)->default(0);
        }
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_DESCRIPTION')->nullable();
        $t->string('S_CITY')->nullable();
        $t->string('S_IMAGE_SIGNATURE')->nullable();
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('PS_ID');
        $t->string('TF_CODE');
        $t->string('E_LIEU')->default('');
        $t->integer('E_PARENT')->default(0);
    });
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->date('EH_DATE_FIN')->nullable()]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID'), $t->integer('TP_ID')->nullable()]);
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID'), $t->integer('INSTRUCTOR')]);
    Schema::create('type_civilite', fn ($t) => [$t->integer('TC_ID'), $t->string('TC_LIBELLE')]);
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_CIVILITE')->default(2);
        $t->date('P_BIRTHDATE')->nullable();
        $t->string('P_BIRTHPLACE')->nullable();
        $t->string('P_BIRTH_DEP')->nullable();
    });
    Schema::create('personnel_formation', function ($t): void {
        $t->increments('PF_ID');
        $t->integer('P_ID');
        $t->integer('E_CODE');
        $t->integer('PF_ADMIS')->default(1);
        $t->string('PF_DIPLOME')->nullable();
        $t->date('PF_DATE')->nullable();
        $t->integer('PF_PRINT_BY')->nullable();
        $t->dateTime('PF_PRINT_DATE')->nullable();
    });

    DB::table('section')->insert([
        ['S_ID' => 0, 'S_PARENT' => 0, 'S_DESCRIPTION' => 'Brigade', 'S_CITY' => 'Lyon', 'S_IMAGE_SIGNATURE' => null],
        ['S_ID' => 10, 'S_PARENT' => 0, 'S_DESCRIPTION' => 'Drôme', 'S_CITY' => 'Valence', 'S_IMAGE_SIGNATURE' => null],
        ['S_ID' => 11, 'S_PARENT' => 10, 'S_DESCRIPTION' => 'Antenne de Die', 'S_CITY' => '', 'S_IMAGE_SIGNATURE' => null],
    ]);
    DB::table('poste')->insert([
        ['PS_ID' => 101, 'TYPE' => 'PSC1', 'DESCRIPTION' => 'Prévention', 'PS_DIPLOMA' => 1, 'PS_PRINTABLE' => 1, 'PS_PRINT_IMAGE' => 0, 'PS_NUMERO' => 1, 'PS_NATIONAL' => 1, 'PS_SECOURISME' => 1],
        ['PS_ID' => 200, 'TYPE' => 'LOC', 'DESCRIPTION' => 'Local', 'PS_DIPLOMA' => 1, 'PS_PRINTABLE' => 1, 'PS_PRINT_IMAGE' => 1, 'PS_NUMERO' => 0, 'PS_NATIONAL' => 0, 'PS_SECOURISME' => 0],
    ]);
    DB::table('type_civilite')->insert(['TC_ID' => 2, 'TC_LIBELLE' => 'Madame']);
    DB::table('pompier')->insert([
        ['P_ID' => 2, 'P_NOM' => 'durand', 'P_PRENOM' => 'camille', 'P_BIRTHDATE' => '1998-03-14', 'P_BIRTHPLACE' => 'Valence', 'P_BIRTH_DEP' => '26'],
        ['P_ID' => 3, 'P_NOM' => 'Sansnumero', 'P_PRENOM' => 'Léo', 'P_BIRTHDATE' => null, 'P_BIRTHPLACE' => null, 'P_BIRTH_DEP' => null],
        ['P_ID' => 4, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Paul', 'P_BIRTHDATE' => null, 'P_BIRTHPLACE' => null, 'P_BIRTH_DEP' => null],
    ]);
    DB::table('evenement')->insert(['E_CODE' => 70, 'TE_CODE' => 'FOR', 'S_ID' => 11, 'PS_ID' => 101, 'TF_CODE' => 'I', 'E_LIEU' => 'Die']);
    DB::table('evenement_horaire')->insert([['E_CODE' => 70, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-10', 'EH_DATE_FIN' => null], ['E_CODE' => 70, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-12', 'EH_DATE_FIN' => '2026-11-12']]);
    DB::table('type_participation')->insert(['TP_ID' => 7, 'INSTRUCTOR' => 1]);
    DB::table('evenement_participation')->insert(['E_CODE' => 70, 'P_ID' => 4, 'TP_ID' => 7]);
    DB::table('personnel_formation')->insert([
        ['P_ID' => 2, 'E_CODE' => 70, 'PF_ADMIS' => 1, 'PF_DIPLOME' => 'PSC1-42', 'PF_DATE' => '2026-11-12'],
        ['P_ID' => 3, 'E_CODE' => 70, 'PF_ADMIS' => 1, 'PF_DIPLOME' => null, 'PF_DATE' => '2026-11-12'],
    ]);

    $attestations = Mockery::mock(AttestationService::class);
    $attestations->shouldReceive('signatory')->andReturn(['intro' => '', 'lines' => [], 'city' => '', 'name' => 'Hélène GARNIER', 'role' => 'Présidente']);
    app()->instance(AttestationService::class, $attestations);
});

afterEach(function () {
    foreach (['diplome_param', 'poste', 'section', 'evenement', 'evenement_horaire', 'evenement_participation', 'type_participation', 'type_civilite', 'pompier', 'personnel_formation'] as $table) {
        Schema::dropIfExists($table);
    }
});

function diplomaFields(array $over = []): array
{
    $fields = [];
    for ($i = 0; $i < DiplomaService::FIELDS; $i++) {
        $fields[] = ['active' => false, 'content' => 0, 'size' => 4, 'style' => 0, 'font' => 1, 'x' => 10, 'y' => 10, 'text' => ''];
    }
    foreach ($over as $i => $f) {
        $fields[$i] = array_merge($fields[$i], $f);
    }

    return $fields;
}

function diplomaUser(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid, int $sid) => $fid === 48 && $sid === 0);

    return $user;
}

test('a layout is saved per level, clamped to the page, and a section falls back to the national one', function () {
    $service = app(DiplomaService::class);
    $service->saveLayout(101, 0, diplomaFields([0 => ['active' => true, 'content' => 15, 'x' => 400, 'y' => 95.26, 'size' => 9]]));

    $layout = $service->layout(101, 0);
    expect($layout)->toHaveCount(12)
        ->and($layout[0])->toMatchArray(['active' => true, 'content' => 15, 'x' => 297.0, 'y' => 95.3, 'size' => 7])
        ->and($service->layout(101, 10)[0]['content'])->toBe(15)   // no section layout: national
        ->and($service->layoutSection(101, 11))->toBe(0);

    $service->saveLayout(101, 10, diplomaFields([0 => ['active' => true, 'content' => 1]]));
    expect($service->layoutSection(101, 11))->toBe(10);            // antenna uses its parent's layout
    $service->resetLayout(101, 10);
    expect($service->hasLayout(101, 10))->toBeFalse();
});

test('print modes follow the competence settings and the training type', function () {
    $service = app(DiplomaService::class);
    $event = DB::table('evenement')->where('E_CODE', 70)->first();

    expect($service->modes($event))->toBe(['numbered', 'preprinted', 'preview']);

    DB::table('evenement')->where('E_CODE', 70)->update(['PS_ID' => 200]);
    expect($service->modes(DB::table('evenement')->where('E_CODE', 70)->first()))->toBe(['full']);

    DB::table('evenement')->where('E_CODE', 70)->update(['TF_CODE' => 'R']);
    expect($service->modes(DB::table('evenement')->where('E_CODE', 70)->first()))->toBe([]);   // continuing training: no diploma
});

test('diplomas carry the trainee data, numbered ones need a number, and printing is recorded', function () {
    $service = app(DiplomaService::class);
    $service->saveLayout(101, 0, diplomaFields([
        0 => ['active' => true, 'content' => 15],
        1 => ['active' => true, 'content' => 7],
        2 => ['active' => true, 'content' => 4],
        3 => ['active' => true, 'content' => 14],
        4 => ['active' => true, 'content' => 9, 'text' => 'Fait pour servir'],
        5 => ['active' => true, 'content' => 19],
        6 => ['active' => false, 'content' => 5],
    ]));
    $event = DB::table('evenement')->where('E_CODE', 70)->first();

    $data = $service->printData($event, 'preprinted', null, diplomaUser());
    expect($data['pages'])->toHaveCount(1)                       // Léo has no diploma number yet
        ->and($data['pages'][0]['texts'])->toBe(['Madame Camille DURAND', 'PSC1-42', 'du 10-11-2026 au 12-11-2026', 'Paul MARTIN', 'Fait pour servir', 'Hélène GARNIER', '', '', '', '', '', ''])
        ->and($data['duplicata'])->toBeNull()
        ->and(DB::table('personnel_formation')->where('P_ID', 2)->value('PF_PRINT_BY'))->toBe(1);

    $numbered = $service->printData($event, 'numbered', null, diplomaUser());
    expect($numbered['pages'][0]['texts'][1])->toBe('');         // pre-numbered sheets: the number is not printed

    DB::table('personnel_formation')->update(['PF_PRINT_BY' => null]);
    $preview = $service->printData($event, 'preview', 3, diplomaUser());
    expect($preview['pages'])->toHaveCount(1)                    // a duplicata does not need the number
        ->and($preview['duplicata'])->toBe('DUPLICATA')
        ->and(DB::table('personnel_formation')->whereNotNull('PF_PRINT_BY')->exists())->toBeFalse();
});

test('national diplomas are printed with permission 48 at national level', function () {
    $service = app(DiplomaService::class);
    $event = DB::table('evenement')->where('E_CODE', 70)->first();

    expect($service->canPrint(diplomaUser(), $event))->toBeTrue();

    DB::table('evenement')->where('E_CODE', 70)->update(['PS_ID' => 200]);   // local competence: 48 in the section
    expect($service->canPrint(diplomaUser(), DB::table('evenement')->where('E_CODE', 70)->first()))->toBeFalse();
});

test('diplomas live under Modèles de documents, whose menu entry shows with permission 14 or 54', function () {
    expect(route('admin.diplomas'))->toEndWith('/admin/document-templates/diplomas');

    $find = function (mixed $node) use (&$find): ?array {
        if (! is_array($node)) {
            return null;
        }
        if (($node['key'] ?? null) === 'admin.document-templates') {
            return $node;
        }
        foreach ($node as $child) {
            if (($hit = $find($child)) !== null) {
                return $hit;
            }
        }

        return null;
    };
    expect($find(config('navigation'))['permission'] ?? null)->toBe([14, 54]);

    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => $fid === 54);
    $can = new ReflectionMethod(NavigationService::class, 'can');
    $nav = app(NavigationService::class);
    expect($can->invoke($nav, $user, [14, 54]))->toBeTrue()
        ->and($can->invoke($nav, $user, 14))->toBeFalse();
});
