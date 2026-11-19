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

// Notes de frais (#34, legacy note_frais_edit.php / note_frais_save.php).

return [
    'title' => 'Notes de frais',
    'note' => 'Note de frais',
    'new' => 'Nouvelle note de frais',
    'for' => 'pour :name',
    'item_label' => 'note de frais',
    'empty' => 'Aucune note de frais.',
    'all_statuses' => 'Tous les statuts',
    'col_number' => 'Numéro',
    'col_date' => 'Créée le',
    'col_person' => 'Bénéficiaire',
    'col_section' => 'Section',
    'col_status' => 'Statut',
    'col_amount' => 'Montant',
    'donation' => 'don',

    'status' => [
        'CRE' => 'En cours',
        'ATTV' => 'En attente de validation',
        'VAL' => 'Validée une fois',
        'VAL1' => 'Validée une fois',
        'VAL2' => 'Validée',
        'REMB' => 'Remboursée',
        'REJ' => 'Rejetée',
        'ANN' => 'Annulée',
    ],

    'field_motif' => 'Motif',
    'field_event' => 'Activité concernée',
    'field_event_none' => 'Aucune',
    'field_comment' => 'Commentaire',
    'field_don' => 'Je renonce au remboursement (don à l\'association)',
    'field_don_hint' => 'Les frais abandonnés peuvent ouvrir droit à une réduction d\'impôt ; la note passe directement à « Remboursée » une fois validée.',
    'field_frais_dep' => 'Frais de déplacement',
    'field_justif' => 'Justificatifs reçus',
    'field_verified' => 'Justificatifs vérifiés',

    'lines' => 'Dépenses',
    'col_line_date' => 'Date',
    'col_line_type' => 'Type',
    'col_line_qty' => 'Quantité',
    'col_line_amount' => 'Montant (€)',
    'col_line_place' => 'Lieu',
    'col_line_description' => 'Description',
    'add_line' => 'Ajouter une dépense',
    'remove_line' => 'Retirer la dépense',
    'total' => 'Total',

    'save' => 'Enregistrer',
    'save_submit' => 'Enregistrer et soumettre',
    'saved' => 'Note de frais enregistrée.',
    'deleted' => 'Note de frais supprimée.',
    'delete' => 'Supprimer',
    'delete_confirm' => 'Supprimer cette note de frais et ses justificatifs ?',
    'status_now' => 'La note de frais est maintenant : :status.',

    'action' => [
        'submit' => 'Soumettre pour validation',
        'validate' => 'Valider',
        'validate1' => 'Valider',
        'validate_second' => 'Deuxième validation',
        'reimburse' => 'Marquer remboursée',
        'reject' => 'Rejeter',
        'cancel' => 'Annuler la note',
    ],
    'action_confirm' => [
        'submit' => 'Soumettre cette note de frais ? Elle ne sera plus modifiable.',
        'validate' => 'Valider cette note de frais ?',
        'validate1' => 'Valider cette note de frais ?',
        'validate_second' => 'Donner la deuxième validation à cette note de frais ?',
        'reimburse' => 'Confirmer le remboursement de cette note de frais ?',
        'cancel' => 'Annuler cette note de frais ?',
    ],
    'reject_reason' => 'Motif du rejet',
    'reject_prefix' => 'Rejet : :reason',
    'history' => 'Suivi',
    'history_created' => 'Créée le :date',
    'history_validated' => 'Validée le :date',
    'history_validated2' => 'Deuxième validation le :date',
    'history_reimbursed' => 'Remboursée le :date',

    'receipts' => 'Justificatifs',
    'receipts_empty' => 'Aucun justificatif.',
    'receipt_add' => 'Ajouter un justificatif',
    'receipt_hint' => 'PDF ou photo, 10 Mo au maximum.',
    'receipt_added' => 'Justificatif ajouté.',
    'receipt_deleted' => 'Justificatif supprimé.',
    'receipt_delete_confirm' => 'Supprimer ce justificatif ?',

    // Administration ▸ Paramétrage ▸ Types de frais
    'types' => [
        'title' => 'Types de frais',
        'tile_desc' => 'Repas, péage, indemnités kilométriques…',
        'new_title' => 'Nouveau type de frais',
        'list_title' => 'Types de frais (:count)',
        'hint' => 'Avec un prix unitaire (par exemple 0,32 € par km), le montant d\'une ligne est calculé à partir de la quantité saisie. Sans prix unitaire, le membre saisit le montant.',
        'col_code' => 'Code',
        'col_description' => 'Libellé',
        'col_category' => 'Catégorie',
        'col_price' => 'Prix unitaire (€)',
        'col_unit' => 'Unité',
        'col_usage' => 'Lignes',
        'ph_unit' => 'km',
        'empty' => 'Aucun type de frais.',
        'created' => 'Type de frais créé.',
        'updated' => 'Type de frais mis à jour.',
        'deleted' => 'Type de frais supprimé.',
        'in_use' => 'Ce type est utilisé par :count ligne(s) de notes de frais et ne peut pas être supprimé.',
        'delete_confirm' => 'Supprimer le type de frais « :name » ?',
    ],

    // Reports (legacy 1note_* / 1notN_*) and PDF
    'yes' => 'oui',
    'filter_from' => 'Créées du',
    'filter_to' => 'au',
    'filter_section' => 'Section',
    'filter_all_sections' => 'Toutes les sections',
    'filter_national' => 'Notes nationales uniquement',
    'filter_show' => 'Afficher',
    'reports_link' => 'Rapports',
    'count' => '{0} Aucune note|{1} 1 note|[2,*] :count notes',
    'export' => [
        'number' => 'Numéro',
        'person' => 'Bénéficiaire',
        'section' => 'Section',
        'amount' => 'Montant (€)',
        'status' => 'Statut',
        'created' => 'Créée le',
        'changed' => 'Modifiée le',
        'validated' => 'Validée le',
        'validated2' => 'Deuxième validation le',
        'reimbursed' => 'Remboursée le',
        'by' => 'Par',
        'level' => 'Type de note',
        'national' => 'National',
        'departmental' => 'Départemental',
        'donation' => 'Don',
        'donated' => 'Don à l\'association',
        'frais_dep' => 'Payée par la section',
        'receipts' => 'Justificatifs reçus',
        'motif' => 'Motif',
    ],
    'pdf' => [
        'download' => 'PDF',
        'generating' => 'Génération…',
        'error' => 'Le PDF n\'a pas pu être généré.',
        'event' => 'Activité',
        'beneficiary' => 'Bénéficiaire',
        'paid_by_section' => ':section (frais pour :name)',
        'address' => 'Adresse',
        'phone' => 'Téléphone',
        'comment' => 'Commentaire',
        'created' => 'Création',
        'validated' => 'Validation',
        'validated2' => 'Deuxième validation',
        'validated_treasurer' => 'Validation trésorier',
        'validated_president' => 'Validation président',
        'reimbursed' => 'Remboursement',
        'step_by' => 'Le :date par :name',
        'signature' => 'Signature',
    ],
];
