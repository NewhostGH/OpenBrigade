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

// Diplomas (#8, legacy diplome_edit.php and pdf_diplome.php).

return [
    'title' => 'Diplômes',
    'competence' => 'Compétence',
    'level' => 'Niveau',
    'national' => 'National',
    'none' => 'Aucune compétence n\'a de diplôme : cochez « Diplôme » dans Paramétrage ▸ Compétences.',
    'no_level' => 'Vous n\'avez la permission de mettre en page les diplômes à aucun niveau.',
    'help' => 'Le diplôme est imprimé sur une feuille A4 paysage (297 × 210 mm). Glissez les champs sur l\'aperçu ou saisissez leur position en millimètres depuis le coin haut gauche ; y est la ligne de base du texte.',
    'own_layout' => 'Cette section a sa propre mise en page.',
    'follows_national' => 'Cette section suit la mise en page nationale : enregistrer crée sa propre mise en page.',
    'reset' => 'Revenir à la mise en page nationale',
    'reset_confirm' => 'Supprimer la mise en page de cette section ?',
    'reset_done' => 'La section suit à nouveau la mise en page nationale.',
    'saved' => 'Mise en page enregistrée.',
    'preview' => 'Aperçu',
    'fields' => 'Champs',
    'col_field' => 'N°',
    'col_active' => 'Actif',
    'col_content' => 'Contenu',
    'col_text' => 'Texte personnalisé',
    'col_font' => 'Police',
    'col_size' => 'Taille',
    'col_style' => 'Style',
    'styles' => ['Normal', 'Gras', 'Italique', 'Gras italique'],
    'fonts' => ['Courier', 'Arial', 'Times'],
    'flags' => 'Impression',
    'flag_printable' => 'Diplôme imprimable',
    'flag_numbered' => 'Diplômes numérotés (n° saisi dans les résultats)',
    'flag_image' => 'Imprimer l\'image de fond (papier blanc seulement)',
    'flag_image_hint' => 'Sinon, le diplôme est imprimé sur du papier pré-imprimé, ou en aperçu avec l\'image.',
    'background' => 'Image de fond',
    'background_hint' => 'Image A4 paysage, JPG ou PNG, 5 Mo au maximum. Commune à toutes les sections.',
    'background_none' => 'Pas d\'image : l\'aperçu est blanc.',
    'background_upload' => 'Choisir une image',
    'background_delete' => 'Retirer l\'image',
    'background_delete_confirm' => 'Retirer l\'image de fond de ce diplôme ?',
    'background_saved' => 'Image de fond enregistrée.',
    'background_deleted' => 'Image de fond retirée.',
    'content' => [
        0 => 'Prénom NOM', 1 => 'PRÉNOM NOM', 2 => 'Prénom Nom', 15 => 'Civilité Prénom NOM', 6 => 'Date de naissance',
        5 => 'Lieu de naissance', 3 => 'Date du diplôme', 7 => 'N° de diplôme', 17 => 'Année et n° de diplôme',
        13 => 'Date de début des cours', 8 => 'Date de fin des cours', 4 => 'Période de formation', 16 => 'Lieu de la formation',
        14 => 'Noms des formateurs', 10 => 'Organisateur', 11 => 'Ville de l\'organisateur', 18 => 'Numéro de l\'activité',
        19 => 'Nom du président national', 12 => 'Signature du président national', 9 => 'Texte personnalisé',
    ],
    'sample' => [
        0 => 'Camille DURAND', 1 => 'CAMILLE DURAND', 2 => 'Camille Durand', 15 => 'Madame Camille DURAND', 6 => '14-03-1998',
        5 => 'Valence (26)', 3 => '12-11-2026', 7 => 'PSC1-2026-0042', 17 => '2026 PSC1-2026-0042', 13 => '10-11-2026',
        8 => '12-11-2026', 4 => 'du 10-11-2026 au 12-11-2026', 16 => 'Salle des fêtes', 14 => 'Paul MARTIN, Léa ROUX',
        10 => 'OpenBrigade (Antenne de Valence)', 11 => 'Valence', 18 => '1234', 19 => 'Hélène GARNIER', 12 => '[signature]',
    ],

    // Printing
    'print' => 'Diplômes',
    'mode' => [
        'numbered' => 'Sur papier pré-imprimé numéroté',
        'preprinted' => 'Sur papier pré-imprimé',
        'full' => 'Sur papier blanc, avec l\'image',
        'preview' => 'Aperçu sur papier blanc (duplicata)',
    ],
    'mode_hint' => [
        'numbered' => 'Feuilles pré-imprimées portant chacune leur numéro : introduisez-les dans l\'ordre des stagiaires.',
        'preprinted' => 'Feuilles pré-imprimées sans numéro : les numéros saisis sont imprimés.',
        'full' => 'L\'image du diplôme est imprimée avec les informations du stagiaire.',
        'preview' => 'Aperçu du diplôme officiel, marqué « DUPLICATA ».',
    ],
    'duplicata' => 'DUPLICATA',
    'duplicata_button' => 'Duplicata du diplôme',
    'empty' => 'Aucun diplôme à imprimer : aucun stagiaire admis, ou numéros de diplôme non saisis.',
    'generating' => 'Génération…',
    'error' => 'Le PDF n\'a pas pu être généré.',
];
