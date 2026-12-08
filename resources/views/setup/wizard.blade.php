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
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">
<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('setup.wizard_title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>
<body class="ob-login-body">
<noscript>
    <div class="ob-noscript">{{ __('layout.noscript') }}</div>
</noscript>

<div class="container py-5" style="max-width:640px;">
    <div class="text-center mb-4">
        <img class="ob-logo" src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}"
             style="max-height:64px;" onerror="this.style.display='none'">
    </div>

    <div class="ob-widget-card p-4 p-md-5">
        <h1 class="h4 mb-1">{{ __('setup.wizard_heading') }}</h1>
        <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('setup.wizard_intro') }}</p>

        <x-ob-form-errors class="mb-3"/>

        <form method="POST" action="{{ route('setup.store') }}" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="mb-3">
                <label for="type_organisation" class="form-label">{{ __('setup.org_type') }} <span class="text-danger">*</span></label>
                <select id="type_organisation" name="type_organisation" class="form-select" required>
                    <option value="">{{ __('setup.org_type_choose') }}</option>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected((string) old('type_organisation', $orgType) === (string) $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('setup.org_type_help') }}</div>
            </div>

            <div class="mb-3">
                <label for="cisname" class="form-label">{{ __('setup.cisname') }} <span class="text-danger">*</span></label>
                <input id="cisname" name="cisname" type="text" maxlength="25" required
                       class="form-control" value="{{ old('cisname', $identity['cisname']) }}">
                <div class="form-text">{{ __('setup.cisname_help') }}</div>
            </div>

            <div class="mb-3">
                <label for="organisation_name" class="form-label">{{ __('setup.organisation_name') }} <span class="text-danger">*</span></label>
                <input id="organisation_name" name="organisation_name" type="text" maxlength="60" required
                       class="form-control" value="{{ old('organisation_name', $identity['organisation_name']) }}">
                <div class="form-text">{{ __('setup.organisation_name_help') }}</div>
            </div>

            <div class="mb-3">
                <label for="admin_email" class="form-label">{{ __('setup.admin_email') }} <span class="text-danger">*</span></label>
                <input id="admin_email" name="admin_email" type="email" maxlength="60" required
                       class="form-control" value="{{ old('admin_email', $identity['admin_email']) }}">
                <div class="form-text">{{ __('setup.admin_email_help') }}</div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">{{ __('setup.description') }}</label>
                <textarea id="description" name="description" maxlength="255" rows="2"
                          class="form-control">{{ old('description', $identity['association_dept_name']) }}</textarea>
                <div class="form-text">{{ __('setup.description_help') }}</div>
            </div>

            <div class="mb-4">
                <label for="logo" class="form-label">{{ __('setup.logo') }}</label>
                <input id="logo" name="logo" type="file" accept="image/*" class="form-control">
                <div class="form-text">{{ __('setup.logo_help') }}</div>
            </div>

            <div class="mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="postal_import" name="postal_import" value="1" @checked(old('postal_import'))>
                    <label class="form-check-label" for="postal_import">{{ __('setup.postal_import') }}</label>
                </div>
                <input id="postal_countries" name="postal_countries" type="text" maxlength="60" class="form-control form-control-sm mt-2"
                       value="{{ old('postal_countries', 'FR') }}" aria-label="{{ __('setup.postal_countries') }}" placeholder="{{ __('setup.postal_countries_placeholder') }}">
                <div class="form-text">{{ __('setup.postal_help') }}</div>
            </div>

            <button type="submit" class="btn btn-success w-100">
                <i class="fas fa-check me-1"></i> {{ __('setup.submit') }}
            </button>
        </form>
    </div>

    <div class="text-center text-muted mt-3" style="font-size:var(--font-size-xs);">
        {{ date('Y') }} - {{ config('app.name') }}
    </div>
</div>

<script type="application/json" id="ob-lang">@json(__('js'))</script>
@vite('resources/js/app.js')
</body>
</html>
