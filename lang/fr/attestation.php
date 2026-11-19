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

    'button_membership' => 'Reçu d\'adhésion',
    'button_membership_hint' => 'Reçu attestant de l\'adhésion, sur le papier à en-tête de la section.',
    'button_invoice' => 'Facture de cotisation (PDF)',
    'title_membership' => 'REÇU D\'ADHÉSION',
    'membership_since' => 'est membre de notre association depuis le :date.',
    'membership_current' => 'est membre de notre association.',
    'membership_former' => 'a été membre de notre association du :from au :to.',
    'membership_former_undated' => 'a été membre de notre association.',
    'title_invoice' => 'FACTURE DE COTISATION',
    'invoice_intro' => ':section, facture de cotisation établie pour :',
    'invoice_line' => 'Cotisation :period :year',
    'invoice_words' => 'Arrêtée à la somme de :words.',
    'invoice_payment' => 'Mode de paiement : :payment',
    'words_euros' => ':n euro|:n euros',
    'words_cents' => 'et :n centime|et :n centimes',

    'reference' => 'Réf. :year / :code – :n',
    'reference_record' => 'Réf. formation :id',
    'reference_fiscal' => 'Réf. fiscale :year / :id',
    'reference_membership' => 'Réf. adhésion :id',
    'reference_invoice' => 'Facture de cotisation :year / :id',
];
