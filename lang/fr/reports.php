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

// Statistiques ▸ Rapports: report builder (#38, replaces eBrigade's export.php).

return [
    'title' => 'Rapports',
    'intro' => 'Composez votre rapport comme une requête : choisissez la source, les champs à afficher, les filtres, le regroupement et le tri. Le texte de la requête, en bas, vous montre ce qui est exécuté.',
    'subject' => 'Sujet',
    'section' => 'Section',
    'all_sections' => 'Toutes mes sections',
    'sub' => 'Avec les sous-sections',
    'scope' => 'Section de',
    'show' => 'Afficher',
    'print' => 'Imprimer',
    'count' => 'Nombre',
    'total' => 'Total',
    'rows' => '{0} Aucune ligne|{1} 1 ligne|[2,*] :count lignes',
    'truncated' => 'Seules les :max premières lignes sont affichées et exportées : affinez les filtres.',
    'empty' => 'Aucune donnée pour ces critères.',
    'any' => '— Tous —',
    'saved' => 'Rapports enregistrés',
    'saved_empty' => 'Aucun rapport enregistré.',
    'predefined' => 'prêt à l\'emploi',
    'shared_badge' => 'partagé',
    'save' => 'Enregistrer ce rapport',
    'save_as' => 'Enregistrer sous un nouveau nom',
    'name' => 'Nom du rapport',
    'shared' => 'Partager avec les personnes ayant accès aux Rapports',
    'saved_ok' => 'Rapport enregistré.',
    'deleted' => 'Rapport supprimé.',
    'delete_confirm' => 'Supprimer le rapport « :name » ?',
    'open' => 'Ouvrir',

    'count_rows' => 'Nombre de lignes',
    'agg' => [
        'value' => 'Valeur', 'count' => 'Nombre', 'sum' => 'Somme', 'avg' => 'Moyenne', 'min' => 'Minimum', 'max' => 'Maximum', 'distinct' => 'Nombre distinct',
    ],
    'agg_short' => [
        'count' => 'nombre', 'sum' => 'somme', 'avg' => 'moyenne', 'min' => 'minimum', 'max' => 'maximum', 'distinct' => 'distinct',
    ],
    'op' => [
        'is' => 'est', 'not' => 'n\'est pas', 'contains' => 'contient', 'starts' => 'commence par', 'empty' => 'est vide', 'filled' => 'n\'est pas vide',
        'in' => 'est dans la liste', 'eq' => '=', 'ne' => '≠', 'gt' => '>', 'gte' => '≥', 'lt' => '<', 'lte' => '≤', 'between' => 'entre',
        'last_days' => 'les derniers jours', 'this_month' => 'ce mois-ci', 'this_year' => 'cette année', 'yes' => 'est oui', 'no' => 'est non',
    ],
    'by' => ['day' => 'jour', 'month' => 'mois', 'year' => 'année'],
    'builder' => [
        'source' => 'Source', 'period' => 'Période', 'no_period' => 'Toute la période', 'fields' => 'Champs', 'add_field' => 'Ajouter un champ', 'label' => 'Nom affiché',
        'column' => 'Colonne', 'calc' => 'Calcul', 'filters' => 'Filtres', 'add_filter' => 'Ajouter un filtre', 'operator' => 'Opérateur',
        'value' => 'Valeur', 'value_to' => 'et', 'days' => 'jours', 'list_hint' => 'Valeurs séparées par des virgules',
        'or' => 'ou', 'and' => 'et', 'or_hint' => 'Ce filtre est une alternative au filtre précédent',
        'group' => 'Regrouper par', 'add_group' => 'Ajouter un regroupement', 'by' => 'Par', 'by_none' => 'Tel quel',
        'sort' => 'Trier', 'add_sort' => 'Ajouter un tri', 'sort_by' => 'Trier selon', 'asc' => 'Croissant', 'desc' => 'Décroissant',
        'limit' => 'Limite', 'panel' => 'Présentation', 'remove' => 'Retirer', 'up' => 'Monter', 'down' => 'Descendre',
        'query' => 'Requête', 'query_hint' => 'Lecture seule : voici ce qui est exécuté. Modifiez le rapport avec les champs ci-dessus.',
        'copy' => 'Copier', 'copied' => 'Copié', 'chart' => 'Graphique du rapport', 'no_number' => 'Ajoutez un champ numérique (nombre, somme…) pour le dessiner.',
        'panels' => ['table' => 'Tableau', 'bars' => 'Barres', 'line' => 'Courbe', 'pie' => 'Camembert', 'stat' => 'Chiffre'],
    ],

    'drawers' => [
        'personnel' => 'Personnel',
        'activites' => 'Activités',
        'logistique' => 'Logistique',
        'organisation' => 'Organisation',
    ],
    'cabinet' => 'Classeur des rapports',
    'new_report' => 'Nouveau rapport',
    'desk_hint' => 'Ouvrez un tiroir et choisissez un dossier : un rapport prêt à l\'emploi, l\'un des vôtres, ou un nouveau rapport.',
    'export' => 'Exporter le rapport',
    'export_xls' => 'Exporter en XLS (Excel)',
    'export_csv' => 'Exporter en CSV',
    'export_pdf' => 'Exporter en PDF',
    'close_folder' => 'Ranger le dossier',
    'subjects' => [
        'membres' => 'Membres',
        'participations' => 'Participations',
        'activites' => 'Activités',
        'statistiques' => 'Statistiques des activités',
        'consommations' => 'Consommables utilisés',
        'competences' => 'Compétences',
        'formations' => 'Formations suivies',
        'vehicules' => 'Véhicules',
        'materiel' => 'Matériel',
        'clients' => 'Clients',
        'sections' => 'Sections',
    ],
    'scopes' => [
        'personne' => 'la personne', 'activite' => 'l\'activité', 'vehicule' => 'le véhicule', 'materiel' => 'le matériel',
        'client' => 'le client', 'section' => 'la section',
    ],

    'col' => [
        'absent' => 'Absent', 'activity' => 'Activité', 'activity_type' => 'Type d\'activité', 'address' => 'Adresse', 'age' => 'Âge',
        'birthdate' => 'Date de naissance', 'callsign' => 'Indicatif', 'cancelled' => 'Annulée', 'category' => 'Catégorie', 'city' => 'Ville',
        'client' => 'Client', 'client_type' => 'Type de client', 'closed' => 'Clôturée', 'code' => 'Code', 'competence' => 'Compétence',
        'competence_type' => 'Type de compétence', 'consumable' => 'Consommable', 'contact' => 'Contact', 'date' => 'Date', 'description' => 'Description', 'diploma' => 'N° de diplôme',
        'duration' => 'Durée (h)', 'email' => 'Courriel', 'end' => 'Fin', 'equipment_type' => 'Type de matériel', 'expiry' => 'Expiration',
        'expiry_year' => 'Année d\'expiration', 'function' => 'Fonction', 'grade' => 'Grade', 'hours' => 'Heures', 'inspection' => 'Contrôle technique',
        'insurance' => 'Assurance', 'joined' => 'Date d\'entrée', 'joined_year' => 'Année d\'entrée', 'km' => 'Kilomètres', 'last_login' => 'Dernière connexion',
        'login' => 'Identifiant', 'members' => 'Membres actifs', 'model' => 'Modèle', 'month' => 'Mois', 'name' => 'Nom', 'name_section' => 'Nom',
        'number' => 'N°', 'operational' => 'Opérationnel', 'organiser' => 'Organisateur', 'parent' => 'Section parente', 'participants' => 'Participants',
        'passed' => 'Admis', 'person' => 'Personne', 'person_section' => 'Section de la personne', 'phone' => 'Téléphone', 'place' => 'Lieu',
        'position' => 'Position', 'profession' => 'Profession', 'quantity' => 'Quantité', 'registration' => 'Immatriculation', 'required' => 'Personnes requises',
        'responsable' => 'Responsable', 'section' => 'Section', 'serial' => 'N° de série', 'service' => 'Révision', 'sex' => 'Sexe', 'siret' => 'SIRET',
        'start' => 'Début', 'statistic' => 'Statistique', 'status' => 'Statut', 'storage' => 'Lieu de stockage', 'training_type' => 'Type de formation', 'vehicle_type' => 'Type de véhicule',
        'value' => 'Valeur', 'vehicle_year' => 'Année', 'year' => 'Année', 'zip' => 'Code postal',
    ],
    'filter' => [
        'absents' => 'Absents', 'members' => 'Membres', 'reinforcements' => 'Renforts', 'state' => 'État', 'validity' => 'Validité',
    ],
    'value' => [
        'absents_only' => 'Absents seulement', 'active' => 'Actifs', 'all' => 'Tous', 'cancelled' => 'Annulées', 'closed' => 'Clôturées',
        'expired' => 'Expirées', 'expiring' => 'Expirent dans les 90 jours', 'former' => 'Anciens', 'main_only' => 'Activités principales seulement',
        'no' => 'non', 'not_cancelled' => 'Non annulées', 'valid' => 'Valides', 'without_absents' => 'Sans les absents',
        'with_reinforcements' => 'Avec les renforts', 'yes' => 'oui',
    ],
];
