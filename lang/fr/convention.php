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

// Conventions and document templates (#14, legacy pdf_document.php modes 6 and 26).

return [
    'title' => 'Convention',
    'button' => 'Convention',
    'intro' => 'Le texte est rempli à partir du modèle « :template » et des informations de l\'activité. Vous pouvez l\'adapter avant de l\'imprimer : vos modifications sont gardées pour cette activité.',
    'from_template' => 'Texte tiré du modèle : il suit les modifications de l\'activité tant que vous ne l\'enregistrez pas.',
    'saved_copy' => 'Texte adapté pour cette activité le :date. Les modifications de l\'activité n\'y sont plus reportées.',
    'save' => 'Enregistrer le texte',
    'saved' => 'Texte de la convention enregistré.',
    'reset' => 'Revenir au modèle',
    'reset_confirm' => 'Remplacer le texte par celui du modèle, rempli avec les informations actuelles de l\'activité ?',
    'reset_done' => 'Le texte suit à nouveau le modèle.',
    'pdf' => 'PDF',
    'pdf_signed' => 'PDF signé',
    'pdf_signed_hint' => 'Avec l\'image de signature de la section.',
    'generating' => 'Génération…',
    'error' => 'Le PDF n\'a pas pu être généré.',
    'page_break_hint' => 'Une ligne horizontale commence une nouvelle page. ##signature## marque l\'emplacement de la signature de la section dans le PDF signé.',
    'client_fallback' => 'l\'organisateur',
    'edit_activity' => 'Modifier l\'activité',
    'missing_client' => 'Aucun client n\'est choisi pour cette activité : renseignez-le dans « Modifier l\'activité ».',

    // Administration ▸ Modèles de documents
    'templates' => [
        'title' => 'Modèles de documents',
        'tab_lists' => 'Listes',
        'tab_conventions' => 'Modèles de documents',
        'intro' => 'Textes des documents imprimés depuis les activités et les fiches des membres. Les balises ##…## sont remplacées par les informations de l\'activité ou du membre.',
        'col_name' => 'Modèle',
        'col_updated' => 'Modifié le',
        'edit' => 'Modifier',
        'name' => 'Nom',
        'body' => 'Texte',
        'saved' => 'Modèle enregistré.',
        'reset' => 'Rétablir le texte d\'origine',
        'reset_confirm' => 'Remplacer ce modèle par le texte d\'origine d\'OpenBrigade ?',
        'reset_done' => 'Texte d\'origine rétabli.',
        'used_for' => [
            'convention_dps' => 'Activités dont le type imprime une convention, sauf les formations.',
            'convention_formation' => 'Formations dont le type imprime une convention.',
            'courrier_nouvel_adherent' => 'Courrier de bienvenue imprimé depuis la fiche d\'un membre (Cotisations).',
        ],
    ],

    'member_letter' => [
        'title' => 'Courrier au nouvel adhérent',
        'button' => 'Courrier de bienvenue',
        'button_hint' => 'Courrier au nouvel adhérent, d\'après le modèle de l\'administration, sur le papier à en-tête de la section.',
    ],

    'tags_title' => 'Balises',
    'tags_hint' => 'Cliquez sur une balise pour l\'insérer à l\'endroit du curseur.',
    'tags_lists' => 'Listes',
    'tags_condition_hint' => '##IF balise## … ##ELSE balise## … ##ENDIF balise## n\'affiche un texte que si la balise est renseignée.',
    'tag' => [
        'activite.libelle' => 'Activité', 'activite.type' => 'Type d\'activité', 'activite.dates' => 'Dates et horaires',
        'activite.duree' => 'Durée (h)', 'activite.lieu' => 'Lieu', 'activite.adresse' => 'Adresse', 'activite.convention' => 'N° de convention',
        'activite.responsable' => 'Responsable', 'activite.responsable_tel' => 'Tél. du responsable', 'activite.contact' => 'Contact sur place',
        'activite.nb_intervenants' => 'Intervenants', 'activite.nb_vpsp' => 'VPSP', 'activite.nb_autres_vehicules' => 'Autres véhicules',
        'activite.moyens_installation' => 'Moyens d\'installation', 'activite.clauses' => 'Clauses particulières', 'activite.clauses2' => 'Clauses (suite)',
        'activite.repas' => 'Repas fournis', 'activite.transport' => 'Transport assuré', 'activite.tarif' => 'Tarif par personne',
        'client.nom' => 'Client', 'client.adresse' => 'Adresse du client', 'client.code_postal' => 'Code postal du client', 'client.ville' => 'Ville du client',
        'client.telephone' => 'Tél. du client', 'client.email' => 'Courriel du client', 'client.representant' => 'Représentant du client',
        'section.nom' => 'Section', 'section.code' => 'Code de la section', 'section.adresse' => 'Adresse de la section',
        'section.code_postal' => 'Code postal de la section', 'section.ville' => 'Ville de la section', 'section.telephone' => 'Tél. de la section',
        'section.email' => 'Courriel de la section', 'section.responsable' => 'Responsable de la section', 'section.responsable_titre' => 'Fonction du responsable',
        'devis.montant' => 'Montant du devis', 'formation.type' => 'Type de formation', 'formation.nb_stagiaires' => 'Nombre de stagiaires', 'formation.stagiaires' => 'Liste des stagiaires', 'formation.formateurs' => 'Liste des formateurs',
        'formation.total' => 'Total formation', 'date.jour' => 'Date du jour', 'signature' => 'Signature', 'personne.nom' => 'Nom',
        'membre.civilite' => 'Civilité', 'membre.nom' => 'Nom du membre', 'membre.prenom' => 'Prénom du membre', 'membre.adresse' => 'Adresse du membre',
        'membre.code_postal' => 'Code postal du membre', 'membre.ville' => 'Ville du membre', 'membre.identifiant' => 'Identifiant de connexion',
        'membre.date_adhesion' => 'Date d\'adhésion', 'cotisation.montant' => 'Cotisation annuelle', 'cotisation.mensualite' => 'Cotisation mensuelle',
        'cotisation.mode' => 'Mode de paiement', 'cotisation.prelevement' => 'Paie par prélèvement (pour ##IF##)',
        'organisation.nom' => 'Nom de l\'organisation', 'application.url' => 'Adresse de l\'application',
        // Diplomas (#118): the fields of diplome_param as tags.
        'stagiaire.prenom_nom' => 'Prénom NOM', 'stagiaire.prenom_nom_maj' => 'PRÉNOM NOM', 'stagiaire.prenom_nom_min' => 'Prénom Nom',
        'stagiaire.civilite_nom' => 'Civilité Prénom NOM', 'stagiaire.date_naissance' => 'Date de naissance', 'stagiaire.lieu_naissance' => 'Lieu de naissance',
        'diplome.date' => 'Date du diplôme', 'diplome.numero' => 'N° de diplôme', 'diplome.annee_numero' => 'Année et n° de diplôme',
        'formation.debut' => 'Début des cours', 'formation.fin' => 'Fin des cours', 'formation.periode' => 'Période de formation',
        'formation.lieu' => 'Lieu de la formation', 'formation.formateurs' => 'Formateurs', 'organisateur.nom' => 'Organisateur',
        'organisateur.ville' => 'Ville de l\'organisateur', 'activite.numero' => 'Numéro de l\'activité', 'president.nom' => 'Président national',
    ],
    'list' => ['stagiaires' => 'Stagiaires', 'formateurs' => 'Formateurs'],
];
