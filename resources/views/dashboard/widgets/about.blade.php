<x-ob-card :title="__('dashboard.about.title')" icon="info-circle">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('about') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <a class="ob-dash-about-row" href="{{ config('brigade.wiki_url', 'https://github.com/NewhostGH/OpenBrigade/tree/main/docs') }}" target="_blank" rel="noopener">
        <div class="ob-dash-about-icon ob-dash-stat-icon-blue">
            <i class="fas fa-book"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.doc_online') }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>

    <a class="ob-dash-about-row" href="{{ config('brigade.community_url', 'https://github.com/NewhostGH/OpenBrigade/issues') }}" target="_blank" rel="noopener">
        <div class="ob-dash-about-icon" style="background:var(--color-purple-bg);color:var(--color-purple);">
            <i class="fas fa-hands-helping"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.community') }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>

    @if (!empty($about['supportEmail']))
    <a class="ob-dash-about-row" href="mailto:{{ $about['supportEmail'] }}">
        <div class="ob-dash-about-icon ob-dash-stat-icon-green">
            <i class="fas fa-envelope"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.support', ['email' => $about['supportEmail']]) }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>
    @endif

    <a class="ob-dash-about-row" href="{{ $about['canAdmin'] ? route('admin.settings') : route('about') }}">
        <div class="ob-dash-about-icon ob-dash-stat-icon-orange">
            <i class="fas fa-info"></i>
        </div>
        <span class="ob-dash-about-text">
            {{ config('app.name') }} &mdash; {{ __('dashboard.about.version') }} <strong>{{ $about['version'] }}</strong>
        </span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>
</x-ob-card>
