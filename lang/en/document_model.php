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

// Unified document editor (#118): Administration ▸ Document templates.
return [
    'type_letterhead' => 'Letterhead',
    'type_diploma' => 'Diploma :name',
    'type_badge' => 'Member card',
    'diploma_print' => 'Diploma printing',
    'diploma_printable' => 'Diploma printable from the activity',
    'diploma_numbered' => 'Numbered pre-printed paper (diploma number required)',
    'diploma_print_image' => 'Print the background image on plain white paper',
    'intro' => 'One template per document. A section without its own template uses that of its parent section, and so on up to the root section, then the default template. Documents are printed as PDF.',
    'section' => 'Section',
    'col_source' => 'Template used',
    'source_own' => 'Specific to this section',
    'source_inherited' => 'Inherited from :from',
    'source_default' => 'Default template',
    'preview' => 'PDF preview',
    'editing_own' => 'You are editing this section’s own template.',
    'editing_inherited' => 'This template is inherited. Saving it creates a template specific to this section.',
    'format' => 'Format',
    'format_card' => 'Card (85.6 × 54 mm)',
    'orientation' => 'Orientation',
    'portrait' => 'Portrait',
    'landscape' => 'Landscape',
    'on_letterhead' => 'On the letterhead',
    'margins' => 'Margins (mm)',
    'margin_top' => 'Top',
    'margin_right' => 'Right',
    'margin_bottom' => 'Bottom',
    'margin_left' => 'Left',
    'margins_letterhead' => 'On the letterhead, the letterhead’s own margins apply.',
    'header' => 'Header (every page)',
    'body' => 'Text',
    'footer' => 'Footer (every page)',
    'items' => 'Placed items',
    'items_help' => 'Items placed at a precise spot on the first page: text (number, name on a diploma…), or on the member card the photo and QR code. Drag them onto the page or enter their position.',
    'items_page' => 'Preview of the page and placed items',
    'item_add' => 'Add an item',
    'item_width' => 'W (mm)',
    'item_height' => 'H (mm)',
    'item_kind' => 'Item',
    'item_kind_text' => 'Text',
    'item_kind_photo' => 'Member photo',
    'item_kind_qr' => 'QR code (member record)',
    'item_text' => 'Text (##…## tags accepted)',
    'item_remove' => 'Remove item',
    'background' => 'Background image',
    'background_help' => 'PNG or JPEG image, or first page of a PDF, stretched over the whole page (5 MB at most).',
    'background_remove' => 'Remove the current image (:file)',
    'saved' => 'Template saved.',
    'reset' => 'Revert to the inherited template',
    'reset_confirm' => 'Delete this section’s own template and revert to the inherited one?',
    'reset_done' => 'The inherited template applies again.',
];
