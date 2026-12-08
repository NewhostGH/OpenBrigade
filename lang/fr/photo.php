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

    'search_placeholder' => 'Rechercher un album…',

    /*
    |--------------------------------------------------------------------------
    | Photos & Albums
    |--------------------------------------------------------------------------
    */

    // Titres / breadcrumb
    'breadcrumb_albums' => 'Album photos',
    'title_albums' => 'Album photos',
    'total_label_album' => 'album',
    'total_label_photo' => 'photo',

    // Index actions
    'btn_new_album' => 'Nouvel album',
    'btn_auto_albums' => 'Auto-albums',

    // Empty state
    'empty_albums' => 'Aucun album photo.',
    'btn_create_first' => 'Créer le premier album',
    'btn_import_library' => 'Importer depuis la bibliothèque',

    // Album card actions
    'album_edit_title' => 'Modifier l\'album',
    'album_delete_title' => 'Supprimer l\'album',
    'confirm_delete_album' => 'Supprimer l\'album « :name » et toutes ses photos ?',

    // Create album modal
    'modal_create_title' => 'Nouvel album',
    'modal_close' => 'Fermer',
    'label_name' => 'Nom',
    'label_description' => 'Description',
    'label_description_opt' => 'Description <span class="text-muted">(optionnel)</span>',
    'btn_create' => 'Créer',

    // Edit album modal
    'modal_edit_title' => 'Modifier l\'album',
    'btn_save' => 'Enregistrer',

    // Auto-albums modal
    'auto_modal_title' => 'Auto-albums depuis la bibliothèque',
    'auto_modal_desc' => 'Chaque dossier sélectionné sera converti en album photo avec toutes ses images.',
    'btn_create_albums' => 'Créer les albums',

    // Album view (album.blade)
    'btn_back_albums' => 'Albums',
    'btn_download_album' => 'Télécharger l\'album',
    'btn_select' => 'Sélectionner',
    'btn_add_photos' => 'Ajouter des photos',
    'btn_edit_album' => 'Modifier',
    'empty_album' => 'Cet album est vide.',
    'btn_add_first_photo' => 'Ajouter des photos',

    // Photo actions
    'photo_download_title' => 'Télécharger',
    'photo_caption_title' => 'Légende',
    'photo_cover_title' => 'Couverture de l\'album',
    'photo_delete_title' => 'Supprimer',
    'confirm_delete_photo' => 'Supprimer cette photo ?',
    'cover_badge_title' => 'Photo de couverture',

    // Bulk bar
    'bulk_selected' => ':count sélectionnée(s)',
    'btn_bulk_delete' => 'Supprimer la sélection',
    'confirm_bulk_delete' => 'Supprimer les photos sélectionnées ?',

    // Upload modal
    'tab_upload' => 'Téléverser',
    'tab_library' => 'Bibliothèque de documents',
    'drop_hint' => 'Glissez vos photos ici ou',
    'btn_choose_files' => 'Choisir des fichiers',
    'btn_send' => 'Envoyer',
    'max_size_suffix' => 'max :size Mo',

    // Doc picker
    'doc_picker_empty' => 'Aucune image trouvée dans la bibliothèque de documents de cette section.',
    'btn_import' => 'Importer',

    // Caption modal
    'caption_modal_title' => 'Légende',
    'caption_placeholder' => 'Légende de la photo…',

    // Doc picker selection count
    'no_selection' => 'Aucune sélection',

    // Auto-albums folder image count
    'image_count' => ':count image|:count images',

    'files_selected' => '{0} Aucune sélection|{1} 1 fichier sélectionné|[2,*] :count fichiers sélectionnés',
    'photos_selected' => '{0} 0 sélectionnée|{1} 1 sélectionnée|[2,*] :count sélectionnées',
    'bulk_delete_confirm' => 'Supprimer les photos sélectionnées ?',

];
