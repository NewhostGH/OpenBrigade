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
    | Compte utilisateur: authentification & 2FA
    |--------------------------------------------------------------------------
    */

    // Tabs
    'tab_password' => 'Mot de passe',
    'tab_2fa' => 'Double authentification',
    'badge_active' => 'Actif',
    'badge_required' => 'Requis',
    'badge_inactive' => 'Inactif',
    'badge_pending' => 'En attente de confirmation',

    // Password tab
    'pwd_expired_warning' => 'Vous utilisez un mot de passe expiré ou temporaire. Choisissez-en un nouveau maintenant.',
    'pwd_first_login_info' => 'Bienvenue ! Veuillez choisir un mot de passe personnel.',
    'label_current_pwd' => 'Mot de passe actuel',
    'label_new_pwd' => 'Nouveau mot de passe',
    'label_confirm_pwd' => 'Confirmation',

    // 2FA: active state
    '2fa_active_title' => '2FA activée',
    '2fa_active_desc' => 'Votre compte est protégé par l\'authentification à deux facteurs. Un code TOTP sera demandé à chaque connexion.',

    // 2FA: recovery codes
    'recovery_title' => 'Codes de récupération',
    'recovery_desc' => 'Conservez ces codes dans un endroit sûr. Chaque code est à usage unique et permet de se connecter si vous perdez l\'accès à votre application TOTP.',
    'recovery_hidden' => 'Les codes de récupération ne sont affichés qu\'une seule fois après leur génération. Régénérez-les ci-dessous si vous les avez perdus.',
    'btn_regenerate' => 'Régénérer les codes',
    'confirm_regenerate' => 'Régénérer les codes ? Les anciens codes seront invalides.',

    // 2FA: disable
    'disable_title' => 'Désactiver la 2FA',
    'disable_desc' => 'Saisissez votre code TOTP actuel pour confirmer la désactivation.',
    'btn_disable' => 'Désactiver',
    'confirm_disable' => 'Désactiver la protection 2FA ?',
    '2fa_required_info' => 'La double authentification est requise par votre groupe. Vous ne pouvez pas la désactiver.',

    // 2FA: setup pending
    'setup_pending_title' => 'Configuration de la 2FA',
    'setup_qr_desc' => 'Scannez ce QR code avec votre application d\'authentification (Google Authenticator, Authy, 2FAS…), puis saisissez le code généré pour confirmer.',
    'manual_key_label' => 'Clé manuelle :',
    'manual_key_label_nbsp' => 'Clé manuelle&nbsp;:',
    'label_confirm_code' => 'Code de confirmation',
    'btn_confirm' => 'Confirmer',

    // 2FA: not set up
    'setup_title' => 'Configurer la 2FA',
    'setup_not_configured' => 'La double authentification n\'est pas encore configurée. Rechargez cette page pour démarrer la configuration.',

    // About 2FA sidebar

    'password_current_wrong' => 'Le mot de passe actuel est incorrect.',
    'password_mismatch' => 'Les deux mots de passe ne correspondent pas.',
    'password_changed' => 'Mot de passe modifié avec succès.',
    'charter_updated' => 'Charte mise à jour.',
    'charter_reaccept' => 'Les utilisateurs devront réaccepter.',

    'charter_accepted' => 'Conditions d\'utilisation acceptées.',
    'charter_refused' => 'Vous avez refusé les conditions d\'utilisation. Vous avez été déconnecté.',
    'charter_reset' => 'Tous les utilisateurs devront de nouveau accepter les conditions d\'utilisation.',

    // Password strength meter
    'strength' => [
        'minLengthOne' => 'Au moins :n caractère',
        'minLengthMany' => 'Au moins :n caractères',
        'uppercase' => 'Au moins une majuscule',
        'lowercase' => 'Au moins une minuscule',
        'digit' => 'Au moins un chiffre',
        'special' => 'Au moins un caractère spécial',
        'trivial' => 'Pas de séquence triviale',
        'veryWeak' => 'Très faible',
        'weak' => 'Faible',
        'medium' => 'Moyen',
        'strong' => 'Fort',
    ],

];
