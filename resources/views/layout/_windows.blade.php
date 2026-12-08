{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{-- Windows (UI migration plan §4): pages opened over the desk, desktop only.
     resources/js/ob-windows.js builds them from this template; labels come from lang/fr/nav.php. --}}
<div class="ob-winlayer d-none d-lg-block" id="obWindows" aria-live="polite"
     data-max="4" data-full="{{ __('nav.windows_full') }}" data-reopen="{{ __('nav.window_reopen') }}">
    <template id="obWindowTemplate">
        <section class="ob-win ob-clipboard" data-win>
            <div class="ob-clip ob-win-bar">
                <i class="fas fa-file-alt fa-fw" aria-hidden="true"></i><span class="ob-clip-title"></span>
                <button type="button" class="btn btn-sm" data-win-min title="{{ __('nav.window_reduce') }}" aria-label="{{ __('nav.window_reduce') }}"><i class="fas fa-window-minimize" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-sm" data-win-main title="{{ __('nav.window_main') }}" aria-label="{{ __('nav.window_main') }}"><i class="fas fa-expand" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-sm" data-win-close title="{{ __('nav.window_close') }}" aria-label="{{ __('nav.window_close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <iframe title=""></iframe>
            <span class="ob-win-size" aria-hidden="true"></span>
        </section>
    </template>
    <template id="obDetachTemplate">
        <button type="button" class="btn btn-sm btn-light ob-detach" data-detach title="{{ __('nav.window_detach') }}" aria-label="{{ __('nav.window_detach') }}">
            <i class="fas fa-window-restore" aria-hidden="true"></i>
        </button>
    </template>
</div>
<div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3 ob-toasts" id="obToasts"></div>
