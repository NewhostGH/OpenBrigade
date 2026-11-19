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

use App\Http\Controllers\EventBillingController;
use App\Models\User;
use App\Services\EventBillingService;
use App\Services\FeatureService;
use App\Services\NotificationService;
use App\Services\PermissionResolver;
use App\Services\PersonnelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Activity billing (#15, legacy evenement_facturation*.php): defaults from
 * the client company, lines with optional VAT, quote → invoice copy, stage,
 * invoice numbering, quote notification and access.
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->integer('C_ID')->nullable();
        $t->integer('E_CHEF')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->time('EH_DEBUT');
        $t->time('EH_FIN');
    });
    Schema::create('company', function ($t): void {
        $t->integer('C_ID')->primary();
        $t->string('C_NAME');
        $t->string('C_ADDRESS')->nullable();
        $t->string('C_ZIP_CODE')->nullable();
        $t->string('C_CITY')->nullable();
        $t->string('C_EMAIL')->nullable();
        $t->string('C_PHONE')->nullable();
        $t->string('C_FAX')->nullable();
        $t->string('C_CONTACT_NAME')->nullable();
    });
    Schema::create('evenement_facturation', function ($t): void {
        $t->bigInteger('E_ID')->primary();
        foreach (['devis', 'facture'] as $p) {
            foreach (['lieu', 'date_heure', 'numero', 'orga', 'civilite', 'contact', 'adresse', 'cp', 'ville', 'tel1', 'tel2', 'fax', 'email', 'comment'] as $f) {
                $t->string($p.'_'.$f, 500)->nullable();
            }
            $t->date($p.'_date')->nullable();
            $t->float($p.'_montant')->nullable();
            $t->float($p.'_acompte')->nullable();
        }
        $t->string('devis_url')->nullable();
        $t->integer('devis_accepte')->nullable();
        $t->integer('relance_num')->nullable();
        $t->date('relance_date')->nullable();
        $t->string('relance_comment')->nullable();
        $t->date('paiement_date')->nullable();
        $t->string('paiement_comment')->nullable();
    });
    Schema::create('evenement_facturation_detail', function ($t): void {
        $t->integer('e_id');
        $t->string('ef_type');
        $t->integer('ef_lig');
        $t->string('ef_txt');
        $t->integer('ef_qte')->nullable();
        $t->float('ef_pu')->nullable();
        $t->float('ef_rem')->nullable();
        $t->float('ef_tva')->default(0);
        $t->string('ef_comment')->nullable();
        $t->string('ef_frais')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->nullable();
    });
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE')->primary();
        $t->integer('CLIENT')->default(0);
    });
    Schema::create('evenement_chef', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('E_CHEF');
    });
    foreach (['pompier', 'ob_personnel_section', 'ob_user_assignment', 'notification_block'] as $table) {
        Schema::create($table, function ($t) use ($table): void {
            if ($table === 'pompier') {
                $t->integer('P_ID')->primary();
                $t->string('P_NOM');
                $t->string('P_PRENOM');
                $t->string('P_EMAIL')->nullable();
                $t->integer('P_SECTION');
                $t->integer('P_OLD_MEMBER')->default(0);
                $t->string('P_STATUT')->default('BEN');
            } elseif ($table === 'notification_block') {
                $t->integer('P_ID');
                $t->integer('F_ID');
            } else {
                $t->integer('person_id');
                $t->integer('section_id');
            }
        });
    }

    DB::table('section')->insert([['S_ID' => 10, 'S_PARENT' => 0]]);
    DB::table('type_evenement')->insert([['TE_CODE' => 'FOR', 'CLIENT' => 1], ['TE_CODE' => 'REN', 'CLIENT' => 0]]);
    DB::table('company')->insert(['C_ID' => 5, 'C_NAME' => 'Mairie de Valence', 'C_CITY' => 'Valence', 'C_EMAIL' => 'mairie@valence.test', 'C_CONTACT_NAME' => 'M. Durand']);
    DB::table('evenement')->insert([
        ['E_CODE' => 100, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'E_LIBELLE' => 'PSC1 mairie', 'E_LIEU' => 'Valence', 'C_ID' => 5, 'E_CHEF' => 7],
        ['E_CODE' => 101, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'E_LIBELLE' => 'Autre', 'E_LIEU' => '', 'C_ID' => null, 'E_CHEF' => null],
    ]);
    DB::table('evenement_horaire')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-14', 'EH_DEBUT' => '09:00', 'EH_FIN' => '17:00']);
    DB::table('pompier')->insert(['P_ID' => 3, 'P_NOM' => 'Compta', 'P_PRENOM' => 'Cécile', 'P_EMAIL' => 'compta@brigade.test', 'P_SECTION' => 10]);

    $resolver = Mockery::mock(PermissionResolver::class);
    $resolver->shouldReceive('allows')->andReturnUsing(fn (User $u, int $fid) => $fid === 35 && (int) $u->P_ID === 3);
    app()->instance(PermissionResolver::class, $resolver);
    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true);
    app()->instance(NotificationService::class, $mailer);
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    Bus::fake();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['evenement', 'evenement_horaire', 'company', 'evenement_facturation', 'evenement_facturation_detail', 'section',
        'type_evenement', 'evenement_chef', 'pompier', 'ob_personnel_section', 'ob_user_assignment', 'notification_block'] as $table) {
        Schema::dropIfExists($table);
    }
});

function billingUser(): User
{
    return (new User)->forceFill(['P_ID' => 7, 'P_PRENOM' => 'Julien', 'P_NOM' => 'Roux']);
}

function line(string $txt, int $qte, float $pu, float $rem = 0, float $tva = 0): array
{
    return ['txt' => $txt, 'frais' => 'PREF', 'qte' => $qte, 'pu' => $pu, 'rem' => $rem, 'tva' => $tva, 'comment' => null];
}

