<?php

// Attestations (#32, legacy pdf_attestation_formation.php / pdf_attestation_fiscale.php).

return [
    'button_event' => 'Attestations (PDF)',
    'button_event_hint' => 'Une page par participant présent (hors formateurs).',
    'button_one' => 'Attestation (PDF)',
    'button_fiscal' => 'Attestation fiscale :year',
    'button_fiscal_hint' => 'Attestation des cotisations payées en :year, pour la réduction d\'impôt.',
    'generating' => 'Génération…',
    'error' => 'Erreur lors de la génération de l\'attestation.',

    'undersigned' => 'Je soussigné(e), :signatory, atteste que :',
    'born' => 'né(e) le :date:place',
    'born_place' => ' à :place',
    'on' => 'le :date',
    'from_to' => 'du :from au :to',
    'done_at' => 'Fait à :city, le :date',

    'title_training' => 'ATTESTATION DE FORMATION',
    'title_initiation' => 'ATTESTATION DE PARTICIPATION',
    'title_continuing' => 'ATTESTATION DE FORMATION CONTINUE :year',
    'training_passed' => 'a suivi avec succès la formation « :training » :period à :place',
    'training_followed' => 'a suivi la formation « :training » :period à :place',
    'diploma' => 'et a obtenu le diplôme n° :number',
    'initiation' => 'a participé à la séance d\'initiation « :training » :period à :place.',
    'continuing' => 'a participé à la formation continue « :training » :period à :place, et satisfait ainsi à son obligation de maintien des compétences.',

    'title_fiscal' => 'ATTESTATION',
    'fiscal_subtitle' => 'pour la réduction d\'impôt sur le revenu :year (article 8 de la loi n° 88-1149 du 23 décembre 1988)',
    'fiscal_intro' => ':organisation atteste que :',
    'fiscal_amount' => 'a acquitté sa cotisation pour l\'année :year, d\'un montant de :amount €.',
    'fiscal_blocked' => 'L\'attestation :year n\'est pas disponible : des cotisations restent à régulariser. Merci de contacter la trésorerie.',

    'reference' => 'Réf. :year / :code - :n',
    'reference_record' => 'Réf. formation :id',
    'reference_fiscal' => 'Réf. fiscale :year / :id',
];
