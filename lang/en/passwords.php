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
    | Password reset language lines
    |--------------------------------------------------------------------------
    */

    'reset' => 'Your password has been reset.',
    'sent' => 'We emailed you the password reset link.',
    'throttled' => 'Wait before trying again.',
    'token' => 'This password reset token is not valid.',
    'user' => 'No user was found with this email address.',

    'policy_empty' => 'The new password cannot be empty.',
    'policy_too_short' => 'The password is too short (minimum :n characters).',
    'policy_login_based' => 'The password must not be based on your username.',
    'policy_uppercase' => 'The password must contain at least one uppercase letter.',
    'policy_lowercase' => 'The password must contain at least one lowercase letter.',
    'policy_digit' => 'The password must contain at least one digit.',
    'policy_special' => 'The password must contain at least one special character (!, @, #, $, %…).',
    'policy_predictable' => 'This password is too predictable (repeated or consecutive sequence). Choose a more original one.',
    'policy_breached' => 'This password appeared in a known data breach. Choose another one.',

];
