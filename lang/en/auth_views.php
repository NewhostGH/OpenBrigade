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
    | Authentication view strings
    |--------------------------------------------------------------------------
    |
    | Labels for the auth/ views (login, password, charter, TOTP,
    | credentials, connected users). Not to be confused with auth.php
    | (Laravel validation messages).
    |
    */

    // ── Login ─────────────────────────────────────────────────────────────────
    'login_page_title' => 'Sign in',
    'login_noscript' => 'JavaScript is disabled: OpenBrigade needs JavaScript to work properly. Enable it, then reload the page.',
    'login_tagline' => 'Organize staff and activities with :org',
    'login_welcome' => 'Welcome',
    'maintenance_title' => 'Maintenance in progress',
    'login_subtitle' => 'Sign in to :org',
    'login_label_login' => 'Username or email address',
    'login_label_password' => 'Password',
    'login_forgot_link' => 'Forgot your password?',
    'login_remember' => 'Remember me',
    'login_inline_error' => 'Enter your username and password.',
    'login_btn' => 'Sign in',

    // ── Forgot panel (inside login page) ────────────────────────────────────
    'forgot_title' => 'Forgot your password?',
    'forgot_subtitle' => 'Use the recovery form if your email address is on file, or contact your administrator.',
    'forgot_btn_recover' => 'Recover my password',
    'btn_back' => 'Back',

    // ── Password reset request ────────────────────────────────────────────────
    'reset_req_title' => 'Forgot your password',
    'reset_req_subtitle' => 'Enter your username or email address to receive a reset link.',
    'reset_req_label' => 'Username or email address',
    'reset_req_btn' => 'Send link',
    'reset_req_missing' => 'Enter your username or email address.',
    'reset_mail_subject' => 'Password renewal | :app',
    'reset_mail_body' => "Hello :first,\n\nYou requested a password renewal for :app.\nConfirm this request by clicking the following link:\n\n:url\n\nIf you did not make this request, ignore this message.",
    'reset_new_mail_subject' => 'New password | :app',
    'reset_new_mail_body' => "Hello :first,\n\nYour new temporary password is:\n\n    :password\n\nSign in and change it at your next login.",
    'reset_unavailable_title' => 'Reset unavailable',
    'reset_unavailable_body' => 'Email sending is not enabled on this system. Contact your administrator to have your password reset.',
    'reset_sent_title' => 'Request sent',
    'reset_sent_body' => 'If an account matches your username or email address, you will receive an email with a link to reset your password.',
    'reset_sent_spam' => 'Also check your spam folder.',
    'reset_back_btn' => 'Back to sign in',
    'reset_back_link' => 'Back to sign in',

    // ── Password reset confirm ────────────────────────────────────────────────
    'reset_confirm_title' => 'New password',
    'reset_confirm_sent' => 'Your temporary password was sent to you by email.',
    'reset_confirm_expiry' => 'This password expires immediately. You must choose a new one at your next login.',
    'reset_invalid_title' => 'Invalid link',
    'reset_invalid_body' => 'This reset link is invalid or has expired (valid for 24 h). Make a new request if needed.',
    'reset_confirm_btn' => 'Sign in',
    'reset_new_request' => 'New request',

    // ── Change password ───────────────────────────────────────────────────────
    'account_breadcrumb' => 'My account',
    'change_pwd_title' => 'Change password',
    'change_pwd_renew_title' => 'Password renewal',
    'change_pwd_expired_warn' => 'Your password is expired or temporary. Choose a new one now.',
    'change_pwd_first_login' => 'Welcome! Choose a personal password.',
    'change_pwd_current' => 'Current password',
    'change_pwd_new' => 'New password',
    'change_pwd_confirm' => 'Confirmation',
    'change_pwd_min' => 'At least :min characters.',
    'change_pwd_uppercase' => 'At least one uppercase letter.',
    'change_pwd_lowercase' => 'At least one lowercase letter.',
    'change_pwd_digits' => 'At least one digit.',
    'change_pwd_special' => 'At least one special character.',
    'change_pwd_btn' => 'Save',
    'change_pwd_cancel' => 'Cancel',

    // ── Charter ───────────────────────────────────────────────────────────────
    'charter_page_title' => 'Terms of use',
    'charter_section_title' => 'Terms of use',
    'charter_accepted_on' => 'You accepted these terms on :date.',
    'charter_back_dashboard' => 'Back to dashboard',
    'charter_check_accept' => 'I have read and accept the terms of use and agree to comply with them.',
    'charter_check_rgpd' => 'I accept the General Data Protection Regulation (GDPR).',
    'charter_btn_accept' => 'Accept and continue',
    'charter_btn_reject' => 'Decline and sign out',
    'charter_reject_confirm' => 'Declining the terms will sign you out. Continue?',
    'charter_art1_title' => 'Article 1: Purpose of this document',
    'charter_art1_body' => 'This document sets out the main rules for using the “:site” site, made available to the staff :memberSuffix:orgType.',
    'charter_art2_title' => 'Article 2: Scope',
    'charter_art2_body' => 'It applies to everyone explicitly authorized to use the site who officially holds personal access keys.',
    'charter_art3_title' => 'Article 3: Context of use',
    'charter_art3_intro' => 'The “:site” site lets all staff:memberSuffix :orgType:',
    'charter_art3_li_dispo' => 'enter their monthly availability or absences,',
    'charter_art3_li_gardes' => 'view the monthly duty roster,',
    'charter_art3_li_competences' => 'view their operational skills,',
    'charter_art3_li_infos' => 'read the various notices and instructions,',
    'charter_art3_li_fiche' => 'update their personal details sheet,',
    'charter_art3_li_vie' => 'stay informed about life at :orgType.',
    'charter_art3_note' => 'This list is not exhaustive; the site administrator can change it at any time.',
    'charter_art4_title' => 'Article 4: Rules of use',
    'charter_art4_li_nuire' => 'Users agree not to perform any operation that could harm the proper functioning of the site.',
    'charter_art4_li_session' => 'Users are solely responsible for their session and agree to sign out after each use.',
    'charter_art4_li_navigateur' => 'Users agree not to let the browser save passwords.',
    'charter_art4_li_comportement' => 'Users agree to behave in an exemplary manner when using this site.',
    'charter_art5_title' => 'Article 5: User account and password',
    'charter_art5_li_regles' => 'Each user must set a password that complies with the site security rules.',
    'charter_art5_li_confidentiel' => 'A user account is strictly personal and confidential. Users must never share their password.',
    'charter_art5_li_recommande' => 'Do not use the same password as on other applications.',
    'charter_art6_title' => 'Article 6: Confidentiality',
    'charter_art6_li_donnees' => 'Site data must never be used outside the purpose for which it is intended.',
    'charter_art6_li_divulgation_pre' => 'Disclosing site data to third parties is',
    'charter_art6_li_divulgation_strong' => 'STRICTLY PROHIBITED',
    'charter_art6_li_secret' => 'Article 226-13/14 of the French criminal code binds every firefighter to professional and medical secrecy.',
    'charter_art6_li_reseaux' => 'Sharing any service-related information on social networks is strictly prohibited.',
    'charter_art7_title' => 'Article 7: Data protection and privacy',
    'charter_art7_li_loi' => 'In accordance with the French Data Protection Act of January 6, 1978, users have the right to access, edit, and delete their personal data.',
    'charter_art7_li_traces' => 'User logins and the actions performed on the site are logged.',

    // ── TOTP challenge ────────────────────────────────────────────────────────
    'totp_section_title' => 'Two-step verification',
    'totp_intro' => 'Enter the 6-digit code shown by your authenticator app (Google Authenticator, Authy…).',
    'totp_label' => 'TOTP code',
    'totp_btn' => 'Verify',
    'totp_recovery_summary' => 'Use a recovery code',
    'totp_recovery_btn' => 'Use this code',
    'totp_back_login' => 'Back to sign in',

    // ── Send credentials ──────────────────────────────────────────────────────
    'creds_breadcrumb_personnel' => 'Staff',
    'creds_page_title' => 'Send credentials',
    'creds_card_title' => 'Credentials – :name',
    'creds_intro' => 'A new temporary password will be generated for <strong>:name</strong>. The user must change it at their next login.',
    'creds_field_login' => 'Username',
    'creds_field_email' => 'Email on file',
    'creds_no_email' => 'No email on file',
    'creds_btn_manual' => 'Manual mode',
    'creds_btn_manual_sub' => 'Show the password here',
    'creds_btn_auto' => 'Automatic sending',
    'creds_btn_auto_sub' => 'Send by email',
    'creds_btn_auto_disabled' => 'No email on file',
    'creds_manual_success' => 'The password was regenerated.',
    'creds_manual_intro' => 'Give the following details to <strong>:name</strong>:',
    'creds_field_tmp_pwd' => 'Temporary password',
    'creds_field_telephone' => 'Phone',
    'creds_field_email2' => 'Email',
    'creds_expiry_note' => 'This password expires immediately. The user must choose a new one at their next login.',
    'creds_auto_sent' => 'Credentials sent by email to :email.',
    'creds_auto_unavailable' => 'The password was regenerated, but the email could not be sent (email sending is disabled or failed). Give the temporary password manually.',
    'creds_mail_subject' => 'Your credentials | :app',
    'creds_mail_body' => "Hello :first,\n\nHere are your :app credentials.\n\nAddress: :url\nUsername: :login\nTemporary password: :password\n\nYou will choose a new password at your first login.",
    'creds_auto_tmp_label' => 'Temporary password for <strong>:name</strong>:',
    'creds_btn_back' => 'Back to record',

    // ── Connected users ────────────────────────────────────────────────────────
    'connected_breadcrumb_admin' => 'Administration',
    'connected_breadcrumb_connexions' => 'Connections',
    'connected_title' => 'Connected users',
    'connected_subtitle' => ':count user(s) active in the last 10 minutes',
    'connected_empty' => 'No users connected right now.',
    'connected_col_nom' => 'Name',
    'connected_col_section' => 'Section',
    'connected_col_systeme' => 'System',
    'connected_col_navigateur' => 'Browser',
    'connected_col_connexion' => 'Login',
    'connected_col_activite' => 'Last activity',
    'connected_col_ip' => 'IP',

    'notice_page_title' => 'Notice',
    'notice_section_title' => 'Notice from your organization',
    'notice_btn_read' => 'I have read this message',
    'notice_read_on' => 'You read this message on :date.',

    'totp_required_setup' => 'Your group requires two-factor authentication. Set up your TOTP app.',
    'login_failed' => 'Incorrect username or password.',
    'password_expired' => 'Your password has expired. Choose a new one.',
    'logged_out' => 'You are signed out.',
    'totp_invalid_retry' => 'Invalid code. Try again.',
    'totp_recovery_invalid' => 'Invalid recovery code.',
    'totp_code_missing' => 'Enter a code.',
    'totp_setup_code_missing' => 'Enter the code shown by your app.',
    'totp_invalid_clock' => 'Invalid code. Check that your device clock is correct.',
    'totp_enabled' => 'Two-factor authentication enabled.',
    'totp_codes_regenerated' => 'Recovery codes regenerated. Keep them in a safe place.',
    'totp_required_cannot_disable' => 'Your group requires two-factor authentication. You cannot disable it.',
    'totp_disable_code_missing' => 'Enter your current TOTP code to disable.',
    'totp_invalid' => 'Invalid code.',
    'totp_disabled' => 'Two-factor authentication disabled.',

];
