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

(function () {
    var authBox    = document.getElementById('authBox');
    var showForgot = document.getElementById('showForgot');
    var showSignin = document.getElementById('showSignin');
    var signinForm = document.getElementById('signinForm');
    var signinErr  = document.getElementById('signinError');

    showForgot.addEventListener('click', function (e) {
        e.preventDefault();
        authBox.classList.add('ob-login-forgot-on');
    });

    showSignin.addEventListener('click', function () {
        authBox.classList.remove('ob-login-forgot-on');
    });

    signinForm.addEventListener('submit', function (e) {
        var login    = document.getElementById('login').value.trim();
        var password = document.getElementById('password').value.trim();
        if (!login || !password) {
            e.preventDefault();
            signinErr.classList.remove('d-none');
            (login ? document.getElementById('password') : document.getElementById('login')).focus();
        } else {
            signinErr.classList.add('d-none');
        }
    });
}());
