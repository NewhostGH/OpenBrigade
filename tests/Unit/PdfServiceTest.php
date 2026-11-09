<?php

use App\Services\PdfService;

it('renders a titled table to a multi-page PDF', function () {
    $rows = array_map(fn ($i) => ["Membre $i", 'Été', number_format($i * 12.5, 2, ',', ' ').' €'], range(1, 120));

    $pdf = app(PdfService::class)->table('Bilan €', ['Nom', 'Saison', 'Montant'], $rows, ['Total', '', '9 999,00 €'], ['align' => ['l', 'l', 'r']]);

    expect($pdf)->toStartWith('%PDF-')
        ->and(preg_match_all('#/Type\s*/Page\b#', $pdf))->toBeGreaterThan(1);
});

it('answers a PDF download', function () {
    $response = app(PdfService::class)->download('%PDF-x', 'liste');

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('liste.pdf');
});
