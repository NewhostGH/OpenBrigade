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
    | Chaînes d'interface partagées
    |--------------------------------------------------------------------------
    |
    | Libellés génériques réutilisés dans toute l'application (boutons d'action,
    | états, confirmations). Les chaînes propres à un domaine métier vont dans
    | leur propre fichier (nav.php, etc.).
    |
    */

    // Actions
    'save' => 'Enregistrer',
    'cancel' => 'Annuler',
    'edit' => 'Modifier',
    'delete' => 'Supprimer',
    'add' => 'Ajouter',
    'create' => 'Créer',
    'update' => 'Mettre à jour',
    'confirm' => 'Confirmer',
    'close' => 'Fermer',
    'form' => 'Formulaire',
    'back' => 'Retour',
    'search' => 'Rechercher',
    'search_placeholder' => 'Rechercher…',
    'reset' => 'Réinitialiser',
    'export' => 'Exporter',
    'import' => 'Importer',
    'download' => 'Télécharger',
    'view' => 'Voir',
    'year' => 'Année',
    'type' => 'Type',
    'status' => 'Statut',
    'previous' => 'Précédent',
    'next' => 'Suivant',
    'upload' => 'Envoyer un fichier',
    'unlink' => 'Détacher',
    'open' => 'Ouvrir',
    'refresh' => 'Actualiser',
    'remove' => 'Retirer',
    'test_connection' => 'Tester',
    'change_image' => 'Changer l\'image',
    'details' => 'Détails',
    'actions' => 'Actions',

    // États / réponses
    'yes' => 'Oui',
    'no' => 'Non',
    'all' => 'Tous',
    'none' => 'Aucun',
    'empty_value' => '-', // placeholder for an empty cell / field value
    // Typography of joined values (App\Support\Typography): each UI language sets its own.
    'typography' => [
        'dash' => ' – ',   // between two labels: « D26 – Drôme »
        'range' => '–',    // between the ends of a range: « 08:00–12:00 »
        'range_spaced' => ' – ', // when an end holds a space: « 3 nov. – 9 nov. 2026 »
    ],
    'loading' => 'Chargement…',
    'no_results' => 'Aucun résultat.',

    // Messages
    'are_you_sure' => 'Êtes-vous sûr ?',
    'saved' => 'Enregistré.',
    'deleted' => 'Supprimé.',
    'updated' => 'Mis à jour.',

    // Desk documents (x-ob-desk)
    'desk_fold' => 'Replier',
    'desk_unfold' => 'Déplier',
    'desk_back' => 'Remettre sur le bureau',
    'desk_fullscreen' => 'Plein écran',
    'desk_fullscreen_exit' => 'Quitter le plein écran',

    // Messages des scripts intégrés aux pages
    'network_error' => 'Erreur réseau.',
    'save_error' => 'Erreur lors de l’enregistrement.',
    'load_error' => 'Erreur lors du chargement.',
    'cleared' => 'Effacé.',
    'select' => 'Sélectionner',
    'datetime_at' => 'd/m/Y à H:i',

];
