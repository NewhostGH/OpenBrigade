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
@extends('layout.app')

@section('title', __('about.title') . ' | ' . config('brigade.product'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('about.title')]]"/>

{{-- A magazine brochure: masthead, lede, then the text flows in columns. --}}
<article class="ob-brochure mx-3 mt-3 mb-4">
    <header class="ob-brochure-masthead">
        <span class="ob-brochure-kicker">{{ __('about.kicker') }}</span>
        <h1 class="ob-brochure-title">{{ config('brigade.product') }}</h1>
        <span class="ob-brochure-issue">{{ __('about.issue', ['version' => config('brigade.version')]) }}</span>
    </header>

    <p class="ob-brochure-lede">{{ __('about.tagline') }}</p>

    <div class="ob-brochure-columns">
        <p class="ob-brochure-dropcap">{{ __('about.origin') }}</p>

        <section>
            <h2>{{ __('about.licence') }}</h2>
            <p>{{ __('about.licence_text') }}</p>
            <p><a href="{{ config('about.repo') }}/blob/main/LICENSE" target="_blank" rel="noopener"><i class="fas fa-file-alt me-1" aria-hidden="true"></i>{{ __('about.licence_link') }}</a></p>
        </section>

        <section>
            <h2>{{ __('about.links') }}</h2>
            <p><a href="{{ config('about.repo') }}" target="_blank" rel="noopener"><i class="fas fa-code me-1" aria-hidden="true"></i>{{ __('about.source') }}</a></p>
            <p><a href="{{ config('about.repo') }}/issues" target="_blank" rel="noopener"><i class="fas fa-bug me-1" aria-hidden="true"></i>{{ __('about.issues') }}</a></p>
        </section>

        @if (auth()->user()->hasPermission(14))
            <aside class="ob-brochure-box">
                <h2>{{ __('about.technical') }}</h2>
                <dl>
                    <dt>{{ __('about.php') }}</dt><dd>{{ PHP_VERSION }}</dd>
                    <dt>{{ __('about.framework') }}</dt><dd>{{ app()->version() }}</dd>
                    <dt>{{ __('about.installed') }}</dt><dd>{{ app(\App\Services\GeneralSettingService::class)->appVersion() ?: __('common.empty_value') }}</dd>
                </dl>
            </aside>
        @endif

        <section class="ob-brochure-credits">
            <h2>{{ __('about.credits') }}</h2>
            <p class="fst-italic">{{ __('about.credits_lede') }}</p>
            @foreach (config('about.credits') as $family => $credits)
                <h3>{{ __('about.family.' . $family) }}</h3>
                <ul>
                    @foreach ($credits as [$name, $url, $licence])
                        <li><a href="{{ $url }}" target="_blank" rel="noopener">{{ $name }}</a><span>{{ $licence }}</span></li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    </div>
</article>
@endsection
