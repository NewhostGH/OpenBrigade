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
    | User account: authentication & 2FA
    |--------------------------------------------------------------------------
    */

    // Tabs
    'tab_password' => 'Password',
    'tab_2fa' => 'Two-factor authentication',
    'badge_active' => 'Active',
    'badge_required' => 'Required',
    'badge_inactive' => 'Inactive',
    'badge_pending' => 'Awaiting confirmation',

    // Password tab
    'pwd_expired_warning' => 'Your password is expired or temporary. Choose a new one now.',
    'pwd_first_login_info' => 'Welcome. Choose a personal password.',
    'label_current_pwd' => 'Current password',
    'label_new_pwd' => 'New password',
    'label_confirm_pwd' => 'Confirmation',

    // 2FA: active state
    '2fa_active_title' => '2FA enabled',
    '2fa_active_desc' => 'Your account is protected by two-factor authentication. A TOTP code is requested at each sign-in.',

    // 2FA: recovery codes
    'recovery_title' => 'Recovery codes',
    'recovery_desc' => 'Keep these codes in a safe place. Each code can be used once and lets you sign in if you lose access to your TOTP app.',
    'recovery_hidden' => 'Recovery codes are shown only once, right after they are generated. Regenerate them below if you lost them.',
    'btn_regenerate' => 'Regenerate codes',
    'confirm_regenerate' => 'Regenerate the codes? The old codes will no longer work.',

    // 2FA: disable
    'disable_title' => 'Disable 2FA',
    'disable_desc' => 'Enter your current TOTP code to confirm.',
    'btn_disable' => 'Disable',
    'confirm_disable' => 'Disable 2FA protection?',
    '2fa_required_info' => 'Two-factor authentication is required by your group. You cannot disable it.',

    // 2FA: setup pending
    'setup_pending_title' => '2FA setup',
    'setup_qr_desc' => 'Scan this QR code with your authenticator app (Google Authenticator, Authy, 2FAS…), then enter the generated code to confirm.',
    'manual_key_label' => 'Manual key:',
    'manual_key_label_nbsp' => 'Manual key:',
    'label_confirm_code' => 'Confirmation code',
    'btn_confirm' => 'Confirm',

    // 2FA: not set up
    'setup_title' => 'Set up 2FA',
    'setup_not_configured' => 'Two-factor authentication is not set up yet. Reload this page to start the setup.',

    // About 2FA sidebar

    'password_current_wrong' => 'The current password is incorrect.',
    'password_mismatch' => 'The two passwords do not match.',
    'password_changed' => 'Password changed.',
    'charter_updated' => 'Charter updated.',
    'charter_reaccept' => 'Users will have to accept it again.',

    'charter_accepted' => 'Terms of use accepted.',
    'charter_refused' => 'You declined the terms of use. You have been signed out.',
    'charter_reset' => 'All users will have to accept the terms of use again.',

    // Password strength meter
    'strength' => [
        'minLengthOne' => 'At least :n character',
        'minLengthMany' => 'At least :n characters',
        'uppercase' => 'At least one uppercase letter',
        'lowercase' => 'At least one lowercase letter',
        'digit' => 'At least one digit',
        'special' => 'At least one special character',
        'trivial' => 'No trivial sequence',
        'veryWeak' => 'Very weak',
        'weak' => 'Weak',
        'medium' => 'Medium',
        'strong' => 'Strong',
    ],

];
