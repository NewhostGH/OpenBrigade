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
    // First-run wizard
    'wizard_title' => 'Initial setup',
    'wizard_heading' => 'Welcome',
    'wizard_intro' => 'A few details to set up your installation. You can change these settings later.',

    'org_type' => 'Organization type',
    'org_type_help' => 'Sets the preconfigured roles offered. You can change it later.',
    'org_type_choose' => 'Choose…',

    'cisname' => 'Short name of your organization',
    'cisname_help' => 'Maximum 25 characters. You can change it later.',
    'organisation_name' => 'Full name of your organization',
    'organisation_name_help' => 'Maximum 60 characters. You can change it later.',
    'cisurl' => 'Web address',
    'cisurl_help' => 'Starting with http:// or https://.',
    'admin_email' => 'Administrator email address',
    'admin_email_help' => 'Valid contact / administration address.',
    'application_title' => 'Custom application name',
    'application_title_help' => 'The displayed name of the application.',
    'description' => 'Description (optional)',
    'description_help' => 'Short description of your organization. You can change it later.',
    'logo' => 'Logo (optional)',
    'logo_help' => 'PNG, JPG, GIF, WebP or ICO image, 4 MB maximum.',

    'submit' => 'Confirm and start',
    'completed' => 'Setup saved.',

    // Admin: change organisation type
    'admin_title' => 'Organization type',
    'admin_breadcrumb' => 'Organization type',
    'current_type' => 'Current type',
    'change_type' => 'Change type',
    'change_type_intro' => 'The organization type sets the preconfigured roles. Changing it does not immediately affect your existing roles.',

    'consequences_heading' => 'What the change means',
    'consequence_roles_kept' => 'Your existing roles (and their assignments to members) are kept. Nothing is deleted.',
    'consequence_active_set' => 'Role lists now show the preconfigured set of the new type, plus your custom roles.',
    'consequence_reset_optional' => 'You can optionally reset the preconfigured roles of the chosen type to their default values (destructive action below).',

    'save_type' => 'Save type',
    'type_saved' => 'Organization type updated.',

    'reset_roles_heading' => 'Reset preconfigured roles',
    'reset_roles_warning' => 'Destructive action: rewrites the preconfigured roles of the selected type and their permissions to the default values. Customizations of these roles will be lost. Custom roles and member assignments are not affected.',
    'reset_roles_confirm' => 'Reset the roles of this type',
    'reset_roles_done' => 'Preconfigured roles reset for: :type.',

    // Delete custom roles + remap
    'delete_roles_heading' => 'Delete custom roles',
    'delete_roles_intro' => 'Select the custom roles to delete. For each one, choose the preconfigured role to reassign its members to, or “Remove” to delete the assignments.',
    'delete_roles_none_custom' => 'No custom roles to delete.',
    'delete_roles_col_role' => 'Custom role',
    'delete_roles_col_members' => 'Members',
    'delete_roles_col_remap' => 'Reassign members to',
    'delete_roles_remap_drop' => 'Remove assignments (none)',
    'delete_roles_confirm' => 'Delete the selected roles',
    'delete_roles_confirm_prompt' => 'Permanently delete the selected roles and reassign their members? This cannot be undone.',
    'delete_roles_none' => 'No roles selected.',
    'delete_roles_done' => 'Custom roles deleted and members reassigned.',

    // Postal codes (#60)
    'postal_import' => 'Import postal codes to help with address entry',
    'postal_countries' => 'Postal code countries',
    'postal_countries_placeholder' => 'FR, BE, CH',
    'postal_help' => 'Two-letter country codes (e.g. FR, BE). The GeoNames list is downloaded in the background; you can also import it later (php artisan ob:postal-codes:import FR).',
];