test('a new record takes the client company and the activity dates', function () {
    $defaults = app(EventBillingService::class)->defaults(100);

    expect($defaults['devis_orga'])->toBe('Mairie de Valence')
        ->and($defaults['facture_contact'])->toBe('M. Durand')
        ->and($defaults['devis_date_heure'])->toBe('14/11/2026 09:00–17:00');
});

test('lines total with discount and optional VAT, and the amount due includes VAT', function () {
    $billing = app(EventBillingService::class);
    $totals = $billing->saveLines(100, 'devis', [line('Formation PSC1', 10, 60.0, 10), line('Frais km', 120, 0.5, 0, 20)]);

    // 10 × 60 − 10 % = 540 ; 120 × 0,50 = 60 with 20 % VAT = 12.
    expect($totals)->toBe(['ht' => 600.0, 'tva' => 12.0, 'ttc' => 612.0])
        ->and((float) DB::table('evenement_facturation')->value('devis_montant'))->toBe(612.0)
        ->and($billing->stage($billing->record(100)))->toBe('Q');
});

test('copying the quote fills the invoice and dates it; stages follow the dates', function () {
    $billing = app(EventBillingService::class);
    $billing->saveLines(100, 'devis', [line('Formation PSC1', 10, 60.0)]);
    $billing->savePart(100, 'devis', ['devis_acompte' => 100, 'devis_accepte' => 1], billingUser());
    expect($billing->stage($billing->record(100)))->toBe('D');

    $billing->copyQuoteToInvoice(100);
    $record = $billing->record(100);
    expect(count($billing->lines(100, 'facture')))->toBe(1)
        ->and((float) $record->facture_montant)->toBe(600.0)
        ->and((float) $record->facture_acompte)->toBe(100.0)
        ->and($billing->stage($record))->toBe('F');

    $billing->savePart(100, 'paiement', ['paiement_date' => '2026-12-01'], billingUser());
    expect($billing->stage($billing->record(100)))->toBe('P');
});

test('invoice numbers are suggested per section and year, duplicates detected', function () {
    $billing = app(EventBillingService::class);
    $billing->savePart(100, 'facture', ['facture_numero' => '2026-0001', 'facture_date' => '2026-11-20'], billingUser());

    expect($billing->suggestNumber(10, 2026))->toBe('2026-0002')
        ->and($billing->numberTaken(10, '2026-0001', 101))->toBeTrue()
        ->and($billing->numberTaken(10, '2026-0001', 100))->toBeFalse();
});

test('issuing a quote amount notifies the accounting holders once', function () {
    $billing = app(EventBillingService::class);
    $billing->savePart(100, 'devis', ['devis_montant' => 600], billingUser());
    $billing->savePart(100, 'devis', ['devis_montant' => 600], billingUser()); // unchanged: no new mail

    expect(DB::table('ob_mail_queue')->pluck('recipient')->all())->toBe(['compta@brigade.test'])
        ->and(DB::table('ob_mail_queue')->value('subject'))->toBe('Devis émis : PSC1 mairie');
});

test('the billing page needs the client feature, a client type, and a responsable or permission 29', function () {
    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->with('client')->andReturn(true);
    app()->instance(FeatureService::class, $features);

    /** @var User&MockInterface $chief */
    $chief = Mockery::mock(User::class)->makePartial();
    $chief->forceFill(['P_ID' => 7]);
    $chief->shouldReceive('hasPermissionInSection')->andReturn(false);
    /** @var User&MockInterface $other */
    $other = Mockery::mock(User::class)->makePartial();
    $other->forceFill(['P_ID' => 8]);
    $other->shouldReceive('hasPermissionInSection')->andReturn(false);

    $event = DB::table('evenement')->where('E_CODE', 100)->first();
    expect(EventBillingController::allowed($chief, $event))->toBeTrue()
        ->and(EventBillingController::allowed($other, $event))->toBeFalse();

    $event->TE_CODE = 'REN';
    expect(EventBillingController::allowed($chief, $event))->toBeFalse();
});

test('the PDF data carries the client, lines, totals with deposit and the paid date', function () {
    $features = Mockery::mock(FeatureService::class)->makePartial();
    $features->shouldReceive('isEnabled')->andReturn(true);
    app()->instance(FeatureService::class, $features);
    $billing = app(EventBillingService::class);
    $billing->saveLines(100, 'facture', [line('Formation PSC1', 10, 60.0)]);
    $billing->savePart(100, 'facture', ['facture_numero' => '2026-0001', 'facture_date' => '2026-11-20', 'facture_acompte' => 100,
        'facture_orga' => 'Mairie de Valence'], billingUser());
    $billing->savePart(100, 'paiement', ['paiement_date' => '2026-12-01'], billingUser());

    /** @var User&MockInterface $chief */
    $chief = Mockery::mock(User::class)->makePartial();
    $chief->forceFill(['P_ID' => 7]);
    $chief->shouldReceive('hasPermissionInSection')->andReturn(false);
    $request = Request::create('/operations/events/100/billing/pdf-data', 'GET', ['doc' => 'acquittee']);
    $request->setUserResolver(fn () => $chief);

    $data = app(EventBillingController::class)->pdfData($request, '100', app(PersonnelExportService::class))->getData(true);

    expect($data['title'])->toBe('FACTURE ACQUITTÉE')
        ->and($data['number'])->toBe('2026-0001')
        ->and($data['client'][0])->toBe('Mairie de Valence')
        ->and($data['lines'][0]['total'])->toEqual(600)
        ->and($data['totals']['due'])->toEqual(500)
        ->and($data['paid'])->toBe('01/12/2026')
        ->and($data['vatMention'])->toContain('293 B');
});
