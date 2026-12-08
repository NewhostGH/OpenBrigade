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
    | Remplacements de garde
    |--------------------------------------------------------------------------
    */

    'title' => 'Remplacements de garde',
    'title_singular' => 'remplacement',
    'breadcrumb' => 'Remplacements de garde',

    // Onglets
    'tab_mine' => 'Mes remplacements',
    'tab_section' => 'Ma section',
    'field_concerns' => 'Concerne',
    'field_decision' => 'Décision',

    // Actions
    'request' => 'Demander un remplacement',

    // Request, follow, decide (#120)
    'new' => 'Demander un remplacement',
    'detail' => 'Demande de remplacement',
    'col_status' => 'Statut',
    'col_activity' => 'Activité',
    'col_date' => 'Date',
    'col_replaced' => 'Remplacé',
    'col_substitute' => 'Remplaçant',
    'col_requested' => 'Demandé le',
    'item_label' => 'remplacement',
    'status_approved' => 'Validé',
    'status_rejected' => 'Refusé',
    'status_accepted' => 'Accepté',
    'status_pending' => 'En attente',
    'button' => 'Remplacement',
    'activity' => 'Activité',
    'choose_activity' => 'Choisissez l\'activité',
    'choose_activity_hint' => 'Vos activités à venir, et celles que vous gérez.',
    'no_activity' => 'Aucune activité à venir.',
    'replaced' => 'Personne à remplacer',
    'substitute' => 'Remplaçant proposé',
    'substitute_none' => 'Pas encore de remplaçant',
    'substitute_hint' => 'Membres de la section organisatrice qui ne participent pas déjà à cette période.',
    'period' => 'Période',
    'period_whole' => 'Toute l\'activité',
    'approve_now' => 'Approuver tout de suite (vous gérez cette activité)',
    'submit' => 'Envoyer la demande',
    'slip_kicker' => 'Formulaire de remplacement',
    'slip_date' => 'Date',
    'no_candidate' => 'Personne de disponible pour l\'instant : envoyez la demande sans remplaçant.',
    'requested_ok' => 'Demande de remplacement envoyée.',
    'approved_ok' => 'Remplacement approuvé : le remplaçant est inscrit à la place.',
    'deleted' => 'Demande de remplacement supprimée.',
    'not_participant' => 'Cette personne ne participe pas à l\'activité.',
    'substitute_required' => 'Choisissez un remplaçant pour approuver.',
    'requested_by' => 'Demandée le :date par :name',
    'accepted_by' => 'Acceptée le :date par :name',
    'approved_by' => 'Approuvée le :date par :name',
    'rejected_by' => 'Refusée le :date par :name',
    'comment_replaced' => 'Remplacé par :name',
    'comment_substitute' => 'Remplace :name',
    'status' => [
        'requested' => 'demandé',
        'pending' => 'En attente',
        'accepted' => 'Accepté par le remplaçant',
        'refused' => 'refusé par le remplaçant',
        'approved' => 'Approuvé',
        'rejected' => 'Refusé',
    ],
    'action' => [
        'update' => 'Enregistrer',
        'accept' => 'J\'accepte de remplacer',
        'refuse' => 'Je ne peux pas',
        'approve' => 'Approuver',
        'reject' => 'Refuser la demande',
        'delete' => 'Supprimer',
    ],
    'confirm' => [
        'approve' => 'Approuver ce remplacement ? Le remplaçant est inscrit à la place de la personne remplacée.',
        'reject' => 'Refuser cette demande de remplacement ?',
        'refuse' => 'Refuser de faire ce remplacement ?',
        'delete' => 'Supprimer cette demande ?',
    ],
    'done' => [
        'update' => 'Demande mise à jour.',
        'accept' => 'Vous avez accepté ce remplacement.',
        'refuse' => 'Vous avez décliné ce remplacement.',
        'approve' => 'Remplacement approuvé : le remplaçant est inscrit à la place.',
        'reject' => 'Demande refusée.',
    ],
];
