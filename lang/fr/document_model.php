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

// Unified document editor (#118): Administration ▸ Modèles de documents.
return [
    'type_letterhead' => 'Papier à en-tête',
    'type_diploma' => 'Diplôme :name',
    'type_badge' => 'Carte de membre',
    'diploma_print' => 'Impression du diplôme',
    'diploma_printable' => 'Diplôme imprimable depuis l’activité',
    'diploma_numbered' => 'Papier pré-imprimé numéroté (n° de diplôme obligatoire)',
    'diploma_print_image' => 'Imprimer l’image de fond sur papier blanc',
    'intro' => 'Un modèle par document. Une section sans modèle propre utilise celui de sa section mère, et ainsi de suite jusqu’à la section racine, puis le modèle fourni. Les documents sont imprimés en PDF.',
    'section' => 'Section',
    'col_source' => 'Modèle utilisé',
    'source_own' => 'Propre à cette section',
    'source_inherited' => 'Hérité de :from',
    'source_default' => 'Modèle fourni',
    'preview' => 'Aperçu PDF',
    'editing_own' => 'Vous modifiez le modèle propre à cette section.',
    'editing_inherited' => 'Ce modèle est hérité : l’enregistrer crée un modèle propre à cette section.',
    'format' => 'Format',
    'format_card' => 'Carte (85,6 × 54 mm)',
    'orientation' => 'Orientation',
    'portrait' => 'Portrait',
    'landscape' => 'Paysage',
    'on_letterhead' => 'Sur le papier à en-tête',
    'margins' => 'Marges (mm)',
    'margin_top' => 'Haut',
    'margin_right' => 'Droite',
    'margin_bottom' => 'Bas',
    'margin_left' => 'Gauche',
    'margins_letterhead' => 'Sur le papier à en-tête, ce sont les marges du papier à en-tête qui s’appliquent.',
    'header' => 'En-tête (chaque page)',
    'body' => 'Texte',
    'footer' => 'Pied de page (chaque page)',
    'items' => 'Éléments placés',
    'items_help' => 'Éléments placés à un endroit précis de la première page : texte (numéro, nom sur un diplôme…), ou sur la carte de membre la photo et le QR code. Faites-les glisser sur la page ou saisissez leur position.',
    'items_page' => 'Aperçu de la page et des éléments placés',
    'item_add' => 'Ajouter un élément',
    'item_width' => 'L (mm)',
    'item_height' => 'H (mm)',
    'item_kind' => 'Élément',
    'item_kind_text' => 'Texte',
    'item_kind_photo' => 'Photo du membre',
    'item_kind_qr' => 'QR code (fiche du membre)',
    'item_text' => 'Texte (balises ##…## acceptées)',
    'item_remove' => 'Retirer l’élément',
    'background' => 'Image de fond',
    'background_help' => 'Image PNG ou JPEG, ou première page d’un PDF, étirée sur toute la page (5 Mo au plus).',
    'background_remove' => 'Retirer l’image actuelle (:file)',
    'saved' => 'Modèle enregistré.',
    'reset' => 'Revenir au modèle hérité',
    'reset_confirm' => 'Supprimer le modèle propre à cette section et revenir au modèle hérité ?',
    'reset_done' => 'Le modèle hérité s’applique de nouveau.',
];
