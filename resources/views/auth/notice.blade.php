<!DOCTYPE html>
<html lang="fr" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">

<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth_views.notice_page_title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>

<body>
<div class="ob-charter-shell">
<div class="ob-charter-wrap">

    <div class="text-center mb-4">
        <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }}"
             style="max-height:64px; max-width:80%;" onerror="this.style.display='none'">
    </div>

    <x-ob-card :title="__('auth_views.notice_section_title')" icon="bullhorn">
        <x-ob-info-banner :banner="$banner" class="mb-3" />

        @if ($readAt)
            <p class="text-muted mb-3" style="font-size:var(--font-size-sm);">
                <i class="fas fa-check-circle me-1"></i>
                {{ __('auth_views.notice_read_on', ['date' => \Carbon\Carbon::parse($readAt)->format('d/m/Y à H:i')]) }}
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">
                <i class="fas fa-home me-1"></i> {{ __('auth_views.charter_back_dashboard') }}
            </a>
        @else
            <form method="POST" action="{{ route('account.notice.accept') }}">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check me-1"></i> {{ __('auth_views.notice_btn_read') }}
                </button>
            </form>
        @endif
    </x-ob-card>

    <div class="text-center mt-3" style="font-size:var(--font-size-xs); color:var(--text-muted-soft);">
        {{ config('app.name') }}
    </div>

</div>
</div>
</body>
</html>
