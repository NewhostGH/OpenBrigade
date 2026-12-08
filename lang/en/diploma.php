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
    'title' => 'Diplomas',
    'competence' => 'Skill',
    'level' => 'Level',
    'national' => 'National',
    'none' => 'No skill has a diploma. Check “Diploma” in Settings ▸ Skills.',
    'no_level' => 'You do not have permission to lay out diplomas at any level.',
    'help' => 'The diploma is printed on an A4 landscape sheet (297 × 210 mm). Drag the fields onto the preview or enter their position in millimeters from the top left corner. y is the text baseline.',
    'own_layout' => 'This section has its own layout.',
    'follows_national' => 'This section follows the national layout. Saving creates its own layout.',
    'reset' => 'Revert to the national layout',
    'reset_confirm' => 'Delete this section’s layout?',
    'reset_done' => 'The section follows the national layout again.',
    'saved' => 'Layout saved.',
    'preview' => 'Preview',
    'fields' => 'Fields',
    'col_field' => 'No.',
    'col_active' => 'Active',
    'col_content' => 'Content',
    'col_text' => 'Custom text',
    'col_font' => 'Font',
    'col_size' => 'Size',
    'col_style' => 'Style',
    'styles' => ['Normal', 'Bold', 'Italic', 'Bold italic'],
    'fonts' => ['Courier', 'Arial', 'Times'],
    'flags' => 'Printing',
    'flag_printable' => 'Printable diploma',
    'flag_numbered' => 'Numbered diplomas (number entered in the results)',
    'flag_image' => 'Print the background image (plain white paper only)',
    'flag_image_hint' => 'Otherwise, the diploma is printed on pre-printed paper, or as a preview with the image.',
    'background' => 'Background image',
    'background_hint' => 'A4 landscape image, JPG or PNG, 5 MB maximum. Shared by all sections.',
    'background_none' => 'No image: the preview is blank.',
    'background_upload' => 'Choose an image',
    'background_delete' => 'Remove image',
    'background_delete_confirm' => 'Remove the background image from this diploma?',
    'background_saved' => 'Background image saved.',
    'background_deleted' => 'Background image removed.',
    'content' => [
        0 => 'First name LAST NAME', 1 => 'FIRST NAME LAST NAME', 2 => 'First name Last name', 15 => 'Title First name LAST NAME', 6 => 'Date of birth',
        5 => 'Place of birth', 3 => 'Diploma date', 7 => 'Diploma no.', 17 => 'Diploma year and no.',
        13 => 'Course start date', 8 => 'Course end date', 4 => 'Training period', 16 => 'Training place',
        14 => 'Trainer names', 10 => 'Organizer', 11 => 'Organizer city', 18 => 'Activity number',
        19 => 'National president name', 12 => 'National president signature', 9 => 'Custom text',
    ],
    'sample' => [
        0 => 'Camille DURAND', 1 => 'CAMILLE DURAND', 2 => 'Camille Durand', 15 => 'Ms. Camille DURAND', 6 => '14-03-1998',
        5 => 'Valence (26)', 3 => '12-11-2026', 7 => 'PSC1-2026-0042', 17 => '2026 PSC1-2026-0042', 13 => '10-11-2026',
        8 => '12-11-2026', 4 => 'from 10-11-2026 to 12-11-2026', 16 => 'Community hall', 14 => 'Paul MARTIN, Léa ROUX',
        10 => 'OpenBrigade (Valence branch)', 11 => 'Valence', 18 => '1234', 19 => 'Hélène GARNIER', 12 => '[signature]',
    ],

    // Printing
    'print' => 'Diplomas',
    'mode' => [
        'numbered' => 'On numbered pre-printed paper',
        'preprinted' => 'On pre-printed paper',
        'full' => 'On plain white paper, with the image',
        'preview' => 'Preview on plain white paper (duplicate)',
    ],
    'mode_hint' => [
        'numbered' => 'Pre-printed sheets, each with its own number. Load them in the order of the trainees.',
        'preprinted' => 'Pre-printed sheets without a number. The numbers you entered are printed.',
        'full' => 'The diploma image is printed with the trainee’s details.',
        'preview' => 'Preview of the official diploma, marked “DUPLICATE”.',
    ],
    'duplicata' => 'DUPLICATE',
    'duplicata_button' => 'Diploma duplicate',
    'empty' => 'No diploma to print: no trainee passed, or diploma numbers not entered.',
    'generating' => 'Generating…',
    'error' => 'The PDF could not be generated.',
];
