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
    | Document library
    |--------------------------------------------------------------------------
    */

    // ── index ──────────────────────────────────────────────────────────────
    'title' => 'Document library',
    'new_folder' => 'New folder',
    'add_doc' => 'Add',
    'doc_types_title' => 'Document types',
    'col_name' => 'Name',
    'col_type' => 'Type',
    'col_added_by' => 'Added by',
    'col_date' => 'Date',
    'col_folder' => 'Folder',
    'types_item_label' => 'type',
    'types_col_code' => 'Code',
    'types_col_label' => 'Label',
    'types_col_security' => 'Visible if',
    'types_col_syndicate' => 'Union',
    'item_label' => 'document',
    'move_folder_inside' => 'A folder cannot be moved into itself or into one of its subfolders.',
    'move_folder_exists' => 'A folder named “:name” already exists here.',
    'move_exists' => 'A document named “:name” already exists in this folder.',
    'results' => 'Results',
    'loose' => 'No folder',
    'search_placeholder' => 'Search the library…',
    'all_types' => 'All types',
    'no_result' => 'No documents match the search.',
    'edit_mode' => 'Edit',
    'edit_done' => 'OK',
    'limit_note' => 'Only the first :n documents are shown: refine the search.',
    'root' => 'Root',
    'empty_folder' => 'This folder is empty.',

    // modals: create folder
    'modal_create_folder_title' => 'New folder',
    'folder_name_label' => 'Folder name',
    'folder_inherit_note' => 'Created in the current folder; it inherits its document type.',

    // modals: upload
    'modal_upload_title' => 'Add a document',
    'upload_files_label' => 'File(s)',
    'upload_hint' => ':exts, :max MB maximum.',
    'upload_type_label' => 'Type',
    'upload_visibility_note' => 'Manage visibility afterward with “Share”.',
    'btn_send' => 'Upload',

    // modals: edit doc
    'modal_edit_doc_title' => 'Edit document',
    'doc_name_label' => 'File name',
    'doc_type_label' => 'Type',
    'btn_delete_doc' => 'Delete',

    // modals: rename folder
    'modal_rename_folder_title' => 'Rename folder',

    // ACL modal
    'modal_acl_title' => 'Share',

    // JS confirms
    'confirm_delete_folder' => 'Delete this folder? It must be empty.',
    'confirm_delete_doc' => 'Permanently delete this document?',

    // folder-node tooltips
    'folder_share_title' => 'Share',
    'folder_rename_title' => 'Rename',
    'folder_delete_title' => 'Delete',
    'folder_toggle_aria' => 'Expand / collapse',

    // ── acl (full page & partial) ──────────────────────────────────────────
    'acl_page_title' => 'Sharing',
    'acl_desc_folder' => 'this folder',
    'acl_desc_doc' => 'this document',
    'acl_desc' => 'Permissions specific to :target. Folders pass their permissions on to their contents; a deny always wins.',
    'acl_desc_partial' => 'folders pass their permissions on to their contents; a deny always wins.',
    'acl_card_title' => 'Permissions',
    'acl_empty' => 'No specific permissions: section / type security applies.',
    'acl_th_beneficiary' => 'Beneficiary',
    'acl_th_effect' => 'Effect',
    'acl_th_rights' => 'Rights',
    'acl_effect_allow' => 'Allows',
    'acl_effect_deny' => 'Denies',
    'acl_btn_remove' => 'Remove',
    'acl_add_card_title' => 'Add a permission',
    'acl_label_beneficiary' => 'Beneficiary',
    'acl_opt_user' => 'User',
    'acl_opt_group' => 'Group',
    'acl_opt_role' => 'Role',
    'acl_opt_everyone' => 'Everyone',
    'acl_label_person' => 'Person',
    'acl_label_person_id' => 'Person #:id',
    'acl_label_group' => 'Group',
    'acl_label_role' => 'Role',
    'acl_everyone_note' => 'Applies to anyone with access to the library.',
    'acl_everyone_note_partial' => 'Anyone with access to the library.',
    'acl_label_effect' => 'Effect',
    'acl_opt_allow' => 'Allow',
    'acl_opt_deny' => 'Deny',
    'acl_label_rights' => 'Rights',
    'acl_btn_add' => 'Add',
    'acl_btn_add_auth' => 'Add permission',
    'acl_confirm_remove' => 'Remove this permission?',

    // ── types ──────────────────────────────────────────────────────────────
    'types_page_title' => 'Document types',
    'types_tile_desc' => 'Document categories and read permissions',
    'types_btn_new' => 'New type',
    'types_empty' => 'No document types.',
    'modal_create_type_title' => 'New document type',
    'type_code_label' => 'Code (5 chars max)',
    'type_libelle_label' => 'Label',
    'type_security_label' => 'Visible if the person has the permission',
    'type_security_public' => 'Public (everyone)',
    'type_syndicate_label' => 'Union only',
    'modal_edit_type_title' => 'Edit type',
    'confirm_delete_type' => 'Delete this document type?',

];
