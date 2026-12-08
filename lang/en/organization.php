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
    | Organization module strings
    |--------------------------------------------------------------------------
    |
    | Views: index, map, sections, section-show, section-form, _node.
    |
    */

    // ── Page titles (used in @section('title')) ───────────────────────────
    'page_org_chart' => 'Org chart',
    'page_map' => 'Map',
    'page_sections' => 'Sections',

    // ── Breadcrumbs ───────────────────────────────────────────────────────
    'bc_organisation' => 'Organization',
    'bc_org_chart' => 'Org chart',
    'bc_map' => 'Map',
    'bc_sections' => 'Sections',
    'bc_edit' => 'Edit',
    'bc_new' => 'New',

    // ── index.blade.php ───────────────────────────────────────────────────
    'new_section' => 'New section',
    'expand_all' => 'Expand all',
    'collapse_all' => 'Collapse all',
    'show_members' => 'View members',
    'members_count' => ':count member|:count members',

    // ── map.blade.php ─────────────────────────────────────────────────────
    'no_geolocated' => 'No geolocated sections. Sections are placed at the centroid of their members’ GPS positions (set on each member’s record).',
    'geolocated_members' => ':count geolocated member|:count geolocated members',
    'sections_on_map' => ':count section on the map|:count sections on the map',
    'outside_count' => ':count section without a position|:count sections without a position',
    'geolocated_count' => ':count geolocated section|:count geolocated sections',

    // ── sections.blade.php ────────────────────────────────────────────────
    'col_code' => 'Code',
    'col_name' => 'Name',
    'col_parent_section' => 'Parent section',
    'col_city' => 'City',
    'col_members' => 'Members',
    'col_order' => 'Order',
    'col_status' => 'Status',
    'status_inactive' => 'Inactive',
    'status_active' => 'Active',
    'no_sections' => 'No sections.',

    // ── section-show.blade.php ────────────────────────────────────────────
    // Header / meta
    'member_count' => ':count member|:count members',
    // Tabs
    'tab_informations' => 'Information',
    'tab_org_chart' => 'Org chart',
    'tab_personalisation' => 'Customization',
    'tab_agrements' => 'Accreditations & medals',
    'tab_cotisation' => 'Dues',
    'tab_interdictions' => 'Bans',

    // ── Deactivation / radiation ──────────────────────────────────────────
    'danger_zone' => 'Danger zone',
    'deactivate' => 'Deactivate the section',
    'deactivate_hint' => 'Makes the section inactive. You can also discharge all its active members.',
    'reactivate' => 'Reactivate the section',
    'reactivate_hint' => 'The section becomes active again. Members already discharged are not restored automatically.',
    'deactivate_modal_title' => 'Deactivate the section',
    'deactivate_choice_only' => 'Deactivate only',
    'deactivate_choice_only_hint' => 'The section becomes inactive; members are not changed.',
    'deactivate_choice_radiate' => 'Deactivate and discharge all members',
    'deactivate_choice_radiate_hint' => 'Discharges the :count active member(s): marked as former members, group removed, end date set to today.',
    'deactivate_confirm' => 'Confirm deactivation',
    'deactivated' => 'Section deactivated.',
    'deactivated_radiated' => 'Section deactivated. :count member(s) discharged.',
    'reactivated' => 'Section reactivated.',
    'deactivate_root_error' => 'The organization’s root section cannot be deactivated.',

    // ── Event interdictions (section_stop_evenement) ──────────────────────
    'interdictions_title' => 'Activity bans',
    'interdictions_hint' => 'Blocks an activity type (or all of them) for this section over a period.',
    'interdiction_add' => 'Add a ban',
    'interdiction_edit' => 'Edit the ban',
    'interdiction_all_types' => 'All activity types',
    'interdiction_col_type' => 'Type',
    'interdiction_col_period' => 'Period',
    'interdiction_col_comment' => 'Comment',
    'interdiction_col_status' => 'Active',
    'interdiction_col_by' => 'By',
    'interdiction_field_type' => 'Activity type',
    'interdiction_field_start' => 'Start',
    'interdiction_field_end' => 'End',
    'interdiction_field_comment' => 'Comment',
    'interdiction_field_active' => 'Ban active',
    'interdiction_none' => 'No bans.',
    'interdiction_saved' => 'Ban saved.',
    'interdiction_deleted' => 'Ban deleted.',
    'interdiction_delete_confirm' => 'Delete this ban?',
    // Info tab: card titles
    'card_mandatory_info' => 'Required information',
    'card_contact' => 'Contact',
    'card_optional_info' => 'Optional information',
    // Info tab: field labels (show view)
    'field_code' => 'Code',
    'field_name' => 'Name',
    'field_order' => 'Duty order',
    'field_parent_section' => 'Parent section',
    'field_phone' => 'Phone',
    'field_phone_ops' => 'Operations phone',
    'field_phone_training' => 'Training phone',
    'field_fax' => 'Fax',
    'field_email_ops' => 'Operations email',
    'field_email_secretary' => 'Secretariat email',
    'field_email_training' => 'Training email',
    'field_radio_id' => 'Radio ID',
    'field_address' => 'Address',
    'field_address_complement' => 'Address line 2',
    'field_zip_code' => 'Postal code',
    'field_city' => 'City',
    'field_siret' => 'SIRET',
    'field_affiliation' => 'Affiliation no.',
    'field_website' => 'Website',
    // Org tab
    'card_roles' => 'Roles in the section',
    'no_roles' => 'No roles are defined for this organization type.',
    'role_vacant' => 'Vacant',
    'role_not_offered' => 'Outside type',
    'role_not_offered_hint' => 'This role does not belong to the active organization type. Its holders keep their permissions until you remove them.',
    'role_add' => 'Add a person',
    'role_person_filter' => 'Search for a name…',
    'role_candidates_hint' => 'Active members of the section and its subsections (main or secondary section), excluding external members.',
    'role_assigned' => 'Role assigned.',
    'role_revoked' => 'Role removed.',
    'role_revoke_confirm' => 'Remove the role “:role” from :name?',
    'view_in_org_chart' => 'View in the org chart',
    // Personalisation tab: card titles
    'card_documents' => 'Printed documents',
    'documents_moved' => 'The letterhead and the member card are set in Administration ▸ Document templates, along with the other printed documents (background, margins, texts, photo, QR code).',
    'badge_edit' => 'Edit the member card',
    'letterhead_edit' => 'Edit the letterhead',
    'card_lock' => 'Block changes to completed activities',
    'card_default_texts' => 'Default texts for quotes and invoices',
    'card_president_sig' => 'President’s signature image',
    // Personalisation tab: labels
    'label_lock_mode' => 'Changes blocked',
    'lock_never' => 'Never',
    'lock_after_days' => 'After x days',
    'lock_days_after' => 'days after the end',
    // Default texts: field labels
    'label_pdf_signature' => 'Document signature',
    'label_devis_debut' => 'Quote header',
    'label_devis_fin' => 'Quote footer',
    'label_facture_debut' => 'Invoice header',
    'label_facture_fin' => 'Invoice footer',
    'label_scanned_sig' => 'Scanned signature',
    // Accreditations tab
    'col_agr_code' => 'Code',
    'col_agr_label' => 'Label',
    'col_agr_delivered' => 'Issued on',
    'col_agr_clasp' => 'Clasp',
    'col_agr_start' => 'Start',
    'col_agr_end' => 'End',
    'agr_clasp_placeholder' => 'Clasp…',
    'agr_save_title' => 'Save',
    'agr_clear_title' => 'Clear',
    // Dues tab: card titles
    'card_bank' => 'Bank details',
    'label_iban' => 'IBAN',
    'iban_placeholder' => 'FR76 XXXX XXXX XXXX XXXX XXXX XXX',
    'label_bic' => 'BIC / SWIFT',
    'card_rib' => 'RIB (French bank details)',
    'rib_used_for' => 'Used for direct debits',
    'card_rib_doc' => 'RIB document',
    // Dues tab: labels
    'label_rib_download' => 'Download the saved document',
    'label_rib_replace' => 'Replace the document',
    'label_rib_upload' => 'Upload a document',
    'rib_file_hint' => 'PDF, JPG or PNG · max 5 MB',
    'rib_updated_at' => 'Last updated: :date',
    'label_code_banque' => 'Bank code',
    'label_etablissement' => 'Bank',
    'label_guichet' => 'Branch code',
    'label_compte' => 'Account',
    'label_cle_rib' => 'Key',

    // ── section-form.blade.php ────────────────────────────────────────────
    'form_title_new' => 'New section',
    'form_title_edit' => 'Edit section',
    'label_code_required' => 'Code *',
    'label_section_inactive' => 'Inactive section',
    'label_root_option' => '- root (under the organization) -',
    'confirm_delete' => 'Delete the section :code? This cannot be undone.',

    // ── _node.blade.php ───────────────────────────────────────────────────
    'node_member' => ':count member|:count members',

];
