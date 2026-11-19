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

// Full field names shown in « Critères de recherche » and « Colonnes » (UI plan D2.6):
// list key => field key => name. The table headers keep their short labels; a field
// missing here falls back to its header label.
return [
    'vehicle' => [
        'type' => 'Type de véhicule',
        'indicatif' => 'Indicatif',
        'immat' => 'Immatriculation',
        'section' => 'Section',
        'modele' => 'Marque et modèle',
        'annee' => 'Année de mise en service',
        'statut' => 'Statut opérationnel',
        'assurance' => "Échéance de l'assurance",
        'ct' => 'Échéance du contrôle technique',
        'revision' => 'Prochaine révision',
        'titre' => "Échéance du titre d'accès",
        'neige' => 'Équipement neige',
        'clim' => 'Climatisation',
        'pa' => 'Sonorisation (PA)',
        'att' => 'Attelage',
    ],
    'equipment' => [
        'type' => 'Type de matériel',
        'modele' => 'Marque et modèle',
        'section' => 'Section',
        'serie' => 'Numéro de série',
        'inventaire' => "Numéro d'inventaire",
        'lieu' => 'Lieu de stockage',
        'statut' => 'Position',
        'annee' => 'Année',
        'revision' => 'Prochaine révision ou péremption',
        'qte' => 'Quantité',
    ],
    'consumable' => [
        'type' => 'Type de consommable',
        'description' => 'Description',
        'section' => 'Section',
        'qte_min' => 'Quantité en stock',
        'minimum' => 'Stock minimum',
        'lieu' => 'Lieu de stockage',
        'peremption' => 'Date de péremption',
        'statut' => 'État du stock',
        'alerte' => 'En alerte (péremption sous 90 jours ou stock bas)',
    ],
    'personnel' => [
        'photo' => 'Photo',
        'grade' => 'Grade',
        'name' => 'Nom',
        'prenom' => 'Prénom',
        'birthdate' => 'Date de naissance',
        'phone' => 'Téléphone principal',
        'code' => 'Matricule',
        'section' => 'Section principale',
        'entree' => "Date d'entrée",
        'statut' => 'Statut',
        'etat' => 'Position',
        'email' => 'Adresse e-mail',
        'phone2' => 'Téléphone secondaire',
        'city' => 'Ville',
        'zip' => 'Code postal',
        'profession' => 'Profession',
        'sexe' => 'Sexe',
        'fin' => 'Date de fin',
        'licence' => 'Permis de conduire',
        'licenceExpiry' => 'Expiration du permis',
    ],
    'qualification' => [
        'personnel' => 'Nom du membre',
        'type' => 'Compétence',
        'valeur' => 'Niveau',
        'expiration' => "Date d'expiration",
        'statut' => 'Validité',
    ],
    'event' => [
        'icon' => 'Pictogramme du type',
        'activite' => "Intitulé de l'activité",
        'type' => "Type d'activité",
        'lieu' => 'Lieu',
        'date' => 'Date',
        'section' => 'Section organisatrice',
        'statut' => 'État',
        'code' => "Numéro de l'activité",
        'periode' => 'Période',
    ],
    'replacement' => [
        'activite' => 'Activité',
        'date' => "Date de l'activité",
        'remplace' => 'Nom de la personne remplacée',
        'remplacant' => 'Nom du remplaçant',
        'demande' => 'Date de la demande',
        'statut' => 'État de la demande',
        'concerne' => 'Concerne',
        'decision' => 'Décision',
    ],
    'unavailability' => [
        'personnel' => 'Nom du membre',
        'type' => "Type d'absence",
        'debut' => 'Date de début',
        'fin' => 'Date de fin',
        'statut' => 'État',
        'commentaire' => 'Commentaire',
        'concerne' => 'Concerne',
        'decision' => 'Décision',
    ],
    'company' => [
        'nom' => 'Nom du client',
        'type' => 'Type de client',
        'contact' => 'Nom du contact',
        'ville' => 'Ville',
        'cp' => 'Code postal',
        'telephone' => 'Téléphone',
        'email' => 'Adresse e-mail',
    ],
    'document' => [
        'name' => 'Nom du fichier',
        'type' => 'Type de document',
        'created_by' => "Nom de l'auteur de l'ajout",
        'date' => "Date d'ajout",
    ],
    'document_type' => [
        'code' => 'Code',
        'libelle' => 'Libellé',
        'security' => 'Visible par',
        'syndicate' => 'Réservé au syndicat',
    ],
    'dues' => [
        'name' => 'Nom',
        'statut' => 'Statut',
        'section' => 'Section',
        'entree' => "Date d'entrée",
        'fin' => 'Date de sortie',
        'mode' => 'Mode de paiement',
        'paye' => 'Cotisation payée',
        'archive' => 'Membre archivé ou suspendu',
    ],
    'on_call' => [
        'debut' => "Début de l'astreinte",
        'fin' => "Fin de l'astreinte",
        'personnel' => 'Nom du membre',
        'role' => 'Rôle',
    ],
    'sms_history' => [
        'name' => 'Nom du destinataire',
        'section' => 'Section du destinataire',
        'date' => "Date d'envoi",
        'nb' => 'Nombre de SMS',
        'account' => 'Compte SMS (section)',
        'text' => 'Texte du message',
    ],
    'monitoring_log' => [
        'date' => 'Date',
        'canal' => 'Canal',
        'level' => 'Niveau',
        'message' => 'Message',
        'url' => 'Adresse (URL)',
        'user' => 'Utilisateur',
        'details' => 'Contexte',
    ],
];
