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
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}" data-rail="{{ ($railPref ?? false) ? '1' : '0' }}"
      @if ($embed ?? false) class="ob-embed" @endif>

<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="ob-page-icon" content="{{ $pageIcon ?? 'file-alt' }}">
    <title>@yield('title', config('app.name'))</title>

    {{-- Built frontend assets (managed via NPM + Vite) --}}
    @vite(['resources/css/app.css'])

    @stack('styles')
</head>

<body>

    {{-- No-JS notice (replaces legacy noscript.php). OpenBrigade relies on
         JavaScript for navigation, tables and forms; warn rather than break. --}}
    <noscript>
        <div class="ob-noscript">
            {{ __('layout.noscript') }}
        </div>
    </noscript>

    @auth
        @unless ($embed ?? false)
            @include('layout.navbar')
            @include('layout.sidebar')
            @include('layout._windows')
        @endunless

        <main class="ob-content ob-space-left" id="ob-space-left">
            <x-ob-flash class="mx-3 mt-2"/>

            {{-- ?modal=add / ?modal=edit: the form of the page, shown as the page itself (Concerns\FormModals);
                 the URL keeps naming it, « Retour » goes back to the page without it. --}}
            @isset($obFormModal)
                <div class="ob-form-page" id="obFormModal">
                    <x-ob-pagebar :items="[['label' => ['add' => __('common.add'), 'edit' => __('common.edit')][request()->query('modal')] ?? __('common.form')]]">
                        <a href="{{ request()->fullUrlWithoutQuery(['modal', 'item']) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('common.back') }}
                        </a>
                    </x-ob-pagebar>
                    {!! $obFormModal['html'] !!}
                </div>
            @else
                @yield('content')
            @endisset
        </main>
    @else
        @yield('content')
    @endauth

    {{-- The app's message box (ob-dialog.js): alert / confirm / prompt, also behind data-confirm. --}}
    <template id="obDialogTemplate">
        <dialog class="ob-dialog" aria-labelledby="obDialogMessage">
            <form method="dialog" data-ob-no-busy>
                <p class="ob-dialog-message" id="obDialogMessage" data-dialog-message></p>
                <div class="ob-dialog-field" data-dialog-field hidden>
                    <input type="text" class="form-control form-control-sm" data-dialog-input aria-labelledby="obDialogMessage">
                </div>
                <div class="ob-dialog-actions">
                    <button type="button" class="btn btn-sm btn-light" data-dialog-cancel>{{ __('common.cancel') }}</button>
                    <button type="submit" value="ok" class="btn btn-sm btn-primary" data-dialog-ok>{{ __('components.dialog_ok') }}</button>
                </div>
            </form>
        </dialog>
    </template>

    {{-- Built frontend JS bundle (imports jQuery/bootstrap and app code) --}}
    <script type="application/json" id="ob-lang">@json(__('js'))</script>
    @vite(['resources/js/app.js'])
    @stack('scripts')
</body>

</html>