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

return [

    /*
    |--------------------------------------------------------------------------
    | Cotisations
    |--------------------------------------------------------------------------
    */

    // Onglets
    'tab_dues' => 'Cotisations',

    // Titres / breadcrumb
    'title_dues' => 'Cotisations',

    // Filtres
    'all_modes' => 'Tous modes',
    'show_all' => 'Tout afficher',
    'not_paid' => 'Pas encore payé',
    'paid_recorded' => 'Paiement enregistré',
    'all_sections' => 'Toutes sections',
    'filter' => 'Filtrer',
    'period_label' => 'Période',
    'year_label' => 'Année',
    'mode_label' => 'Mode de paiement',
    'active_only' => 'Membres actifs',
    'with_archived' => 'Avec les archivés',

    // Toggles
    'archived' => 'Archivés',
    'subsections' => 'Sous-sections',

    // Stats / badges
    'paid_count' => ':count payé(s)',
    'pending_count' => ':count en attente',
    'total_collected' => 'Total encaissé :',

    // Table headers: dues index
    'col_name' => 'Nom Prénom',
    'col_status' => 'Statut',
    'col_section' => 'Section',
    'col_entry' => 'Entrée',
    'col_exit' => 'Sortie',
    'col_paid' => 'Payé',
    'col_amount' => 'Montant',
    'col_date_paid' => 'Date payé',
    'col_comment' => 'Commentaire',
    'comment_placeholder' => 'Commentaire…',

    // Footer actions
    'mark_paid' => 'Marquer comme payé',
    'debit_record' => 'Enregistrer les prélèvements',
    'debit_save' => 'Enregistrer',
    'debit_date' => 'Date du prélèvement',
    'debit_none' => 'Aucune cotisation par prélèvement à enregistrer sur cette période.',
    'debit_done' => '{1} 1 prélèvement enregistré (:total, dont :regul de régularisation).|[2,*] :count prélèvements enregistrés (:total, dont :regul de régularisation).',
    'debit_comment' => ':months mois :amount €',
    'debit_comment_regul' => ' et régularisation de :amount €',
    'saving' => 'Enregistrement…',
    'saved' => 'Enregistré',
    'save_failed' => 'Échec de l’enregistrement',
    'bulk_clear' => 'Effacer le paiement de la période',
    'bulk_clear_confirm' => 'Effacer le paiement de cette période pour les membres cochés ?',
    'bulk_clear_done' => '{0} Aucun paiement effacé.|{1} 1 paiement effacé.|[2,*] :count paiements effacés.',

    // Empty state
    'empty_dues' => 'Aucun membre trouvé pour ces critères.',

    // Total labels
    'total_label_member' => 'membre',

    // Export
    'export_excel' => 'Exporter Excel',

    // Fichier SEPA (prélèvements et virements)
    'sepa_button' => 'Fichier SEPA',
    'sepa_title' => 'Fichiers bancaires SEPA',
    'sepa_intro' => 'Générez le fichier à déposer sur l\'espace de votre banque : prélèvements des cotisations enregistrées avec le mode « prélèvement », et virements des remboursements enregistrés avec le mode « virement », pour la période choisie.',
    'sepa_period' => 'Période',
    'sepa_year' => 'Année',
    'sepa_debit_title' => 'Prélèvements (SEPA pain.008)',
    'sepa_transfer_title' => 'Remboursements par virement (SEPA pain.001)',
    'sepa_debit_help' => 'Cotisations de la période dont le mode de paiement est « prélèvement ». Le compte de chaque membre est celui de sa fiche, carte « Coordonnées bancaires ».',
    'sepa_transfer_help' => 'Remboursements de la période dont le mode de paiement est « virement ».',
    'sepa_count' => ':count opération(s)',
    'sepa_excluded' => ':count opération(s) non incluse(s) :',
    'sepa_reason_no_iban' => 'aucun IBAN sur la fiche',
    'sepa_reason_invalid_iban' => 'IBAN invalide',
    'sepa_reason_no_amount' => 'montant nul',
    'sepa_empty' => 'Aucune opération pour cette période.',
    'sepa_col_iban' => 'IBAN',
    'sepa_col_amount' => 'Montant',
    'sepa_account_credit' => 'Compte à créditer',
    'sepa_account_debit' => 'Compte à débiter',
    'sepa_date_debit' => 'Date de prélèvement',
    'sepa_date_transfer' => 'Date d\'exécution',
    'sepa_download' => 'Télécharger',
    'sepa_missing_settings' => 'Renseignez le nom du créancier et l\'identifiant créancier SEPA (ICS) dans les paramètres, onglet Organisation.',
    'sepa_open_settings' => 'Ouvrir les paramètres',
    'sepa_bank_feature_off' => 'La fonctionnalité « Compte bancaire » est désactivée : les IBAN des membres ne peuvent pas être saisis sur leur fiche.',
    'sepa_no_account' => 'Aucune section n\'a de compte bancaire. Saisissez l\'IBAN de la section dans Organisation, fiche de la section, onglet Cotisation.',
    'sepa_not_ready' => 'Le fichier ne peut pas être généré : paramètres SEPA ou compte bancaire manquants.',
    'sepa_nothing' => 'Aucune opération à inclure pour cette période.',
    'sepa_refund_label' => 'Remboursement cotisation',
];
