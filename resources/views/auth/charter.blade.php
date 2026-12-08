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
<html lang="{{ app()->getLocale() }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">

<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth_views.charter_page_title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>

<body>
<div class="ob-charter-shell">
<div class="ob-charter-wrap">

    {{-- Header --}}
    <div class="text-center mb-4">
        <img class="ob-logo" src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}"
             style="max-height:64px; max-width:80%;" onerror="this.style.display='none'">
        <div class="mt-2" style="font-size:var(--font-size-lg); font-weight:600; color:var(--ob-text);">
            {{ $charteMeta['site'] }}
        </div>
    </div>

    <x-ob-flash class="mb-3"/>

    <x-ob-card :title="__('auth_views.charter_section_title')" icon="file-contract">
        {{-- Charter text --}}
        <div style="max-height:52vh; overflow-y:auto; font-size:var(--font-size-sm); padding-right:.5rem;">

            @if ($charteText)
                {!! $charteText !!}
            @else
                <h5>{{ __('auth_views.charter_art1_title') }}</h5>
                <p>{!! __('auth_views.charter_art1_body', ['site' => $charteMeta['site'], 'memberSuffix' => $charteMeta['memberSuffix'], 'orgType' => $charteMeta['orgType']]) !!}</p>

                <h5>{{ __('auth_views.charter_art2_title') }}</h5>
                <p>{{ __('auth_views.charter_art2_body') }}</p>

                <h5>{{ __('auth_views.charter_art3_title') }}</h5>
                <p>{!! __('auth_views.charter_art3_intro', ['site' => $charteMeta['site'], 'memberSuffix' => $charteMeta['memberSuffix'], 'orgType' => $charteMeta['orgType']]) !!}</p>
                <ul>
                    <li>{{ __('auth_views.charter_art3_li_dispo') }}</li>
                    @if ($charteMeta['nbsections'] > 0)
                        <li>{{ __('auth_views.charter_art3_li_gardes') }}</li>
                    @endif
                    @if ($charteMeta['syndicate'] == 0)
                        <li>{{ __('auth_views.charter_art3_li_competences') }}</li>
                    @endif
                    <li>{{ __('auth_views.charter_art3_li_infos') }}</li>
                    <li>{{ __('auth_views.charter_art3_li_fiche') }}</li>
                    <li>{{ __('auth_views.charter_art3_li_vie', ['orgType' => $charteMeta['orgType']]) }}</li>
                </ul>
                <p><small>{{ __('auth_views.charter_art3_note') }}</small></p>

                <h5>{{ __('auth_views.charter_art4_title') }}</h5>
                <ul>
                    <li>{{ __('auth_views.charter_art4_li_nuire') }}</li>
                    <li>{{ __('auth_views.charter_art4_li_session') }}</li>
                    <li>{{ __('auth_views.charter_art4_li_navigateur') }}</li>
                    <li>{{ __('auth_views.charter_art4_li_comportement') }}</li>
                </ul>

                <h5>{{ __('auth_views.charter_art5_title') }}</h5>
                <ul>
                    <li>{{ __('auth_views.charter_art5_li_regles') }}</li>
                    <li>{{ __('auth_views.charter_art5_li_confidentiel') }}</li>
                    <li>{{ __('auth_views.charter_art5_li_recommande') }}</li>
                </ul>

                <h5>{{ __('auth_views.charter_art6_title') }}</h5>
                <ul>
                    <li>{{ __('auth_views.charter_art6_li_donnees') }}</li>
                    <li>{{ __('auth_views.charter_art6_li_divulgation_pre') }} <strong>{{ __('auth_views.charter_art6_li_divulgation_strong') }}</strong>.</li>
                    @if ($charteMeta['nbsections'] > 0)
                        <li>{{ __('auth_views.charter_art6_li_secret') }}</li>
                    @endif
                    <li>{{ __('auth_views.charter_art6_li_reseaux') }}</li>
                </ul>

                <h5>{{ __('auth_views.charter_art7_title') }}</h5>
                <ul>
                    <li>{{ __('auth_views.charter_art7_li_loi') }}</li>
                    <li>{{ __('auth_views.charter_art7_li_traces') }}</li>
                </ul>
            @endif

        </div>

        <hr class="mt-3">

        @if ($acceptDate)
            <div class="alert alert-success mb-3">
                <i class="fas fa-check-circle me-1"></i>
                {{ __('auth_views.charter_accepted_on', ['date' => \Carbon\Carbon::parse($acceptDate)->format(__('common.datetime_at'))]) }}
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">
                <i class="fas fa-home me-1"></i> {{ __('auth_views.charter_back_dashboard') }}
            </a>

        @else

            <form method="POST" action="{{ route('account.charter.accept') }}" class="d-inline">
                @csrf
                <div class="form-check mb-3">
                    <input type="checkbox" id="checkAccept" class="form-check-input" required>
                    <label for="checkAccept" class="form-check-label">
                        {{ __('auth_views.charter_check_accept') }}
                    </label>
                </div>
                @if ($rgpdExists)
                    <div class="form-check mb-3">
                        <input type="checkbox" id="checkRgpd" class="form-check-input" required>
                        <label for="checkRgpd" class="form-check-label">
                            {{ __('auth_views.charter_check_rgpd') }}
                        </label>
                    </div>
                @endif
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check me-1"></i> {{ __('auth_views.charter_btn_accept') }}
                </button>
            </form>

            <form method="POST" action="{{ route('account.charter.reject') }}" class="d-inline ms-2">
                @csrf
                <button type="submit" class="btn btn-outline-danger"
                    data-confirm="{{ __('auth_views.charter_reject_confirm') }}">
                    <i class="fas fa-times me-1"></i> {{ __('auth_views.charter_btn_reject') }}
                </button>
            </form>

        @endif

        <hr>
        <p class="mb-2 text-muted" style="font-size:var(--font-size-sm);">{{ __('gdpr.my_data_help') }}</p>
        <a href="{{ route('account.data') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>{{ __('gdpr.my_data') }}</a>
    </x-ob-card>

    <div class="text-center mt-3" style="font-size:var(--font-size-xs); color:var(--ob-muted);">
        {{ config('app.name') }}
    </div>

</div>
</div>
</body>

</html>
